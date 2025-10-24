class ApiClient {
    constructor() {
        this.baseUrl = '/api';
        this.token = localStorage.getItem('jwt_token');
        this.refreshToken = localStorage.getItem('refresh_token');
    }

    setAuthTokens({ token, refreshToken }) {
        this.token = token;
        this.refreshToken = refreshToken;
        
        if (token) {
            localStorage.setItem('jwt_token', token);
        } else {
            localStorage.removeItem('jwt_token');
        }
        
        if (refreshToken) {
            localStorage.setItem('refresh_token', refreshToken);
        } else {
            localStorage.removeItem('refresh_token');
        }
    }

    clearAuth() {
        this.setAuthTokens({ token: null, refreshToken: null });
    }

    getHeaders() {
        const headers = {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
        };

        if (this.token) {
            headers['Authorization'] = `Bearer ${this.token}`;
        }

        return headers;
    }

    async request(endpoint, options = {}) {
        const url = `${this.baseUrl}${endpoint}`;
        
        try {
            let response = await fetch(url, {
                ...options,
                headers: {
                    ...this.getHeaders(),
                    ...(options.headers || {})
                }
            });

            // Si le token a expiré, essayer de le rafraîchir
            if (response.status === 401 && this.refreshToken && !endpoint.includes('auth/refresh')) {
                try {
                    await this.refreshAuthToken();
                    // Réessayer la requête avec le nouveau token
                    response = await fetch(url, {
                        ...options,
                        headers: {
                            ...this.getHeaders(),
                            ...(options.headers || {})
                        }
                    });
                } catch (refreshError) {
                    // En cas d'échec du rafraîchissement, déconnecter l'utilisateur
                    this.clearAuth();
                    window.location.href = '/login';
                    return;
                }
            }

            const data = await response.json().catch(() => ({}));
            
            if (!response.ok) {
                const error = new Error(data.message || 'Une erreur est survenue');
                error.status = response.status;
                throw error;
            }

            return data;
        } catch (error) {
            console.error('API Request Error:', error);
            throw error;
        }
    }

    async login(email, password, rememberMe = false) {
        try {
            const response = await fetch(`${this.baseUrl}/auth/login`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ email, password, remember_me: rememberMe })
            });

            const data = await response.json();
            
            if (!response.ok) {
                const error = new Error(data.message || 'Échec de la connexion');
                error.status = response.status;
                throw error;
            }

            if (data.token) {
                this.setAuthTokens({
                    token: data.token,
                    refreshToken: data.refresh_token
                });
            }

            return data;
        } catch (error) {
            console.error('Login error:', error);
            throw error;
        }
    }
    
    async refreshAuthToken() {
        if (!this.refreshToken) {
            throw new Error('No refresh token available');
        }

        try {
            const response = await fetch(`${this.baseUrl}/auth/refresh`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    refresh_token: this.refreshToken
                })
            });

            const data = await response.json();
            
            if (!response.ok) {
                throw new Error(data.message || 'Échec du rafraîchissement du token');
            }

            this.setAuthTokens({
                token: data.token,
                refreshToken: data.refresh_token || this.refreshToken
            });

            return data;
        } catch (error) {
            this.clearAuth();
            throw error;
        }
    }

    async get(endpoint) {
        return this.request(endpoint, { method: 'GET' });
    }

    async post(endpoint, data) {
        return this.request(endpoint, {
            method: 'POST',
            body: JSON.stringify(data)
        });
    }

    async put(endpoint, data) {
        return this.request(endpoint, {
            method: 'PUT',
            body: JSON.stringify(data)
        });
    }

    async delete(endpoint) {
        return this.request(endpoint, { method: 'DELETE' });
    }
}

// Exporter une instance unique
const api = new ApiClient();

export default api;
