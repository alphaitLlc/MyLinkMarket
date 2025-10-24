"use client"

import { useState } from "react"
import { Header } from "@/components/header"
import { Button } from "@/components/ui/button"
import { Card, CardContent } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select"
import { Badge } from "@/components/ui/badge"
import { Star, MapPin, Package, TrendingUp, CheckCircle, Filter, Search } from "lucide-react"
import Image from "next/image"
import Link from "next/link"

// Données simulées des fournisseurs
const suppliers = [
  {
    id: 1,
    name: "TechSupply Pro",
    logo: "/placeholder.svg?height=80&width=80",
    description: "Fournisseur leader d'électronique et accessoires tech avec plus de 5000 références.",
    rating: 4.8,
    reviews: 245,
    location: "Paris, France",
    categories: ["Électronique", "Accessoires", "Smartphones"],
    productsCount: 5240,
    verified: true,
    topSeller: true,
    responseTime: "< 2h",
  },
  {
    id: 2,
    name: "ElectroMarket",
    logo: "/placeholder.svg?height=80&width=80",
    description: "Spécialiste des composants électroniques et produits high-tech à prix compétitifs.",
    rating: 4.6,
    reviews: 189,
    location: "Lyon, France",
    categories: ["Électronique", "Composants", "Audio"],
    productsCount: 3180,
    verified: true,
    topSeller: false,
    responseTime: "< 4h",
  },
  {
    id: 3,
    name: "GadgetWorld",
    logo: "/placeholder.svg?height=80&width=80",
    description: "Importateur direct de gadgets innovants et accessoires tendance du monde entier.",
    rating: 4.5,
    reviews: 156,
    location: "Marseille, France",
    categories: ["Gadgets", "Accessoires", "Maison connectée"],
    productsCount: 2750,
    verified: true,
    topSeller: true,
    responseTime: "< 3h",
  },
  {
    id: 4,
    name: "SmartDevice",
    logo: "/placeholder.svg?height=80&width=80",
    description: "Fournisseur spécialisé en objets connectés et solutions domotiques professionnelles.",
    rating: 4.7,
    reviews: 203,
    location: "Bordeaux, France",
    categories: ["Domotique", "Objets connectés", "Sécurité"],
    productsCount: 1890,
    verified: true,
    topSeller: false,
    responseTime: "< 5h",
  },
  {
    id: 5,
    name: "AudioVision Plus",
    logo: "/placeholder.svg?height=80&width=80",
    description: "Expert en solutions audio-visuelles professionnelles et grand public.",
    rating: 4.4,
    reviews: 132,
    location: "Toulouse, France",
    categories: ["Audio", "Vidéo", "Home Cinema"],
    productsCount: 2340,
    verified: true,
    topSeller: false,
    responseTime: "< 6h",
  },
  {
    id: 6,
    name: "InnoTech Distribution",
    logo: "/placeholder.svg?height=80&width=80",
    description: "Distributeur de produits technologiques innovants pour professionnels et revendeurs.",
    rating: 4.9,
    reviews: 278,
    location: "Lille, France",
    categories: ["Électronique", "Informatique", "Réseaux"],
    productsCount: 4120,
    verified: true,
    topSeller: true,
    responseTime: "< 1h",
  },
]

// Catégories disponibles
const categories = [
  "Toutes catégories",
  "Électronique",
  "Accessoires",
  "Smartphones",
  "Composants",
  "Audio",
  "Vidéo",
  "Gadgets",
  "Maison connectée",
  "Domotique",
  "Sécurité",
  "Informatique",
  "Réseaux",
  "Home Cinema",
]

export default function SuppliersPage() {
  const [searchTerm, setSearchTerm] = useState("")
  const [selectedCategory, setSelectedCategory] = useState("Toutes catégories")
  const [sortBy, setSortBy] = useState("rating")
  const [filterVerified, setFilterVerified] = useState(true)

  // Filtrer et trier les fournisseurs
  const filteredSuppliers = suppliers
    .filter((supplier) => {
      // Filtre par terme de recherche
      const matchesSearch =
        supplier.name.toLowerCase().includes(searchTerm.toLowerCase()) ||
        supplier.description.toLowerCase().includes(searchTerm.toLowerCase())

      // Filtre par catégorie
      const matchesCategory = selectedCategory === "Toutes catégories" || supplier.categories.includes(selectedCategory)

      // Filtre par vérification
      const matchesVerification = !filterVerified || supplier.verified

      return matchesSearch && matchesCategory && matchesVerification
    })
    .sort((a, b) => {
      // Tri
      if (sortBy === "rating") {
        return b.rating - a.rating
      } else if (sortBy === "products") {
        return b.productsCount - a.productsCount
      } else if (sortBy === "reviews") {
        return b.reviews - a.reviews
      }
      return 0
    })

  return (
    <div className="min-h-screen bg-gray-50">
      <Header />

      <main className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        {/* En-tête de la page */}
        <div className="mb-8">
          <h1 className="text-3xl font-bold text-gray-900">Fournisseurs</h1>
          <p className="text-gray-600 mt-2">
            Découvrez notre réseau de fournisseurs vérifiés et trouvez les meilleurs partenaires pour votre activité
          </p>
        </div>

        {/* Filtres et recherche */}
        <div className="bg-white p-4 rounded-lg shadow-sm mb-6">
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            {/* Recherche */}
            <div className="relative">
              <Search className="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-gray-400" />
              <Input
                placeholder="Rechercher un fournisseur..."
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
                <SelectItem value="rating">Meilleure note</SelectItem>
                <SelectItem value="products">Nombre de produits</SelectItem>
                <SelectItem value="reviews">Nombre d'avis</SelectItem>
              </SelectContent>
            </Select>

            {/* Filtres supplémentaires */}
            <div className="flex items-center space-x-2">
              <Button
                variant={filterVerified ? "default" : "outline"}
                onClick={() => setFilterVerified(!filterVerified)}
                className="flex items-center"
              >
                <Filter className="h-4 w-4 mr-2" />
                Fournisseurs vérifiés
              </Button>
            </div>
          </div>
        </div>

        {/* Liste des fournisseurs */}
        <div className="grid grid-cols-1 gap-6">
          {filteredSuppliers.map((supplier) => (
            <Card key={supplier.id} className="overflow-hidden">
              <CardContent className="p-0">
                <div className="flex flex-col md:flex-row">
                  {/* Logo et infos de base */}
                  <div className="p-6 flex flex-col md:flex-row items-center md:space-x-6 bg-white border-b md:border-b-0 md:border-r border-gray-100">
                    <div className="mb-4 md:mb-0 flex-shrink-0">
                      <Image
                        src={supplier.logo || "/placeholder.svg"}
                        alt={supplier.name}
                        width={80}
                        height={80}
                        className="rounded-lg"
                      />
                    </div>
                    <div className="text-center md:text-left">
                      <div className="flex flex-col md:flex-row md:items-center md:space-x-2">
                        <h2 className="text-xl font-bold text-gray-900">{supplier.name}</h2>
                        {supplier.verified && (
                          <Badge
                            variant="secondary"
                            className="bg-blue-100 text-blue-800 inline-flex items-center mt-1 md:mt-0"
                          >
                            <CheckCircle className="h-3 w-3 mr-1" /> Vérifié
                          </Badge>
                        )}
                        {supplier.topSeller && (
                          <Badge
                            variant="secondary"
                            className="bg-amber-100 text-amber-800 inline-flex items-center mt-1 md:mt-0"
                          >
                            <TrendingUp className="h-3 w-3 mr-1" /> Top vendeur
                          </Badge>
                        )}
                      </div>
                      <div className="flex items-center justify-center md:justify-start mt-2">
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
                      </div>
                      <div className="flex items-center justify-center md:justify-start mt-2 text-sm text-gray-500">
                        <MapPin className="h-4 w-4 mr-1" />
                        {supplier.location}
                      </div>
                    </div>
                  </div>

                  {/* Description et détails */}
                  <div className="flex-1 p-6 bg-gray-50">
                    <p className="text-gray-700 mb-4">{supplier.description}</p>
                    <div className="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                      <div className="flex items-center">
                        <Package className="h-5 w-5 text-blue-600 mr-2" />
                        <div>
                          <p className="text-sm text-gray-500">Produits</p>
                          <p className="font-medium">{supplier.productsCount}</p>
                        </div>
                      </div>
                      <div className="flex items-center">
                        <TrendingUp className="h-5 w-5 text-green-600 mr-2" />
                        <div>
                          <p className="text-sm text-gray-500">Temps de réponse</p>
                          <p className="font-medium">{supplier.responseTime}</p>
                        </div>
                      </div>
                      <div>
                        <p className="text-sm text-gray-500 mb-1">Catégories</p>
                        <div className="flex flex-wrap gap-2">
                          {supplier.categories.map((category) => (
                            <Badge key={category} variant="outline" className="bg-white">
                              {category}
                            </Badge>
                          ))}
                        </div>
                      </div>
                    </div>
                    <div className="flex flex-col sm:flex-row sm:justify-end gap-3">
                      <Button variant="outline">Contacter</Button>
                      <Link href={`/suppliers/${supplier.id}`}>
                        <Button>Voir les produits</Button>
                      </Link>
                    </div>
                  </div>
                </div>
              </CardContent>
            </Card>
          ))}
        </div>

        {filteredSuppliers.length === 0 && (
          <div className="text-center py-12">
            <p className="text-gray-500">Aucun fournisseur ne correspond à vos critères de recherche.</p>
            <Button
              variant="outline"
              className="mt-4"
              onClick={() => {
                setSearchTerm("")
                setSelectedCategory("Toutes catégories")
                setFilterVerified(false)
              }}
            >
              Réinitialiser les filtres
            </Button>
          </div>
        )}
      </main>
    </div>
  )
}
