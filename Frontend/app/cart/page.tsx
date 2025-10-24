"use client"

import { useState } from "react"
import { useRouter } from "next/navigation"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Badge } from "@/components/ui/badge"
import { Input } from "@/components/ui/input"
import { Separator } from "@/components/ui/separator"
import { Alert, AlertDescription } from "@/components/ui/alert"
import { ArrowLeft, Plus, Minus, Trash2, ShoppingCart, CreditCard, CheckCircle, AlertTriangle } from "lucide-react"
import Link from "next/link"
import Image from "next/image"
import { Header } from "@/components/header"
import { useStore } from "@/lib/store"

export default function CartPage() {
  const router = useRouter()
  const { cart, updateCartQuantity, removeFromCart, clearCart, getCartTotal, createOrder, addNotification } = useStore()
  const [promoCode, setPromoCode] = useState("")
  const [appliedPromo, setAppliedPromo] = useState<{ code: string; discount: number } | null>(null)

  const subtotal = getCartTotal()
  const promoDiscount = appliedPromo ? (subtotal * appliedPromo.discount) / 100 : 0
  const shipping = subtotal - promoDiscount > 100 ? 0 : 9.99
  const total = subtotal - promoDiscount + shipping

  const groupedBySupplier = cart.reduce(
    (groups, item) => {
      const supplier = item.supplier
      if (!groups[supplier]) {
        groups[supplier] = []
      }
      groups[supplier].push(item)
      return groups
    },
    {} as Record<string, typeof cart>,
  )

  // Ajouter une fonction pour vérifier les violations de quantité minimale
  const checkMinimumQuantities = () => {
    return cart.filter((item) => {
      const minQty = item.minOrderQuantity || 1
      return item.quantity < minQty
    })
  }

  const violations = checkMinimumQuantities()
  const totalQuantity = cart.reduce((total, item) => total + item.quantity, 0)
  const canCheckout = violations.length === 0 && totalQuantity >= 12

  const handleApplyPromo = () => {
    const validCodes = {
      WELCOME10: 10,
      SAVE20: 20,
      FIRST5: 5,
    }

    if (validCodes[promoCode as keyof typeof validCodes]) {
      setAppliedPromo({
        code: promoCode,
        discount: validCodes[promoCode as keyof typeof validCodes],
      })
      addNotification({
        type: "success",
        title: "Code promo appliqué",
        message: `Réduction de ${validCodes[promoCode as keyof typeof validCodes]}% appliquée`,
      })
    } else {
      addNotification({
        type: "error",
        title: "Code promo invalide",
        message: "Le code promo saisi n'est pas valide",
      })
    }
  }

  const handleCheckout = () => {
    const totalQuantity = cart.reduce((total, item) => total + item.quantity, 0)

    if (totalQuantity < 12) {
      addNotification({
        type: "error",
        title: "Commande insuffisante",
        message: `Votre commande doit contenir au minimum 12 articles. Vous en avez actuellement ${totalQuantity}.`,
      })
      return
    }

    createOrder(cart)
    addNotification({
      type: "success",
      title: "Commande créée",
      message: "Votre commande a été créée avec succès",
    })
    router.push("/dashboard/seller/orders")
  }

  return (
    <div className="min-h-screen bg-gray-50">
      <Header />

      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div className="mb-6">
          <Link href="/marketplace" className="inline-flex items-center text-blue-600 hover:text-blue-700">
            <ArrowLeft className="h-4 w-4 mr-2" />
            Continuer les achats
          </Link>
        </div>

        {cart.length === 0 ? (
          /* Empty Cart */
          <div className="text-center py-16">
            <ShoppingCart className="h-24 w-24 mx-auto text-gray-300 mb-6" />
            <h2 className="text-2xl font-bold text-gray-900 mb-4">Votre panier est vide</h2>
            <p className="text-gray-600 mb-8">Découvrez nos produits et ajoutez-les à votre panier</p>
            <Link href="/marketplace">
              <Button size="lg">Parcourir la marketplace</Button>
            </Link>
          </div>
        ) : (
          <div className="grid grid-cols-1 lg:grid-cols-3 gap-8">
            {/* Cart Items */}
            <div className="lg:col-span-2">
              <Card>
                <CardHeader>
                  <div className="flex justify-between items-center">
                    <CardTitle>Panier ({cart.length} articles)</CardTitle>
                    <Button variant="outline" size="sm" onClick={clearCart}>
                      Vider le panier
                    </Button>
                  </div>
                </CardHeader>
                <CardContent className="space-y-6">
                  {Object.entries(groupedBySupplier).map(([supplier, items]) => (
                    <div key={supplier}>
                      <div className="flex items-center space-x-2 mb-4">
                        <Badge variant="outline">{supplier}</Badge>
                        <span className="text-sm text-gray-600">
                          {items.length} article{items.length > 1 ? "s" : ""}
                        </span>
                      </div>

                      {violations.length > 0 && (
                        <Alert className="mb-6 border-orange-200 bg-orange-50">
                          <AlertTriangle className="h-4 w-4 text-orange-600" />
                          <AlertDescription className="text-orange-800">
                            <strong>Attention :</strong> Certains produits n'atteignent pas la quantité minimale de
                            commande :
                            <ul className="list-disc list-inside mt-2 space-y-1">
                              {violations.map((item) => (
                                <li key={item.id}>
                                  <strong>{item.name}</strong> : {item.quantity}/{item.minOrderQuantity || 1}
                                  (manque {(item.minOrderQuantity || 1) - item.quantity} unité
                                  {(item.minOrderQuantity || 1) - item.quantity > 1 ? "s" : ""})
                                </li>
                              ))}
                            </ul>
                          </AlertDescription>
                        </Alert>
                      )}

                      <div className="space-y-4">
                        {items.map((item) => (
                          <div key={item.id} className="flex items-center space-x-4 p-4 border rounded-lg">
                            <Image
                              src={item.image || "/placeholder.svg"}
                              alt={item.name}
                              width={80}
                              height={80}
                              className="rounded-lg"
                            />

                            <div className="flex-1">
                              <h3 className="font-semibold">{item.name}</h3>
                              <p className="text-sm text-gray-600">{item.category}</p>
                              <div className="flex items-center space-x-2 mt-1">
                                <span className="font-bold text-blue-600">{item.price}€</span>
                                <span className="text-sm text-gray-500 line-through">{item.originalPrice}€</span>
                              </div>
                              {/* Ajouter l'indicateur de quantité minimale */}
                              {item.minOrderQuantity && item.minOrderQuantity > 1 && (
                                <div className="flex items-center space-x-2 mt-1">
                                  <span className="text-xs text-gray-500">Min: {item.minOrderQuantity} unités</span>
                                  {item.quantity < item.minOrderQuantity && (
                                    <span className="text-xs text-orange-600 font-medium">
                                      (Manque {item.minOrderQuantity - item.quantity})
                                    </span>
                                  )}
                                </div>
                              )}
                            </div>

                            <div className="flex items-center space-x-2">
                              <Button
                                variant="outline"
                                size="sm"
                                onClick={() => updateCartQuantity(item.id, item.quantity - 1)}
                                disabled={item.quantity <= (item.minOrderQuantity || 1)}
                              >
                                <Minus className="h-4 w-4" />
                              </Button>
                              <Input
                                type="number"
                                value={item.quantity}
                                onChange={(e) => {
                                  const newQty = Number.parseInt(e.target.value) || 0
                                  const minQty = item.minOrderQuantity || 1
                                  updateCartQuantity(item.id, Math.max(newQty, minQty))
                                }}
                                className="w-16 text-center"
                                min={item.minOrderQuantity || 1}
                                max={item.stock}
                              />
                              <Button
                                variant="outline"
                                size="sm"
                                onClick={() => updateCartQuantity(item.id, item.quantity + 1)}
                                disabled={item.quantity >= item.stock}
                              >
                                <Plus className="h-4 w-4" />
                              </Button>
                            </div>

                            <div className="text-right">
                              <p className="font-semibold">{(item.price * item.quantity).toFixed(2)}€</p>
                              <Button
                                variant="ghost"
                                size="sm"
                                onClick={() => removeFromCart(item.id)}
                                className="text-red-600 hover:text-red-700"
                              >
                                <Trash2 className="h-4 w-4" />
                              </Button>
                            </div>
                          </div>
                        ))}
                      </div>

                      {Object.keys(groupedBySupplier).indexOf(supplier) < Object.keys(groupedBySupplier).length - 1 && (
                        <Separator className="my-6" />
                      )}
                    </div>
                  ))}
                </CardContent>
              </Card>
            </div>

            {/* Order Summary */}
            <div>
              <Card className="sticky top-8">
                <CardHeader>
                  <CardTitle>Récapitulatif</CardTitle>
                </CardHeader>
                <CardContent className="space-y-4">
                  <div className="space-y-2">
                    <div className="flex justify-between">
                      <span>Articles totaux:</span>
                      <span
                        className={`font-semibold ${
                          cart.reduce((total, item) => total + item.quantity, 0) >= 12
                            ? "text-green-600"
                            : "text-red-600"
                        }`}
                      >
                        {cart.reduce((total, item) => total + item.quantity, 0)} / 12 min
                      </span>
                    </div>
                    <div className="flex justify-between">
                      <span>Sous-total:</span>
                      <span>{subtotal.toFixed(2)}€</span>
                    </div>
                    {appliedPromo && (
                      <div className="flex justify-between text-green-600">
                        <span>Réduction ({appliedPromo.code}):</span>
                        <span>-{promoDiscount.toFixed(2)}€</span>
                      </div>
                    )}
                    <div className="flex justify-between">
                      <span>Livraison:</span>
                      <span>{shipping === 0 ? "Gratuite" : `${shipping.toFixed(2)}€`}</span>
                    </div>
                    {shipping > 0 && (
                      <p className="text-sm text-gray-600">
                        Livraison gratuite dès {(100 - (subtotal - promoDiscount)).toFixed(2)}€ d'achat supplémentaire
                      </p>
                    )}
                  </div>

                  <Separator />

                  <div className="flex justify-between text-lg font-semibold">
                    <span>Total:</span>
                    <span className="text-blue-600">{total.toFixed(2)}€</span>
                  </div>

                  {/* Promo Code */}
                  <div className="space-y-2">
                    <div className="flex space-x-2">
                      <Input
                        placeholder="Code promo"
                        value={promoCode}
                        onChange={(e) => setPromoCode(e.target.value.toUpperCase())}
                        disabled={!!appliedPromo}
                      />
                      <Button variant="outline" onClick={handleApplyPromo} disabled={!!appliedPromo || !promoCode}>
                        Appliquer
                      </Button>
                    </div>
                    {appliedPromo && (
                      <Alert>
                        <CheckCircle className="h-4 w-4" />
                        <AlertDescription>
                          Code promo {appliedPromo.code} appliqué (-{appliedPromo.discount}%)
                        </AlertDescription>
                      </Alert>
                    )}
                  </div>

                  <div className="space-y-3">
                    <Button className="w-full" size="lg" onClick={handleCheckout} disabled={!canCheckout}>
                      <CreditCard className="h-5 w-5 mr-2" />
                      {!canCheckout
                        ? totalQuantity < 12
                          ? `Minimum 12 articles requis (${totalQuantity}/12)`
                          : "Quantités minimales non respectées"
                        : "Passer commande"}
                    </Button>
                    <Link href="/marketplace">
                      <Button variant="outline" className="w-full">
                        Continuer les achats
                      </Button>
                    </Link>
                  </div>

                  {/* Demo Promo Codes */}
                  <div className="text-center text-sm text-gray-600 pt-4 border-t">
                    <p className="font-medium mb-2">Codes promo de démonstration :</p>
                    <div className="space-y-1">
                      <p>
                        <code className="bg-gray-100 px-2 py-1 rounded">WELCOME10</code> - 10% de réduction
                      </p>
                      <p>
                        <code className="bg-gray-100 px-2 py-1 rounded">SAVE20</code> - 20% de réduction
                      </p>
                      <p>
                        <code className="bg-gray-100 px-2 py-1 rounded">FIRST5</code> - 5% de réduction
                      </p>
                    </div>
                  </div>

                  {/* Security Info */}
                  <div className="text-center text-sm text-gray-600 pt-4 border-t">
                    <p>🔒 Paiement 100% sécurisé</p>
                    <p>📦 Livraison rapide et suivie</p>
                    <p>↩️ Retours gratuits sous 30 jours</p>
                  </div>
                </CardContent>
              </Card>
            </div>
          </div>
        )}
      </div>
    </div>
  )
}
