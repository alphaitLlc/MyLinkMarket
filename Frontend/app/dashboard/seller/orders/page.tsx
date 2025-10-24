"use client"

import { useState } from "react"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Button } from "@/components/ui/button"
import { Badge } from "@/components/ui/badge"
import { Input } from "@/components/ui/input"
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select"
import { Search, Download, Eye, Package, Truck, CheckCircle, Clock, AlertCircle, ArrowLeft } from "lucide-react"
import Link from "next/link"
import { Header } from "@/components/header"
import { useStore } from "@/lib/store"

const mockOrders = [
  {
    id: "CMD-001",
    date: "2024-01-15",
    supplier: "TechSupply Co",
    products: [
      { name: "Smartphone Samsung Galaxy", quantity: 2, price: 299 },
      { name: "Casque Bluetooth", quantity: 1, price: 45 },
    ],
    total: 643,
    status: "delivered",
    profit: 128,
    trackingNumber: "FR123456789",
    estimatedDelivery: "2024-01-18",
    shippingAddress: "123 Rue de la Paix, 75001 Paris",
  },
  {
    id: "CMD-002",
    date: "2024-01-14",
    supplier: "SportGear Ltd",
    products: [
      { name: "Chaussures Nike Air Max", quantity: 1, price: 89 },
      { name: "Sac de sport", quantity: 1, price: 35 },
    ],
    total: 124,
    status: "shipped",
    profit: 25,
    trackingNumber: "FR987654321",
    estimatedDelivery: "2024-01-17",
    shippingAddress: "456 Avenue des Sports, 69000 Lyon",
  },
  {
    id: "CMD-003",
    date: "2024-01-13",
    supplier: "AudioTech",
    products: [{ name: "Casque Audio Premium", quantity: 3, price: 45 }],
    total: 135,
    status: "processing",
    profit: 27,
    trackingNumber: null,
    estimatedDelivery: "2024-01-19",
    shippingAddress: "789 Boulevard Tech, 13000 Marseille",
  },
  {
    id: "CMD-004",
    date: "2024-01-12",
    supplier: "FashionHub",
    products: [
      { name: "Veste d'Hiver", quantity: 2, price: 75 },
      { name: "Pantalon", quantity: 1, price: 45 },
    ],
    total: 195,
    status: "cancelled",
    profit: 0,
    trackingNumber: null,
    estimatedDelivery: null,
    shippingAddress: "321 Rue Mode, 33000 Bordeaux",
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
    case "cancelled":
      return "bg-red-100 text-red-800"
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
    case "cancelled":
      return "Annulé"
    default:
      return status
  }
}

const getStatusIcon = (status: string) => {
  switch (status) {
    case "delivered":
      return <CheckCircle className="h-4 w-4" />
    case "shipped":
      return <Truck className="h-4 w-4" />
    case "processing":
      return <Clock className="h-4 w-4" />
    case "cancelled":
      return <AlertCircle className="h-4 w-4" />
    default:
      return <Package className="h-4 w-4" />
  }
}

export default function SellerOrdersPage() {
  const { orders: storeOrders } = useStore()
  const allOrders = [...storeOrders, ...mockOrders]

  const [searchTerm, setSearchTerm] = useState("")
  const [statusFilter, setStatusFilter] = useState("all")
  const [selectedOrder, setSelectedOrder] = useState<any>(null)

  const filteredOrders = allOrders.filter((order) => {
    const matchesSearch =
      order.id.toLowerCase().includes(searchTerm.toLowerCase()) ||
      order.supplier.toLowerCase().includes(searchTerm.toLowerCase())
    const matchesStatus = statusFilter === "all" || order.status === statusFilter
    return matchesSearch && matchesStatus
  })

  const ordersByStatus = {
    all: allOrders.length,
    processing: allOrders.filter((o) => o.status === "processing").length,
    shipped: allOrders.filter((o) => o.status === "shipped").length,
    delivered: allOrders.filter((o) => o.status === "delivered").length,
    cancelled: allOrders.filter((o) => o.status === "cancelled").length,
  }

  return (
    <div className="min-h-screen bg-gray-50">
      <Header />

      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div className="mb-6">
          <Link href="/dashboard/seller" className="inline-flex items-center text-blue-600 hover:text-blue-700">
            <ArrowLeft className="h-4 w-4 mr-2" />
            Retour au dashboard
          </Link>
        </div>

        <div className="mb-8">
          <h1 className="text-3xl font-bold text-gray-900">Gestion des commandes</h1>
          <p className="text-gray-600">Suivez et gérez toutes vos commandes</p>
        </div>

        {/* Stats Cards */}
        <div className="grid grid-cols-1 md:grid-cols-5 gap-4 mb-8">
          <Card>
            <CardContent className="p-4">
              <div className="text-center">
                <p className="text-2xl font-bold text-blue-600">{ordersByStatus.all}</p>
                <p className="text-sm text-gray-600">Total</p>
              </div>
            </CardContent>
          </Card>
          <Card>
            <CardContent className="p-4">
              <div className="text-center">
                <p className="text-2xl font-bold text-yellow-600">{ordersByStatus.processing}</p>
                <p className="text-sm text-gray-600">En cours</p>
              </div>
            </CardContent>
          </Card>
          <Card>
            <CardContent className="p-4">
              <div className="text-center">
                <p className="text-2xl font-bold text-blue-600">{ordersByStatus.shipped}</p>
                <p className="text-sm text-gray-600">Expédiées</p>
              </div>
            </CardContent>
          </Card>
          <Card>
            <CardContent className="p-4">
              <div className="text-center">
                <p className="text-2xl font-bold text-green-600">{ordersByStatus.delivered}</p>
                <p className="text-sm text-gray-600">Livrées</p>
              </div>
            </CardContent>
          </Card>
          <Card>
            <CardContent className="p-4">
              <div className="text-center">
                <p className="text-2xl font-bold text-red-600">{ordersByStatus.cancelled}</p>
                <p className="text-sm text-gray-600">Annulées</p>
              </div>
            </CardContent>
          </Card>
        </div>

        {/* Filters */}
        <Card className="mb-6">
          <CardContent className="p-6">
            <div className="flex flex-col md:flex-row gap-4">
              <div className="flex-1 relative">
                <Search className="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 h-4 w-4" />
                <Input
                  placeholder="Rechercher par numéro de commande ou fournisseur..."
                  className="pl-10"
                  value={searchTerm}
                  onChange={(e) => setSearchTerm(e.target.value)}
                />
              </div>
              <Select value={statusFilter} onValueChange={setStatusFilter}>
                <SelectTrigger className="w-full md:w-48">
                  <SelectValue placeholder="Filtrer par statut" />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="all">Tous les statuts</SelectItem>
                  <SelectItem value="processing">En cours</SelectItem>
                  <SelectItem value="shipped">Expédiées</SelectItem>
                  <SelectItem value="delivered">Livrées</SelectItem>
                  <SelectItem value="cancelled">Annulées</SelectItem>
                </SelectContent>
              </Select>
              <Button variant="outline">
                <Download className="h-4 w-4 mr-2" />
                Exporter
              </Button>
            </div>
          </CardContent>
        </Card>

        {/* Orders List */}
        <Card>
          <CardHeader>
            <CardTitle>Commandes ({filteredOrders.length})</CardTitle>
          </CardHeader>
          <CardContent>
            <div className="space-y-4">
              {filteredOrders.map((order) => (
                <div key={order.id} className="border rounded-lg p-4 hover:bg-gray-50 transition-colors">
                  <div className="flex items-center justify-between mb-4">
                    <div className="flex items-center space-x-4">
                      <div>
                        <h3 className="font-semibold">{order.id}</h3>
                        <p className="text-sm text-gray-600">{order.date}</p>
                      </div>
                      <Badge className={getStatusColor(order.status)}>
                        {getStatusIcon(order.status)}
                        <span className="ml-1">{getStatusText(order.status)}</span>
                      </Badge>
                    </div>
                    <div className="text-right">
                      <p className="font-semibold">{order.total}€</p>
                      {order.profit > 0 && <p className="text-sm text-green-600">+{order.profit}€ profit</p>}
                    </div>
                  </div>

                  <div className="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                    <div>
                      <p className="text-sm font-medium text-gray-600">Fournisseur</p>
                      <p className="text-sm">{order.supplier}</p>
                    </div>
                    <div>
                      <p className="text-sm font-medium text-gray-600">Produits</p>
                      <p className="text-sm">{order.products.length} article(s)</p>
                    </div>
                    <div>
                      <p className="text-sm font-medium text-gray-600">Livraison estimée</p>
                      <p className="text-sm">{order.estimatedDelivery || "N/A"}</p>
                    </div>
                  </div>

                  <div className="flex justify-between items-center">
                    <div className="flex space-x-2">
                      <Button variant="outline" size="sm" onClick={() => setSelectedOrder(order)}>
                        <Eye className="h-4 w-4 mr-1" />
                        Détails
                      </Button>
                      {order.trackingNumber && (
                        <Button variant="outline" size="sm">
                          <Truck className="h-4 w-4 mr-1" />
                          Suivre
                        </Button>
                      )}
                    </div>
                    {order.status === "processing" && <Button size="sm">Contacter fournisseur</Button>}
                  </div>
                </div>
              ))}
            </div>

            {filteredOrders.length === 0 && (
              <div className="text-center py-8">
                <Package className="h-16 w-16 mx-auto text-gray-300 mb-4" />
                <h3 className="text-lg font-semibold mb-2">Aucune commande trouvée</h3>
                <p className="text-gray-600">Modifiez vos critères de recherche ou créez une nouvelle commande</p>
              </div>
            )}
          </CardContent>
        </Card>

        {/* Order Details Modal */}
        {selectedOrder && (
          <div className="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50">
            <Card className="w-full max-w-2xl max-h-[90vh] overflow-y-auto">
              <CardHeader>
                <div className="flex justify-between items-center">
                  <CardTitle>Détails de la commande {selectedOrder.id}</CardTitle>
                  <Button variant="ghost" onClick={() => setSelectedOrder(null)}>
                    ✕
                  </Button>
                </div>
              </CardHeader>
              <CardContent className="space-y-6">
                <div className="grid grid-cols-2 gap-4">
                  <div>
                    <p className="font-medium">Date de commande</p>
                    <p className="text-gray-600">{selectedOrder.date}</p>
                  </div>
                  <div>
                    <p className="font-medium">Statut</p>
                    <Badge className={getStatusColor(selectedOrder.status)}>
                      {getStatusText(selectedOrder.status)}
                    </Badge>
                  </div>
                  <div>
                    <p className="font-medium">Fournisseur</p>
                    <p className="text-gray-600">{selectedOrder.supplier}</p>
                  </div>
                  <div>
                    <p className="font-medium">Numéro de suivi</p>
                    <p className="text-gray-600">{selectedOrder.trackingNumber || "N/A"}</p>
                  </div>
                </div>

                <div>
                  <p className="font-medium mb-2">Adresse de livraison</p>
                  <p className="text-gray-600">{selectedOrder.shippingAddress}</p>
                </div>

                <div>
                  <p className="font-medium mb-4">Produits commandés</p>
                  <div className="space-y-2">
                    {selectedOrder.products.map((product: any, index: number) => (
                      <div key={index} className="flex justify-between items-center p-3 bg-gray-50 rounded">
                        <div>
                          <p className="font-medium">{product.name}</p>
                          <p className="text-sm text-gray-600">Quantité: {product.quantity}</p>
                        </div>
                        <p className="font-semibold">{product.price * product.quantity}€</p>
                      </div>
                    ))}
                  </div>
                </div>

                <div className="border-t pt-4">
                  <div className="flex justify-between items-center">
                    <span className="font-semibold">Total</span>
                    <span className="font-bold text-lg">{selectedOrder.total}€</span>
                  </div>
                  {selectedOrder.profit > 0 && (
                    <div className="flex justify-between items-center text-green-600">
                      <span>Profit estimé</span>
                      <span className="font-semibold">+{selectedOrder.profit}€</span>
                    </div>
                  )}
                </div>
              </CardContent>
            </Card>
          </div>
        )}
      </div>
    </div>
  )
}
