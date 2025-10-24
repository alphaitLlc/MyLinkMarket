import { api } from '../api';
import type { Order, ID } from '../types';

export async function listOrders(params?: Record<string, any>) {
  const { data } = await api.get<Order[]>('/api/orders', { params });
  return data;
}

export async function getOrder(id: ID) {
  const { data } = await api.get<Order>(`/api/orders/${id}`);
  return data;
}

export async function createOrder(payload: Record<string, any>) {
  const { data } = await api.post<Order>('/api/orders', payload);
  return data;
}
