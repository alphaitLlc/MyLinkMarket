<?php

namespace App\Controller\Api;

use ApiPlatform\Symfony\Bundle\ApiPlatformBundle; // Updated import for API Platform 3.x
use App\Entity\Analytics;
use App\Entity\Order;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\SecurityBundle\Security;

#[Route('/api/analytics')]
class AnalyticsController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private Security $security;

    public function __construct(
        EntityManagerInterface $entityManager,
        Security $security
    ) {
        $this->entityManager = $entityManager;
        $this->security = $security;
    }

    #[Route('/dashboard', name: 'api_analytics_dashboard', methods: ['GET'])]
    public function dashboard(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $period = $request->query->get('period', 'month');
        $startDate = $this->getStartDate($period);
        
        return $this->json([
            'success' => true,
            'data' => [
                'sales' => $this->getSalesData($startDate),
                'revenue' => $this->getRevenueData($startDate),
                'products' => $this->getTopProducts($startDate),
                'customers' => $this->getCustomerStats($startDate),
                'traffic' => $this->getTrafficData($startDate),
            ]
        ]);
    }

    private function getStartDate(string $period): \DateTimeImmutable
    {
        $now = new \DateTimeImmutable();
        
        return match ($period) {
            'day' => $now->modify('-1 day'),
            'week' => $now->modify('-1 week'),
            'month' => $now->modify('-1 month'),
            'year' => $now->modify('-1 year'),
            default => $now->modify('-30 days'),
        };
    }

    private function getSalesData(\DateTimeImmutable $startDate): array
    {
        $query = $this->entityManager->createQueryBuilder()
            ->select([
                'COUNT(o.id) as count',
                'SUM(o.total) as total',
                'AVG(o.total) as average',
                'DATE(o.createdAt) as date'
            ])
            ->from(Order::class, 'o')
            ->where('o.createdAt >= :startDate')
            ->andWhere('o.status NOT IN (:excludedStatuses)')
            ->setParameter('startDate', $startDate)
            ->setParameter('excludedStatuses', ['cart', 'cancelled'])
            ->groupBy('date')
            ->orderBy('date', 'ASC')
            ->getQuery();

        return $query->getResult();
    }

    private function getRevenueData(\DateTimeImmutable $startDate): array
    {
        $result = $this->entityManager->createQueryBuilder()
            ->select([
                'SUM(o.total) as total',
                'SUM(o.shippingCost) as shipping',
                'SUM(o.tax) as tax',
                'SUM(o.discount) as discount',
                'DATE(o.createdAt) as date'
            ])
            ->from(Order::class, 'o')
            ->where('o.createdAt >= :startDate')
            ->andWhere('o.status = :status')
            ->setParameter('startDate', $startDate)
            ->setParameter('status', 'completed')
            ->groupBy('date')
            ->orderBy('date', 'ASC')
            ->getQuery()
            ->getResult();

        return $result;
    }

    private function getTopProducts(\DateTimeImmutable $startDate, int $limit = 5): array
    {
        return $this->entityManager->createQueryBuilder()
            ->select([
                'p.id',
                'p.name',
                'p.sku',
                'SUM(oi.quantity) as quantity_sold',
                'SUM(oi.total) as revenue',
                'p.price',
                'p.salePrice',
                'p.image'
            ])
            ->from(OrderItem::class, 'oi')
            ->join('oi.product', 'p')
            ->join('oi.order', 'o')
            ->where('o.createdAt >= :startDate')
            ->andWhere('o.status = :status')
            ->setParameter('startDate', $startDate)
            ->setParameter('status', 'completed')
            ->groupBy('p.id')
            ->orderBy('quantity_sold', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    private function getCustomerStats(\DateTimeImmutable $startDate): array
    {
        $newCustomers = $this->entityManager->createQueryBuilder()
            ->select('COUNT(u.id) as count')
            ->from(User::class, 'u')
            ->where('u.createdAt >= :startDate')
            ->andWhere('u.roles LIKE :role')
            ->setParameter('startDate', $startDate)
            ->setParameter('role', '%ROLE_CUSTOMER%')
            ->getQuery()
            ->getSingleScalarResult();

        $returningCustomers = $this->entityManager->createQueryBuilder()
            ->select('COUNT(DISTINCT o.customer) as count')
            ->from(Order::class, 'o')
            ->where('o.createdAt >= :startDate')
            ->andWhere('o.customer IS NOT NULL')
            ->groupBy('o.customer')
            ->having('COUNT(o.id) > 1')
            ->setParameter('startDate', $startDate)
            ->getQuery()
            ->getSingleScalarResult();

        $avgOrderValue = $this->entityManager->createQueryBuilder()
            ->select('AVG(o.total) as avg')
            ->from(Order::class, 'o')
            ->where('o.createdAt >= :startDate')
            ->andWhere('o.status = :status')
            ->setParameter('startDate', $startDate)
            ->setParameter('status', 'completed')
            ->getQuery()
            ->getSingleScalarResult();

        return [
            'new_customers' => (int) $newCustomers,
            'returning_customers' => (int) $returningCustomers,
            'avg_order_value' => (float) $avgOrderValue,
        ];
    }

    private function getTrafficData(\DateTimeImmutable $startDate): array
    {
        // Cette méthode nécessiterait une intégration avec un service d'analyse comme Google Analytics
        // Voici une implémentation de base qui pourrait être étendue
        
        $query = $this->entityManager->createQueryBuilder()
            ->select([
                'a.visitors',
                'a.pageViews',
                'a.sessions',
                'a.bounceRate',
                'a.avgSessionDuration',
                'a.date'
            ])
            ->from(Analytics::class, 'a')
            ->where('a.date >= :startDate')
            ->setParameter('startDate', $startDate)
            ->orderBy('a.date', 'ASC')
            ->getQuery();

        return $query->getResult();
    }

    #[Route('/products', name: 'api_analytics_products', methods: ['GET'])]
    public function productAnalytics(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $period = $request->query->get('period', 'month');
        $startDate = $this->getStartDate($period);
        $limit = $request->query->getInt('limit', 10);
        $sortBy = $request->query->get('sort_by', 'revenue');
        
        $orderBy = match ($sortBy) {
            'quantity' => 'quantity_sold',
            'views' => 'views',
            'conversion' => 'conversion_rate',
            default => 'revenue',
        };

        $products = $this->entityManager->createQueryBuilder()
            ->select([
                'p.id',
                'p.name',
                'p.sku',
                'p.price',
                'p.salePrice',
                'p.views',
                'COUNT(DISTINCT oi.id) as orders',
                'SUM(oi.quantity) as quantity_sold',
                'SUM(oi.total) as revenue',
                '(COUNT(DISTINCT oi.id) / NULLIF(p.views, 0)) * 100 as conversion_rate'
            ])
            ->from(Product::class, 'p')
            ->leftJoin('p.orderItems', 'oi')
            ->leftJoin('oi.order', 'o')
            ->where('p.createdAt >= :startDate')
            ->andWhere('o.status = :status OR o.status IS NULL')
            ->setParameter('startDate', $startDate)
            ->setParameter('status', 'completed')
            ->groupBy('p.id')
            ->orderBy($orderBy, 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return $this->json([
            'success' => true,
            'data' => $products,
            'meta' => [
                'period' => $period,
                'start_date' => $startDate->format('Y-m-d'),
                'sort_by' => $sortBy,
            ]
        ]);
    }

    #[Route('/customers', name: 'api_analytics_customers', methods: ['GET'])]
    public function customerAnalytics(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $period = $request->query->get('period', 'month');
        $startDate = $this->getStartDate($period);
        $limit = $request->query->getInt('limit', 10);
        
        $customers = $this->entityManager->createQueryBuilder()
            ->select([
                'u.id',
                'u.email',
                'u.firstName',
                'u.lastName',
                'COUNT(DISTINCT o.id) as order_count',
                'SUM(o.total) as total_spent',
                'MAX(o.createdAt) as last_order_date',
                'AVG(o.total) as avg_order_value'
            ])
            ->from(User::class, 'u')
            ->leftJoin('u.orders', 'o')
            ->where('u.createdAt >= :startDate')
            ->andWhere('u.roles LIKE :role')
            ->andWhere('o.status = :status OR o.status IS NULL')
            ->setParameter('startDate', $startDate)
            ->setParameter('role', '%ROLE_CUSTOMER%')
            ->setParameter('status', 'completed')
            ->groupBy('u.id')
            ->orderBy('total_spent', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return $this->json([
            'success' => true,
            'data' => $customers,
            'meta' => [
                'period' => $period,
                'start_date' => $startDate->format('Y-m-d'),
            ]
        ]);
    }

    #[Route('/revenue', name: 'api_analytics_revenue', methods: ['GET'])]
    public function revenueAnalytics(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $period = $request->query->get('period', 'month');
        $startDate = $this->getStartDate($period);
        $groupBy = $request->query->get('group_by', 'day');
        
        $dateFormat = match ($groupBy) {
            'month' => 'DATE_FORMAT(o.createdAt, \'%Y-%m\')',
            'year' => 'DATE_FORMAT(o.createdAt, \'%Y\')',
            default => 'DATE(o.createdAt)',
        };
        
        $revenueData = $this->entityManager->createQueryBuilder()
            ->select([
                "{$dateFormat} as date_group",
                'SUM(o.total) as total_revenue',
                'SUM(o.subtotal) as subtotal',
                'SUM(o.tax) as tax',
                'SUM(o.shippingCost) as shipping',
                'SUM(o.discount) as discount',
                'COUNT(DISTINCT o.id) as order_count',
                'COUNT(DISTINCT o.customer) as customer_count',
            ])
            ->from(Order::class, 'o')
            ->where('o.createdAt >= :startDate')
            ->andWhere('o.status = :status')
            ->setParameter('startDate', $startDate)
            ->setParameter('status', 'completed')
            ->groupBy('date_group')
            ->orderBy('date_group', 'ASC')
            ->getQuery()
            ->getResult();

        return $this->json([
            'success' => true,
            'data' => $revenueData,
            'meta' => [
                'period' => $period,
                'group_by' => $groupBy,
                'start_date' => $startDate->format('Y-m-d'),
            ]
        ]);
    }

    #[Route('/traffic', name: 'api_analytics_traffic', methods: ['GET'])]
    public function trafficAnalytics(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $period = $request->query->get('period', 'month');
        $startDate = $this->getStartDate($period);
        
        // Cette méthode nécessiterait une intégration avec un service d'analyse
        // Voici un exemple de structure de réponse
        
        $trafficData = [
            'total_visitors' => 0,
            'total_pageviews' => 0,
            'total_sessions' => 0,
            'bounce_rate' => 0,
            'avg_session_duration' => 0,
            'by_source' => [],
            'by_device' => [],
            'by_location' => [],
            'by_page' => [],
        ];

        return $this->json([
            'success' => true,
            'data' => $trafficData,
            'meta' => [
                'period' => $period,
                'start_date' => $startDate->format('Y-m-d'),
            ]
        ]);
    }
}
