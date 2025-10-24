<?php

namespace App\Repository;

use App\Entity\SupportMessage;
use App\Entity\SupportTicket;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SupportMessage>
 */
class SupportMessageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SupportMessage::class);
    }

    public function save(SupportMessage $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(SupportMessage $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findTicketMessages(
        SupportTicket $ticket,
        ?int $limit = null,
        ?int $offset = null,
        bool $includeInternal = false
    ): array {
        $queryBuilder = $this->createQueryBuilder('m')
            ->leftJoin('m.author', 'a')
            ->addSelect('a')
            ->where('m.ticket = :ticket')
            ->setParameter('ticket', $ticket)
            ->orderBy('m.createdAt', 'ASC');

        if (!$includeInternal) {
            $queryBuilder->andWhere('m.isInternalNote = false');
        }

        if ($limit !== null) {
            $queryBuilder->setMaxResults($limit);
        }

        if ($offset !== null) {
            $queryBuilder->setFirstResult($offset);
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function findUnreadMessagesCountByTicket(SupportTicket $ticket, ?User $user = null): int
    {
        $queryBuilder = $this->createQueryBuilder('m')
            ->select('COUNT(m.id)')
            ->where('m.ticket = :ticket')
            ->andWhere('m.isRead = false')
            ->setParameter('ticket', $ticket);

        if ($user) {
            $queryBuilder->andWhere('m.author != :author')
                ->setParameter('author', $user);
        } else {
            $queryBuilder->andWhere('m.isInternalNote = false');
        }

        return (int) $queryBuilder->getQuery()->getSingleScalarResult();
    }

    public function markMessagesAsRead(SupportTicket $ticket, ?User $user = null): void
    {
        $queryBuilder = $this->createQueryBuilder('m')
            ->update()
            ->set('m.isRead', 'true')
            ->where('m.ticket = :ticket')
            ->andWhere('m.isRead = false')
            ->setParameter('ticket', $ticket);

        if ($user) {
            $queryBuilder->andWhere('m.author != :author')
                ->setParameter('author', $user);
        } else {
            $queryBuilder->andWhere('m.isInternalNote = false');
        }

        $queryBuilder->getQuery()->execute();
    }

    public function getTicketLastMessage(SupportTicket $ticket, bool $includeInternal = false): ?SupportMessage
    {
        $queryBuilder = $this->createQueryBuilder('m')
            ->where('m.ticket = :ticket')
            ->setParameter('ticket', $ticket)
            ->orderBy('m.createdAt', 'DESC')
            ->setMaxResults(1);

        if (!$includeInternal) {
            $queryBuilder->andWhere('m.isInternalNote = false');
        }

        return $queryBuilder->getQuery()->getOneOrNullResult();
    }

    public function findRecentCustomerMessages(
        ?User $customer,
        int $limit = 5,
        bool $unreadOnly = false
    ): array {
        $queryBuilder = $this->createQueryBuilder('m')
            ->leftJoin('m.ticket', 't')
            ->addSelect('t')
            ->leftJoin('m.author', 'a')
            ->addSelect('a')
            ->where('t.customer = :customer')
            ->andWhere('m.isInternalNote = false')
            ->setParameter('customer', $customer)
            ->orderBy('m.createdAt', 'DESC')
            ->setMaxResults($limit);

        if ($unreadOnly) {
            $queryBuilder->andWhere('m.isRead = false');
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function findMessagesAwaitingResponse(
        ?User $assignedTo = null,
        int $limit = 10
    ): array {
        $queryBuilder = $this->createQueryBuilder('m')
            ->select('m', 't', 'a', 'c')
            ->leftJoin('m.ticket', 't')
            ->leftJoin('m.author', 'a')
            ->leftJoin('t.customer', 'c')
            ->where('m.isInternalNote = false')
            ->andWhere('t.status NOT IN (:closedStatuses)')
            ->andWhere('NOT EXISTS (
                SELECT 1 FROM App\Entity\SupportMessage m2
                WHERE m2.ticket = m.ticket
                AND m2.createdAt > m.createdAt
                AND m2.author != m.author
            )')
            ->setParameter('closedStatuses', ['closed', 'resolved'])
            ->orderBy('m.createdAt', 'DESC');

        if ($assignedTo) {
            $queryBuilder->andWhere('t.assignedTo = :assignedTo')
                ->setParameter('assignedTo', $assignedTo);
        }

        if ($limit > 0) {
            $queryBuilder->setMaxResults($limit);
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function getMessagesStats(\DateTimeInterface $startDate, \DateTimeInterface $endDate): array
    {
        $result = $this->createQueryBuilder('m')
            ->select([
                'COUNT(m.id) as total_messages',
                'SUM(CASE WHEN m.isInternalNote = true THEN 1 ELSE 0 END) as internal_notes',
                'SUM(CASE WHEN m.author = t.customer THEN 1 ELSE 0 END) as customer_messages',
                'SUM(CASE WHEN m.author != t.customer AND m.isInternalNote = false THEN 1 ELSE 0 END) as staff_messages',
                't.priority',
                't.status'
            ])
            ->leftJoin('m.ticket', 't')
            ->where('m.createdAt BETWEEN :startDate AND :endDate')
            ->groupBy('t.priority, t.status')
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->getQuery()
            ->getResult();

        $stats = [
            'total_messages' => 0,
            'internal_notes' => 0,
            'customer_messages' => 0,
            'staff_messages' => 0,
            'by_priority' => [],
            'by_status' => [],
        ];

        foreach ($result as $row) {
            $stats['total_messages'] += (int) $row['total_messages'];
            $stats['internal_notes'] += (int) $row['internal_notes'];
            $stats['customer_messages'] += (int) $row['customer_messages'];
            $stats['staff_messages'] += (int) $row['staff_messages'];

            $priority = $row['priority'] ?? 'none';
            $status = $row['status'] ?? 'none';

            if (!isset($stats['by_priority'][$priority])) {
                $stats['by_priority'][$priority] = 0;
            }
            $stats['by_priority'][$priority] += (int) $row['total_messages'];

            if (!isset($stats['by_status'][$status])) {
                $stats['by_status'][$status] = 0;
            }
            $stats['by_status'][$status] += (int) $row['total_messages'];
        }

        return $stats;
    }
}
