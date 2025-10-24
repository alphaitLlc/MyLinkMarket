<?php

namespace App\Controller\Api;

use App\Entity\LiveStream;
use App\Entity\LiveStreamMessage;
use App\Entity\LiveStreamViewer;
use App\Entity\User;
use App\Entity\Product;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mailer\MailerInterface;

#[Route('/api/live-streams')]
class LiveStreamController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private Security $security;
    private ValidatorInterface $validator;
    private MailerInterface $mailer;

    public function __construct(
        EntityManagerInterface $entityManager,
        Security $security,
        ValidatorInterface $validator,
        MailerInterface $mailer
    ) {
        $this->entityManager = $entityManager;
        $this->security = $security;
        $this->validator = $validator;
        $this->mailer = $mailer;
    }

    #[Route('', name: 'api_live_streams_list', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 12);
        $status = $request->query->get('status');
        $userId = $request->query->get('user_id');
        $category = $request->query->get('category');
        $search = $request->query->get('search');

        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->select('ls')
            ->from(LiveStream::class, 'ls')
            ->leftJoin('ls.user', 'u')
            ->where('ls.isPublished = true')
            ->orderBy('ls.isLive', 'DESC')
            ->addOrderBy('ls.scheduledStart', 'DESC');

        if ($status) {
            $now = new \DateTimeImmutable();
            
            switch ($status) {
                case 'live':
                    $queryBuilder->andWhere('ls.isLive = true')
                        ->andWhere('ls.endedAt IS NULL');
                    break;
                    
                case 'upcoming':
                    $queryBuilder->andWhere('ls.scheduledStart > :now')
                        ->andWhere('ls.endedAt IS NULL')
                        ->setParameter('now', $now);
                    break;
                    
                case 'ended':
                    $queryBuilder->andWhere('ls.endedAt IS NOT NULL');
                    break;
                    
                case 'scheduled':
                    $queryBuilder->andWhere('ls.scheduledStart IS NOT NULL')
                        ->andWhere('ls.endedAt IS NULL')
                        ->andWhere('ls.isLive = false');
                    break;
            }
        }

        if ($userId) {
            $queryBuilder->andWhere('ls.user = :userId')
                ->setParameter('userId', $userId);
        }

        if ($category) {
            $queryBuilder->andWhere('ls.category = :category')
                ->setParameter('category', $category);
        }

        if ($search) {
            $queryBuilder->andWhere('ls.title LIKE :search OR ls.description LIKE :search')
                ->setParameter('search', '%' . $search . '%');
        }

        $total = (clone $queryBuilder)->select('COUNT(ls.id)')->getQuery()->getSingleScalarResult();
        
        $streams = $queryBuilder->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return $this->json([
            'success' => true,
            'data' => array_map([$this, 'serializeStream'], $streams),
            'meta' => [
                'total' => (int) $total,
                'page' => $page,
                'limit' => $limit,
                'pages' => ceil($total / $limit),
            ],
        ]);
    }

    #[Route('/{id}', name: 'api_live_streams_show', methods: ['GET'])]
    public function show(LiveStream $stream): JsonResponse
    {
        if (!$stream->getIsPublished() && !$this->isStreamOwner($stream)) {
            throw $this->createAccessDeniedException('This stream is not available.');
        }

        return $this->json([
            'success' => true,
            'data' => $this->serializeStream($stream, true),
        ]);
    }

    #[Route('', name: 'api_live_streams_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_SELLER');
        
        $user = $this->security->getUser();
        $data = json_decode($request->getContent(), true);
        
        $stream = new LiveStream();
        $stream->setUser($user);
        $stream->setTitle($data['title'] ?? 'Nouveau live');
        $stream->setDescription($data['description'] ?? '');
        $stream->setCategory($data['category'] ?? 'general');
        $stream->setIsPublished($data['is_published'] ?? false);
        $stream->setIsLive(false);
        $stream->setCreatedAt(new \DateTimeImmutable());
        
        if (isset($data['scheduled_start'])) {
            $stream->setScheduledStart(new \DateTimeImmutable($data['scheduled_start']));
        }
        
        if (isset($data['thumbnail_url'])) {
            $stream->setThumbnailUrl($data['thumbnail_url']);
        }
        
        $errors = $this->validator->validate($stream);
        if (count($errors) > 0) {
            return $this->json([
                'success' => false,
                'errors' => $this->formatValidationErrors($errors),
            ], 400);
        }
        
        $this->entityManager->persist($stream);
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'data' => $this->serializeStream($stream, true),
        ], 201);
    }

    #[Route('/{id}', name: 'api_live_streams_update', methods: ['PUT'])]
    public function update(LiveStream $stream, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('EDIT', $stream);
        
        $data = json_decode($request->getContent(), true);
        
        if (isset($data['title'])) {
            $stream->setTitle($data['title']);
        }
        
        if (isset($data['description'])) {
            $stream->setDescription($data['description']);
        }
        
        if (isset($data['category'])) {
            $stream->setCategory($data['category']);
        }
        
        if (isset($data['is_published'])) {
            $stream->setIsPublished((bool) $data['is_published']);
        }
        
        if (isset($data['scheduled_start'])) {
            $stream->setScheduledStart(new \DateTimeImmutable($data['scheduled_start']));
        }
        
        if (isset($data['thumbnail_url'])) {
            $stream->setThumbnailUrl($data['thumbnail_url']);
        }
        
        $stream->setUpdatedAt(new \DateTimeImmutable());
        
        $errors = $this->validator->validate($stream);
        if (count($errors) > 0) {
            return $this->json([
                'success' => false,
                'errors' => $this->formatValidationErrors($errors),
            ], 400);
        }
        
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'data' => $this->serializeStream($stream, true),
        ]);
    }

    #[Route('/{id}/start', name: 'api_live_streams_start', methods: ['POST'])]
    public function startStream(LiveStream $stream): JsonResponse
    {
        $this->denyAccessUnlessGranted('EDIT', $stream);
        
        if ($stream->getIsLive()) {
            return $this->json([
                'success' => false,
                'message' => 'Stream is already live',
            ], 400);
        }
        
        $stream->setIsLive(true);
        $stream->setStartedAt(new \DateTimeImmutable());
        $stream->setStreamKey($this->generateStreamKey());
        $stream->setUpdatedAt(new \DateTimeImmutable());
        
        $this->entityManager->flush();
        
        // Notifier les abonnés
        $this->notifyStreamStart($stream);
        
        return $this->json([
            'success' => true,
            'data' => $this->serializeStream($stream, true),
            'stream_key' => $stream->getStreamKey(),
        ]);
    }

    #[Route('/{id}/end', name: 'api_live_streams_end', methods: ['POST'])]
    public function endStream(LiveStream $stream): JsonResponse
    {
        $this->denyAccessUnlessGranted('EDIT', $stream);
        
        if (!$stream->getIsLive()) {
            return $this->json([
                'success' => false,
                'message' => 'Stream is not live',
            ], 400);
        }
        
        $stream->setIsLive(false);
        $stream->setEndedAt(new \DateTimeImmutable());
        $stream->setUpdatedAt(new \DateTimeImmutable());
        
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'data' => $this->serializeStream($stream, true),
        ]);
    }

    #[Route('/{id}/join', name: 'api_live_streams_join', methods: ['POST'])]
    public function joinStream(LiveStream $stream): JsonResponse
    {
        $user = $this->security->getUser();
        
        if (!$stream->getIsLive() || $stream->getEndedAt()) {
            return $this->json([
                'success' => false,
                'message' => 'This stream is not live',
            ], 400);
        }
        
        // Vérifier si l'utilisateur est déjà dans la liste des viewers
        $viewer = $this->entityManager->getRepository(LiveStreamViewer::class)
            ->findOneBy([
                'stream' => $stream,
                'user' => $user,
            ]);
        
        if (!$viewer) {
            $viewer = new LiveStreamViewer();
            $viewer->setStream($stream);
            $viewer->setUser($user);
            $viewer->setJoinedAt(new \DateTimeImmutable());
            
            $this->entityManager->persist($viewer);
            
            // Incrémenter le compteur de vues
            $stream->incrementViewCount();
            
            $this->entityManager->flush();
        }
        
        return $this->json([
            'success' => true,
            'data' => [
                'stream' => $this->serializeStream($stream, true),
                'viewer_id' => $viewer->getId(),
                'watch_token' => $this->generateWatchToken($stream, $user),
            ],
        ]);
    }

    #[Route('/{id}/leave', name: 'api_live_streams_leave', methods: ['POST'])]
    public function leaveStream(LiveStream $stream, Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        $viewerId = $request->request->get('viewer_id');
        
        $viewer = $this->entityManager->getRepository(LiveStreamViewer::class)
            ->findOneBy([
                'id' => $viewerId,
                'stream' => $stream,
                'user' => $user,
            ]);
        
        if ($viewer) {
            $viewer->setLeftAt(new \DateTimeImmutable());
            $this->entityManager->flush();
        }
        
        return $this->json([
            'success' => true,
            'message' => 'Left the stream',
        ]);
    }

    #[Route('/{id}/messages', name: 'api_live_streams_messages_list', methods: ['GET'])]
    public function getMessages(LiveStream $stream, Request $request): JsonResponse
    {
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 50);
        
        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->select('m')
            ->from(LiveStreamMessage::class, 'm')
            ->where('m.stream = :stream')
            ->setParameter('stream', $stream)
            ->orderBy('m.createdAt', 'DESC');
        
        $total = (clone $queryBuilder)->select('COUNT(m.id)')->getQuery()->getSingleScalarResult();
        
        $messages = $queryBuilder->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
        
        return $this->json([
            'success' => true,
            'data' => array_map([$this, 'serializeMessage'], $messages),
            'meta' => [
                'total' => (int) $total,
                'page' => $page,
                'limit' => $limit,
                'pages' => ceil($total / $limit),
            ],
        ]);
    }

    #[Route('/{id}/messages', name: 'api_live_streams_send_message', methods: ['POST'])]
    public function sendMessage(LiveStream $stream, Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        $data = json_decode($request->getContent(), true);
        $content = $data['content'] ?? '';
        
        if (empty($content)) {
            return $this->json([
                'success' => false,
                'message' => 'Message cannot be empty',
            ], 400);
        }
        
        $message = new LiveStreamMessage();
        $message->setStream($stream);
        $message->setUser($user);
        $message->setContent($content);
        $message->setCreatedAt(new \DateTimeImmutable());
        
        $this->entityManager->persist($message);
        $this->entityManager->flush();
        
        // Ici, vous pourriez diffuser le message via WebSocket
        // $this->messageBus->dispatch(new NewLiveStreamMessage($message->getId()));
        
        return $this->json([
            'success' => true,
            'data' => $this->serializeMessage($message),
        ], 201);
    }

    #[Route('/{id}/products', name: 'api_live_streams_products', methods: ['GET'])]
    public function getStreamProducts(LiveStream $stream): JsonResponse
    {
        $products = $stream->getProducts();
        
        return $this->json([
            'success' => true,
            'data' => array_map(function($product) {
                return [
                    'id' => $product->getId(),
                    'name' => $product->getName(),
                    'price' => $product->getPrice(),
                    'sale_price' => $product->getSalePrice(),
                    'image' => $product->getMainImage(),
                    'url' => '/products/' . $product->getSlug(),
                ];
            }, $products->toArray()),
        ]);
    }

    #[Route('/{id}/products', name: 'api_live_streams_add_product', methods: ['POST'])]
    public function addProduct(LiveStream $stream, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('EDIT', $stream);
        
        $data = json_decode($request->getContent(), true);
        $productId = $data['product_id'] ?? null;
        
        if (!$productId) {
            return $this->json([
                'success' => false,
                'message' => 'Product ID is required',
            ], 400);
        }
        
        $product = $this->entityManager->getRepository(Product::class)->find($productId);
        if (!$product) {
            return $this->json([
                'success' => false,
                'message' => 'Product not found',
            ], 404);
        }
        
        // Vérifier si le produit n'est pas déjà dans le stream
        if ($stream->getProducts()->contains($product)) {
            return $this->json([
                'success' => false,
                'message' => 'Product already added to this stream',
            ], 400);
        }
        
        $stream->addProduct($product);
        $this->entityManager->flush();
        
        // Ici, vous pourriez diffuser une notification aux viewers
        // $this->messageBus->dispatch(new StreamProductAdded($stream->getId(), $product->getId()));
        
        return $this->json([
            'success' => true,
            'message' => 'Product added to stream',
        ]);
    }

    #[Route('/{streamId}/products/{productId}', name: 'api_live_streams_remove_product', methods: ['DELETE'])]
    public function removeProduct(LiveStream $stream, Product $product): JsonResponse
    {
        $this->denyAccessUnlessGranted('EDIT', $stream);
        
        if (!$stream->getProducts()->contains($product)) {
            return $this->json([
                'success' => false,
                'message' => 'Product not found in this stream',
            ], 404);
        }
        
        $stream->removeProduct($product);
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'message' => 'Product removed from stream',
        ]);
    }

    private function isStreamOwner(LiveStream $stream): bool
    {
        $user = $this->security->getUser();
        return $user && $stream->getUser() === $user;
    }

    private function generateStreamKey(): string
    {
        return bin2hex(random_bytes(16));
    }

    private function generateWatchToken(LiveStream $stream, User $user): string
    {
        $payload = [
            'stream_id' => $stream->getId(),
            'user_id' => $user->getId(),
            'exp' => (new \DateTimeImmutable('+4 hours'))->getTimestamp(),
        ];
        
        // Dans une application réelle, utilisez JWT ou une autre méthode sécurisée
        return base64_encode(json_encode($payload));
    }

    private function notifyStreamStart(LiveStream $stream): void
    {
        // Ici, vous pourriez implémenter la logique pour notifier les abonnés
        // via email, notifications push, etc.
        
        // Exemple d'envoi d'email aux abonnés
        $followers = $stream->getUser()->getFollowers();
        
        foreach ($followers as $follower) {
            if ($follower->isEmailNotificationsEnabled()) {
                $email = (new Email())
                    ->to($follower->getEmail())
                    ->subject($stream->getUser()->getUsername() . ' a commencé un live !')
                    ->html($this->renderView('emails/live_stream_started.html.twig', [
                        'stream' => $stream,
                        'user' => $follower,
                    ]));
                
                $this->mailer->send($email);
            }
        }
    }

    private function serializeStream(LiveStream $stream, bool $detailed = false): array
    {
        $data = [
            'id' => $stream->getId(),
            'title' => $stream->getTitle(),
            'description' => $stream->getDescription(),
            'category' => $stream->getCategory(),
            'thumbnail_url' => $stream->getThumbnailUrl(),
            'stream_url' => $stream->getStreamUrl(),
            'is_live' => $stream->getIsLive(),
            'is_published' => $stream->getIsPublished(),
            'viewer_count' => $stream->getViewerCount(),
            'scheduled_start' => $stream->getScheduledStart() ? $stream->getScheduledStart()->format('c') : null,
            'started_at' => $stream->getStartedAt() ? $stream->getStartedAt()->format('c') : null,
            'ended_at' => $stream->getEndedAt() ? $stream->getEndedAt()->format('c') : null,
            'created_at' => $stream->getCreatedAt() ? $stream->getCreatedAt()->format('c') : null,
            'updated_at' => $stream->getUpdatedAt() ? $stream->getUpdatedAt()->format('c') : null,
            'user' => [
                'id' => $stream->getUser()->getId(),
                'username' => $stream->getUser()->getUsername(),
                'avatar' => $stream->getUser()->getAvatarUrl(),
            ],
        ];
        
        if ($detailed) {
            $data['products'] = array_map(function($product) {
                return [
                    'id' => $product->getId(),
                    'name' => $product->getName(),
                    'price' => $product->getPrice(),
                    'sale_price' => $product->getSalePrice(),
                    'image' => $product->getMainImage(),
                    'url' => '/products/' . $product->getSlug(),
                ];
            }, $stream->getProducts()->toArray());
            
            if ($this->isStreamOwner($stream)) {
                $data['stream_key'] = $stream->getStreamKey();
                $data['ingest_server'] = 'rtmp://live.example.com/live';
            }
        }
        
        return $data;
    }
    
    private function serializeMessage(LiveStreamMessage $message): array
    {
        return [
            'id' => $message->getId(),
            'content' => $message->getContent(),
            'created_at' => $message->getCreatedAt() ? $message->getCreatedAt()->format('c') : null,
            'user' => [
                'id' => $message->getUser()->getId(),
                'username' => $message->getUser()->getUsername(),
                'avatar' => $message->getUser()->getAvatarUrl(),
                'is_streamer' => $message->getUser() === $message->getStream()->getUser(),
            ],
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
