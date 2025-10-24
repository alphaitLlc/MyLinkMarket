/**
 * Types de base pour l'application
 */

/**
 * Représente un coupon de réduction
 */
export interface Coupon {
  id: string;
  code: string;
  discount: number;
  type: 'percentage' | 'fixed';
  validUntil: string;
  minPurchase?: number;
  maxUses?: number;
  usedCount: number;
}

/**
 * Représente une variante de produit
 */
export interface ProductVariant {
  id: string;
  name: string;
  price: number;
  originalPrice?: number;
  sku: string;
  stock: number;
  attributes: Record<string, string>;
  barcode?: string;
  isActive: boolean;
  createdAt: string;
  updatedAt: string;
}

/**
 * Représente un produit dans le catalogue
 */
export interface Product {
  id: string;
  name: string;
  description: string;
  price: number;
  originalPrice?: number;
  discount?: number;
  images: string[];
  rating: number;
  reviews: Review[];
  minOrderQuantity: number;
  category: string;
  stock: number;
  sku: string;
  specifications: {
    [key: string]: string;
  };
  isNew: boolean;
  isFeatured: boolean;
  isBestSeller: boolean;
  variants?: ProductVariant[];
  relatedProducts?: Product[];
  createdAt: string;
  updatedAt: string;
}

/**
 * Représente un utilisateur de la plateforme
 */
export interface User {
  id: string;
  name: string;
  email: string;
  role: 'admin' | 'seller' | 'supplier' | 'customer';
  avatar?: string;
  companyName?: string;
  address?: Address;
  phone?: string;
  isVerified: boolean;
  createdAt: string;
  updatedAt: string;
}

/**
 * Représente une adresse postale
 */
export interface Address {
  id: string;
  fullName: string;
  street: string;
  city: string;
  postalCode: string;
  country: string;
  phone: string;
  isDefault: boolean;
}

/**
 * Représente un article dans une commande
 */
export interface OrderItem {
  id: string;
  product: Product;
  quantity: number;
  price: number;
  total: number;
  variant?: ProductVariant;
}

/**
 * Représente une commande
 */
export interface Order {
  id: string;
  orderNumber: string;
  customer: User;
  items: OrderItem[];
  subtotal: number;
  shipping: number;
  tax: number;
  total: number;
  status: 'pending' | 'processing' | 'shipped' | 'delivered' | 'cancelled';
  paymentStatus: 'pending' | 'paid' | 'refunded' | 'failed';
  shippingAddress: Address;
  billingAddress?: Address;
  trackingNumber?: string;
  estimatedDelivery?: string;
  createdAt: string;
  updatedAt: string;
}

/**
 * Représente un article dans le panier
 */
export interface CartItem {
  id: string;
  product: Product;
  quantity: number;
  variant?: ProductVariant;
}

/**
 * Représente un panier d'achat
 */
export interface Cart {
  id: string;
  items: CartItem[];
  subtotal: number;
  shipping: number;
  tax: number;
  total: number;
  coupon?: Coupon;
  updatedAt: string;
}

/**
 * Représente un entonnoir de vente
 */
export interface Funnel {
  id: string;
  name: string;
  slug: string;
  status: 'active' | 'draft' | 'paused';
  isPublic: boolean;
  pages: FunnelPage[];
  createdAt: string;
  updatedAt: string;
  stats: {
    views: number;
    conversions: number;
    conversionRate: number;
    revenue: number;
  };
}

/**
 * Représente une page d'entonnoir de vente
 */
export interface FunnelPage {
  id: string;
  title: string;
  slug: string;
  content: any; // Contenu riche (HTML/JSON)
  seo: {
    title: string;
    description: string;
    image: string;
  };
  order: number;
  isActive: boolean;
}

/**
 * Représente un avis sur un produit
 */
export interface Review {
  id: string;
  user: User;
  product: Product;
  rating: number;
  comment: string;
  images?: string[];
  likes: number;
  dislikes: number;
  isVerifiedPurchase: boolean;
  isApproved: boolean;
  createdAt: string;
  updatedAt: string;
}

/**
 * Représente un fournisseur
 */
export interface Supplier {
  id: string;
  name: string;
  description: string;
  logo: string;
  rating: number;
  products: number;
  location: string;
  category: string;
  isVerified: boolean;
  contact: {
    email: string;
    phone: string;
    website?: string;
  };
  shipping: {
    countries: string[];
    methods: ShippingMethod[];
  };
}

/**
 * Représente un mode de livraison
 */
export interface ShippingMethod {
  id: string;
  name: string;
  description: string;
  price: number;
  estimatedDelivery: string;
  countries: string[];
}

/**
 * Représente un paiement
 */
export interface Payment {
  id: string;
  order: Order;
  amount: number;
  method: 'credit_card' | 'paypal' | 'bank_transfer' | 'stripe' | 'other';
  status: 'pending' | 'completed' | 'failed' | 'refunded';
  transactionId?: string;
  paidAt?: string;
  createdAt: string;
  updatedAt: string;
}

/**
 * Représente une promotion
 */
export interface Promotion {
  id: string;
  code: string;
  type: 'percentage' | 'fixed' | 'free_shipping';
  value: number;
  minPurchase?: number;
  maxUses?: number;
  usedCount: number;
  startDate: string;
  endDate: string;
  isActive: boolean;
  products?: Product[];
  categories?: string[];
  createdAt: string;
  updatedAt: string;
}

/**
 * Représente un message entre utilisateurs
 */
export interface Message {
  id: string;
  sender: User;
  recipient: User;
  content: string;
  isRead: boolean;
  createdAt: string;
  updatedAt: string;
}

/**
 * Représente un abonnement utilisateur
 */
export interface Subscription {
  id: string;
  user: User;
  plan: 'basic' | 'premium' | 'enterprise' | 'free';
  status: 'active' | 'cancelled' | 'expired' | 'pending';
  startDate: string;
  endDate: string;
  autoRenew: boolean;
  paymentMethod: string;
  createdAt: string;
  updatedAt: string;
}

/**
 * Représente une notification utilisateur
 */
export interface Notification {
  id: string;
  user: User;
  title: string;
  message: string;
  type: 'info' | 'success' | 'warning' | 'error';
  isRead: boolean;
  action?: {
    url: string;
    label: string;
  };
  createdAt: string;
  readAt?: string;
}

/**
 * Représente un inventaire de produit
 */
export interface Inventory {
  id: string;
  product: Product;
  variant?: ProductVariant;
  quantity: number;
  location: string;
  lastUpdated: string;
  lowStockThreshold: number;
}

/**
 * Représente une catégorie de produits
 */
export interface Category {
  id: string;
  name: string;
  slug: string;
  description?: string;
  image?: string;
  parent?: Category;
  children?: Category[];
  products: Product[];
  isActive: boolean;
  createdAt: string;
  updatedAt: string;
  order?: number;
  metaTitle?: string;
  metaDescription?: string;
}

/**
 * Représente une liste de souhaits
 */
export interface Wishlist {
  id: string;
  user: User;
  name: string;
  items: WishlistItem[];
  isDefault: boolean;
  isPrivate: boolean;
  createdAt: string;
  updatedAt: string;
}

/**
 * Représente un article dans une liste de souhaits
 */
export interface WishlistItem {
  id: string;
  product: Product;
  variant?: ProductVariant;
  addedAt: string;
  note?: string;
}

/**
 * Représente les paramètres utilisateur
 */
export interface UserSettings {
  id: string;
  user: User;
  notifications: {
    email: boolean;
    sms: boolean;
    push: boolean;
    orderUpdates: boolean;
    promotions: boolean;
    newProducts: boolean;
  };
  privacy: {
    showEmail: boolean;
    showPhone: boolean;
    showAddress: boolean;
  };
  language: string;
  currency: string;
  theme: 'light' | 'dark' | 'system';
  updatedAt: string;
}

/**
 * Représente un paiement récurrent
 */
export interface RecurringPayment {
  id: string;
  user: User;
  subscription: Subscription;
  amount: number;
  interval: 'daily' | 'weekly' | 'monthly' | 'yearly';
  nextPaymentDate: string;
  paymentMethod: string;
  status: 'active' | 'cancelled' | 'failed';
  createdAt: string;
  updatedAt: string;
}

/**
 * Représente un ticket de support
 */
export interface SupportTicket {
  id: string;
  user: User;
  subject: string;
  description: string;
  status: 'open' | 'in_progress' | 'resolved' | 'closed';
  priority: 'low' | 'medium' | 'high' | 'urgent';
  category: string;
  messages: SupportMessage[];
  assignedTo?: User;
  createdAt: string;
  updatedAt: string;
  closedAt?: string;
  closedBy?: User;
}

/**
 * Représente un message de support
 */
export interface SupportMessage {
  id: string;
  ticket: SupportTicket;
  sender: User;
  message: string;
  attachments: string[];
  isRead: boolean;
  isInternalNote: boolean;
  createdAt: string;
  updatedAt: string;
}

/**
 * Représente un fichier téléchargé
 */
export interface UploadedFile {
  id: string;
  url: string;
  name: string;
  size: number;
  type: string;
  uploadedBy: User;
  uploadedAt: string;
  isPublic: boolean;
  metadata?: Record<string, any>;
}

/**
 * Représente une transaction financière
 */
export interface Transaction {
  id: string;
  user: User;
  amount: number;
  currency: string;
  type: 'sale' | 'refund' | 'withdrawal' | 'deposit' | 'fee' | 'payout';
  status: 'pending' | 'completed' | 'failed' | 'cancelled';
  referenceId?: string;
  description?: string;
  metadata?: Record<string, any>;
  processedAt?: string;
  createdAt: string;
  updatedAt: string;
}

/**
 * Représente une adresse IPN (Instant Payment Notification)
 */
export interface IPN {
  id: string;
  provider: 'paypal' | 'stripe' | 'other';
  rawData: Record<string, any>;
  status: 'received' | 'processed' | 'failed';
  processedAt?: string;
  error?: string;
  createdAt: string;
}
