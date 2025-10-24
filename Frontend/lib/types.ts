export type ID = string | number;

export interface Category { id: ID; name: string; slug?: string }

export interface ProductVariant {
  id: ID;
  sku: string;
  price: number | string;
  originalPrice?: number | string | null;
  stock: number;
  color?: string | null;
  size?: string | null;
  material?: string | null;
}

export interface Product {
  id: ID;
  name: string;
  sku?: string;
  price?: number | string;
  category?: Category;
  variants?: ProductVariant[];
  imageUrl?: string | null;
}

export interface Address {
  id: ID;
  firstName: string; lastName: string; phone?: string; line1: string; line2?: string; city: string; postalCode: string; country: string;
}

export interface CartItem { id: ID; productId: ID; variantId?: ID; quantity: number; price: number | string }
export interface Cart { id: ID; items: CartItem[]; couponCode?: string | null; total: number }

export interface Order { id: ID; number: string; status: string; total: number }
export interface Payment { id: ID; amount: number; status: string; order: ID }

export interface WishlistItem { id: ID; productId: ID; variantId?: ID }
export interface Wishlist { id: ID; items: WishlistItem[] }

export type PagedResponse<T> = { 
  'hydra:member': T[];
  'hydra:totalItems'?: number;
  'hydra:view'?: { '@id': string; 'hydra:first'?: string; 'hydra:last'?: string; 'hydra:next'?: string };
};
