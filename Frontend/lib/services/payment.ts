import { api } from '../api';
import type { Payment } from '../types';

export async function createPayment(payload: Record<string, any>) {
  const { data } = await api.post<Payment>('/api/payments', payload);
  return data;
}
