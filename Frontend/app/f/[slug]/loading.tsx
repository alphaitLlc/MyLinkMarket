export default function Loading() {
  return (
    <div className="min-h-screen bg-gradient-to-br from-orange-50 to-yellow-50">
      <div className="bg-gradient-to-r from-red-600 to-orange-600 text-white py-3">
        <div className="container mx-auto px-4 text-center">
          <div className="h-6 bg-white/20 rounded animate-pulse max-w-md mx-auto"></div>
        </div>
      </div>

      <div className="container mx-auto px-4 py-8">
        <div className="text-center mb-12">
          <div className="h-12 bg-gray-200 rounded animate-pulse mb-4 max-w-2xl mx-auto"></div>
          <div className="h-6 bg-gray-200 rounded animate-pulse mb-6 max-w-lg mx-auto"></div>
          <div className="h-8 bg-gray-200 rounded animate-pulse max-w-xs mx-auto"></div>
        </div>

        <div className="grid grid-cols-1 lg:grid-cols-2 gap-12 max-w-7xl mx-auto">
          <div className="space-y-8">
            <div className="h-96 bg-gray-200 rounded-lg animate-pulse"></div>
            <div className="h-64 bg-gray-200 rounded-lg animate-pulse"></div>
            <div className="h-48 bg-gray-200 rounded-lg animate-pulse"></div>
          </div>
          <div className="space-y-8">
            <div className="h-80 bg-gray-200 rounded-lg animate-pulse"></div>
            <div className="h-64 bg-gray-200 rounded-lg animate-pulse"></div>
            <div className="h-48 bg-gray-200 rounded-lg animate-pulse"></div>
          </div>
        </div>
      </div>
    </div>
  )
}
