import { api } from '../api';
import type { PagedResponse, Product, ProductVariant, ID } from '../types';

export async function listProducts(params?: Record<string, any>) {
  const { data } = await api.get<PagedResponse<Product>>('/api/products', { params });
  return data;
}

export async function getProduct(idOrSlug: ID | string) {
  // Try slug-based route first if string
  const path = typeof idOrSlug === 'string' && isNaN(Number(idOrSlug)) ? `/api/products/${idOrSlug}` : `/api/products/${idOrSlug}`;
  const { data } = await api.get<Product>(path);
  return data;
}

export async function listVariants(params?: Record<string, any>) {
  const { data } = await api.get<PagedResponse<ProductVariant>>('/api/product_variants', { params });
  return data;
}
