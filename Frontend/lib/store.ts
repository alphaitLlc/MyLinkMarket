import { create } from "zustand"
import { persist } from "zustand/middleware"
import { api } from "./api"

export interface Product {
  id: number
  name: string
  price: number
  originalPrice: number
  image: string
  supplier: string
  rating: number
  reviews: number
  stock: number
  category: string
  location: string
  isNew: boolean
  discount: number
  description?: string
  specifications?: Record<string, string>
  minOrderQuantity?: number // Nouvelle propriété pour la quantité minimale
  supplierType?: "individual" | "business" // Type de fournisseur
}

export interface CartItem extends Product {
  quantity: number
}

export interface User {
  id: number
  name: string
  email: string
  phone: string
  type: "seller" | "supplier"
  company?: string
  avatar?: string
  verified: boolean
}

export interface Message {
  id: number
  senderId: number
  receiverId: number
  content: string
  timestamp: string
  read: boolean
}

export interface Conversation {
  id: number
  participants: User[]
  lastMessage: Message
  unreadCount: number
}

interface AppState {
  // Auth
  user: User | null
  isAuthenticated: boolean
  loading: boolean
  error: string | null
  login: (email: string, password: string) => Promise<boolean>
  logout: () => void
  register: (userData: any) => Promise<boolean>

  // Products
  products: Product[]
  favorites: number[]
  fetchProducts: () => Promise<void>
  addToFavorites: (productId: number) => void
  removeFromFavorites: (productId: number) => void
  searchProducts: (query: string, filters: any) => Promise<Product[]>

  // Cart
  cart: CartItem[]
  addToCart: (product: Product, quantity: number) => void
  removeFromCart: (productId: number) => void
  updateCartQuantity: (productId: number, quantity: number) => void
  clearCart: () => void
  getCartTotal: () => number
  checkMinimumQuantities: () => CartItem[]
  getMissingQuantity: (productId: number) => number

  // Messages
  conversations: Conversation[]
  messages: Record<number, Message[]>
  sendMessage: (conversationId: number, content: string) => void
  markAsRead: (conversationId: number) => void

  // Orders
  orders: any[]
  createOrder: (cartItems: CartItem[]) => void

  // Notifications
  notifications: any[]
  addNotification: (notification: any) => void
  markNotificationAsRead: (id: number) => void

  // Chatbot
  isNewUser: boolean
  markUserAsExperienced: () => void
}

// State pour la gestion des produits
interface ProductState {
  products: Product[]
  loading: boolean
  error: string | null
}

// State initial pour les produits
const initialProductState: ProductState = {
  products: [],
  loading: false,
  error: null
}

// State pour la gestion des utilisateurs
interface UserState {
  users: User[]
  loading: boolean
  error: string | null
}

// State initial pour les utilisateurs
const initialUserState: UserState = {
  users: [],
  loading: false,
  error: null
}

// Interface pour le store complet
interface Store {
  // État
  user: User | null;
  isAuthenticated: boolean;
  loading: boolean;
  error: string | null;
  products: Product[];
  favorites: number[];
  cart: CartItem[];
  conversations: Conversation[];
  messages: Record<number, Message[]>;
  orders: any[];
  notifications: any[];
  isNewUser: boolean;
  _hasHydrated?: boolean; // Ajout pour la persistance

  // Actions
  login: (email: string, password: string) => Promise<boolean>;
  logout: () => void;
  register: (userData: any) => Promise<boolean>;
  fetchProducts: () => Promise<void>;
  addToFavorites: (productId: number) => void;
  removeFromFavorites: (productId: number) => void;
  searchProducts: (query: string, filters?: any) => Promise<Product[]>;
  addToCart: (product: Product, quantity: number) => void;
  removeFromCart: (productId: number) => void;
  updateCartQuantity: (productId: number, quantity: number) => void;
  clearCart: () => void;
  getCartTotal: () => number;
  checkMinimumQuantities: () => CartItem[];
  getMissingQuantity: (productId: number) => number;
  sendMessage: (conversationId: number, content: string) => void;
  markAsRead: (conversationId: number) => void;
  createOrder: (cartItems: CartItem[]) => void;
  addNotification: (notification: any) => void;
  markNotificationAsRead: (id: number) => void;
  markUserAsExperienced: () => void;
  setHasHydrated?: (state: boolean) => void; // Ajout pour la persistance
}

// Type pour les états persistants
type PersistedState = {
  user: User | null;
  isAuthenticated: boolean;
  cart: CartItem[];
  favorites: number[];
  products: Product[];
  conversations: Conversation[];
  messages: Record<number, Message[]>;
  orders: any[];
  notifications: any[];
  isNewUser: boolean;
};

// Type pour le store complet avec persistance
type StoreWithPersist = {
  // État persistant
  user: User | null;
  isAuthenticated: boolean;
  cart: CartItem[];
  favorites: number[];
  products: Product[];
  conversations: Conversation[];
  messages: Record<number, Message[]>;
  orders: any[];
  notifications: any[];
  isNewUser: boolean;
  
  // États non persistants
  loading: boolean;
  error: string | null;
  _hasHydrated: boolean;
  
  // Actions
  login: (email: string, password: string) => Promise<boolean>;
  logout: () => void;
  register: (userData: any) => Promise<boolean>;
  fetchProducts: () => Promise<void>;
  addToFavorites: (productId: number) => void;
  removeFromFavorites: (productId: number) => void;
  searchProducts: (query: string, filters?: any) => Promise<Product[]>;
  addToCart: (product: Product, quantity: number) => void;
  removeFromCart: (productId: number) => void;
  updateCartQuantity: (productId: number, quantity: number) => void;
  clearCart: () => void;
  getCartTotal: () => number;
  checkMinimumQuantities: () => CartItem[];
  getMissingQuantity: (productId: number) => number;
  sendMessage: (conversationId: number, content: string) => void;
  markAsRead: (conversationId: number) => void;
  createOrder: (cartItems: CartItem[]) => void;
  addNotification: (notification: any) => void;
  markNotificationAsRead: (id: number) => void;
  markUserAsExperienced: () => void;
  setHasHydrated: (state: boolean) => void;
};

export const useStore = create<StoreWithPersist>()(
  persist(
    (set, get) => ({
      // États initiaux
      _hasHydrated: false,
      setHasHydrated: (state: boolean) => {
        set({ _hasHydrated: state });
      },
      // Auth state
      user: null,
      isAuthenticated: false,
      loading: false,
      error: null,

      login: async (email: string, password: string) => {
        set({ loading: true, error: null });
        try {
          const response = await api.post('/api/auth/login', {
            email,
            password,
          });

          if (response.data && response.data.user) {
            set({ 
              user: {
                id: response.data.user.id,
                name: response.data.user.name,
                email: response.data.user.email,
                phone: response.data.user.phone,
                type: response.data.user.type,
                company: response.data.user.companyName,
                verified: response.data.user.isVerified || false,
              },
              isAuthenticated: true,
              loading: false
            });
            return true;
          }
          set({ loading: false });
          return false;
        } catch (error) {
          console.error('Login failed:', error);
          set({ 
            error: 'Échec de la connexion. Veuillez vérifier vos identifiants.',
            loading: false 
          });
          return false;
        }
      },

      logout: () => {
        set({ 
          user: null, 
          isAuthenticated: false,
          loading: false,
          error: null
        });
      },

      register: async (userData: any) => {
        try {
          const response = await api.post('/api/auth/register', {
            email: userData.email,
            password: userData.password,
            name: `${userData.firstName} ${userData.lastName}`,
            phone: userData.phone,
            accountType: userData.accountType,
            companyName: userData.companyName,
            address: userData.address,
            city: userData.city,
            country: userData.country,
            description: userData.description,
          });

          if (response.data && response.data.user) {
            set({ 
              user: {
                id: response.data.user.id,
                name: response.data.user.name,
                email: response.data.user.email,
                phone: response.data.user.phone,
                type: response.data.user.type,
                company: response.data.user.companyName,
                verified: response.data.user.isVerified || false,
              },
              isAuthenticated: true 
            });
            return true;
          }
          return false;
        } catch (error) {
          console.error('Registration failed:', error);
          return false;
        }
      },

      // Products state
      products: [],

      // Charger les produits depuis l'API
      fetchProducts: async () => {
        set({ loading: true, error: null });
        try {
          const response = await api.get('/api/products');
          set({ 
            products: response.data.map((product: any) => ({
              id: product.id,
              name: product.name,
              price: product.price,
              originalPrice: product.originalPrice,
              image: product.image || '/placeholder.svg?height=400&width=400',
              supplier: product.supplier?.name || 'Fournisseur inconnu',
              rating: product.rating || 0,
              reviews: product.reviewsCount || 0,
              stock: product.stock || 0,
              category: product.category?.name || 'Non catégorisé',
              location: product.supplier?.location || 'Non spécifié',
              isNew: product.isNew || false,
              discount: product.discount || 0,
              description: product.description,
              specifications: product.specifications || {},
              minOrderQuantity: product.minOrderQuantity || 1,
              supplierType: product.supplier?.type || 'business'
            })),
            loading: false
          });
        } catch (error) {
          console.error('Erreur lors du chargement des produits:', error);
          set({ 
            error: 'Impossible de charger les produits. Veuillez réessayer plus tard.',
            loading: false
          });
        }
      },
      favorites: [],

      addToFavorites: (productId: number) => {
        set((state) => ({
          favorites: [...state.favorites, productId],
        }))
      },

      removeFromFavorites: (productId: number) => {
        set((state) => ({
          favorites: state.favorites.filter((id) => id !== productId),
        }))
      },

      searchProducts: async (query: string, filters: any = {}) => {
        set({ loading: true, error: null });
        try {
          // Construire les paramètres de recherche
          const params: Record<string, any> = {};
          if (query) params.q = query;
          if (filters.category && filters.category !== 'all') params.category = filters.category;
          if (filters.minRating) params.minRating = filters.minRating;
          if (filters.priceRange) {
            if (filters.priceRange[0] > 0) params.minPrice = filters.priceRange[0];
            if (filters.priceRange[1] < 1000) params.maxPrice = filters.priceRange[1];
          }
          if (filters.inStockOnly) params.inStock = true;
          if (filters.suppliers?.length) params.suppliers = filters.suppliers.join(',');

          const response = await api.get('/api/products/search', { params });

          const products = response.data.map((product: any) => ({
            id: product.id,
            name: product.name,
            price: product.price,
            originalPrice: product.originalPrice || product.price,
            image: product.image || '/placeholder.svg?height=400&width=400',
            supplier: product.supplier?.name || 'Fournisseur inconnu',
            rating: product.averageRating || 0,
            reviews: product.reviewCount || 0,
            stock: product.stock || 0,
            category: product.category?.name || 'Non catégorisé',
            location: product.supplier?.location || 'Non spécifié',
            isNew: product.isNew || false,
            discount: product.discount || 0,
            description: product.description,
            specifications: product.specifications || {},
            minOrderQuantity: product.minimumOrderQuantity || 1,
            supplierType: product.supplier?.type || 'business'
          }));

          set({ products, loading: false });
          return products;
        } catch (error) {
          const errorMessage = 'Erreur lors de la recherche de produits';
          console.error(errorMessage, error);
          set({ 
            error: errorMessage,
            loading: false 
          });
          return [];
        }
      },

      // Cart state
      cart: [],

      addToCart: (product: Product, quantity: number) => {
        set((state: AppState) => {
          const existingItem = state.cart.find((item: CartItem) => item.id === product.id);
          const minQty = product.minOrderQuantity || 1;
          const newQuantity = existingItem 
            ? Math.min(existingItem.quantity + quantity, product.stock)
            : Math.max(quantity, minQty);

          if (existingItem) {
            return {
              cart: state.cart.map((item: CartItem) =>
                item.id === product.id
                  ? { ...item, quantity: newQuantity }
                  : item
              ),
            };
          } else {
            return {
              cart: [
                ...state.cart,
                {
                  ...product,
                  quantity: newQuantity,
                },
              ],
            };
          }
        });
      },

      removeFromCart: (productId: number) => {
        set((state: AppState) => ({
          cart: state.cart.filter((item: CartItem) => item.id !== productId),
        }));
      },

      updateCartQuantity: (productId: number, quantity: number) => {
        set((state: AppState) => {
          const item = state.cart.find((item: CartItem) => item.id === productId);
          if (!item) return state;
          
          const newQuantity = Math.max(quantity, item.minOrderQuantity || 1);
          return {
            cart: state.cart.map((item: CartItem) =>
              item.id === productId 
                ? { ...item, quantity: Math.min(newQuantity, item.stock) } 
                : item
            ),
          };
        });
      },

      clearCart: () => {
        set({ cart: [] });
      },

      getCartTotal: () => {
        const state = get();
        return state.cart.reduce(
          (total: number, item: CartItem) => total + (item.price * item.quantity),
          0
        );
      },

      checkMinimumQuantities: () => {
        const state = get();
        return state.cart.filter((item: CartItem) => {
          const minQty = item.minOrderQuantity || 1;
          return item.quantity < minQty;
        });
      },

      getMissingQuantity: (productId: number) => {
        const state = get();
        const item = state.cart.find((item: CartItem) => item.id === productId);
        if (!item) return 0;
        const minQty = item.minOrderQuantity || 1;
        return Math.max(0, minQty - item.quantity);
      },

      // Messages state
      conversations: [],
      messages: {},

      sendMessage: (conversationId: number, content: string) => {
        const state = get();
        if (!state.user) return;

        const newMessage: Message = {
          id: Date.now(),
          senderId: state.user.id,
          receiverId: 0, // À remplacer par l'ID du destinataire
          content,
          timestamp: new Date().toISOString(),
          read: false,
        };

        set((prevState: AppState) => ({
          messages: {
            ...prevState.messages,
            [conversationId]: [
              ...(prevState.messages[conversationId] || []),
              newMessage,
            ],
          },
        }));
      },

      markAsRead: (conversationId: number) => {
        set((state: AppState) => ({
          conversations: state.conversations.map((conv: Conversation) =>
            conv.id === conversationId ? { ...conv, unreadCount: 0 } : conv,
          ),
        }));
      },

      // Orders state
      orders: [],

      createOrder: (cartItems: CartItem[]) => {
        const state = get();
        if (!state.user) return;

        const order = {
          id: Date.now(),
          userId: state.user.id,
          items: cartItems,
          total: cartItems.reduce((sum: number, item: CartItem) => sum + (item.price * item.quantity), 0),
          status: 'pending',
          date: new Date().toISOString(),
        };

        set((prevState: AppState) => ({
          orders: [order, ...prevState.orders],
          cart: [],
        }));
      },

      // Notifications state
      notifications: [],

      addNotification: (notification: any) => {
        const newNotification = {
          id: Date.now(),
          ...notification,
          read: false,
          timestamp: new Date().toISOString(),
        };

        set((state: AppState) => ({
          notifications: [newNotification, ...state.notifications],
        }));
      },

      markNotificationAsRead: (id: number) => {
        set((state: AppState) => ({
          notifications: state.notifications.map((notif: any) => 
            notif.id === id ? { ...notif, read: true } : notif
          ),
        }));
      },

      // Chatbot state
      isNewUser: true,

      markUserAsExperienced: () => {
        set({ isNewUser: false });
      },
    }),
    {
      name: 'linkmarket-storage',
      partialize: (state) => ({
        user: state.user,
        isAuthenticated: state.isAuthenticated,
        cart: state.cart,
        favorites: state.favorites,
        products: state.products,
        conversations: state.conversations,
        messages: state.messages,
        orders: state.orders,
        notifications: state.notifications,
        isNewUser: state.isNewUser,
      } as PersistedState),
      onRehydrateStorage: () => (state) => {
        if (state) {
          state.setHasHydrated(true);
        }
      },
    }
  )
);
