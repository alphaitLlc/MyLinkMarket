import { api } from '../api';
import type { PagedResponse, Category } from '../types';

export async function listCategories(params?: Record<string, any>) {
  const { data } = await api.get<PagedResponse<Category>>('/api/categories', { params });
  return data;
}
