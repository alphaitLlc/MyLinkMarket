"use client"

import { useState, useMemo } from "react"
import { Button } from "@/components/ui/button"
import { Card, CardContent } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Badge } from "@/components/ui/badge"
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select"
import { Checkbox } from "@/components/ui/checkbox"
import { Label } from "@/components/ui/label"
import { Slider } from "@/components/ui/slider"
import { Search, Filter, Star, Heart, ShoppingCart, MapPin, Grid, List } from "lucide-react"
import Link from "next/link"
import Image from "next/image"
import { Header } from "@/components/header"
import { useStore } from "@/lib/store"

const categories = ["Électronique", "Mode", "Maison", "Sport", "Beauté", "Voyage", "Livres", "Jouets"]

export default function MarketplacePage() {
  const { products, favorites, addToFavorites, removeFromFavorites, addToCart } = useStore()
  const [searchTerm, setSearchTerm] = useState("")
  const [selectedCategory, setSelectedCategory] = useState("all")
  const [priceRange, setPriceRange] = useState([0, 500])
  const [sortBy, setSortBy] = useState("relevance")
  const [viewMode, setViewMode] = useState("grid")
  const [showFilters, setShowFilters] = useState(false)
  const [selectedSuppliers, setSelectedSuppliers] = useState<string[]>([])
  const [minRating, setMinRating] = useState(0)
  const [inStockOnly, setInStockOnly] = useState(false)

  const filteredProducts = useMemo(() => {
    return products.filter((product) => {
      const matchesSearch =
        product.name.toLowerCase().includes(searchTerm.toLowerCase()) ||
        product.supplier.toLowerCase().includes(searchTerm.toLowerCase())
      const matchesCategory = !selectedCategory || selectedCategory === "all" || product.category === selectedCategory
      const matchesPrice = product.price >= priceRange[0] && product.price <= priceRange[1]
      const matchesSupplier = selectedSuppliers.length === 0 || selectedSuppliers.includes(product.supplier)
      const matchesRating = product.rating >= minRating
      const matchesStock = !inStockOnly || product.stock > 0

      return matchesSearch && matchesCategory && matchesPrice && matchesSupplier && matchesRating && matchesStock
    })
  }, [products, searchTerm, selectedCategory, priceRange, selectedSuppliers, minRating, inStockOnly])

  const sortedProducts = useMemo(() => {
    return [...filteredProducts].sort((a, b) => {
      switch (sortBy) {
        case "price-low":
          return a.price - b.price
        case "price-high":
          return b.price - a.price
        case "rating":
          return b.rating - a.rating
        case "newest":
          return b.isNew ? 1 : -1
        default:
          return 0
      }
    })
  }, [filteredProducts, sortBy])

  const uniqueSuppliers = useMemo(() => {
    return Array.from(new Set(products.map((p) => p.supplier)))
  }, [products])

  const handleToggleFavorite = (productId: number) => {
    if (favorites.includes(productId)) {
      removeFromFavorites(productId)
    } else {
      addToFavorites(productId)
    }
  }

  const handleAddToCart = (product: any) => {
    addToCart(product, 1)
  }

  const resetFilters = () => {
    setSearchTerm("")
    setSelectedCategory("all")
    setPriceRange([0, 500])
    setSelectedSuppliers([])
    setMinRating(0)
    setInStockOnly(false)
  }

  return (
    <div className="min-h-screen bg-gray-50">
      <Header />

      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        {/* Search and Filters */}
        <div className="mb-8">
          <div className="flex flex-col lg:flex-row gap-4 mb-6">
            <div className="flex-1 relative">
              <Search className="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 h-5 w-5" />
              <Input
                placeholder="Rechercher des produits, fournisseurs..."
                className="pl-10"
                value={searchTerm}
                onChange={(e) => setSearchTerm(e.target.value)}
              />
            </div>
            <Select value={selectedCategory} onValueChange={setSelectedCategory}>
              <SelectTrigger className="w-full lg:w-48">
                <SelectValue placeholder="Toutes catégories" />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="all">Toutes catégories</SelectItem>
                {categories.map((category) => (
                  <SelectItem key={category} value={category}>
                    {category}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
            <Button variant="outline" onClick={() => setShowFilters(!showFilters)} className="lg:hidden">
              <Filter className="h-4 w-4 mr-2" />
              Filtres
            </Button>
          </div>

          {/* Filters Panel */}
          <div className={`${showFilters ? "block" : "hidden"} lg:block`}>
            <Card className="p-6">
              <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                {/* Price Range */}
                <div>
                  <Label className="text-sm font-medium mb-3 block">Prix (€)</Label>
                  <Slider value={priceRange} onValueChange={setPriceRange} max={500} step={10} className="mb-2" />
                  <div className="flex justify-between text-sm text-gray-600">
                    <span>{priceRange[0]}€</span>
                    <span>{priceRange[1]}€</span>
                  </div>
                </div>

                {/* Suppliers */}
                <div>
                  <Label className="text-sm font-medium mb-3 block">Fournisseurs</Label>
                  <div className="space-y-2 max-h-32 overflow-y-auto">
                    {uniqueSuppliers.map((supplier) => (
                      <div key={supplier} className="flex items-center space-x-2">
                        <Checkbox
                          id={supplier}
                          checked={selectedSuppliers.includes(supplier)}
                          onCheckedChange={(checked) => {
                            if (checked) {
                              setSelectedSuppliers([...selectedSuppliers, supplier])
                            } else {
                              setSelectedSuppliers(selectedSuppliers.filter((s) => s !== supplier))
                            }
                          }}
                        />
                        <Label htmlFor={supplier} className="text-sm">
                          {supplier}
                        </Label>
                      </div>
                    ))}
                  </div>
                </div>

                {/* Rating */}
                <div>
                  <Label className="text-sm font-medium mb-3 block">Note minimum</Label>
                  <Select value={minRating.toString()} onValueChange={(value) => setMinRating(Number(value))}>
                    <SelectTrigger>
                      <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                      <SelectItem value="0">Toutes les notes</SelectItem>
                      <SelectItem value="4.0">4+ étoiles</SelectItem>
                      <SelectItem value="4.5">4.5+ étoiles</SelectItem>
                    </SelectContent>
                  </Select>
                </div>

                {/* Stock */}
                <div>
                  <div className="flex items-center space-x-2">
                    <Checkbox
                      id="inStock"
                      checked={inStockOnly}
                      onCheckedChange={(checked) => setInStockOnly(checked as boolean)}
                    />
                    <Label htmlFor="inStock" className="text-sm">
                      En stock uniquement
                    </Label>
                  </div>
                  <Button variant="outline" size="sm" onClick={resetFilters} className="mt-4 w-full">
                    Réinitialiser
                  </Button>
                </div>
              </div>
            </Card>
          </div>
        </div>

        {/* Results Header */}
        <div className="flex justify-between items-center mb-6">
          <div>
            <h1 className="text-2xl font-bold">Marketplace</h1>
            <p className="text-gray-600">{sortedProducts.length} produits trouvés</p>
          </div>
          <div className="flex items-center space-x-4">
            <Select value={sortBy} onValueChange={setSortBy}>
              <SelectTrigger className="w-48">
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="relevance">Pertinence</SelectItem>
                <SelectItem value="price-low">Prix croissant</SelectItem>
                <SelectItem value="price-high">Prix décroissant</SelectItem>
                <SelectItem value="rating">Mieux notés</SelectItem>
                <SelectItem value="newest">Nouveautés</SelectItem>
              </SelectContent>
            </Select>
            <div className="flex border rounded-lg">
              <Button variant={viewMode === "grid" ? "default" : "ghost"} size="sm" onClick={() => setViewMode("grid")}>
                <Grid className="h-4 w-4" />
              </Button>
              <Button variant={viewMode === "list" ? "default" : "ghost"} size="sm" onClick={() => setViewMode("list")}>
                <List className="h-4 w-4" />
              </Button>
            </div>
          </div>
        </div>

        {/* Products Grid */}
        <div
          className={`grid gap-6 ${
            viewMode === "grid" ? "grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4" : "grid-cols-1"
          }`}
        >
          {sortedProducts.map((product) => (
            <Card key={product.id} className="hover:shadow-lg transition-shadow">
              <div className="relative">
                <Image
                  src={product.image || "/placeholder.svg"}
                  alt={product.name}
                  width={200}
                  height={200}
                  className={`w-full object-cover rounded-t-lg ${viewMode === "grid" ? "h-48" : "h-32"}`}
                />
                <div className="absolute top-2 left-2 flex flex-col gap-1">
                  {product.isNew && <Badge className="bg-green-500">Nouveau</Badge>}
                  <Badge className="bg-red-500">-{product.discount}%</Badge>
                </div>
                <Button
                  size="sm"
                  variant="outline"
                  className={`absolute top-2 right-2 p-2 ${favorites.includes(product.id) ? "text-red-500" : ""}`}
                  onClick={() => handleToggleFavorite(product.id)}
                >
                  <Heart className={`h-4 w-4 ${favorites.includes(product.id) ? "fill-current" : ""}`} />
                </Button>
              </div>
              <CardContent className="p-4">
                <div className={`${viewMode === "list" ? "flex justify-between items-start" : ""}`}>
                  <div className={`${viewMode === "list" ? "flex-1" : ""}`}>
                    <h3 className="font-semibold mb-2 line-clamp-2">{product.name}</h3>
                    <div className="flex items-center gap-2 mb-2">
                      <span className="text-lg font-bold text-blue-600">{product.price}€</span>
                      <span className="text-sm text-gray-500 line-through">{product.originalPrice}€</span>
                    </div>
                    <div className="flex items-center justify-between text-sm text-gray-600 mb-2">
                      <span>{product.supplier}</span>
                      <div className="flex items-center gap-1">
                        <Star className="h-4 w-4 fill-yellow-400 text-yellow-400" />
                        <span>{product.rating}</span>
                        <span>({product.reviews})</span>
                      </div>
                    </div>
                    <div className="flex items-center gap-1 text-sm text-gray-500 mb-3">
                      <MapPin className="h-3 w-3" />
                      <span>{product.location}</span>
                    </div>
                    <div className="flex items-center justify-between">
                      <Badge variant="secondary" className="text-xs">
                        Stock: {product.stock}
                      </Badge>
                      <Badge variant="outline" className="text-xs">
                        {product.category}
                      </Badge>
                    </div>
                  </div>
                  <div className={`${viewMode === "list" ? "ml-4 flex flex-col gap-2" : "mt-4 flex gap-2"}`}>
                    <Link href={`/products/${product.id}`}>
                      <Button size="sm" className="w-full">
                        Voir détails
                      </Button>
                    </Link>
                    <Button size="sm" variant="outline" className="w-full" onClick={() => handleAddToCart(product)}>
                      <ShoppingCart className="h-4 w-4 mr-1" />
                      Ajouter
                    </Button>
                  </div>
                </div>
              </CardContent>
            </Card>
          ))}
        </div>

        {/* Load More */}
        {sortedProducts.length > 0 && (
          <div className="text-center mt-12">
            <Button variant="outline" size="lg">
              Charger plus de produits
            </Button>
          </div>
        )}

        {/* No Results */}
        {sortedProducts.length === 0 && (
          <div className="text-center py-12">
            <div className="text-gray-400 mb-4">
              <Search className="h-16 w-16 mx-auto" />
            </div>
            <h3 className="text-xl font-semibold mb-2">Aucun produit trouvé</h3>
            <p className="text-gray-600 mb-4">Essayez de modifier vos critères de recherche ou vos filtres</p>
            <Button onClick={resetFilters}>Réinitialiser les filtres</Button>
          </div>
        )}
      </div>
    </div>
  )
}
