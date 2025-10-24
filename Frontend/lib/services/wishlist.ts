import { api } from '../api';
import type { Wishlist, WishlistItem, ID } from '../types';

export async function getWishlist() {
  const { data } = await api.get<Wishlist>('/api/wishlists/me');
  return data;
}

export async function addToWishlist(payload: { productId: ID; variantId?: ID }) {
  const { data } = await api.post<WishlistItem>('/api/wishlist-items', payload);
  return data;
}

export async function removeFromWishlist(itemId: ID) {
  await api.delete(`/api/wishlist-items/${itemId}`);
}
