"use client"

import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { Button } from "@/components/ui/button"
import { Badge } from "@/components/ui/badge"
import { Progress } from "@/components/ui/progress"
import { ShoppingCart, TrendingUp, Heart, MessageCircle, Package, Eye, Plus, Filter, Download } from "lucide-react"
import Link from "next/link"
import Image from "next/image"

const stats = [
  {
    title: "Commandes ce mois",
    value: "24",
    change: "+12%",
    icon: ShoppingCart,
    color: "text-blue-600",
  },
  {
    title: "Chiffre d'affaires",
    value: "3,240€",
    change: "+8%",
    icon: TrendingUp,
    color: "text-green-600",
  },
  {
    title: "Produits favoris",
    value: "156",
    change: "+23",
    icon: Heart,
    color: "text-red-600",
  },
  {
    title: "Messages non lus",
    value: "7",
    change: "3 nouveaux",
    icon: MessageCircle,
    color: "text-purple-600",
  },
]

const recentOrders = [
  {
    id: "CMD-001",
    date: "2024-01-15",
    supplier: "TechSupply Co",
    products: 3,
    total: 450,
    status: "delivered",
    profit: 90,
  },
  {
    id: "CMD-002",
    date: "2024-01-14",
    supplier: "SportGear Ltd",
    products: 2,
    total: 180,
    status: "shipped",
    profit: 36,
  },
  {
    id: "CMD-003",
    date: "2024-01-13",
    supplier: "AudioTech",
    products: 1,
    total: 65,
    status: "processing",
    profit: 13,
  },
  {
    id: "CMD-004",
    date: "2024-01-12",
    supplier: "FashionHub",
    products: 4,
    total: 320,
    status: "delivered",
    profit: 64,
  },
]

const favoriteProducts = [
  {
    id: 1,
    name: "Smartphone Samsung Galaxy",
    supplier: "TechSupply Co",
    price: 299,
    image: "/placeholder.svg?height=80&width=80",
    stock: 25,
    views: 1240,
  },
  {
    id: 2,
    name: "Casque Audio Bluetooth",
    supplier: "AudioTech",
    price: 45,
    image: "/placeholder.svg?height=80&width=80",
    stock: 30,
    views: 890,
  },
  {
    id: 3,
    name: "Chaussures de Sport Nike",
    supplier: "SportGear Ltd",
    price: 89,
    image: "/placeholder.svg?height=80&width=80",
    stock: 50,
    views: 650,
  },
]

const getStatusColor = (status: string) => {
  switch (status) {
    case "delivered":
      return "bg-green-100 text-green-800"
    case "shipped":
      return "bg-blue-100 text-blue-800"
    case "processing":
      return "bg-yellow-100 text-yellow-800"
    default:
      return "bg-gray-100 text-gray-800"
  }
}

const getStatusText = (status: string) => {
  switch (status) {
    case "delivered":
      return "Livré"
    case "shipped":
      return "Expédié"
    case "processing":
      return "En cours"
    default:
      return status
  }
}

export default function SellerDashboard() {
  return (
    <div className="min-h-screen bg-gray-50">
      {/* Header */}
      <header className="bg-white shadow-sm border-b">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="flex justify-between items-center h-16">
            <div className="flex items-center space-x-4">
              <Link href="/" className="text-2xl font-bold text-blue-600">
                Linkmarket
              </Link>
              <Badge variant="secondary">Vendeur</Badge>
            </div>
            <div className="flex items-center space-x-4">
              <Button variant="outline" size="sm">
                <MessageCircle className="h-4 w-4 mr-2" />
                Messages
              </Button>
              <Link href="/orders/new">
                <Button size="sm">
                  <Plus className="h-4 w-4 mr-2" />
                  Nouvelle commande
                </Button>
              </Link>
            </div>
          </div>
        </div>
      </header>

      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        {/* Welcome Section */}
        <div className="mb-8">
          <h1 className="text-3xl font-bold text-gray-900">Tableau de bord vendeur</h1>
          <p className="text-gray-600">Bienvenue, gérez votre activité de revente</p>
        </div>

        {/* Stats Cards */}
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
          {stats.map((stat, index) => (
            <Card key={index}>
              <CardContent className="p-6">
                <div className="flex items-center justify-between">
                  <div>
                    <p className="text-sm font-medium text-gray-600">{stat.title}</p>
                    <p className="text-2xl font-bold text-gray-900">{stat.value}</p>
                    <p className="text-sm text-green-600">{stat.change}</p>
                  </div>
                  <stat.icon className={`h-8 w-8 ${stat.color}`} />
                </div>
              </CardContent>
            </Card>
          ))}
        </div>

        {/* Main Content */}
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-8">
          {/* Left Column */}
          <div className="lg:col-span-2 space-y-8">
            {/* Recent Orders */}
            <Card>
              <CardHeader>
                <div className="flex justify-between items-center">
                  <div>
                    <CardTitle>Commandes récentes</CardTitle>
                    <CardDescription>Vos dernières commandes passées</CardDescription>
                  </div>
                  <div className="flex space-x-2">
                    <Button variant="outline" size="sm">
                      <Filter className="h-4 w-4 mr-2" />
                      Filtrer
                    </Button>
                    <Button variant="outline" size="sm">
                      <Download className="h-4 w-4 mr-2" />
                      Exporter
                    </Button>
                  </div>
                </div>
              </CardHeader>
              <CardContent>
                <div className="space-y-4">
                  {recentOrders.map((order) => (
                    <div key={order.id} className="flex items-center justify-between p-4 border rounded-lg">
                      <div className="flex-1">
                        <div className="flex items-center space-x-4">
                          <div>
                            <p className="font-semibold">{order.id}</p>
                            <p className="text-sm text-gray-600">{order.date}</p>
                          </div>
                          <div>
                            <p className="text-sm font-medium">{order.supplier}</p>
                            <p className="text-sm text-gray-600">{order.products} produits</p>
                          </div>
                        </div>
                      </div>
                      <div className="flex items-center space-x-4">
                        <div className="text-right">
                          <p className="font-semibold">{order.total}€</p>
                          <p className="text-sm text-green-600">+{order.profit}€ profit</p>
                        </div>
                        <Badge className={getStatusColor(order.status)}>{getStatusText(order.status)}</Badge>
                      </div>
                    </div>
                  ))}
                </div>
                <div className="mt-6 text-center">
                  <Link href="/dashboard/seller/orders">
                    <Button variant="outline">Voir toutes les commandes</Button>
                  </Link>
                </div>
              </CardContent>
            </Card>

            {/* Performance Chart */}
            <Card>
              <CardHeader>
                <CardTitle>Performance mensuelle</CardTitle>
                <CardDescription>Évolution de vos ventes et profits</CardDescription>
              </CardHeader>
              <CardContent>
                <div className="space-y-4">
                  <div>
                    <div className="flex justify-between text-sm mb-2">
                      <span>Objectif mensuel</span>
                      <span>3,240€ / 5,000€</span>
                    </div>
                    <Progress value={65} className="h-2" />
                  </div>
                  <div>
                    <div className="flex justify-between text-sm mb-2">
                      <span>Commandes traitées</span>
                      <span>24 / 40</span>
                    </div>
                    <Progress value={60} className="h-2" />
                  </div>
                  <div>
                    <div className="flex justify-between text-sm mb-2">
                      <span>Taux de satisfaction</span>
                      <span>4.8 / 5.0</span>
                    </div>
                    <Progress value={96} className="h-2" />
                  </div>
                </div>
              </CardContent>
            </Card>
          </div>

          {/* Right Column */}
          <div className="space-y-8">
            {/* Favorite Products */}
            <Card>
              <CardHeader>
                <CardTitle>Produits favoris</CardTitle>
                <CardDescription>Vos produits les plus suivis</CardDescription>
              </CardHeader>
              <CardContent>
                <div className="space-y-4">
                  {favoriteProducts.map((product) => (
                    <div key={product.id} className="flex items-center space-x-3">
                      <Image
                        src={product.image || "/placeholder.svg"}
                        alt={product.name}
                        width={50}
                        height={50}
                        className="rounded-lg"
                      />
                      <div className="flex-1 min-w-0">
                        <p className="text-sm font-medium truncate">{product.name}</p>
                        <p className="text-xs text-gray-600">{product.supplier}</p>
                        <div className="flex items-center space-x-2 mt-1">
                          <span className="text-sm font-semibold text-blue-600">{product.price}€</span>
                          <div className="flex items-center text-xs text-gray-500">
                            <Eye className="h-3 w-3 mr-1" />
                            {product.views}
                          </div>
                        </div>
                      </div>
                      <Badge variant="outline" className="text-xs">
                        Stock: {product.stock}
                      </Badge>
                    </div>
                  ))}
                </div>
                <div className="mt-4">
                  <Link href="/marketplace">
                    <Button variant="outline" size="sm" className="w-full">
                      Découvrir plus de produits
                    </Button>
                  </Link>
                </div>
              </CardContent>
            </Card>

            {/* Quick Actions */}
            <Card>
              <CardHeader>
                <CardTitle>Actions rapides</CardTitle>
              </CardHeader>
              <CardContent>
                <div className="space-y-3">
                  <Link href="/marketplace">
                    <Button variant="outline" className="w-full justify-start">
                      <Package className="h-4 w-4 mr-2" />
                      Parcourir les produits
                    </Button>
                  </Link>
                  <Link href="/dashboard/seller/orders">
                    <Button variant="outline" className="w-full justify-start">
                      <ShoppingCart className="h-4 w-4 mr-2" />
                      Gérer les commandes
                    </Button>
                  </Link>
                  <Link href="/dashboard/seller/messages">
                    <Button variant="outline" className="w-full justify-start">
                      <MessageCircle className="h-4 w-4 mr-2" />
                      Messages fournisseurs
                    </Button>
                  </Link>
                  <Link href="/dashboard/seller/analytics">
                    <Button variant="outline" className="w-full justify-start">
                      <TrendingUp className="h-4 w-4 mr-2" />
                      Analyses détaillées
                    </Button>
                  </Link>
                </div>
              </CardContent>
            </Card>

            {/* Tips */}
            <Card>
              <CardHeader>
                <CardTitle>Conseils du jour</CardTitle>
              </CardHeader>
              <CardContent>
                <div className="space-y-3">
                  <div className="p-3 bg-blue-50 rounded-lg">
                    <p className="text-sm font-medium text-blue-800">💡 Astuce</p>
                    <p className="text-sm text-blue-700">
                      Contactez directement les fournisseurs pour négocier de meilleurs prix sur les gros volumes.
                    </p>
                  </div>
                  <div className="p-3 bg-green-50 rounded-lg">
                    <p className="text-sm font-medium text-green-800">⭐ Recommandation</p>
                    <p className="text-sm text-green-700">
                      Les produits électroniques sont très demandés ce mois-ci. Explorez cette catégorie !
                    </p>
                  </div>
                </div>
              </CardContent>
            </Card>
          </div>
        </div>
      </div>
    </div>
  )
}
