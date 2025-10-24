import { Skeleton } from "@/components/ui/skeleton"
import { Header } from "@/components/header"

export default function SuppliersLoading() {
  return (
    <div className="min-h-screen bg-gray-50">
      <Header />

      <main className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        {/* En-tête de la page */}
        <div className="mb-8">
          <Skeleton className="h-10 w-1/4 mb-2" />
          <Skeleton className="h-5 w-2/3" />
        </div>

        {/* Filtres et recherche */}
        <div className="bg-white p-4 rounded-lg shadow-sm mb-6">
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <Skeleton className="h-10" />
            <Skeleton className="h-10" />
            <Skeleton className="h-10" />
            <Skeleton className="h-10" />
          </div>
        </div>

        {/* Liste des fournisseurs */}
        <div className="grid grid-cols-1 gap-6">
          {[...Array(5)].map((_, i) => (
            <div key={i} className="bg-white rounded-lg shadow-sm overflow-hidden">
              <div className="flex flex-col md:flex-row">
                <div className="p-6 flex flex-col md:flex-row items-center md:space-x-6 bg-white border-b md:border-b-0 md:border-r border-gray-100">
                  <Skeleton className="w-20 h-20 rounded-lg mb-4 md:mb-0" />
                  <div className="text-center md:text-left">
                    <Skeleton className="h-6 w-40 mb-2" />
                    <Skeleton className="h-4 w-32 mb-2" />
                    <Skeleton className="h-4 w-24" />
                  </div>
                </div>
                <div className="flex-1 p-6 bg-gray-50">
                  <Skeleton className="h-4 w-full mb-4" />
                  <Skeleton className="h-4 w-5/6 mb-4" />
                  <div className="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                    <Skeleton className="h-12" />
                    <Skeleton className="h-12" />
                    <Skeleton className="h-12" />
                  </div>
                  <div className="flex flex-col sm:flex-row sm:justify-end gap-3">
                    <Skeleton className="h-9 w-24" />
                    <Skeleton className="h-9 w-24" />
                  </div>
                </div>
              </div>
            </div>
          ))}
        </div>
      </main>
    </div>
  )
}
