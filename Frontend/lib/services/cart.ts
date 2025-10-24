import { api } from '../api';
import type { Cart, ID } from '../types';

export async function getCart() {
  const { data } = await api.get<Cart>('/api/cart');
  return data;
}

export async function addItem(payload: { productId: ID; variantId?: ID; quantity: number }) {
  const { data } = await api.post<Cart>('/api/cart/items', payload);
  return data;
}

export async function updateItem(itemId: ID, quantity: number) {
  const { data } = await api.patch<Cart>(`/api/cart/items/${itemId}`, { quantity });
  return data;
}

export async function removeItem(itemId: ID) {
  const { data } = await api.delete<Cart>(`/api/cart/items/${itemId}`);
  return data;
}

export async function applyCoupon(code: string) {
  const { data } = await api.post<Cart>('/api/cart/apply-coupon', { code });
  return data;
}
