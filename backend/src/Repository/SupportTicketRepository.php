<?php

namespace App\Repository;

use App\Entity\SupportTicket;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SupportTicket>
 */
class SupportTicketRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SupportTicket::class);
    }

    public function save(SupportTicket $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(SupportTicket $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findUserTickets(
        User $user,
        ?string $status = null,
        ?string $priority = null,
        ?string $department = null,
        ?string $searchQuery = null,
        ?string $sortBy = 'updatedAt',
        string $order = 'DESC',
        ?int $limit = null,
        ?int $offset = null
    ): array {
        $queryBuilder = $this->createQueryBuilder('t')
            ->leftJoin('t.customer', 'c')
            ->addSelect('c')
            ->leftJoin('t.assignedTo', 'a')
            ->addSelect('a')
            ->leftJoin('t.messages', 'm')
            ->where('t.customer = :user')
            ->setParameter('user', $user)
            ->groupBy('t.id')
            ->orderBy('t.' . $sortBy, $order);

        if ($status) {
            $queryBuilder->andWhere('t.status = :status')
                ->setParameter('status', $status);
        }

        if ($priority) {
            $queryBuilder->andWhere('t.priority = :priority')
                ->setParameter('priority', $priority);
        }

        if ($department) {
            $queryBuilder->andWhere('t.department = :department')
                ->setParameter('department', $department);
        }

        if ($searchQuery) {
            $queryBuilder->andWhere(
                $queryBuilder->expr()->orX(
                    $queryBuilder->expr()->like('t.subject', ':search'),
                    $queryBuilder->expr()->like('t.description', ':search')
                )
            )->setParameter('search', '%' . $searchQuery . '%');
        }

        if ($limit !== null) {
            $queryBuilder->setMaxResults($limit);
        }

        if ($offset !== null) {
            $queryBuilder->setFirstResult($offset);
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function findAssignedTickets(
        User $agent,
        ?string $status = null,
        ?string $priority = null,
        ?string $department = null,
        ?bool $unreadOnly = false,
        ?string $sortBy = 'updatedAt',
        string $order = 'DESC'
    ): array {
        $queryBuilder = $this->createQueryBuilder('t')
            ->leftJoin('t.customer', 'c')
            ->addSelect('c')
            ->leftJoin('t.assignedTo', 'a')
            ->addSelect('a')
            ->leftJoin('t.messages', 'm', 'WITH', 'm.isRead = false AND m.author != :agent')
            ->addSelect('COUNT(m.id) as unreadCount')
            ->where('t.assignedTo = :agent')
            ->setParameter('agent', $agent)
            ->groupBy('t.id')
            ->orderBy('t.' . $sortBy, $order);

        if ($status) {
            $queryBuilder->andWhere('t.status = :status')
                ->setParameter('status', $status);
        } else {
            $queryBuilder->andWhere('t.status != :closedStatus')
                ->setParameter('closedStatus', 'closed');
        }

        if ($priority) {
            $queryBuilder->andWhere('t.priority = :priority')
                ->setParameter('priority', $priority);
        }

        if ($department) {
            $queryBuilder->andWhere('t.department = :department')
                ->setParameter('department', $department);
        }

        if ($unreadOnly) {
            $queryBuilder->andHaving('unreadCount > 0');
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function findUnassignedTickets(
        ?string $priority = null,
        ?string $department = null,
        ?string $sortBy = 'createdAt',
        string $order = 'ASC'
    ): array {
        $queryBuilder = $this->createQueryBuilder('t')
            ->leftJoin('t.customer', 'c')
            ->addSelect('c')
            ->where('t.assignedTo IS NULL')
            ->andWhere('t.status != :status')
            ->setParameter('status', 'closed')
            ->orderBy('t.' . $sortBy, $order);

        if ($priority) {
            $queryBuilder->andWhere('t.priority = :priority')
                ->setParameter('priority', $priority);
        }

        if ($department) {
            $queryBuilder->andWhere('t.department = :department')
                ->setParameter('department', $department);
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function getTicketStats(?User $agent = null): array
    {
        $queryBuilder = $this->createQueryBuilder('t')
            ->select([
                'COUNT(t.id) as total_tickets',
                'SUM(CASE WHEN t.assignedTo IS NULL AND t.status != :closedStatus THEN 1 ELSE 0 END) as unassigned_tickets',
                'SUM(CASE WHEN t.status = :statusNew THEN 1 ELSE 0 END) as new_tickets',
                'SUM(CASE WHEN t.status = :statusInProgress THEN 1 ELSE 0 END) as in_progress_tickets',
                'SUM(CASE WHEN t.status = :statusOnHold THEN 1 ELSE 0 END) as on_hold_tickets',
                'SUM(CASE WHEN t.status = :statusResolved THEN 1 ELSE 0 END) as resolved_tickets',
                't.priority',
                't.department'
            ])
            ->where('t.status != :closedStatus')
            ->groupBy('t.priority, t.department')
            ->setParameter('closedStatus', 'closed')
            ->setParameter('statusNew', 'new')
            ->setParameter('statusInProgress', 'in_progress')
            ->setParameter('statusOnHold', 'on_hold')
            ->setParameter('statusResolved', 'resolved');

        if ($agent) {
            $queryBuilder->andWhere('t.assignedTo = :agent')
                ->setParameter('agent', $agent);
        }

        $results = $queryBuilder->getQuery()->getResult();

        $stats = [
            'total_tickets' => 0,
            'unassigned_tickets' => 0,
            'by_status' => [
                'new' => 0,
                'in_progress' => 0,
                'on_hold' => 0,
                'resolved' => 0,
            ],
            'by_priority' => [],
            'by_department' => [],
        ];

        foreach ($results as $row) {
            $stats['total_tickets'] += (int) $row['total_tickets'];
            $stats['unassigned_tickets'] += (int) $row['unassigned_tickets'];
            $stats['by_status']['new'] += (int) $row['new_tickets'];
            $stats['by_status']['in_progress'] += (int) $row['in_progress_tickets'];
            $stats['by_status']['on_hold'] += (int) $row['on_hold_tickets'];
            $stats['by_status']['resolved'] += (int) $row['resolved_tickets'];

            $priority = $row['priority'] ?? 'none';
            $department = $row['department'] ?? 'none';

            if (!isset($stats['by_priority'][$priority])) {
                $stats['by_priority'][$priority] = 0;
            }
            $stats['by_priority'][$priority] += (int) $row['total_tickets'];

            if (!isset($stats['by_department'][$department])) {
                $stats['by_department'][$department] = 0;
            }
            $stats['by_department'][$department] += (int) $row['total_tickets'];
        }

        return $stats;
    }

    public function getAgentPerformance(
        \DateTimeInterface $startDate,
        \DateTimeInterface $endDate,
        ?array $agentIds = null
    ): array {
        $queryBuilder = $this->createQueryBuilder('t')
            ->select([
                'a.id as agent_id',
                'a.email as agent_email',
                'a.firstName as agent_first_name',
                'a.lastName as agent_last_name',
                'COUNT(DISTINCT t.id) as total_tickets',
                'SUM(CASE WHEN t.status = :statusResolved THEN 1 ELSE 0 END) as resolved_tickets',
                'AVG(TIMESTAMPDIFF(MINUTE, t.createdAt, t.updatedAt)) as avg_resolution_time_minutes',
                'COUNT(DISTINCT CASE WHEN t.status != :statusResolved THEN t.id END) as open_tickets',
                'COUNT(DISTINCT m.id) as total_messages',
                'COUNT(DISTINCT CASE WHEN m.isInternalNote = false THEN m.id END) as customer_facing_messages',
                'COUNT(DISTINCT CASE WHEN m.isInternalNote = true THEN m.id END) as internal_notes',
            ])
            ->leftJoin('t.assignedTo', 'a')
            ->leftJoin('t.messages', 'm')
            ->where('t.createdAt BETWEEN :startDate AND :endDate')
            ->andWhere('t.assignedTo IS NOT NULL')
            ->groupBy('a.id')
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->setParameter('statusResolved', 'resolved');

        if ($agentIds !== null && !empty($agentIds)) {
            $queryBuilder->andWhere('a.id IN (:agentIds)')
                ->setParameter('agentIds', $agentIds);
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function findSimilarTickets(
        string $subject,
        string $description,
        ?User $customer = null,
        int $limit = 5
    ): array {
        $queryBuilder = $this->createQueryBuilder('t')
            ->select('t', 'c')
            ->leftJoin('t.customer', 'c')
            ->where('MATCH_AGAINST(t.subject, :searchTerm) > 0.5')
            ->orWhere('MATCH_AGAINST(t.description, :searchTerm) > 0.3')
            ->setParameter('searchTerm', $subject . ' ' . $description)
            ->orderBy('t.updatedAt', 'DESC')
            ->setMaxResults($limit);

        if ($customer) {
            $queryBuilder->andWhere('t.customer = :customer')
                ->setParameter('customer', $customer);
        }

        return $queryBuilder->getQuery()->getResult();
    }
}
