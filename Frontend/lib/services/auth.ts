import { api } from '../api';

export interface User {
  id: number;
  email: string;
  name: string;
  phone?: string;
  roles: string[];
  isActive: boolean;
  companyName?: string;
  address?: string;
  city?: string;
  country?: string;
}

export interface AuthResponse {
  success: boolean;
  token?: string;
  user?: User;
  message?: string;
  errors?: Record<string, string>;
}

export interface LoginPayload {
  email: string;
  password: string;
}

export interface RegisterPayload {
  email: string;
  password: string;
  name: string;
  phone?: string;
  accountType?: 'seller' | 'supplier';
  companyName?: string;
  address?: string;
  city?: string;
  country?: string;
  description?: string;
}

export async function login(payload: LoginPayload): Promise<AuthResponse> {
  try {
    const response = await api.post('/api/auth/login', {
      email: payload.email,
      password: payload.password,
    });
    
    // Stocker le token dans le localStorage
    if (response.data.token) {
      localStorage.setItem('auth_token', response.data.token);
    }
    
    return response.data;
  } catch (error: any) {
    if (error.response) {
      return {
        success: false,
        message: error.response.data?.message || 'Échec de la connexion',
        errors: error.response.data?.errors,
      };
    }
    return {
      success: false,
      message: 'Erreur de connexion au serveur',
    };
  }
}

export async function register(payload: RegisterPayload): Promise<AuthResponse> {
  try {
    const response = await api.post('/api/auth/register', {
      email: payload.email,
      password: payload.password,
      name: payload.name,
      phone: payload.phone,
      accountType: payload.accountType || 'seller',
      companyName: payload.companyName,
      address: payload.address,
      city: payload.city,
      country: payload.country,
      description: payload.description,
    });

    // Stocker le token dans le localStorage après inscription réussie
    if (response.data.token) {
      localStorage.setItem('auth_token', response.data.token);
    }

    return response.data;
  } catch (error: any) {
    if (error.response) {
      return {
        success: false,
        message: error.response.data?.message || "Échec de l'inscription",
        errors: error.response.data?.errors,
      };
    }
    return {
      success: false,
      message: 'Erreur de connexion au serveur',
    };
  }
}

export async function logout(): Promise<{ success: boolean; message?: string }> {
  try {
    await api.post('/api/auth/logout');
    localStorage.removeItem('auth_token');
    return { success: true };
  } catch (error) {
    // En cas d'erreur, on supprime quand même le token localement
    localStorage.removeItem('auth_token');
    return { 
      success: false, 
      message: 'Erreur lors de la déconnexion' 
    };
  }
}

export async function me(): Promise<AuthResponse> {
  try {
    const response = await api.get('/api/auth/me');
    return {
      success: true,
      user: response.data,
    };
  } catch (error: any) {
    localStorage.removeItem('auth_token');
    if (error.response?.status === 401) {
      return {
        success: false,
        message: 'Session expirée. Veuillez vous reconnecter.',
      };
    }
    return {
      success: false,
      message: 'Erreur lors de la récupération des informations utilisateur',
    };
  }
}

// Vérifie si l'utilisateur est authentifié
export function isAuthenticated(): boolean {
  if (typeof window === 'undefined') return false;
  return !!localStorage.getItem('auth_token');
}

// Récupère le token d'authentification
export function getAuthToken(): string | null {
  if (typeof window === 'undefined') return null;
  return localStorage.getItem('auth_token');
}
