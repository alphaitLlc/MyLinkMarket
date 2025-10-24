"use client"

import { useState } from "react"
import { Header } from "@/components/header"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs"
import { Badge } from "@/components/ui/badge"
import { Input } from "@/components/ui/input"
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select"
import { Star, MapPin, Package, TrendingUp, CheckCircle, Search, Filter, Grid3X3, LayoutList } from "lucide-react"
import Image from "next/image"

// Données simulées du fournisseur
const supplier = {
  id: 1,
  name: "TechSupply Pro",
  logo: "/placeholder.svg?height=100&width=100",
  banner: "/placeholder.svg?height=200&width=1200",
  description:
    "Fournisseur leader d'électronique et accessoires tech avec plus de 5000 références. Nous proposons des produits de qualité à des prix compétitifs pour les revendeurs et professionnels du secteur.",
  rating: 4.8,
  reviews: 245,
  location: "Paris, France",
  categories: ["Électronique", "Accessoires", "Smartphones"],
  productsCount: 5240,
  verified: true,
  topSeller: true,
  responseTime: "< 2h",
  joinDate: "Janvier 2020",
  website: "https://techsupplypro.com",
  contact: {
    email: "contact@techsupplypro.com",
    phone: "+33 1 23 45 67 89",
  },
  stats: {
    ordersCompleted: 12450,
    satisfactionRate: 98,
    returnRate: 1.2,
    averageShippingTime: "2 jours",
  },
}

// Données simulées des produits
const products = [
  {
    id: 1,
    name: "Smartphone Samsung Galaxy S24",
    image: "/placeholder.svg?height=200&width=200",
    price: 699,
    originalPrice: 799,
    stock: 120,
    category: "Smartphones",
    rating: 4.7,
    reviews: 89,
    discount: true,
    new: true,
    bestseller: true,
  },
  {
    id: 2,
    name: "Écouteurs Bluetooth sans fil",
    image: "/placeholder.svg?height=200&width=200",
    price: 79,
    originalPrice: 99,
    stock: 85,
    category: "Audio",
    rating: 4.5,
    reviews: 124,
    discount: true,
    new: false,
    bestseller: true,
  },
  {
    id: 3,
    name: "Tablette 10 pouces Android",
    image: "/placeholder.svg?height=200&width=200",
    price: 249,
    originalPrice: 249,
    stock: 42,
    category: "Tablettes",
    rating: 4.3,
    reviews: 56,
    discount: false,
    new: true,
    bestseller: false,
  },
  {
    id: 4,
    name: "Montre connectée fitness",
    image: "/placeholder.svg?height=200&width=200",
    price: 129,
    originalPrice: 149,
    stock: 67,
    category: "Wearables",
    rating: 4.6,
    reviews: 78,
    discount: true,
    new: false,
    bestseller: false,
  },
  {
    id: 5,
    name: "Enceinte Bluetooth portable",
    image: "/placeholder.svg?height=200&width=200",
    price: 59,
    originalPrice: 59,
    stock: 93,
    category: "Audio",
    rating: 4.4,
    reviews: 112,
    discount: false,
    new: false,
    bestseller: true,
  },
  {
    id: 6,
    name: "Chargeur sans fil 15W",
    image: "/placeholder.svg?height=200&width=200",
    price: 29,
    originalPrice: 39,
    stock: 154,
    category: "Accessoires",
    rating: 4.2,
    reviews: 67,
    discount: true,
    new: false,
    bestseller: false,
  },
  {
    id: 7,
    name: "Caméra de sécurité WiFi",
    image: "/placeholder.svg?height=200&width=200",
    price: 89,
    originalPrice: 89,
    stock: 38,
    category: "Sécurité",
    rating: 4.5,
    reviews: 45,
    discount: false,
    new: true,
    bestseller: false,
  },
  {
    id: 8,
    name: "Clavier mécanique gaming",
    image: "/placeholder.svg?height=200&width=200",
    price: 69,
    originalPrice: 89,
    stock: 72,
    category: "Périphériques",
    rating: 4.7,
    reviews: 93,
    discount: true,
    new: false,
    bestseller: true,
  },
]

// Catégories disponibles
const categories = [
  "Toutes catégories",
  "Smartphones",
  "Audio",
  "Tablettes",
  "Wearables",
  "Accessoires",
  "Sécurité",
  "Périphériques",
]

export default function SupplierDetailPage({ params }: { params: { id: string } }) {
  const [searchTerm, setSearchTerm] = useState("")
  const [selectedCategory, setSelectedCategory] = useState("Toutes catégories")
  const [sortBy, setSortBy] = useState("popularity")
  const [filterInStock, setFilterInStock] = useState(false)
  const [filterDiscount, setFilterDiscount] = useState(false)
  const [viewMode, setViewMode] = useState("grid")

  // Filtrer et trier les produits
  const filteredProducts = products
    .filter((product) => {
      // Filtre par terme de recherche
      const matchesSearch = product.name.toLowerCase().includes(searchTerm.toLowerCase())

      // Filtre par catégorie
      const matchesCategory = selectedCategory === "Toutes catégories" || product.category === selectedCategory

      // Filtre par stock
      const matchesStock = !filterInStock || product.stock > 0

      // Filtre par remise
      const matchesDiscount = !filterDiscount || product.discount

      return matchesSearch && matchesCategory && matchesStock && matchesDiscount
    })
    .sort((a, b) => {
      // Tri
      if (sortBy === "popularity") {
        return b.reviews - a.reviews
      } else if (sortBy === "price-asc") {
        return a.price - b.price
      } else if (sortBy === "price-desc") {
        return b.price - a.price
      } else if (sortBy === "rating") {
        return b.rating - a.rating
      }
      return 0
    })

  return (
    <div className="min-h-screen bg-gray-50">
      <Header />

      <main>
        {/* Bannière et informations du fournisseur */}
        <div className="relative">
          <div className="h-48 bg-gray-200 w-full">
            <Image
              src={supplier.banner || "/placeholder.svg"}
              alt={`${supplier.name} banner`}
              fill
              className="object-cover"
            />
          </div>
          <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div className="relative -mt-16 sm:flex sm:items-end sm:space-x-5 pb-6 border-b border-gray-200">
              <div className="flex">
                <div className="h-24 w-24 rounded-lg ring-4 ring-white bg-white overflow-hidden">
                  <Image
                    src={supplier.logo || "/placeholder.svg"}
                    alt={supplier.name}
                    width={96}
                    height={96}
                    className="object-cover"
                  />
                </div>
              </div>
              <div className="mt-6 sm:mt-0 sm:flex-1 min-w-0">
                <div className="flex items-center">
                  <h1 className="text-2xl font-bold text-gray-900 truncate">{supplier.name}</h1>
                  <div className="ml-3 flex">
                    {supplier.verified && (
                      <Badge variant="secondary" className="bg-blue-100 text-blue-800 inline-flex items-center">
                        <CheckCircle className="h-3 w-3 mr-1" /> Vérifié
                      </Badge>
                    )}
                    {supplier.topSeller && (
                      <Badge variant="secondary" className="ml-2 bg-amber-100 text-amber-800 inline-flex items-center">
                        <TrendingUp className="h-3 w-3 mr-1" /> Top vendeur
                      </Badge>
                    )}
                  </div>
                </div>
                <div className="flex items-center mt-2">
                  <div className="flex items-center">
                    {[...Array(5)].map((_, i) => (
                      <Star
                        key={i}
                        className={`h-4 w-4 ${
                          i < Math.floor(supplier.rating)
                            ? "text-yellow-400 fill-yellow-400"
                            : i < supplier.rating
                              ? "text-yellow-400 fill-yellow-400 opacity-50"
                              : "text-gray-300"
                        }`}
                      />
                    ))}
                    <span className="ml-2 text-sm font-medium text-gray-700">
                      {supplier.rating} ({supplier.reviews} avis)
                    </span>
                  </div>
                  <div className="ml-6 flex items-center text-sm text-gray-500">
                    <MapPin className="h-4 w-4 mr-1" />
                    {supplier.location}
                  </div>
                  <div className="ml-6 flex items-center text-sm text-gray-500">
                    <Package className="h-4 w-4 mr-1" />
                    {supplier.productsCount} produits
                  </div>
                </div>
              </div>
              <div className="mt-6 sm:mt-0 flex flex-col sm:flex-row gap-3">
                <Button>Contacter</Button>
                <Button variant="outline">Suivre</Button>
              </div>
            </div>
          </div>
        </div>

        {/* Contenu principal */}
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
          <Tabs defaultValue="products">
            <TabsList className="mb-6">
              <TabsTrigger value="products">Produits</TabsTrigger>
              <TabsTrigger value="about">À propos</TabsTrigger>
              <TabsTrigger value="reviews">Avis</TabsTrigger>
              <TabsTrigger value="contact">Contact</TabsTrigger>
            </TabsList>

            {/* Onglet Produits */}
            <TabsContent value="products">
              {/* Filtres et recherche */}
              <div className="bg-white p-4 rounded-lg shadow-sm mb-6">
                <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                  {/* Recherche */}
                  <div className="relative">
                    <Search className="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-gray-400" />
                    <Input
                      placeholder="Rechercher un produit..."
                      className="pl-10"
                      value={searchTerm}
                      onChange={(e) => setSearchTerm(e.target.value)}
                    />
                  </div>

                  {/* Catégorie */}
                  <Select value={selectedCategory} onValueChange={setSelectedCategory}>
                    <SelectTrigger>
                      <SelectValue placeholder="Catégorie" />
                    </SelectTrigger>
                    <SelectContent>
                      {categories.map((category) => (
                        <SelectItem key={category} value={category}>
                          {category}
                        </SelectItem>
                      ))}
                    </SelectContent>
                  </Select>

                  {/* Tri */}
                  <Select value={sortBy} onValueChange={setSortBy}>
                    <SelectTrigger>
                      <SelectValue placeholder="Trier par" />
                    </SelectTrigger>
                    <SelectContent>
                      <SelectItem value="popularity">Popularité</SelectItem>
                      <SelectItem value="price-asc">Prix croissant</SelectItem>
                      <SelectItem value="price-desc">Prix décroissant</SelectItem>
                      <SelectItem value="rating">Meilleures notes</SelectItem>
                    </SelectContent>
                  </Select>

                  {/* Filtres supplémentaires */}
                  <div className="flex items-center space-x-2">
                    <Button
                      variant={filterInStock ? "default" : "outline"}
                      size="sm"
                      onClick={() => setFilterInStock(!filterInStock)}
                      className="flex items-center"
                    >
                      <Filter className="h-4 w-4 mr-2" />
                      En stock
                    </Button>
                    <Button
                      variant={filterDiscount ? "default" : "outline"}
                      size="sm"
                      onClick={() => setFilterDiscount(!filterDiscount)}
                      className="flex items-center"
                    >
                      <Filter className="h-4 w-4 mr-2" />
                      En promotion
                    </Button>
                    <div className="flex border rounded-md">
                      <Button
                        variant="ghost"
                        size="sm"
                        className={`px-2 ${viewMode === "grid" ? "bg-gray-100" : ""}`}
                        onClick={() => setViewMode("grid")}
                      >
                        <Grid3X3 className="h-4 w-4" />
                      </Button>
                      <Button
                        variant="ghost"
                        size="sm"
                        className={`px-2 ${viewMode === "list" ? "bg-gray-100" : ""}`}
                        onClick={() => setViewMode("list")}
                      >
                        <LayoutList className="h-4 w-4" />
                      </Button>
                    </div>
                  </div>
                </div>
              </div>

              {/* Liste des produits */}
              {viewMode === "grid" ? (
                <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
                  {filteredProducts.map((product) => (
                    <Card key={product.id} className="overflow-hidden">
                      <div className="relative">
                        <Image
                          src={product.image || "/placeholder.svg"}
                          alt={product.name}
                          width={300}
                          height={300}
                          className="w-full h-48 object-cover"
                        />
                        <div className="absolute top-2 left-2 flex flex-col gap-1">
                          {product.discount && <Badge className="bg-red-500">Promo</Badge>}
                          {product.new && <Badge className="bg-green-500">Nouveau</Badge>}
                          {product.bestseller && <Badge className="bg-amber-500">Best-seller</Badge>}
                        </div>
                      </div>
                      <CardContent className="p-4">
                        <h3 className="font-medium text-gray-900 line-clamp-2 h-12">{product.name}</h3>
                        <div className="flex items-center mt-2">
                          <div className="flex items-center">
                            <Star className="h-3 w-3 text-yellow-400 fill-yellow-400" />
                            <span className="ml-1 text-xs text-gray-600">
                              {product.rating} ({product.reviews})
                            </span>
                          </div>
                          <span className="mx-2 text-gray-300">|</span>
                          <span className="text-xs text-gray-600">{product.stock} en stock</span>
                        </div>
                        <div className="mt-3 flex items-center justify-between">
                          <div>
                            <span className="text-lg font-bold text-gray-900">{product.price}€</span>
                            {product.discount && (
                              <span className="ml-2 text-sm text-gray-500 line-through">{product.originalPrice}€</span>
                            )}
                          </div>
                          <Badge variant="outline" className="text-xs">
                            {product.category}
                          </Badge>
                        </div>
                        <div className="mt-4 grid grid-cols-2 gap-2">
                          <Button variant="outline" size="sm">
                            Détails
                          </Button>
                          <Button size="sm">Ajouter</Button>
                        </div>
                      </CardContent>
                    </Card>
                  ))}
                </div>
              ) : (
                <div className="space-y-4">
                  {filteredProducts.map((product) => (
                    <Card key={product.id} className="overflow-hidden">
                      <div className="flex">
                        <div className="w-48 h-48 flex-shrink-0">
                          <Image
                            src={product.image || "/placeholder.svg"}
                            alt={product.name}
                            width={200}
                            height={200}
                            className="w-full h-full object-cover"
                          />
                        </div>
                        <CardContent className="flex-1 p-4">
                          <div className="flex justify-between">
                            <div>
                              <h3 className="font-medium text-gray-900">{product.name}</h3>
                              <div className="flex items-center mt-2">
                                <div className="flex items-center">
                                  <Star className="h-3 w-3 text-yellow-400 fill-yellow-400" />
                                  <span className="ml-1 text-xs text-gray-600">
                                    {product.rating} ({product.reviews})
                                  </span>
                                </div>
                                <span className="mx-2 text-gray-300">|</span>
                                <Badge variant="outline" className="text-xs">
                                  {product.category}
                                </Badge>
                              </div>
                              <p className="mt-2 text-sm text-gray-600 line-clamp-2">
                                Description du produit avec ses caractéristiques principales et avantages pour les
                                revendeurs.
                              </p>
                            </div>
                            <div className="flex flex-col items-end">
                              <div className="flex items-center">
                                <span className="text-lg font-bold text-gray-900">{product.price}€</span>
                                {product.discount && (
                                  <span className="ml-2 text-sm text-gray-500 line-through">
                                    {product.originalPrice}€
                                  </span>
                                )}
                              </div>
                              <span className="text-sm text-gray-600 mt-1">{product.stock} en stock</span>
                              <div className="flex gap-2 mt-4">
                                {product.discount && <Badge className="bg-red-500">Promo</Badge>}
                                {product.new && <Badge className="bg-green-500">Nouveau</Badge>}
                                {product.bestseller && <Badge className="bg-amber-500">Best-seller</Badge>}
                              </div>
                            </div>
                          </div>
                          <div className="mt-4 flex justify-end gap-2">
                            <Button variant="outline" size="sm">
                              Détails
                            </Button>
                            <Button size="sm">Ajouter</Button>
                          </div>
                        </CardContent>
                      </div>
                    </Card>
                  ))}
                </div>
              )}

              {filteredProducts.length === 0 && (
                <div className="text-center py-12">
                  <p className="text-gray-500">Aucun produit ne correspond à vos critères de recherche.</p>
                  <Button
                    variant="outline"
                    className="mt-4"
                    onClick={() => {
                      setSearchTerm("")
                      setSelectedCategory("Toutes catégories")
                      setFilterInStock(false)
                      setFilterDiscount(false)
                    }}
                  >
                    Réinitialiser les filtres
                  </Button>
                </div>
              )}
            </TabsContent>

            {/* Onglet À propos */}
            <TabsContent value="about">
              <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div className="md:col-span-2">
                  <Card>
                    <CardHeader>
                      <CardTitle>À propos de {supplier.name}</CardTitle>
                    </CardHeader>
                    <CardContent>
                      <p className="text-gray-700">{supplier.description}</p>
                      <div className="mt-6">
                        <h3 className="font-medium text-gray-900 mb-3">Informations</h3>
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                          <div>
                            <p className="text-sm text-gray-500">Membre depuis</p>
                            <p className="font-medium">{supplier.joinDate}</p>
                          </div>
                          <div>
                            <p className="text-sm text-gray-500">Localisation</p>
                            <p className="font-medium">{supplier.location}</p>
                          </div>
                          <div>
                            <p className="text-sm text-gray-500">Site web</p>
                            <a href={supplier.website} className="font-medium text-blue-600 hover:underline">
                              {supplier.website.replace("https://", "")}
                            </a>
                          </div>
                          <div>
                            <p className="text-sm text-gray-500">Catégories</p>
                            <div className="flex flex-wrap gap-2 mt-1">
                              {supplier.categories.map((category) => (
                                <Badge key={category} variant="outline">
                                  {category}
                                </Badge>
                              ))}
                            </div>
                          </div>
                        </div>
                      </div>
                    </CardContent>
                  </Card>
                </div>

                <div>
                  <Card>
                    <CardHeader>
                      <CardTitle>Statistiques</CardTitle>
                    </CardHeader>
                    <CardContent>
                      <div className="space-y-4">
                        <div>
                          <div className="flex justify-between text-sm mb-1">
                            <span>Commandes complétées</span>
                            <span className="font-medium">{supplier.stats.ordersCompleted}</span>
                          </div>
                        </div>
                        <div>
                          <div className="flex justify-between text-sm mb-1">
                            <span>Taux de satisfaction</span>
                            <span className="font-medium">{supplier.stats.satisfactionRate}%</span>
                          </div>
                        </div>
                        <div>
                          <div className="flex justify-between text-sm mb-1">
                            <span>Taux de retour</span>
                            <span className="font-medium">{supplier.stats.returnRate}%</span>
                          </div>
                        </div>
                        <div>
                          <div className="flex justify-between text-sm mb-1">
                            <span>Temps d'expédition moyen</span>
                            <span className="font-medium">{supplier.stats.averageShippingTime}</span>
                          </div>
                        </div>
                      </div>
                    </CardContent>
                  </Card>
                </div>
              </div>
            </TabsContent>

            {/* Onglet Avis */}
            <TabsContent value="reviews">
              <Card>
                <CardHeader>
                  <CardTitle>Avis des acheteurs</CardTitle>
                </CardHeader>
                <CardContent>
                  <div className="text-center py-12">
                    <p className="text-gray-500">Fonctionnalité en cours de développement.</p>
                  </div>
                </CardContent>
              </Card>
            </TabsContent>

            {/* Onglet Contact */}
            <TabsContent value="contact">
              <Card>
                <CardHeader>
                  <CardTitle>Contacter {supplier.name}</CardTitle>
                </CardHeader>
                <CardContent>
                  <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                      <h3 className="font-medium text-gray-900 mb-3">Informations de contact</h3>
                      <div className="space-y-3">
                        <div>
                          <p className="text-sm text-gray-500">Email</p>
                          <p className="font-medium">{supplier.contact.email}</p>
                        </div>
                        <div>
                          <p className="text-sm text-gray-500">Téléphone</p>
                          <p className="font-medium">{supplier.contact.phone}</p>
                        </div>
                        <div>
                          <p className="text-sm text-gray-500">Site web</p>
                          <a href={supplier.website} className="font-medium text-blue-600 hover:underline">
                            {supplier.website}
                          </a>
                        </div>
                      </div>
                    </div>
                    <div>
                      <h3 className="font-medium text-gray-900 mb-3">Envoyer un message</h3>
                      <div className="space-y-4">
                        <div>
                          <label htmlFor="subject" className="block text-sm font-medium text-gray-700 mb-1">
                            Sujet
                          </label>
                          <Input id="subject" placeholder="Sujet de votre message" />
                        </div>
                        <div>
                          <label htmlFor="message" className="block text-sm font-medium text-gray-700 mb-1">
                            Message
                          </label>
                          <textarea
                            id="message"
                            rows={4}
                            className="w-full rounded-md border border-gray-300 p-2 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            placeholder="Votre message..."
                          ></textarea>
                        </div>
                        <Button className="w-full">Envoyer</Button>
                      </div>
                    </div>
                  </div>
                </CardContent>
              </Card>
            </TabsContent>
          </Tabs>
        </div>
      </main>
    </div>
  )
}
