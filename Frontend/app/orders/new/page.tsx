"use client"

import { useState } from "react"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Button } from "@/components/ui/button"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { Textarea } from "@/components/ui/textarea"
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select"
import { Badge } from "@/components/ui/badge"
import { Separator } from "@/components/ui/separator"
import { Checkbox } from "@/components/ui/checkbox"
import { RadioGroup, RadioGroupItem } from "@/components/ui/radio-group"
import {
  ArrowLeft,
  Plus,
  Minus,
  Search,
  ShoppingCart,
  Package,
  Truck,
  CreditCard,
  MapPin,
  Calendar,
  Clock,
  Star,
  Trash2,
  CheckCircle,
  Info,
} from "lucide-react"
import Link from "next/link"
import Image from "next/image"
import { Header } from "@/components/header"
import { useStore } from "@/lib/store"

const mockSuppliers = [
  {
    id: 1,
    name: "TechSupply Co",
    rating: 4.8,
    location: "Paris, France",
    responseTime: "2h",
    verified: true,
    minOrder: 100,
    shippingCost: 15,
    paymentTerms: "30 jours",
  },
  {
    id: 2,
    name: "SportGear Ltd",
    rating: 4.6,
    location: "Lyon, France",
    responseTime: "4h",
    verified: true,
    minOrder: 200,
    shippingCost: 20,
    paymentTerms: "15 jours",
  },
  {
    id: 3,
    name: "AudioTech",
    rating: 4.7,
    location: "Marseille, France",
    responseTime: "1h",
    verified: false,
    minOrder: 50,
    shippingCost: 10,
    paymentTerms: "Immédiat",
  },
]

const shippingMethods = [
  {
    id: "standard",
    name: "Livraison Standard",
    description: "5-7 jours ouvrés",
    price: 15,
    icon: Package,
  },
  {
    id: "express",
    name: "Livraison Express",
    description: "2-3 jours ouvrés",
    price: 25,
    icon: Truck,
  },
  {
    id: "overnight",
    name: "Livraison 24h",
    description: "Livraison le lendemain",
    price: 45,
    icon: Clock,
  },
]

const paymentMethods = [
  {
    id: "card",
    name: "Carte bancaire",
    description: "Paiement immédiat sécurisé",
    icon: CreditCard,
  },
  {
    id: "transfer",
    name: "Virement bancaire",
    description: "Délai de traitement 1-2 jours",
    icon: "🏦",
  },
  {
    id: "terms",
    name: "Paiement à terme",
    description: "Selon les conditions du fournisseur",
    icon: Calendar,
  },
]

export default function NewOrderPage() {
  const { products, addNotification, createOrder, user } = useStore()
  const [step, setStep] = useState(1)
  const [selectedProducts, setSelectedProducts] = useState<any[]>([])
  const [selectedSupplier, setSelectedSupplier] = useState<any>(null)
  const [searchTerm, setSearchTerm] = useState("")
  const [orderData, setOrderData] = useState({
    shippingMethod: "standard",
    paymentMethod: "card",
    shippingAddress: {
      name: user?.name || "",
      company: user?.company || "",
      address: "123 Rue de la République",
      city: "Lyon",
      postalCode: "69001",
      country: "France",
      phone: user?.phone || "",
    },
    billingAddress: {
      name: user?.name || "",
      company: user?.company || "",
      address: "123 Rue de la République",
      city: "Lyon",
      postalCode: "69001",
      country: "France",
      phone: user?.phone || "",
    },
    notes: "",
    urgentDelivery: false,
    sameAsBilling: true,
  })

  const filteredProducts = products.filter(
    (product) =>
      product.name.toLowerCase().includes(searchTerm.toLowerCase()) ||
      product.supplier.toLowerCase().includes(searchTerm.toLowerCase()),
  )

  const groupedProducts = selectedProducts.reduce(
    (groups, product) => {
      const supplier = product.supplier
      if (!groups[supplier]) {
        groups[supplier] = []
      }
      groups[supplier].push(product)
      return groups
    },
    {} as Record<string, any[]>,
  )

  // Dans la fonction addProduct, modifier pour respecter la quantité minimale
  const addProduct = (product: any) => {
    const existingProduct = selectedProducts.find((p) => p.id === product.id)
    const minQty = product.minOrderQuantity || 1

    if (existingProduct) {
      setSelectedProducts(selectedProducts.map((p) => (p.id === product.id ? { ...p, quantity: p.quantity + 1 } : p)))
    } else {
      setSelectedProducts([...selectedProducts, { ...product, quantity: minQty }])
    }
    addNotification({
      type: "success",
      title: "Produit ajouté",
      message: `${product.name} ajouté à la commande (min: ${minQty})`,
    })
  }

  // Dans la fonction updateQuantity, ajouter la validation de quantité minimale
  const updateQuantity = (productId: number, quantity: number) => {
    const product = selectedProducts.find((p) => p.id === productId)
    const minQty = product?.minOrderQuantity || 1

    if (quantity < minQty) {
      setSelectedProducts(selectedProducts.filter((p) => p.id !== productId))
    } else {
      setSelectedProducts(
        selectedProducts.map((p) => (p.id === productId ? { ...p, quantity: Math.min(quantity, p.stock) } : p)),
      )
    }
  }

  const removeProduct = (productId: number) => {
    setSelectedProducts(selectedProducts.filter((p) => p.id !== productId))
    addNotification({
      type: "info",
      title: "Produit retiré",
      message: "Produit retiré de la commande",
    })
  }

  const calculateSubtotal = () => {
    return selectedProducts.reduce((total, product) => total + product.price * product.quantity, 0)
  }

  const calculateShipping = () => {
    const method = shippingMethods.find((m) => m.id === orderData.shippingMethod)
    return method ? method.price : 0
  }

  const calculateTotal = () => {
    return calculateSubtotal() + calculateShipping()
  }

  const handleNextStep = () => {
    if (step === 1 && selectedProducts.length === 0) {
      addNotification({
        type: "error",
        title: "Erreur",
        message: "Veuillez sélectionner au moins un produit",
      })
      return
    }

    // Ajouter cette validation pour le minimum de 12 articles
    if (step === 1) {
      const totalQuantity = selectedProducts.reduce((total, product) => total + product.quantity, 0)
      if (totalQuantity < 12) {
        addNotification({
          type: "error",
          title: "Commande insuffisante",
          message: `Votre commande doit contenir au minimum 12 articles. Vous en avez actuellement ${totalQuantity}.`,
        })
        return
      }
    }

    if (step === 2 && !selectedSupplier) {
      addNotification({
        type: "error",
        title: "Erreur",
        message: "Veuillez sélectionner un fournisseur",
      })
      return
    }
    setStep(step + 1)
  }

  const handlePreviousStep = () => {
    setStep(step - 1)
  }

  const handleSubmitOrder = () => {
    const orderItems = selectedProducts.map((product) => ({
      ...product,
      supplier: selectedSupplier?.name || product.supplier,
    }))

    createOrder(orderItems)

    addNotification({
      type: "success",
      title: "Commande créée",
      message: `Commande de ${calculateTotal()}€ créée avec succès`,
    })

    // Redirect to orders page
    window.location.href = "/dashboard/seller/orders"
  }

  const getStepIcon = (stepNumber: number) => {
    if (step > stepNumber) return <CheckCircle className="h-5 w-5 text-green-600" />
    if (step === stepNumber)
      return (
        <div className="h-5 w-5 bg-blue-600 rounded-full flex items-center justify-center text-white text-xs">
          {stepNumber}
        </div>
      )
    return (
      <div className="h-5 w-5 bg-gray-300 rounded-full flex items-center justify-center text-gray-600 text-xs">
        {stepNumber}
      </div>
    )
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
          <h1 className="text-3xl font-bold text-gray-900">Nouvelle commande</h1>
          <p className="text-gray-600">Créez une nouvelle commande auprès de vos fournisseurs</p>
        </div>

        {/* Progress Steps */}
        <Card className="mb-8">
          <CardContent className="p-6">
            <div className="flex items-center justify-between">
              <div className="flex items-center space-x-4">
                {getStepIcon(1)}
                <span className={`font-medium ${step >= 1 ? "text-gray-900" : "text-gray-500"}`}>
                  Sélection des produits
                </span>
              </div>
              <div className="flex-1 h-1 bg-gray-200 mx-4">
                <div className={`h-1 bg-blue-600 transition-all ${step > 1 ? "w-full" : "w-0"}`}></div>
              </div>
              <div className="flex items-center space-x-4">
                {getStepIcon(2)}
                <span className={`font-medium ${step >= 2 ? "text-gray-900" : "text-gray-500"}`}>
                  Choix du fournisseur
                </span>
              </div>
              <div className="flex-1 h-1 bg-gray-200 mx-4">
                <div className={`h-1 bg-blue-600 transition-all ${step > 2 ? "w-full" : "w-0"}`}></div>
              </div>
              <div className="flex items-center space-x-4">
                {getStepIcon(3)}
                <span className={`font-medium ${step >= 3 ? "text-gray-900" : "text-gray-500"}`}>
                  Livraison & Paiement
                </span>
              </div>
              <div className="flex-1 h-1 bg-gray-200 mx-4">
                <div className={`h-1 bg-blue-600 transition-all ${step > 3 ? "w-full" : "w-0"}`}></div>
              </div>
              <div className="flex items-center space-x-4">
                {getStepIcon(4)}
                <span className={`font-medium ${step >= 4 ? "text-gray-900" : "text-gray-500"}`}>Confirmation</span>
              </div>
            </div>
          </CardContent>
        </Card>

        <div className="grid grid-cols-1 lg:grid-cols-3 gap-8">
          {/* Main Content */}
          <div className="lg:col-span-2">
            {/* Step 1: Product Selection */}
            {step === 1 && (
              <Card>
                <CardHeader>
                  <CardTitle>Sélection des produits</CardTitle>
                  <div className="relative">
                    <Search className="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 h-4 w-4" />
                    <Input
                      placeholder="Rechercher des produits..."
                      className="pl-10"
                      value={searchTerm}
                      onChange={(e) => setSearchTerm(e.target.value)}
                    />
                  </div>
                </CardHeader>
                <CardContent>
                  <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                    {filteredProducts.map((product) => (
                      <div key={product.id} className="border rounded-lg p-4 hover:bg-gray-50">
                        <div className="flex items-center space-x-3">
                          <Image
                            src={product.image || "/placeholder.svg"}
                            alt={product.name}
                            width={60}
                            height={60}
                            className="rounded"
                          />
                          <div className="flex-1">
                            <h3 className="font-medium text-sm">{product.name}</h3>
                            <p className="text-blue-600 font-semibold">{product.price}€</p>
                            <div className="flex items-center justify-between text-xs text-gray-600">
                              <span>{product.supplier}</span>
                              <div className="flex items-center">
                                <Star className="h-3 w-3 mr-1 fill-yellow-400 text-yellow-400" />
                                {product.rating}
                              </div>
                            </div>
                            <Badge variant="outline" className="text-xs mt-1">
                              Stock: {product.stock}
                            </Badge>
                          </div>
                          <Button size="sm" onClick={() => addProduct(product)}>
                            <Plus className="h-4 w-4" />
                          </Button>
                        </div>
                      </div>
                    ))}
                  </div>
                </CardContent>
              </Card>
            )}

            {/* Step 2: Supplier Selection */}
            {step === 2 && (
              <Card>
                <CardHeader>
                  <CardTitle>Choix du fournisseur</CardTitle>
                  <p className="text-sm text-gray-600">Sélectionnez le fournisseur pour cette commande</p>
                </CardHeader>
                <CardContent>
                  <div className="space-y-4">
                    {mockSuppliers.map((supplier) => (
                      <div
                        key={supplier.id}
                        className={`border rounded-lg p-4 cursor-pointer transition-colors ${
                          selectedSupplier?.id === supplier.id ? "border-blue-500 bg-blue-50" : "hover:bg-gray-50"
                        }`}
                        onClick={() => setSelectedSupplier(supplier)}
                      >
                        <div className="flex items-center justify-between">
                          <div className="flex items-center space-x-3">
                            <div className="w-12 h-12 bg-gray-200 rounded-full flex items-center justify-center">
                              <Package className="h-6 w-6 text-gray-600" />
                            </div>
                            <div>
                              <div className="flex items-center space-x-2">
                                <h3 className="font-semibold">{supplier.name}</h3>
                                {supplier.verified && (
                                  <Badge className="bg-green-100 text-green-800 text-xs">Vérifié</Badge>
                                )}
                              </div>
                              <div className="flex items-center space-x-4 text-sm text-gray-600">
                                <div className="flex items-center">
                                  <Star className="h-3 w-3 mr-1 fill-yellow-400 text-yellow-400" />
                                  {supplier.rating}
                                </div>
                                <div className="flex items-center">
                                  <MapPin className="h-3 w-3 mr-1" />
                                  {supplier.location}
                                </div>
                                <div className="flex items-center">
                                  <Clock className="h-3 w-3 mr-1" />
                                  Répond en {supplier.responseTime}
                                </div>
                              </div>
                            </div>
                          </div>
                          <div className="text-right text-sm">
                            <p className="font-medium">Commande min: {supplier.minOrder}€</p>
                            <p className="text-gray-600">Livraison: {supplier.shippingCost}€</p>
                            <p className="text-gray-600">Paiement: {supplier.paymentTerms}</p>
                          </div>
                        </div>
                      </div>
                    ))}
                  </div>
                </CardContent>
              </Card>
            )}

            {/* Step 3: Shipping & Payment */}
            {step === 3 && (
              <div className="space-y-6">
                {/* Shipping Method */}
                <Card>
                  <CardHeader>
                    <CardTitle>Méthode de livraison</CardTitle>
                  </CardHeader>
                  <CardContent>
                    <RadioGroup
                      value={orderData.shippingMethod}
                      onValueChange={(value) => setOrderData({ ...orderData, shippingMethod: value })}
                    >
                      <div className="space-y-3">
                        {shippingMethods.map((method) => (
                          <div key={method.id} className="flex items-center space-x-3 p-3 border rounded-lg">
                            <RadioGroupItem value={method.id} id={method.id} />
                            <method.icon className="h-5 w-5 text-gray-600" />
                            <div className="flex-1">
                              <Label htmlFor={method.id} className="font-medium">
                                {method.name}
                              </Label>
                              <p className="text-sm text-gray-600">{method.description}</p>
                            </div>
                            <span className="font-semibold">{method.price}€</span>
                          </div>
                        ))}
                      </div>
                    </RadioGroup>
                  </CardContent>
                </Card>

                {/* Shipping Address */}
                <Card>
                  <CardHeader>
                    <CardTitle>Adresse de livraison</CardTitle>
                  </CardHeader>
                  <CardContent className="space-y-4">
                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                      <div>
                        <Label htmlFor="shipping-name">Nom complet</Label>
                        <Input
                          id="shipping-name"
                          value={orderData.shippingAddress.name}
                          onChange={(e) =>
                            setOrderData({
                              ...orderData,
                              shippingAddress: { ...orderData.shippingAddress, name: e.target.value },
                            })
                          }
                        />
                      </div>
                      <div>
                        <Label htmlFor="shipping-company">Entreprise</Label>
                        <Input
                          id="shipping-company"
                          value={orderData.shippingAddress.company}
                          onChange={(e) =>
                            setOrderData({
                              ...orderData,
                              shippingAddress: { ...orderData.shippingAddress, company: e.target.value },
                            })
                          }
                        />
                      </div>
                    </div>
                    <div>
                      <Label htmlFor="shipping-address">Adresse</Label>
                      <Textarea
                        id="shipping-address"
                        value={orderData.shippingAddress.address}
                        onChange={(e) =>
                          setOrderData({
                            ...orderData,
                            shippingAddress: { ...orderData.shippingAddress, address: e.target.value },
                          })
                        }
                      />
                    </div>
                    <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                      <div>
                        <Label htmlFor="shipping-city">Ville</Label>
                        <Input
                          id="shipping-city"
                          value={orderData.shippingAddress.city}
                          onChange={(e) =>
                            setOrderData({
                              ...orderData,
                              shippingAddress: { ...orderData.shippingAddress, city: e.target.value },
                            })
                          }
                        />
                      </div>
                      <div>
                        <Label htmlFor="shipping-postal">Code postal</Label>
                        <Input
                          id="shipping-postal"
                          value={orderData.shippingAddress.postalCode}
                          onChange={(e) =>
                            setOrderData({
                              ...orderData,
                              shippingAddress: { ...orderData.shippingAddress, postalCode: e.target.value },
                            })
                          }
                        />
                      </div>
                      <div>
                        <Label htmlFor="shipping-country">Pays</Label>
                        <Select
                          value={orderData.shippingAddress.country}
                          onValueChange={(value) =>
                            setOrderData({
                              ...orderData,
                              shippingAddress: { ...orderData.shippingAddress, country: value },
                            })
                          }
                        >
                          <SelectTrigger>
                            <SelectValue />
                          </SelectTrigger>
                          <SelectContent>
                            <SelectItem value="France">France</SelectItem>
                            <SelectItem value="Belgique">Belgique</SelectItem>
                            <SelectItem value="Suisse">Suisse</SelectItem>
                          </SelectContent>
                        </Select>
                      </div>
                    </div>
                  </CardContent>
                </Card>

                {/* Payment Method */}
                <Card>
                  <CardHeader>
                    <CardTitle>Méthode de paiement</CardTitle>
                  </CardHeader>
                  <CardContent>
                    <RadioGroup
                      value={orderData.paymentMethod}
                      onValueChange={(value) => setOrderData({ ...orderData, paymentMethod: value })}
                    >
                      <div className="space-y-3">
                        {paymentMethods.map((method) => (
                          <div key={method.id} className="flex items-center space-x-3 p-3 border rounded-lg">
                            <RadioGroupItem value={method.id} id={method.id} />
                            <div className="text-2xl">
                              {typeof method.icon === "string" ? method.icon : <method.icon className="h-5 w-5" />}
                            </div>
                            <div className="flex-1">
                              <Label htmlFor={method.id} className="font-medium">
                                {method.name}
                              </Label>
                              <p className="text-sm text-gray-600">{method.description}</p>
                            </div>
                          </div>
                        ))}
                      </div>
                    </RadioGroup>
                  </CardContent>
                </Card>

                {/* Order Notes */}
                <Card>
                  <CardHeader>
                    <CardTitle>Notes de commande</CardTitle>
                  </CardHeader>
                  <CardContent>
                    <Textarea
                      placeholder="Instructions spéciales, demandes particulières..."
                      value={orderData.notes}
                      onChange={(e) => setOrderData({ ...orderData, notes: e.target.value })}
                      rows={3}
                    />
                    <div className="flex items-center space-x-2 mt-4">
                      <Checkbox
                        id="urgent"
                        checked={orderData.urgentDelivery}
                        onCheckedChange={(checked) =>
                          setOrderData({ ...orderData, urgentDelivery: checked as boolean })
                        }
                      />
                      <Label htmlFor="urgent">Livraison urgente (+20€)</Label>
                    </div>
                  </CardContent>
                </Card>
              </div>
            )}

            {/* Step 4: Confirmation */}
            {step === 4 && (
              <Card>
                <CardHeader>
                  <CardTitle>Confirmation de commande</CardTitle>
                  <p className="text-sm text-gray-600">Vérifiez les détails de votre commande avant de la finaliser</p>
                </CardHeader>
                <CardContent className="space-y-6">
                  {/* Order Summary */}
                  <div>
                    <h3 className="font-semibold mb-4">Résumé de la commande</h3>
                    <div className="space-y-3">
                      {selectedProducts.map((product) => (
                        <div key={product.id} className="flex items-center justify-between p-3 bg-gray-50 rounded">
                          <div className="flex items-center space-x-3">
                            <Image
                              src={product.image || "/placeholder.svg"}
                              alt={product.name}
                              width={40}
                              height={40}
                              className="rounded"
                            />
                            <div>
                              <p className="font-medium text-sm">{product.name}</p>
                              <p className="text-xs text-gray-600">Quantité: {product.quantity}</p>
                            </div>
                          </div>
                          <p className="font-semibold">{(product.price * product.quantity).toFixed(2)}€</p>
                        </div>
                      ))}
                    </div>
                  </div>

                  {/* Supplier Info */}
                  {selectedSupplier && (
                    <div>
                      <h3 className="font-semibold mb-4">Fournisseur sélectionné</h3>
                      <div className="p-4 border rounded-lg">
                        <div className="flex items-center space-x-3">
                          <div className="w-10 h-10 bg-gray-200 rounded-full flex items-center justify-center">
                            <Package className="h-5 w-5 text-gray-600" />
                          </div>
                          <div>
                            <p className="font-semibold">{selectedSupplier.name}</p>
                            <div className="flex items-center space-x-2 text-sm text-gray-600">
                              <Star className="h-3 w-3 fill-yellow-400 text-yellow-400" />
                              <span>{selectedSupplier.rating}</span>
                              <span>•</span>
                              <span>{selectedSupplier.location}</span>
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                  )}

                  {/* Shipping & Payment Info */}
                  <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                      <h3 className="font-semibold mb-4">Livraison</h3>
                      <div className="p-4 border rounded-lg">
                        <p className="font-medium">
                          {shippingMethods.find((m) => m.id === orderData.shippingMethod)?.name}
                        </p>
                        <p className="text-sm text-gray-600 mb-2">
                          {shippingMethods.find((m) => m.id === orderData.shippingMethod)?.description}
                        </p>
                        <div className="text-sm">
                          <p>{orderData.shippingAddress.name}</p>
                          <p>{orderData.shippingAddress.company}</p>
                          <p>{orderData.shippingAddress.address}</p>
                          <p>
                            {orderData.shippingAddress.postalCode} {orderData.shippingAddress.city}
                          </p>
                          <p>{orderData.shippingAddress.country}</p>
                        </div>
                      </div>
                    </div>
                    <div>
                      <h3 className="font-semibold mb-4">Paiement</h3>
                      <div className="p-4 border rounded-lg">
                        <p className="font-medium">
                          {paymentMethods.find((m) => m.id === orderData.paymentMethod)?.name}
                        </p>
                        <p className="text-sm text-gray-600">
                          {paymentMethods.find((m) => m.id === orderData.paymentMethod)?.description}
                        </p>
                      </div>
                    </div>
                  </div>

                  {/* Special Instructions */}
                  {orderData.notes && (
                    <div>
                      <h3 className="font-semibold mb-4">Instructions spéciales</h3>
                      <div className="p-4 bg-gray-50 rounded-lg">
                        <p className="text-sm">{orderData.notes}</p>
                      </div>
                    </div>
                  )}

                  {/* Terms and Conditions */}
                  <div className="p-4 bg-blue-50 rounded-lg">
                    <div className="flex items-start space-x-2">
                      <Info className="h-5 w-5 text-blue-600 mt-0.5" />
                      <div className="text-sm">
                        <p className="font-medium text-blue-800">Conditions importantes :</p>
                        <ul className="list-disc list-inside text-blue-700 mt-2 space-y-1">
                          <li>Cette commande sera envoyée directement au fournisseur</li>
                          <li>Les délais de livraison peuvent varier selon la disponibilité</li>
                          <li>Vous recevrez une confirmation par email</li>
                          <li>Le paiement sera traité selon la méthode sélectionnée</li>
                        </ul>
                      </div>
                    </div>
                  </div>
                </CardContent>
              </Card>
            )}
          </div>

          {/* Order Summary Sidebar */}
          <div className="lg:col-span-1">
            <Card className="sticky top-8">
              <CardHeader>
                <CardTitle>Récapitulatif</CardTitle>
              </CardHeader>
              <CardContent className="space-y-4">
                {/* Selected Products */}
                {selectedProducts.length > 0 && (
                  <div>
                    <h4 className="font-medium mb-3">Produits sélectionnés ({selectedProducts.length})</h4>
                    <div className="mb-3 p-2 bg-blue-50 rounded-lg">
                      <div className="flex justify-between text-sm">
                        <span>Total articles:</span>
                        <span
                          className={`font-semibold ${
                            selectedProducts.reduce((total, product) => total + product.quantity, 0) >= 12
                              ? "text-green-600"
                              : "text-red-600"
                          }`}
                        >
                          {selectedProducts.reduce((total, product) => total + product.quantity, 0)} / 12 min
                        </span>
                      </div>
                      {selectedProducts.reduce((total, product) => total + product.quantity, 0) < 12 && (
                        <div className="text-xs text-red-600 mt-1">
                          Ajoutez {12 - selectedProducts.reduce((total, product) => total + product.quantity, 0)}{" "}
                          articles minimum
                        </div>
                      )}
                    </div>
                    <div className="space-y-2 max-h-60 overflow-y-auto">
                      {selectedProducts.map((product) => (
                        <div key={product.id} className="flex items-center justify-between text-sm">
                          <div className="flex items-center space-x-2 flex-1">
                            <Image
                              src={product.image || "/placeholder.svg"}
                              alt={product.name}
                              width={30}
                              height={30}
                              className="rounded"
                            />
                            <div className="flex-1 min-w-0">
                              <p className="font-medium truncate">{product.name}</p>
                              <p className="text-gray-600">
                                {product.price}€ x {product.quantity}
                              </p>
                              {/* Ajouter l'indicateur de quantité minimale */}
                              {product.minOrderQuantity && product.minOrderQuantity > 1 && (
                                <p className="text-xs text-blue-600">Min: {product.minOrderQuantity} unités</p>
                              )}
                            </div>
                          </div>
                          <div className="flex items-center space-x-1">
                            {step === 1 && (
                              <>
                                <Button
                                  size="sm"
                                  variant="outline"
                                  className="h-6 w-6 p-0"
                                  onClick={() => updateQuantity(product.id, product.quantity - 1)}
                                  disabled={product.quantity <= (product.minOrderQuantity || 1)}
                                >
                                  <Minus className="h-3 w-3" />
                                </Button>
                                <span className="w-8 text-center text-xs">{product.quantity}</span>
                                <Button
                                  size="sm"
                                  variant="outline"
                                  className="h-6 w-6 p-0"
                                  onClick={() => updateQuantity(product.id, product.quantity + 1)}
                                  disabled={product.quantity >= product.stock}
                                >
                                  <Plus className="h-3 w-3" />
                                </Button>
                                <Button
                                  size="sm"
                                  variant="ghost"
                                  className="h-6 w-6 p-0 text-red-600"
                                  onClick={() => removeProduct(product.id)}
                                >
                                  <Trash2 className="h-3 w-3" />
                                </Button>
                              </>
                            )}
                          </div>
                        </div>
                      ))}
                    </div>
                  </div>
                )}

                <Separator />

                {/* Price Breakdown */}
                <div className="space-y-2">
                  <div className="flex justify-between text-sm">
                    <span>Sous-total:</span>
                    <span>{calculateSubtotal().toFixed(2)}€</span>
                  </div>
                  {step >= 3 && (
                    <>
                      <div className="flex justify-between text-sm">
                        <span>Livraison:</span>
                        <span>{calculateShipping().toFixed(2)}€</span>
                      </div>
                      {orderData.urgentDelivery && (
                        <div className="flex justify-between text-sm">
                          <span>Livraison urgente:</span>
                          <span>20.00€</span>
                        </div>
                      )}
                    </>
                  )}
                  <Separator />
                  <div className="flex justify-between font-semibold">
                    <span>Total:</span>
                    <span className="text-blue-600">
                      {(calculateTotal() + (orderData.urgentDelivery ? 20 : 0)).toFixed(2)}€
                    </span>
                  </div>
                </div>

                {/* Selected Supplier */}
                {selectedSupplier && step >= 2 && (
                  <>
                    <Separator />
                    <div>
                      <h4 className="font-medium mb-2">Fournisseur</h4>
                      <div className="text-sm">
                        <p className="font-medium">{selectedSupplier.name}</p>
                        <div className="flex items-center text-gray-600">
                          <Star className="h-3 w-3 mr-1 fill-yellow-400 text-yellow-400" />
                          {selectedSupplier.rating}
                        </div>
                      </div>
                    </div>
                  </>
                )}

                {/* Action Buttons */}
                <div className="space-y-3 pt-4">
                  {step < 4 ? (
                    <>
                      <Button className="w-full" onClick={handleNextStep}>
                        {step === 3 ? "Confirmer la commande" : "Continuer"}
                      </Button>
                      {step > 1 && (
                        <Button variant="outline" className="w-full" onClick={handlePreviousStep}>
                          Retour
                        </Button>
                      )}
                    </>
                  ) : (
                    <Button className="w-full" onClick={handleSubmitOrder}>
                      <ShoppingCart className="h-4 w-4 mr-2" />
                      Finaliser la commande
                    </Button>
                  )}
                </div>

                {/* Help */}
                <div className="text-center pt-4">
                  <p className="text-xs text-gray-600">
                    Besoin d'aide ?{" "}
                    <Link href="/help" className="text-blue-600 hover:underline">
                      Contactez-nous
                    </Link>
                  </p>
                </div>
              </CardContent>
            </Card>
          </div>
        </div>
      </div>
    </div>
  )
}
