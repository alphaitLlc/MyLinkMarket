<?php

namespace App\Controller\Admin;

use App\Controller\Admin\ProductCrudController;
use App\Entity\Product;
use App\Entity\Category;
use App\Entity\User;
use App\Entity\Order;
use App\Entity\Message;
use App\Entity\Address;
use App\Entity\Analytics;
use App\Entity\UserSettings;
use App\Entity\KYCDocument;
use App\Entity\Notification;
use App\Entity\Funnel;
use App\Entity\FunnelPage;
use App\Entity\Cart;
use App\Entity\CartItem;
use App\Entity\Coupon;
use App\Entity\Inventory;
use App\Entity\LiveStream;
use App\Entity\LiveStreamMessage;
use App\Entity\LiveStreamViewer;
use App\Entity\OrderItem;
use App\Entity\Payment;
use App\Entity\ProductVariant;
use App\Entity\Promotion;
use App\Entity\RecurringPayment;
use App\Entity\Review;
use App\Entity\ReviewHelpfulVote;
use App\Entity\ShippingMethod;
use App\Entity\SocialShare;
use App\Entity\Subscription;
use App\Entity\SupportMessage;
use App\Entity\SupportTicket;
use App\Entity\Wishlist;
use App\Entity\WishlistItem;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use EasyCorp\Bundle\EasyAdminBundle\Config\Assets;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class DashboardController extends AbstractDashboardController
{
    private AdminUrlGenerator $adminUrlGenerator;

    public function __construct(AdminUrlGenerator $adminUrlGenerator)
    {
        $this->adminUrlGenerator = $adminUrlGenerator;
    }

    #[Route('/admin', name: 'admin')]
    public function index(): Response
    {
        // Rediriger vers la liste des produits par défaut
        return $this->redirect(
            $this->adminUrlGenerator
                ->setController(ProductCrudController::class)
                ->generateUrl()
        );
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('Admin - LinkMarket')
            ->setFaviconPath('favicon.ico')
            ->setTranslationDomain('admin')
            ->renderContentMaximized()
            ->generateRelativeUrls()
            ->setLocales(['en', 'fr']);
    }

    public function configureMenuItems(): iterable
    {
        // Tableau de bord
        yield MenuItem::linkToDashboard('Tableau de bord', 'fa fa-home');
        
        // Section Catalogue & Produits
        yield MenuItem::section('Catalogue');
        yield MenuItem::linkToCrud('Produits', 'fas fa-box', Product::class);
        yield MenuItem::linkToCrud('Variantes', 'fas fa-boxes-stacked', ProductVariant::class)
            ->setController(ProductVariantCrudController::class);
        yield MenuItem::linkToCrud('Catégories', 'fas fa-tags', Category::class);
        yield MenuItem::linkToCrud('Inventaire', 'fas fa-warehouse', Inventory::class);
        yield MenuItem::linkToCrud('Coupons', 'fas fa-ticket-alt', Coupon::class);
        yield MenuItem::linkToCrud('Promotions', 'fas fa-percent', Promotion::class);
        
        // Section Utilisateurs
        yield MenuItem::section('Gestion des utilisateurs');
        yield MenuItem::linkToCrud('Utilisateurs', 'fas fa-users', User::class)
            ->setPermission('ROLE_ADMIN');
        yield MenuItem::linkToCrud('Adresses', 'fas fa-address-book', Address::class);
        
        // Section Commandes & Paiements
        yield MenuItem::section('Commandes & Paiements');
        yield MenuItem::linkToCrud('Commandes', 'fas fa-shopping-cart', Order::class);
        yield MenuItem::linkToCrud('Articles de commande', 'fas fa-list-ul', OrderItem::class);
        yield MenuItem::linkToCrud('Paiements', 'fas fa-credit-card', Payment::class);
        yield MenuItem::linkToCrud('Récurrences', 'fas fa-rotate', RecurringPayment::class);
        yield MenuItem::linkToCrud('Méthodes de livraison', 'fas fa-truck', ShippingMethod::class);
        
        // Section Communication & Support
        yield MenuItem::section('Communication & Support');
        yield MenuItem::linkToCrud('Messages', 'fas fa-envelope', Message::class);
        yield MenuItem::linkToCrud('Tickets', 'fas fa-life-ring', SupportTicket::class);
        yield MenuItem::linkToCrud('Messages Support', 'fas fa-comments', SupportMessage::class);
        
        // Section Analytics & Réseaux sociaux
        yield MenuItem::section('Analytique & Social');
        yield MenuItem::linkToCrud('Analytique', 'fas fa-chart-bar', Analytics::class);
        yield MenuItem::linkToCrud('Partages sociaux', 'fas fa-share-alt', SocialShare::class);
        
        // Section Funnels & Live
        yield MenuItem::section('Funnels & Live');
        yield MenuItem::linkToCrud('Funnels', 'fas fa-project-diagram', Funnel::class);
        yield MenuItem::linkToCrud('Pages de funnel', 'fas fa-file-alt', FunnelPage::class);
        yield MenuItem::linkToCrud('Lives', 'fas fa-broadcast-tower', LiveStream::class);
        yield MenuItem::linkToCrud('Messages Live', 'fas fa-comment-dots', LiveStreamMessage::class);
        yield MenuItem::linkToCrud('Spectateurs Live', 'fas fa-users-viewfinder', LiveStreamViewer::class);

        // Section Engagement
        yield MenuItem::section('Engagement');
        yield MenuItem::linkToCrud('Avis', 'fas fa-star', Review::class);
        yield MenuItem::linkToCrud('Votes utiles', 'fas fa-thumbs-up', ReviewHelpfulVote::class);
        yield MenuItem::linkToCrud('Abonnements', 'fas fa-bell', Subscription::class);

        // Section Panier & Souhaits
        yield MenuItem::section('Panier & Souhaits');
        yield MenuItem::linkToCrud('Paniers', 'fas fa-basket-shopping', Cart::class);
        yield MenuItem::linkToCrud('Articles panier', 'fas fa-list', CartItem::class);
        yield MenuItem::linkToCrud('Listes de souhaits', 'fas fa-heart', Wishlist::class);
        yield MenuItem::linkToCrud('Articles souhaits', 'fas fa-heart-circle-plus', WishlistItem::class);

        // Section Administration (uniquement pour les administrateurs)
        if ($this->isGranted('ROLE_ADMIN')) {
            yield MenuItem::section('Administration');
            yield MenuItem::linkToCrud('Paramètres utilisateur', 'fas fa-cog', UserSettings::class);
            yield MenuItem::linkToCrud('Documents KYC', 'fas fa-id-card', KYCDocument::class);
            yield MenuItem::linkToCrud('Notifications', 'fas fa-bell', Notification::class);
        }
        
        // Lien de déconnexion
        yield MenuItem::section('');
        yield MenuItem::linkToLogout('Déconnexion', 'fas fa-sign-out-alt');
    }
}
