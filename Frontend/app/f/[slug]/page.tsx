"use client"

import type React from "react"
import { useState, useEffect } from "react"
import { useParams } from "next/navigation"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { Badge } from "@/components/ui/badge"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { Textarea } from "@/components/ui/textarea"
import { useToast } from "@/components/ui/use-toast"
import { useStore } from "@/lib/store"
import {
  Star,
  Clock,
  Shield,
  Truck,
  Gift,
  Heart,
  Share2,
  ShoppingCart,
  Timer,
  CheckCircle,
  AlertCircle,
  Mail,
  MapPin,
  TrendingUp,
  Award,
  Zap,
} from "lucide-react"
import Image from "next/image"
import Link from "next/link"

interface FunnelData {
  id: string
  slug: string
  title: string
  subtitle: string
  description: string
  product: {
    id: number
    name: string
    originalPrice: number
    salePrice: number
    discount: number
    images: string[]
    rating: number
    reviews: number
    stock: number
    features: string[]
    specifications: Record<string, string>
  }
  offer: {
    type: "limited_time" | "flash_sale" | "exclusive"
    endDate: string
    bonuses: string[]
    guarantee: string
    urgency: string
  }
  testimonials: Array<{
    name: string
    avatar: string
    rating: number
    comment: string
    verified: boolean
  }>
  seller: {
    name: string
    avatar: string
    rating: number
    totalSales: number
    verified: boolean
    location: string
  }
  analytics: {
    views: number
    conversions: number
    conversionRate: number
  }
  design: {
    primaryColor: string
    secondaryColor: string
    font: string
    layout: "classic" | "modern" | "minimal"
  }
}

// Données simulées pour la démo
const mockFunnelData: Record<string, FunnelData> = {
  "promo-ete-2024": {
    id: "funnel-1",
    slug: "promo-ete-2024",
    title: "🌞 PROMO ÉTÉ 2024 - OFFRE LIMITÉE",
    subtitle: "Profitez de -50% sur notre sélection premium",
    description:
      "Une offre exceptionnelle pour cet été ! Découvrez nos produits les plus populaires à prix réduit. Stock limité, ne manquez pas cette opportunité unique.",
    product: {
      id: 1,
      name: "Pack Été Premium - Smartphone + Accessoires",
      originalPrice: 599,
      salePrice: 299,
      discount: 50,
      images: [
        "/placeholder.svg?height=400&width=400",
        "/placeholder.svg?height=400&width=400",
        "/placeholder.svg?height=400&width=400",
      ],
      rating: 4.8,
      reviews: 1247,
      stock: 23,
      features: [
        "Smartphone dernière génération",
        "Coque de protection premium",
        "Chargeur sans fil rapide",
        "Écouteurs Bluetooth",
        "Support voiture magnétique",
        "Garantie 2 ans incluse",
      ],
      specifications: {
        Écran: "6.7 pouces OLED",
        Processeur: "Snapdragon 8 Gen 3",
        RAM: "12 GB",
        Stockage: "256 GB",
        Batterie: "5000 mAh",
        Appareil_photo: "108 MP Triple",
      },
    },
    offer: {
      type: "limited_time",
      endDate: "2024-08-31T23:59:59",
      bonuses: [
        "Livraison express gratuite",
        "Assurance casse 1 an offerte",
        "Support technique prioritaire",
        "Ebook guide d'utilisation",
      ],
      guarantee: "Satisfait ou remboursé 30 jours",
      urgency: "Plus que 23 unités en stock !",
    },
    testimonials: [
      {
        name: "Marie L.",
        avatar: "/placeholder.svg?height=50&width=50",
        rating: 5,
        comment:
          "Excellent produit ! La qualité est au rendez-vous et la livraison a été très rapide. Je recommande vivement.",
        verified: true,
      },
      {
        name: "Thomas D.",
        avatar: "/placeholder.svg?height=50&width=50",
        rating: 5,
        comment: "Parfait pour l'été ! Le pack est complet et le prix défie toute concurrence.",
        verified: true,
      },
      {
        name: "Sophie M.",
        avatar: "/placeholder.svg?height=50&width=50",
        rating: 4,
        comment: "Très satisfaite de mon achat. Le service client est également excellent.",
        verified: true,
      },
    ],
    seller: {
      name: "TechStore Pro",
      avatar: "/placeholder.svg?height=60&width=60",
      rating: 4.9,
      totalSales: 15420,
      verified: true,
      location: "Paris, France",
    },
    analytics: {
      views: 12547,
      conversions: 892,
      conversionRate: 7.1,
    },
    design: {
      primaryColor: "#FF6B35",
      secondaryColor: "#FFE66D",
      font: "Inter",
      layout: "modern",
    },
  },
}

export default function FunnelPage() {
  const params = useParams()
  const { toast } = useToast()
  const { addToCart } = useStore()
  const [funnelData, setFunnelData] = useState<FunnelData | null>(null)
  const [loading, setLoading] = useState(true)
  const [timeLeft, setTimeLeft] = useState<{
    days: number
    hours: number
    minutes: number
    seconds: number
  }>({ days: 0, hours: 0, minutes: 0, seconds: 0 })
  const [selectedImage, setSelectedImage] = useState(0)
  const [quantity, setQuantity] = useState(1)
  const [customerInfo, setCustomerInfo] = useState({
    name: "",
    email: "",
    phone: "",
    message: "",
  })

  useEffect(() => {
    // Simuler le chargement des données
    const slug = params.slug as string
    setTimeout(() => {
      const data = mockFunnelData[slug]
      if (data) {
        setFunnelData(data)
      }
      setLoading(false)
    }, 1000)
  }, [params.slug])

  useEffect(() => {
    if (!funnelData?.offer.endDate) return

    const timer = setInterval(() => {
      const now = new Date().getTime()
      const endTime = new Date(funnelData.offer.endDate).getTime()
      const distance = endTime - now

      if (distance > 0) {
        setTimeLeft({
          days: Math.floor(distance / (1000 * 60 * 60 * 24)),
          hours: Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60)),
          minutes: Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60)),
          seconds: Math.floor((distance % (1000 * 60)) / 1000),
        })
      }
    }, 1000)

    return () => clearInterval(timer)
  }, [funnelData])

  const handleAddToCart = () => {
    if (!funnelData) return

    const product = {
      ...funnelData.product,
      price: funnelData.product.salePrice,
      supplier: funnelData.seller.name,
      category: "Promotion",
      location: funnelData.seller.location,
      isNew: true,
      image: funnelData.product.images[0],
    }

    addToCart(product, quantity)
    toast({
      title: "Produit ajouté au panier ! 🛒",
      description: `${quantity} x ${product.name}`,
    })
  }

  const handleContactSubmit = (e: React.FormEvent) => {
    e.preventDefault()
    toast({
      title: "Message envoyé ! 📧",
      description: "Le vendeur vous répondra dans les plus brefs délais.",
    })
    setCustomerInfo({ name: "", email: "", phone: "", message: "" })
  }

  if (loading) {
    return (
      <div className="min-h-screen flex items-center justify-center">
        <div className="animate-spin rounded-full h-32 w-32 border-b-2 border-orange-500"></div>
      </div>
    )
  }

  if (!funnelData) {
    return (
      <div className="min-h-screen flex items-center justify-center">
        <Card className="max-w-md">
          <CardContent className="p-8 text-center">
            <AlertCircle className="h-16 w-16 text-red-500 mx-auto mb-4" />
            <h2 className="text-xl font-bold mb-2">Tunnel introuvable</h2>
            <p className="text-gray-600 mb-4">Ce lien de promotion n'existe pas ou a expiré.</p>
            <Link href="/">
              <Button>Retour à l'accueil</Button>
            </Link>
          </CardContent>
        </Card>
      </div>
    )
  }

  return (
    <div className="min-h-screen bg-gradient-to-br from-orange-50 to-yellow-50">
      {/* Header avec urgence */}
      <div className="bg-gradient-to-r from-red-600 to-orange-600 text-white py-3">
        <div className="container mx-auto px-4 text-center">
          <div className="flex items-center justify-center space-x-4">
            <Timer className="h-5 w-5 animate-pulse" />
            <span className="font-bold">OFFRE LIMITÉE - Plus que {funnelData.product.stock} unités !</span>
            <div className="flex items-center space-x-2 bg-white/20 px-3 py-1 rounded-full">
              <Clock className="h-4 w-4" />
              <span className="font-mono">
                {timeLeft.days}j {timeLeft.hours}h {timeLeft.minutes}m {timeLeft.seconds}s
              </span>
            </div>
          </div>
        </div>
      </div>

      <div className="container mx-auto px-4 py-8">
        {/* En-tête du tunnel */}
        <div className="text-center mb-12">
          <h1 className="text-4xl md:text-6xl font-bold mb-4 bg-gradient-to-r from-orange-600 to-red-600 bg-clip-text text-transparent">
            {funnelData.title}
          </h1>
          <p className="text-xl md:text-2xl text-gray-700 mb-6">{funnelData.subtitle}</p>
          <Badge className="bg-gradient-to-r from-green-500 to-emerald-500 text-white px-6 py-2 text-lg">
            <TrendingUp className="h-5 w-5 mr-2" />
            {funnelData.analytics.conversions} personnes ont déjà profité de cette offre
          </Badge>
        </div>

        <div className="grid grid-cols-1 lg:grid-cols-2 gap-12 max-w-7xl mx-auto">
          {/* Colonne gauche - Produit */}
          <div className="space-y-8">
            {/* Images du produit */}
            <Card className="overflow-hidden">
              <CardContent className="p-0">
                <div className="relative">
                  <Image
                    src={funnelData.product.images[selectedImage] || "/placeholder.svg"}
                    alt={funnelData.product.name}
                    width={600}
                    height={400}
                    className="w-full h-96 object-cover"
                  />
                  <Badge className="absolute top-4 right-4 bg-red-500 text-white text-lg px-3 py-1">
                    -{funnelData.product.discount}%
                  </Badge>
                </div>
                <div className="flex space-x-2 p-4">
                  {funnelData.product.images.map((image, index) => (
                    <button
                      key={index}
                      onClick={() => setSelectedImage(index)}
                      className={`relative w-20 h-20 rounded-lg overflow-hidden border-2 ${
                        selectedImage === index ? "border-orange-500" : "border-gray-200"
                      }`}
                    >
                      <Image
                        src={image || "/placeholder.svg"}
                        alt={`Vue ${index + 1}`}
                        width={80}
                        height={80}
                        className="object-cover"
                      />
                    </button>
                  ))}
                </div>
              </CardContent>
            </Card>

            {/* Informations produit */}
            <Card>
              <CardHeader>
                <CardTitle className="text-2xl">{funnelData.product.name}</CardTitle>
                <div className="flex items-center space-x-4">
                  <div className="flex items-center">
                    {[...Array(5)].map((_, i) => (
                      <Star
                        key={i}
                        className={`h-5 w-5 ${
                          i < Math.floor(funnelData.product.rating) ? "text-yellow-400 fill-current" : "text-gray-300"
                        }`}
                      />
                    ))}
                    <span className="ml-2 text-sm text-gray-600">
                      {funnelData.product.rating} ({funnelData.product.reviews} avis)
                    </span>
                  </div>
                  <Badge variant="outline" className="text-green-600 border-green-600">
                    <CheckCircle className="h-4 w-4 mr-1" />
                    En stock
                  </Badge>
                </div>
              </CardHeader>
              <CardContent className="space-y-6">
                <div className="flex items-center space-x-4">
                  <span className="text-4xl font-bold text-orange-600">{funnelData.product.salePrice}€</span>
                  <span className="text-2xl text-gray-500 line-through">{funnelData.product.originalPrice}€</span>
                  <Badge className="bg-green-100 text-green-800 text-lg px-3 py-1">
                    Économisez {funnelData.product.originalPrice - funnelData.product.salePrice}€
                  </Badge>
                </div>

                <div className="space-y-3">
                  <h4 className="font-semibold text-lg">Ce que vous recevez :</h4>
                  {funnelData.product.features.map((feature, index) => (
                    <div key={index} className="flex items-center space-x-3">
                      <CheckCircle className="h-5 w-5 text-green-500 flex-shrink-0" />
                      <span>{feature}</span>
                    </div>
                  ))}
                </div>

                <div className="space-y-3">
                  <h4 className="font-semibold text-lg">Bonus inclus :</h4>
                  {funnelData.offer.bonuses.map((bonus, index) => (
                    <div key={index} className="flex items-center space-x-3">
                      <Gift className="h-5 w-5 text-orange-500 flex-shrink-0" />
                      <span className="text-orange-700 font-medium">{bonus}</span>
                    </div>
                  ))}
                </div>

                <div className="bg-blue-50 p-4 rounded-lg">
                  <div className="flex items-center space-x-2 mb-2">
                    <Shield className="h-5 w-5 text-blue-600" />
                    <span className="font-semibold text-blue-800">Garantie</span>
                  </div>
                  <p className="text-blue-700">{funnelData.offer.guarantee}</p>
                </div>
              </CardContent>
            </Card>

            {/* Spécifications */}
            <Card>
              <CardHeader>
                <CardTitle>Spécifications techniques</CardTitle>
              </CardHeader>
              <CardContent>
                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                  {Object.entries(funnelData.product.specifications).map(([key, value]) => (
                    <div key={key} className="flex justify-between py-2 border-b border-gray-100">
                      <span className="font-medium">{key.replace("_", " ")}</span>
                      <span className="text-gray-600">{value}</span>
                    </div>
                  ))}
                </div>
              </CardContent>
            </Card>
          </div>

          {/* Colonne droite - Commande */}
          <div className="space-y-8">
            {/* Formulaire de commande */}
            <Card className="sticky top-4">
              <CardHeader className="bg-gradient-to-r from-orange-500 to-red-500 text-white">
                <CardTitle className="text-2xl text-center">🔥 COMMANDEZ MAINTENANT</CardTitle>
                <CardDescription className="text-orange-100 text-center">{funnelData.offer.urgency}</CardDescription>
              </CardHeader>
              <CardContent className="p-6 space-y-6">
                <div className="text-center">
                  <div className="text-3xl font-bold text-orange-600 mb-2">
                    {funnelData.product.salePrice * quantity}€
                  </div>
                  <div className="text-gray-500 line-through text-lg">
                    {funnelData.product.originalPrice * quantity}€
                  </div>
                </div>

                <div className="space-y-4">
                  <div>
                    <Label htmlFor="quantity">Quantité</Label>
                    <div className="flex items-center space-x-3 mt-2">
                      <Button
                        variant="outline"
                        size="sm"
                        onClick={() => setQuantity(Math.max(1, quantity - 1))}
                        disabled={quantity <= 1}
                      >
                        -
                      </Button>
                      <Input
                        id="quantity"
                        type="number"
                        value={quantity}
                        onChange={(e) => setQuantity(Math.max(1, Number.parseInt(e.target.value) || 1))}
                        className="w-20 text-center"
                        min="1"
                        max={funnelData.product.stock}
                      />
                      <Button
                        variant="outline"
                        size="sm"
                        onClick={() => setQuantity(Math.min(funnelData.product.stock, quantity + 1))}
                        disabled={quantity >= funnelData.product.stock}
                      >
                        +
                      </Button>
                    </div>
                  </div>

                  <Button
                    onClick={handleAddToCart}
                    className="w-full bg-gradient-to-r from-orange-500 to-red-500 hover:from-orange-600 hover:to-red-600 text-white text-lg py-6"
                    size="lg"
                  >
                    <ShoppingCart className="h-6 w-6 mr-2" />
                    AJOUTER AU PANIER - {funnelData.product.salePrice * quantity}€
                  </Button>

                  <div className="flex items-center justify-center space-x-4 text-sm text-gray-600">
                    <div className="flex items-center">
                      <Truck className="h-4 w-4 mr-1" />
                      Livraison gratuite
                    </div>
                    <div className="flex items-center">
                      <Shield className="h-4 w-4 mr-1" />
                      Paiement sécurisé
                    </div>
                  </div>
                </div>
              </CardContent>
            </Card>

            {/* Informations vendeur */}
            <Card>
              <CardHeader>
                <CardTitle>Vendeur vérifié</CardTitle>
              </CardHeader>
              <CardContent>
                <div className="flex items-center space-x-4 mb-4">
                  <Image
                    src={funnelData.seller.avatar || "/placeholder.svg"}
                    alt={funnelData.seller.name}
                    width={60}
                    height={60}
                    className="rounded-full"
                  />
                  <div>
                    <div className="flex items-center space-x-2">
                      <h4 className="font-semibold">{funnelData.seller.name}</h4>
                      {funnelData.seller.verified && (
                        <Badge className="bg-blue-100 text-blue-800">
                          <CheckCircle className="h-3 w-3 mr-1" />
                          Vérifié
                        </Badge>
                      )}
                    </div>
                    <div className="flex items-center space-x-4 text-sm text-gray-600">
                      <div className="flex items-center">
                        <Star className="h-4 w-4 text-yellow-400 fill-current mr-1" />
                        {funnelData.seller.rating}
                      </div>
                      <div className="flex items-center">
                        <Award className="h-4 w-4 mr-1" />
                        {funnelData.seller.totalSales.toLocaleString()} ventes
                      </div>
                      <div className="flex items-center">
                        <MapPin className="h-4 w-4 mr-1" />
                        {funnelData.seller.location}
                      </div>
                    </div>
                  </div>
                </div>

                <form onSubmit={handleContactSubmit} className="space-y-4">
                  <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                      <Label htmlFor="name">Nom</Label>
                      <Input
                        id="name"
                        value={customerInfo.name}
                        onChange={(e) => setCustomerInfo({ ...customerInfo, name: e.target.value })}
                        placeholder="Votre nom"
                      />
                    </div>
                    <div>
                      <Label htmlFor="email">Email</Label>
                      <Input
                        id="email"
                        type="email"
                        value={customerInfo.email}
                        onChange={(e) => setCustomerInfo({ ...customerInfo, email: e.target.value })}
                        placeholder="votre@email.com"
                      />
                    </div>
                  </div>
                  <div>
                    <Label htmlFor="phone">Téléphone (optionnel)</Label>
                    <Input
                      id="phone"
                      value={customerInfo.phone}
                      onChange={(e) => setCustomerInfo({ ...customerInfo, phone: e.target.value })}
                      placeholder="+33 6 12 34 56 78"
                    />
                  </div>
                  <div>
                    <Label htmlFor="message">Message</Label>
                    <Textarea
                      id="message"
                      value={customerInfo.message}
                      onChange={(e) => setCustomerInfo({ ...customerInfo, message: e.target.value })}
                      placeholder="Votre question ou message..."
                      rows={3}
                    />
                  </div>
                  <Button type="submit" variant="outline" className="w-full">
                    <Mail className="h-4 w-4 mr-2" />
                    Contacter le vendeur
                  </Button>
                </form>
              </CardContent>
            </Card>

            {/* Partage */}
            <Card>
              <CardHeader>
                <CardTitle>Partager cette offre</CardTitle>
                <CardDescription>Faites profiter vos amis de cette promotion exceptionnelle</CardDescription>
              </CardHeader>
              <CardContent>
                <div className="flex space-x-2">
                  <Button variant="outline" size="sm" className="flex-1">
                    <Share2 className="h-4 w-4 mr-2" />
                    Partager
                  </Button>
                  <Button variant="outline" size="sm">
                    <Heart className="h-4 w-4" />
                  </Button>
                </div>
              </CardContent>
            </Card>
          </div>
        </div>

        {/* Témoignages */}
        <div className="mt-16">
          <h2 className="text-3xl font-bold text-center mb-12">Ce que disent nos clients</h2>
          <div className="grid grid-cols-1 md:grid-cols-3 gap-8">
            {funnelData.testimonials.map((testimonial, index) => (
              <Card key={index}>
                <CardContent className="p-6">
                  <div className="flex items-center space-x-4 mb-4">
                    <Image
                      src={testimonial.avatar || "/placeholder.svg"}
                      alt={testimonial.name}
                      width={50}
                      height={50}
                      className="rounded-full"
                    />
                    <div>
                      <div className="flex items-center space-x-2">
                        <h4 className="font-semibold">{testimonial.name}</h4>
                        {testimonial.verified && (
                          <Badge className="bg-green-100 text-green-800 text-xs">
                            <CheckCircle className="h-3 w-3 mr-1" />
                            Vérifié
                          </Badge>
                        )}
                      </div>
                      <div className="flex items-center">
                        {[...Array(5)].map((_, i) => (
                          <Star
                            key={i}
                            className={`h-4 w-4 ${
                              i < testimonial.rating ? "text-yellow-400 fill-current" : "text-gray-300"
                            }`}
                          />
                        ))}
                      </div>
                    </div>
                  </div>
                  <p className="text-gray-700 italic">"{testimonial.comment}"</p>
                </CardContent>
              </Card>
            ))}
          </div>
        </div>

        {/* CTA final */}
        <div className="mt-16 text-center">
          <Card className="max-w-2xl mx-auto bg-gradient-to-r from-orange-500 to-red-500 text-white">
            <CardContent className="p-8">
              <h2 className="text-3xl font-bold mb-4">⏰ Ne manquez pas cette offre !</h2>
              <p className="text-xl mb-6">Plus que {funnelData.product.stock} unités disponibles</p>
              <div className="flex items-center justify-center space-x-2 mb-6 text-2xl font-mono">
                <div className="bg-white/20 px-3 py-2 rounded">
                  <span>{timeLeft.days}</span>
                  <div className="text-xs">JOURS</div>
                </div>
                <span>:</span>
                <div className="bg-white/20 px-3 py-2 rounded">
                  <span>{timeLeft.hours}</span>
                  <div className="text-xs">HEURES</div>
                </div>
                <span>:</span>
                <div className="bg-white/20 px-3 py-2 rounded">
                  <span>{timeLeft.minutes}</span>
                  <div className="text-xs">MIN</div>
                </div>
                <span>:</span>
                <div className="bg-white/20 px-3 py-2 rounded">
                  <span>{timeLeft.seconds}</span>
                  <div className="text-xs">SEC</div>
                </div>
              </div>
              <Button
                onClick={handleAddToCart}
                size="lg"
                className="bg-white text-orange-600 hover:bg-gray-100 text-xl px-8 py-4"
              >
                <Zap className="h-6 w-6 mr-2" />
                COMMANDER MAINTENANT
              </Button>
            </CardContent>
          </Card>
        </div>
      </div>
    </div>
  )
}
