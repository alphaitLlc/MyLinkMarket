<?php

namespace App\Controller\Api;

use App\Entity\Notification;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/notifications')]
class NotificationController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private Security $security;
    private ValidatorInterface $validator;

    public function __construct(
        EntityManagerInterface $entityManager,
        Security $security,
        ValidatorInterface $validator
    ) {
        $this->entityManager = $entityManager;
        $this->security = $security;
        $this->validator = $validator;
    }

    #[Route('', name: 'api_notifications_list', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 20);
        $isRead = $request->query->get('is_read');
        $type = $request->query->get('type');

        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->select('n')
            ->from(Notification::class, 'n')
            ->where('n.recipient = :user')
            ->setParameter('user', $user)
            ->orderBy('n.createdAt', 'DESC');

        if ($isRead !== null) {
            $queryBuilder->andWhere('n.isRead = :isRead')
                ->setParameter('isRead', (bool) $isRead);
        }

        if ($type) {
            $queryBuilder->andWhere('n.type = :type')
                ->setParameter('type', $type);
        }

        $total = (clone $queryBuilder)->select('COUNT(n.id)')->getQuery()->getSingleScalarResult();
        
        $notifications = $queryBuilder->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        // Marquer comme lues si demandé
        if ($request->query->getBoolean('mark_as_read', false)) {
            $this->markNotificationsAsRead($notifications);
        }

        return $this->json([
            'success' => true,
            'data' => array_map([$this, 'serializeNotification'], $notifications),
            'meta' => [
                'total' => (int) $total,
                'unread' => $this->countUnreadNotifications($user),
                'page' => $page,
                'limit' => $limit,
                'pages' => ceil($total / $limit),
            ],
        ]);
    }

    #[Route('/unread-count', name: 'api_notifications_unread_count', methods: ['GET'])]
    public function unreadCount(): JsonResponse
    {
        $user = $this->security->getUser();
        $count = $this->countUnreadNotifications($user);

        return $this->json([
            'success' => true,
            'count' => $count,
        ]);
    }

    #[Route('/mark-all-read', name: 'api_notifications_mark_all_read', methods: ['POST'])]
    public function markAllAsRead(): JsonResponse
    {
        $user = $this->security->getUser();
        
        $this->entityManager->createQueryBuilder()
            ->update(Notification::class, 'n')
            ->set('n.isRead', true)
            ->set('n.readAt', ':now')
            ->where('n.recipient = :user')
            ->andWhere('n.isRead = false')
            ->setParameter('user', $user)
            ->setParameter('now', new \DateTimeImmutable())
            ->getQuery()
            ->execute();
        
        return $this->json([
            'success' => true,
            'message' => 'Toutes les notifications ont été marquées comme lues',
            'count' => 0,
        ]);
    }

    #[Route('/{id}/read', name: 'api_notifications_mark_read', methods: ['POST'])]
    public function markAsRead(Notification $notification): JsonResponse
    {
        $this->denyAccessUnlessGranted('EDIT', $notification);
        
        if (!$notification->getIsRead()) {
            $notification->setIsRead(true);
            $notification->setReadAt(new \DateTimeImmutable());
            $this->entityManager->flush();
        }
        
        return $this->json([
            'success' => true,
            'message' => 'Notification marquée comme lue',
            'unreadCount' => $this->countUnreadNotifications($notification->getRecipient()),
        ]);
    }

    #[Route('/{id}', name: 'api_notifications_delete', methods: ['DELETE'])]
    public function delete(Notification $notification): JsonResponse
    {
        $this->denyAccessUnlessGranted('DELETE', $notification);
        
        $this->entityManager->remove($notification);
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'message' => 'Notification supprimée',
            'unreadCount' => $this->countUnreadNotifications($notification->getRecipient()),
        ]);
    }

    #[Route('/preferences', name: 'api_notifications_preferences', methods: ['GET', 'PUT'])]
    public function preferences(Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        
        if ($request->isMethod('PUT')) {
            $data = json_decode($request->getContent(), true);
            
            if (isset($data['email_notifications'])) {
                $user->setEmailNotificationsEnabled((bool) $data['email_notifications']);
            }
            
            if (isset($data['push_notifications'])) {
                $user->setPushNotificationsEnabled((bool) $data['push_notifications']);
            }
            
            if (isset($data['notification_preferences']) && is_array($data['notification_preferences'])) {
                $user->setNotificationPreferences($data['notification_preferences']);
            }
            
            $this->entityManager->flush();
        }
        
        return $this->json([
            'success' => true,
            'data' => [
                'email_notifications' => $user->isEmailNotificationsEnabled(),
                'push_notifications' => $user->isPushNotificationsEnabled(),
                'notification_preferences' => $user->getNotificationPreferences(),
            ],
        ]);
    }

    private function markNotificationsAsRead(array $notifications): void
    {
        $now = new \DateTimeImmutable();
        $hasChanges = false;
        
        foreach ($notifications as $notification) {
            if (!$notification->getIsRead()) {
                $notification->setIsRead(true);
                $notification->setReadAt($now);
                $hasChanges = true;
            }
        }
        
        if ($hasChanges) {
            $this->entityManager->flush();
        }
    }

    private function countUnreadNotifications(User $user): int
    {
        return (int) $this->entityManager->createQueryBuilder()
            ->select('COUNT(n.id)')
            ->from(Notification::class, 'n')
            ->where('n.recipient = :user')
            ->andWhere('n.isRead = false')
            ->setParameter('user', $user)
            ->getQuery()
            ->getSingleScalarResult();
    }

    private function serializeNotification(Notification $notification): array
    {
        return [
            'id' => $notification->getId(),
            'title' => $notification->getTitle(),
            'message' => $notification->getMessage(),
            'type' => $notification->getType(),
            'is_read' => $notification->getIsRead(),
            'read_at' => $notification->getReadAt() ? $notification->getReadAt()->format('Y-m-d\TH:i:sP') : null,
            'created_at' => $notification->getCreatedAt() ? $notification->getCreatedAt()->format('Y-m-d\TH:i:sP') : null,
            'action_url' => $notification->getActionUrl(),
            'icon' => $notification->getIcon(),
            'data' => $notification->getData(),
        ];
    }
}
