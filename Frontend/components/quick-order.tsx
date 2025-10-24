"use client"

import { useState } from "react"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardFooter, CardHeader, CardTitle } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Badge } from "@/components/ui/badge"
import { ShoppingCart, X, Search, Plus, Minus, ChevronRight } from "lucide-react"
import Image from "next/image"
import Link from "next/link"

// Types
type QuickOrderProduct = {
  id: number
  name: string
  image: string
  price: number
  quantity: number
}

export function QuickOrderWidget() {
  const [isOpen, setIsOpen] = useState(false)
  const [searchTerm, setSearchTerm] = useState("")
  const [cart, setCart] = useState<QuickOrderProduct[]>([])

  // Produits simulés pour la recherche
  const searchResults = [
    {
      id: 1,
      name: "Smartphone Samsung Galaxy S24",
      image: "/placeholder.svg?height=60&width=60",
      price: 699,
    },
    {
      id: 2,
      name: "Écouteurs Bluetooth sans fil",
      image: "/placeholder.svg?height=60&width=60",
      price: 79,
    },
    {
      id: 3,
      name: "Tablette 10 pouces Android",
      image: "/placeholder.svg?height=60&width=60",
      price: 249,
    },
  ].filter((product) => searchTerm && product.name.toLowerCase().includes(searchTerm.toLowerCase()))

  // Ajouter un produit au panier
  const addToCart = (product: Omit<QuickOrderProduct, "quantity">) => {
    const existingProduct = cart.find((item) => item.id === product.id)

    if (existingProduct) {
      setCart(cart.map((item) => (item.id === product.id ? { ...item, quantity: item.quantity + 1 } : item)))
    } else {
      setCart([...cart, { ...product, quantity: 1 }])
    }

    setSearchTerm("")
  }

  // Mettre à jour la quantité d'un produit
  const updateQuantity = (id: number, quantity: number) => {
    if (quantity <= 0) {
      setCart(cart.filter((item) => item.id !== id))
    } else {
      setCart(cart.map((item) => (item.id === id ? { ...item, quantity } : item)))
    }
  }

  // Calculer le total
  const total = cart.reduce((sum, item) => sum + item.price * item.quantity, 0)

  // Nombre total d'articles
  const itemCount = cart.reduce((sum, item) => sum + item.quantity, 0)

  return (
    <>
      {/* Bouton flottant pour ouvrir le widget */}
      <Button
        onClick={() => setIsOpen(true)}
        className="fixed bottom-6 right-6 rounded-full h-14 w-14 shadow-lg flex items-center justify-center"
      >
        <ShoppingCart className="h-6 w-6" />
        {itemCount > 0 && (
          <Badge className="absolute -top-2 -right-2 h-5 w-5 rounded-full p-0 flex items-center justify-center text-xs">
            {itemCount}
          </Badge>
        )}
      </Button>

      {/* Widget de commande rapide */}
      {isOpen && (
        <div className="fixed inset-0 bg-black/50 flex items-end sm:items-center justify-center z-50">
          <Card className="w-full max-w-md mx-4 sm:mx-auto max-h-[80vh] flex flex-col">
            <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
              <CardTitle className="text-xl">Commande rapide</CardTitle>
              <Button variant="ghost" size="icon" onClick={() => setIsOpen(false)}>
                <X className="h-4 w-4" />
              </Button>
            </CardHeader>
            <div className="p-4 pb-0">
              <div className="relative">
                <Search className="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-gray-400" />
                <Input
                  placeholder="Rechercher un produit..."
                  className="pl-10"
                  value={searchTerm}
                  onChange={(e) => setSearchTerm(e.target.value)}
                />
              </div>

              {/* Résultats de recherche */}
              {searchResults.length > 0 && (
                <div className="mt-2 border rounded-md max-h-60 overflow-y-auto">
                  {searchResults.map((product) => (
                    <div
                      key={product.id}
                      className="flex items-center justify-between p-2 hover:bg-gray-50 cursor-pointer border-b last:border-b-0"
                      onClick={() => addToCart(product)}
                    >
                      <div className="flex items-center">
                        <Image
                          src={product.image || "/placeholder.svg"}
                          alt={product.name}
                          width={40}
                          height={40}
                          className="rounded-md"
                        />
                        <div className="ml-3">
                          <p className="text-sm font-medium">{product.name}</p>
                          <p className="text-sm text-gray-500">{product.price}€</p>
                        </div>
                      </div>
                      <Button variant="ghost" size="icon" className="h-8 w-8">
                        <Plus className="h-4 w-4" />
                      </Button>
                    </div>
                  ))}
                </div>
              )}
            </div>

            <CardContent className="flex-1 overflow-y-auto py-4">
              {cart.length === 0 ? (
                <div className="text-center py-8">
                  <ShoppingCart className="h-12 w-12 mx-auto text-gray-300" />
                  <p className="mt-2 text-gray-500">Votre panier est vide</p>
                  <p className="text-sm text-gray-400">Recherchez et ajoutez des produits</p>
                </div>
              ) : (
                <div className="space-y-4">
                  {cart.map((item) => (
                    <div key={item.id} className="flex items-center justify-between">
                      <div className="flex items-center">
                        <Image
                          src={item.image || "/placeholder.svg"}
                          alt={item.name}
                          width={50}
                          height={50}
                          className="rounded-md"
                        />
                        <div className="ml-3">
                          <p className="text-sm font-medium">{item.name}</p>
                          <p className="text-sm text-gray-500">{item.price}€</p>
                        </div>
                      </div>
                      <div className="flex items-center space-x-2">
                        <Button
                          variant="outline"
                          size="icon"
                          className="h-7 w-7"
                          onClick={() => updateQuantity(item.id, item.quantity - 1)}
                        >
                          <Minus className="h-3 w-3" />
                        </Button>
                        <span className="w-6 text-center">{item.quantity}</span>
                        <Button
                          variant="outline"
                          size="icon"
                          className="h-7 w-7"
                          onClick={() => updateQuantity(item.id, item.quantity + 1)}
                        >
                          <Plus className="h-3 w-3" />
                        </Button>
                      </div>
                    </div>
                  ))}
                </div>
              )}
            </CardContent>

            <CardFooter className="flex flex-col border-t pt-4">
              <div className="flex justify-between w-full mb-4">
                <span className="font-medium">Total</span>
                <span className="font-bold">{total.toFixed(2)}€</span>
              </div>
              <div className="flex gap-2 w-full">
                <Button variant="outline" className="flex-1" onClick={() => setIsOpen(false)}>
                  Annuler
                </Button>
                <Link href="/orders/new" className="flex-1">
                  <Button className="w-full flex items-center justify-center">
                    Commander
                    <ChevronRight className="ml-2 h-4 w-4" />
                  </Button>
                </Link>
              </div>
            </CardFooter>
          </Card>
        </div>
      )}
    </>
  )
}
