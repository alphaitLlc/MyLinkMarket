<?php

namespace App\Controller\Api;

use App\Entity\SupportTicket;
use App\Entity\SupportMessage;
use App\Entity\User;
use App\Entity\Order;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use App\Service\EmailService;

#[Route('/api/support')]
class SupportController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private Security $security;
    private ValidatorInterface $validator;
    private EmailService $emailService;

    public function __construct(
        EntityManagerInterface $entityManager,
        Security $security,
        ValidatorInterface $validator,
        EmailService $emailService
    ) {
        $this->entityManager = $entityManager;
        $this->security = $security;
        $this->validator = $validator;
        $this->emailService = $emailService;
        $this->validator = $validator;
        $this->mailer = $mailer;
        $this->supportEmail = $supportEmail;
    }

    #[Route('/tickets', name: 'api_support_tickets_list', methods: ['GET'])]
    public function listTickets(Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 15);
        $status = $request->query->get('status');
        $priority = $request->query->get('priority');
        $category = $request->query->get('category');
        $search = $request->query->get('search');

        $isAdmin = $this->isGranted('ROLE_ADMIN') || $this->isGranted('ROLE_SUPPORT');
        
        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->select('t')
            ->from(SupportTicket::class, 't')
            ->orderBy('t.updatedAt', 'DESC');
            
        if (!$isAdmin) {
            $queryBuilder->andWhere('t.user = :user')
                ->setParameter('user', $user);
        }
        
        if ($status) {
            $queryBuilder->andWhere('t.status = :status')
                ->setParameter('status', $status);
        }
        
        if ($priority) {
            $queryBuilder->andWhere('t.priority = :priority')
                ->setParameter('priority', $priority);
        }
        
        if ($category) {
            $queryBuilder->andWhere('t.category = :category')
                ->setParameter('category', $category);
        }
        
        if ($search) {
            $queryBuilder->andWhere('t.subject LIKE :search OR t.description LIKE :search')
                ->setParameter('search', '%' . $search . '%');
        }
        
        $total = (clone $queryBuilder)->select('COUNT(t.id)')->getQuery()->getSingleScalarResult();
        
        $tickets = $queryBuilder->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
        
        return $this->json([
            'success' => true,
            'data' => array_map([$this, 'serializeTicket'], $tickets),
            'meta' => [
                'total' => (int) $total,
                'page' => $page,
                'limit' => $limit,
                'pages' => ceil($total / $limit),
            ],
        ]);
    }

    // ... (other methods remain the same until the end of the file)

    private function sendNewTicketNotification(SupportTicket $ticket, ?SupportMessage $message = null): void
    {
        $email = (new Email())
            ->from($this->supportEmail)
            ->to($ticket->getUser()->getEmail())
            ->subject('Nouveau ticket de support #' . $ticket->getId() . ' - ' . $ticket->getSubject())
            ->html($this->renderView(
                'emails/support/new_ticket.html.twig',
                [
                    'ticket' => $ticket,
                    'message' => $message,
                    'user' => $ticket->getUser(),
                ]
            ));
            
        $this->mailer->send($email);
    }
    
    private function sendNewMessageNotification(SupportTicket $ticket, SupportMessage $message): void
    {
        $recipient = $message->isFromSupport() 
            ? $ticket->getUser()->getEmail() 
            : $this->supportEmail;
            
        $email = (new Email())
            ->from($this->supportEmail)
            ->to($recipient)
            ->subject('Nouvelle réponse au ticket #' . $ticket->getId() . ' - ' . $ticket->getSubject())
            ->html($this->renderView(
                'emails/support/new_message.html.twig',
                [
                    'ticket' => $ticket,
                    'message' => $message,
                    'user' => $message->getUser(),
                ]
            ));
            
        $this->mailer->send($email);
    }
    
    private function addSystemMessage(SupportTicket $ticket, string $content): void
    {
        $message = new SupportMessage();
        $message->setTicket($ticket);
        $message->setUser(null); // System message
        $message->setContent($content);
        $message->setIsFromSupport(true);
        $message->setIsSystem(true);
        
        $this->entityManager->persist($message);
        $this->entityManager->flush();
    }
    
    private function markMessagesAsRead(SupportTicket $ticket): void
    {
        $unreadMessages = $this->entityManager->createQueryBuilder()
            ->update(SupportMessage::class, 'm')
            ->set('m.isRead', true)
            ->where('m.ticket = :ticket')
            ->andWhere('m.isRead = false')
            ->andWhere('m.isFromSupport = false')
            ->setParameter('ticket', $ticket)
            ->getQuery()
            ->execute();
    }
    
    private function getStatusLabel(string $status): string
    {
        $statuses = [
            'open' => 'Ouvert',
            'in_progress' => 'En cours',
            'on_hold' => 'En attente',
            'resolved' => 'Résolu',
            'closed' => 'Fermé',
            'reopened' => 'Réouvert',
            'customer_reply' => 'Réponse du client',
        ];
        
        return $statuses[$status] ?? $status;
    }
    
    private function serializeTicket(SupportTicket $ticket, bool $includeMessages = false): array
    {
        $data = [
            'id' => $ticket->getId(),
            'subject' => $ticket->getSubject(),
            'description' => $ticket->getDescription(),
            'status' => $ticket->getStatus(),
            'status_label' => $this->getStatusLabel($ticket->getStatus()),
            'priority' => $ticket->getPriority(),
            'category' => $ticket->getCategory(),
            'created_at' => $ticket->getCreatedAt() ? $ticket->getCreatedAt()->format('Y-m-d\TH:i:sP') : null,
            'updated_at' => $ticket->getUpdatedAt() ? $ticket->getUpdatedAt()->format('Y-m-d\TH:i:sP') : null,
            'resolved_at' => $ticket->getResolvedAt() ? $ticket->getResolvedAt()->format('Y-m-d\TH:i:sP') : null,
            'user' => [
                'id' => $ticket->getUser()->getId(),
                'name' => $ticket->getUser()->getFullName(),
                'email' => $ticket->getUser()->getEmail(),
            ],
        ];
        
        if ($ticket->getAssignedTo()) {
            $data['assigned_to'] = [
                'id' => $ticket->getAssignedTo()->getId(),
                'name' => $ticket->getAssignedTo()->getFullName(),
                'email' => $ticket->getAssignedTo()->getEmail(),
            ];
        }
        
        if ($ticket->getResolvedBy()) {
            $data['resolved_by'] = [
                'id' => $ticket->getResolvedBy()->getId(),
                'name' => $ticket->getResolvedBy()->getFullName(),
            ];
        }
        
        if ($ticket->getOrder()) {
            $data['order'] = [
                'id' => $ticket->getOrder()->getId(),
                'number' => $ticket->getOrder()->getOrderNumber(),
                'total' => $ticket->getOrder()->getTotalAmount(),
                'currency' => $ticket->getOrder()->getCurrency(),
            ];
        }
        
        if ($includeMessages) {
            $messages = [];
            foreach ($ticket->getMessages() as $message) {
                $messages[] = $this->serializeMessage($message);
            }
            $data['messages'] = $messages;
            
            // Count unread messages for the current user
            if ($this->isGranted('ROLE_ADMIN') || $this->isGranted('ROLE_SUPPORT')) {
                $data['unread_count'] = $this->entityManager->createQueryBuilder()
                    ->select('COUNT(m.id)')
                    ->from(SupportMessage::class, 'm')
                    ->where('m.ticket = :ticket')
                    ->andWhere('m.isRead = false')
                    ->andWhere('m.isFromSupport = false')
                    ->setParameter('ticket', $ticket)
                    ->getQuery()
                    ->getSingleScalarResult();
            }
        }
        
        return $data;
    }
    
    private function serializeMessage(SupportMessage $message): array
    {
        return [
            'id' => $message->getId(),
            'content' => $message->getContent(),
            'is_from_support' => $message->isFromSupport(),
            'is_system' => $message->isSystem(),
            'is_read' => $message->isRead(),
            'created_at' => $message->getCreatedAt() ? $message->getCreatedAt()->format('Y-m-d\TH:i:sP') : null,
            'user' => $message->getUser() ? [
                'id' => $message->getUser()->getId(),
                'name' => $message->getUser()->getFullName(),
                'email' => $message->getUser()->getEmail(),
                'avatar' => $message->getUser()->getAvatar(),
            ] : null,
            'attachments' => [], // TODO: Implement file attachments
        ];
    }
    
    private function formatValidationErrors($errors): array
    {
        $formattedErrors = [];
        foreach ($errors as $error) {
            $formattedErrors[$error->getPropertyPath()] = $error->getMessage();
        }
        return $formattedErrors;
    }
}
