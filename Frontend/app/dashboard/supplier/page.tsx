"use client"

import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { Button } from "@/components/ui/button"
import { Badge } from "@/components/ui/badge"
import { Progress } from "@/components/ui/progress"
import { Package, TrendingUp, ShoppingCart, MessageCircle, Plus, BarChart3, Star } from "lucide-react"
import Link from "next/link"
import Image from "next/image"

const stats = [
  {
    title: "Produits actifs",
    value: "48",
    change: "+3 ce mois",
    icon: Package,
    color: "text-blue-600",
  },
  {
    title: "Commandes reçues",
    value: "127",
    change: "+18%",
    icon: ShoppingCart,
    color: "text-green-600",
  },
  {
    title: "Chiffre d'affaires",
    value: "12,450€",
    change: "+24%",
    icon: TrendingUp,
    color: "text-purple-600",
  },
  {
    title: "Messages vendeurs",
    value: "12",
    change: "5 non lus",
    icon: MessageCircle,
    color: "text-orange-600",
  },
]

const recentOrders = [
  {
    id: "CMD-S001",
    date: "2024-01-15",
    buyer: "TechReseller Pro",
    products: ["Smartphone Samsung", "Casque Bluetooth"],
    quantity: 5,
    total: 1450,
    status: "processing",
  },
  {
    id: "CMD-S002",
    date: "2024-01-14",
    buyer: "ElectroShop",
    products: ["Montre connectée"],
    quantity: 2,
    total: 398,
    status: "shipped",
  },
  {
    id: "CMD-S003",
    date: "2024-01-13",
    buyer: "GadgetWorld",
    products: ["Casque Audio", "Chargeur"],
    quantity: 8,
    total: 520,
    status: "delivered",
  },
]

const topProducts = [
  {
    id: 1,
    name: "Smartphone Samsung Galaxy S24",
    image: "/placeholder.svg?height=60&width=60",
    price: 299,
    stock: 25,
    sold: 45,
    views: 1240,
    rating: 4.8,
  },
  {
    id: 2,
    name: "Casque Audio Bluetooth Premium",
    image: "/placeholder.svg?height=60&width=60",
    price: 45,
    stock: 30,
    sold: 67,
    views: 890,
    rating: 4.7,
  },
  {
    id: 3,
    name: "Montre Connectée Apple Watch",
    image: "/placeholder.svg?height=60&width=60",
    price: 199,
    stock: 15,
    sold: 23,
    views: 650,
    rating: 4.9,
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

export default function SupplierDashboard() {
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
              <Badge variant="secondary" className="bg-green-100 text-green-800">
                Fournisseur
              </Badge>
            </div>
            <div className="flex items-center space-x-4">
              <Button variant="outline" size="sm">
                <MessageCircle className="h-4 w-4 mr-2" />
                Messages
              </Button>
              <Button size="sm">
                <Plus className="h-4 w-4 mr-2" />
                Ajouter produit
              </Button>
            </div>
          </div>
        </div>
      </header>

      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        {/* Welcome Section */}
        <div className="mb-8">
          <h1 className="text-3xl font-bold text-gray-900">Tableau de bord fournisseur</h1>
          <p className="text-gray-600">Gérez vos produits et commandes</p>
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
                    <CardDescription>Commandes reçues de vos acheteurs</CardDescription>
                  </div>
                  <Link href="/dashboard/supplier/orders">
                    <Button variant="outline" size="sm">
                      Voir tout
                    </Button>
                  </Link>
                </div>
              </CardHeader>
              <CardContent>
                <div className="space-y-4">
                  {recentOrders.map((order) => (
                    <div key={order.id} className="flex items-center justify-between p-4 border rounded-lg">
                      <div className="flex-1">
                        <div className="flex items-center justify-between mb-2">
                          <div>
                            <p className="font-semibold">{order.id}</p>
                            <p className="text-sm text-gray-600">{order.buyer}</p>
                          </div>
                          <Badge className={getStatusColor(order.status)}>{getStatusText(order.status)}</Badge>
                        </div>
                        <div className="text-sm text-gray-600">
                          <p>{order.products.join(", ")}</p>
                          <div className="flex justify-between items-center mt-2">
                            <span>Quantité: {order.quantity}</span>
                            <span className="font-semibold text-gray-900">{order.total}€</span>
                          </div>
                        </div>
                      </div>
                    </div>
                  ))}
                </div>
              </CardContent>
            </Card>

            {/* Performance Metrics */}
            <Card>
              <CardHeader>
                <CardTitle>Performance ce mois</CardTitle>
                <CardDescription>Indicateurs clés de votre activité</CardDescription>
              </CardHeader>
              <CardContent>
                <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                  <div>
                    <div className="flex justify-between text-sm mb-2">
                      <span>Objectif de ventes</span>
                      <span>12,450€ / 15,000€</span>
                    </div>
                    <Progress value={83} className="h-2 mb-4" />

                    <div className="flex justify-between text-sm mb-2">
                      <span>Commandes traitées</span>
                      <span>127 / 150</span>
                    </div>
                    <Progress value={85} className="h-2" />
                  </div>

                  <div>
                    <div className="flex justify-between text-sm mb-2">
                      <span>Taux de satisfaction</span>
                      <span>4.8 / 5.0</span>
                    </div>
                    <Progress value={96} className="h-2 mb-4" />

                    <div className="flex justify-between text-sm mb-2">
                      <span>Temps de réponse moyen</span>
                      <span>2h / 4h</span>
                    </div>
                    <Progress value={50} className="h-2" />
                  </div>
                </div>
              </CardContent>
            </Card>
          </div>

          {/* Right Column */}
          <div className="space-y-8">
            {/* Top Products */}
            <Card>
              <CardHeader>
                <CardTitle>Produits les plus vendus</CardTitle>
                <CardDescription>Vos meilleures performances</CardDescription>
              </CardHeader>
              <CardContent>
                <div className="space-y-4">
                  {topProducts.map((product, index) => (
                    <div key={product.id} className="flex items-center space-x-3">
                      <div className="flex-shrink-0">
                        <span className="inline-flex items-center justify-center w-6 h-6 bg-blue-100 text-blue-800 text-xs font-medium rounded-full">
                          {index + 1}
                        </span>
                      </div>
                      <Image
                        src={product.image || "/placeholder.svg"}
                        alt={product.name}
                        width={50}
                        height={50}
                        className="rounded-lg"
                      />
                      <div className="flex-1 min-w-0">
                        <p className="text-sm font-medium truncate">{product.name}</p>
                        <div className="flex items-center space-x-2 mt-1">
                          <span className="text-sm font-semibold text-green-600">{product.price}€</span>
                          <div className="flex items-center text-xs text-gray-500">
                            <Star className="h-3 w-3 mr-1 fill-yellow-400 text-yellow-400" />
                            {product.rating}
                          </div>
                        </div>
                        <div className="flex justify-between text-xs text-gray-500 mt-1">
                          <span>Vendus: {product.sold}</span>
                          <span>Stock: {product.stock}</span>
                        </div>
                      </div>
                    </div>
                  ))}
                </div>
                <div className="mt-4">
                  <Link href="/dashboard/supplier/products">
                    <Button variant="outline" size="sm" className="w-full">
                      Gérer tous les produits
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
                  <Link href="/dashboard/supplier/products/new">
                    <Button variant="outline" className="w-full justify-start">
                      <Plus className="h-4 w-4 mr-2" />
                      Ajouter un produit
                    </Button>
                  </Link>
                  <Link href="/dashboard/supplier/orders">
                    <Button variant="outline" className="w-full justify-start">
                      <ShoppingCart className="h-4 w-4 mr-2" />
                      Gérer les commandes
                    </Button>
                  </Link>
                  <Link href="/dashboard/supplier/messages">
                    <Button variant="outline" className="w-full justify-start">
                      <MessageCircle className="h-4 w-4 mr-2" />
                      Messages acheteurs
                    </Button>
                  </Link>
                  <Link href="/dashboard/supplier/analytics">
                    <Button variant="outline" className="w-full justify-start">
                      <BarChart3 className="h-4 w-4 mr-2" />
                      Analyses détaillées
                    </Button>
                  </Link>
                </div>
              </CardContent>
            </Card>

            {/* Business Insights */}
            <Card>
              <CardHeader>
                <CardTitle>Insights business</CardTitle>
              </CardHeader>
              <CardContent>
                <div className="space-y-3">
                  <div className="p-3 bg-green-50 rounded-lg">
                    <p className="text-sm font-medium text-green-800">📈 Tendance</p>
                    <p className="text-sm text-green-700">Vos ventes d'électronique ont augmenté de 24% ce mois-ci.</p>
                  </div>
                  <div className="p-3 bg-blue-50 rounded-lg">
                    <p className="text-sm font-medium text-blue-800">💡 Recommandation</p>
                    <p className="text-sm text-blue-700">
                      Considérez augmenter le stock de vos produits les plus demandés.
                    </p>
                  </div>
                  <div className="p-3 bg-orange-50 rounded-lg">
                    <p className="text-sm font-medium text-orange-800">⚠️ Attention</p>
                    <p className="text-sm text-orange-700">
                      3 produits ont un stock faible. Réapprovisionnez-vous bientôt.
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
