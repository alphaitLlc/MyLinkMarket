'use client';

import { useEffect } from 'react';
import Link from 'next/link';
import { Button } from '@/components/ui/button';
import { AlertTriangle, Home, RefreshCw } from 'lucide-react';

export default function Error({
  error,
  reset,
}: {
  error: Error & { digest?: string };
  reset: () => void;
}) {
  useEffect(() => {
    // Log the error to an error reporting service
    console.error(error);
  }, [error]);

  return (
    <div className="flex min-h-screen flex-col items-center justify-center bg-background p-4 text-center">
      <div className="mx-auto max-w-md space-y-6">
        <div className="flex justify-center">
          <div className="rounded-full bg-destructive/10 p-4">
            <AlertTriangle className="h-12 w-12 text-destructive" />
          </div>
        </div>
        
        <div className="space-y-2">
          <h1 className="text-2xl font-bold tracking-tight">
            Oups! Une erreur est survenue
          </h1>
          <p className="text-muted-foreground">
            {error.message || 'Une erreur inattendue est survenue.'}
          </p>
        </div>

        <div className="flex flex-col gap-2 sm:flex-row sm:justify-center">
          <Button onClick={() => reset()} className="gap-2">
            <RefreshCw className="h-4 w-4" />
            Réessayer
          </Button>
          <Button 
            variant="outline" 
            asChild
            className="gap-2"
          >
            <Link href="/">
              <Home className="h-4 w-4" />
              Retour à l'accueil
            </Link>
          </Button>
        </div>

        {process.env.NODE_ENV === 'development' && error.stack && (
          <details className="mt-6 rounded-lg border bg-muted/50 p-4 text-left text-sm">
            <summary className="mb-2 cursor-pointer font-medium">
              Détails techniques
            </summary>
            <pre className="overflow-auto rounded bg-muted p-2 text-xs">
              {error.stack}
            </pre>
            {error.digest && (
              <div className="mt-2">
                <span className="font-medium">Error ID:</span>{' '}
                <code className="rounded bg-muted px-1.5 py-0.5 text-xs">
                  {error.digest}
                </code>
              </div>
            )}
          </details>
        )}
      </div>
    </div>
  );
}
