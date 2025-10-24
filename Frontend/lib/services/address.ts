import { api } from '../api';
import type { Address, ID } from '../types';

export async function listAddresses(params?: Record<string, any>) {
  const { data } = await api.get<Address[]>('/api/addresses', { params });
  return data;
}

export async function createAddress(payload: Partial<Address>) {
  const { data } = await api.post<Address>('/api/addresses', payload);
  return data;
}

export async function updateAddress(id: ID, payload: Partial<Address>) {
  const { data } = await api.put<Address>(`/api/addresses/${id}`, payload);
  return data;
}

export async function deleteAddress(id: ID) {
  await api.delete(`/api/addresses/${id}`);
}
