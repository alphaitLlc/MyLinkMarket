import axios, { AxiosError, InternalAxiosRequestConfig } from 'axios';
import { useRouter } from 'next/navigation';

const API_URL = process.env.NEXT_PUBLIC_API_URL || 'http://localhost:8000';

export const api = axios.create({
  baseURL: API_URL,
  withCredentials: true,
  headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
});

// Simple error normalization
export type ApiError = { status: number; message: string; details?: Record<string, any>; code?: string };

export function normalizeError(error: unknown): ApiError {
  const err = error as AxiosError<any>;
  const status = err.response?.status ?? 0;
  const data = err.response?.data;
  const message = (data?.message || data?.detail || err.message || 'Request failed') as string;
  const code = data?.code;
  const details = (data?.errors || data?.violations || data) as Record<string, any> | undefined;
  return { status, message, details, code };
}

// Request interceptor to add token if available
api.interceptors.request.use(
  (config: InternalAxiosRequestConfig) => {
    // Ne pas ajouter le token pour les routes d'authentification
    const publicEndpoints = ['/api/auth/login', '/api/auth/register'];
    if (publicEndpoints.some(endpoint => config.url?.includes(endpoint))) {
      return config;
    }

    // Récupérer le token depuis le localStorage
    const token = localStorage.getItem('auth_token');
    
    // Ajouter le token dans l'en-tête d'autorisation
    if (token) {
      config.headers.Authorization = `Bearer ${token}`;
    }
    
    return config;
  },
  (error) => Promise.reject(error)
);

// Response interceptor for error handling
api.interceptors.response.use(
  (response) => response,
  (error) => {
    const normalizedError = normalizeError(error);
    
    // Handle 401 Unauthorized
    if (normalizedError.status === 401) {
      // Only redirect if we're in the browser
      if (typeof window !== 'undefined') {
        // Store the current URL for redirecting back after login
        const returnUrl = encodeURIComponent(window.location.pathname + window.location.search);
        window.location.href = `/login?returnUrl=${returnUrl}`;
      }
    }
    
    // Handle 403 Forbidden
    if (normalizedError.status === 403) {
      // You might want to show a notification here
      console.error('Access denied: ', normalizedError.message);
    }
    
    // Handle 422 Unprocessable Entity (validation errors)
    if (normalizedError.status === 422) {
      // The normalizedError.details will contain the validation errors
      console.error('Validation errors: ', normalizedError.details);
    }
    
    return Promise.reject(normalizedError);
  }
);

// Helper function to handle API errors in components
export function handleApiError(error: unknown, customHandler?: (error: ApiError) => void) {
  const normalizedError = normalizeError(error);
  
  if (customHandler) {
    customHandler(normalizedError);
    return;
  }
  
  // Default error handling (can be customized)
  console.error('API Error:', normalizedError);
  
  // You can integrate with a toast notification system here
  // Example: toast.error(normalizedError.message);
}
