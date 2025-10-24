import { useState, useCallback, useRef, useEffect } from 'react';
import type { ApiError } from '@/lib/api';
import { toast } from '@/components/ui/use-toast';

type UseApiErrorOptions = {
  /**
   * If true, errors are automatically cleared after `clearAfterMs`
   * @default true
   */
  autoClear?: boolean;
  
  /**
   * Time in milliseconds after which to clear the error
   * @default 5000
   */
  clearAfterMs?: number;
  
  /**
   * Default error message for unhandled errors
   * @default 'An error occurred. Please try again.'
   */
  defaultErrorMessage?: string;
};

export function useApiError(options: UseApiErrorOptions = {}) {
  const {
    autoClear = true,
    clearAfterMs = 5000,
    defaultErrorMessage = 'An error occurred. Please try again.',
  } = options;
  
  const [error, setError] = useState<ApiError | null>(null);
  const timeoutRef = useRef<number | null>(null);
  
  // Clear error and any pending timeout
  const clearError = useCallback(() => {
    if (timeoutRef.current) {
      clearTimeout(timeoutRef.current);
      timeoutRef.current = null;
    }
    setError(null);
  }, []);
  
  // Set up auto-clear effect
  useEffect(() => {
    if (error && autoClear) {
      if (timeoutRef.current) clearTimeout(timeoutRef.current);
      timeoutRef.current = window.setTimeout(clearError, clearAfterMs);
    }
    
    return () => {
      if (timeoutRef.current) {
        clearTimeout(timeoutRef.current);
      }
    };
  }, [error, autoClear, clearAfterMs, clearError]);
  
  // Handle API errors with optional custom logic
  const handleError = useCallback((
    error: unknown,
    customHandler?: (error: ApiError) => void | boolean
  ) => {
    const normalizedError = error as ApiError;
    
    // Log error for debugging
    console.error('API Error:', normalizedError);
    
    // Call custom handler if provided
    if (customHandler) {
      const shouldContinue = customHandler(normalizedError);
      if (shouldContinue === false) return;
    }
    
    // Update local error state
    setError(normalizedError);
    
    // Show toast notification
    const errorMessage = normalizedError.message || defaultErrorMessage;
    
    // Handle different error statuses
    if (normalizedError.status === 401) {
      toast({
        title: 'Session expirée',
        description: 'Veuillez vous reconnecter',
        variant: 'destructive',
      });
    } else if (normalizedError.status === 403) {
      toast({
        title: 'Accès refusé',
        description: 'Vous n\'avez pas les droits nécessaires',
        variant: 'destructive',
      });
    } else if (normalizedError.status === 422) {
      // Validation errors are handled by the form, no need for a toast
      return;
    } else {
      toast({
        title: 'Erreur',
        description: errorMessage,
        variant: 'destructive',
      });
    }
  }, [defaultErrorMessage]);
  
  // Get field-specific error message (useful for forms)
  const getFieldError = useCallback((field: string): string | undefined => {
    if (!error?.details) return undefined;
    
    // Handle API Platform validation format
    if (Array.isArray(error.details.violations)) {
      const violation = error.details.violations.find(
        (v: any) => v.propertyPath === field
      );
      return violation?.message;
    }
    
    // Handle simple key-value error objects
    return error.details[field]?.[0] || error.details[field];
  }, [error]);
  
  // Check if a specific field has an error
  const hasError = useCallback((field: string): boolean => {
    if (!error?.details) return false;
    
    if (Array.isArray(error.details.violations)) {
      return error.details.violations.some(
        (v: any) => v.propertyPath === field
      );
    }
    
    return Boolean(error.details[field]);
  }, [error]);
  
  return {
    error,
    setError,
    clearError,
    handleError,
    getFieldError,
    hasError,
  };
}

export type UseApiErrorReturn = ReturnType<typeof useApiError>;
