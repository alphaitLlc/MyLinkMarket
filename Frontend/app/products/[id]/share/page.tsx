"use client"

import { DialogTrigger } from "@/components/ui/dialog"

import { useState, useEffect } from "react"
import { useParams, useRouter } from "next/navigation"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { Textarea } from "@/components/ui/textarea"
import { Switch } from "@/components/ui/switch"
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs"
import { Badge } from "@/components/ui/badge"
import { Slider } from "@/components/ui/slider"
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select"
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from "@/components/ui/dialog"
import {
  ArrowLeft,
  Share2,
  Facebook,
  Twitter,
  Linkedin,
  Instagram,
  MessageCircle,
  Copy,
  QrCode,
  Crown,
  Zap,
  Gift,
  TrendingUp,
  Eye,
  MousePointer,
  DollarSign,
  Star,
  Lock,
  Unlock,
  ExternalLink,
  Download,
  Target,
} from "lucide-react"
import Link from "next/link"
import { useStore } from "@/lib/store"

export default function ProductSharePage() {
  const params = useParams()
  const router = useRouter()
  const productId = Number.parseInt(params.id as string)
  const { products, user } = useStore()

  const product = products.find((p) => p.id === productId)
  const [isPremium, setIsPremium] = useState(false)
  const [copiedUrl, setCopiedUrl] = useState(false)

  // États pour les promotions et coupons
  const [promotionSettings, setPromotionSettings] = useState({
    isActive: false,
    type: "percentage", // percentage, fixed, bundle
    value: 10,
    startDate: "",
    endDate: "",
    maxUses: 100,
    minOrderAmount: 0,
    description: "",
    code: "",
  })

  // États pour le partage social
  const [shareSettings, setShareSettings] = useState({
    customMessage: "",
    includeDiscount: true,
    trackClicks: true,
    autoGenerateContent: true,
  })

  // États pour le tunnel de vente
  const [funnelSettings, setFunnelSettings] = useState({
    enabled: false,
    template: "product-focus",
    customDomain: "",
    seoOptimized: true,
    mobileOptimized: true,
  })

  const [shareStats, setShareStats] = useState({
    totalShares: 245,
    totalClicks: 1890,
    conversions: 127,
    revenue: 6350,
    topPlatform: "Facebook",
  })

  useEffect(() => {
    // Simuler la vérification du statut Premium
    setIsPremium(user?.type === "supplier" || Math.random() > 0.5)
  }, [user])

  if (!product) {
    return <div>Produit non trouvé</div>
  }

  const generateCouponCode = () => {
    const code = `${product.name.substring(0, 3).toUpperCase()}${Math.random().toString(36).substring(2, 8).toUpperCase()}`
    setPromotionSettings({ ...promotionSettings, code })
  }

  const generateShareUrl = () => {
    let url = `https://linkmarket.com/products/${product.id}`
    if (promotionSettings.isActive && promotionSettings.code) {
      url += `?coupon=${promotionSettings.code}`
    }
    return url
  }

  const generateSocialContent = (platform: string) => {
    const baseMessage = shareSettings.customMessage || `Découvrez ${product.name} - ${product.description}`
    const discountText = promotionSettings.isActive
      ? `\n🎉 OFFRE SPÉCIALE: ${promotionSettings.value}${promotionSettings.type === "percentage" ? "%" : "€"} de réduction avec le code ${promotionSettings.code}!`
      : ""

    const platformSpecific = {
      facebook: `${baseMessage}${discountText}\n\n#promo #${product.category.toLowerCase()} #linkmarket`,
      twitter: `${baseMessage}${discountText}\n\n#promo #deal #${product.category.toLowerCase()}`,
      linkedin: `${baseMessage}${discountText}\n\nParfait pour les professionnels de ${product.category}.`,
      instagram: `${baseMessage}${discountText}\n\n#promo #shopping #${product.category.toLowerCase()} #deal`,
      whatsapp: `${baseMessage}${discountText}\n\nRegarde ça: ${generateShareUrl()}`,
      tiktok: `${baseMessage}${discountText}\n\n#fyp #promo #${product.category.toLowerCase()} #deal #shopping`,
      snapchat: `${baseMessage}${discountText}\n\n🔥 Offre limitée !`,
      youtube: `${baseMessage}${discountText}\n\nDécouvrez ce produit incroyable !`,
    }

    return platformSpecific[platform as keyof typeof platformSpecific] || baseMessage
  }

  const socialPlatforms = [
    {
      name: "Facebook",
      icon: Facebook,
      color: "bg-blue-600",
      premium: false,
      shareUrl: `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(generateShareUrl())}`,
    },
    {
      name: "Twitter",
      icon: Twitter,
      color: "bg-sky-500",
      premium: false,
      shareUrl: `https://twitter.com/intent/tweet?url=${encodeURIComponent(generateShareUrl())}&text=${encodeURIComponent(generateSocialContent("twitter"))}`,
    },
    {
      name: "LinkedIn",
      icon: Linkedin,
      color: "bg-blue-700",
      premium: true,
      shareUrl: `https://www.linkedin.com/sharing/share-offsite/?url=${encodeURIComponent(generateShareUrl())}`,
    },
    {
      name: "Instagram",
      icon: Instagram,
      color: "bg-gradient-to-r from-purple-500 to-pink-500",
      premium: true,
      shareUrl: "#",
    },
    {
      name: "WhatsApp",
      icon: MessageCircle,
      color: "bg-green-500",
      premium: false,
      shareUrl: `https://wa.me/?text=${encodeURIComponent(generateSocialContent("whatsapp"))}`,
    },
    {
      name: "TikTok",
      icon: () => (
        <svg className="h-6 w-6" viewBox="0 0 24 24" fill="currentColor">
          <path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64 2.93 2.93 0 0 1 .88.13V9.4a6.84 6.84 0 0 0-.88-.05A6.33 6.33 0 0 0 5.16 20.5a6.33 6.33 0 0 0 10.86-4.43V7.83a8.24 8.24 0 0 0 4.77 1.52v-3.4a4.85 4.85 0 0 1-1.2-.26z" />
        </svg>
      ),
      color: "bg-black",
      premium: true,
      shareUrl: `https://www.tiktok.com/upload?text=${encodeURIComponent(generateSocialContent("tiktok"))}`,
    },
    {
      name: "Snapchat",
      icon: () => (
        <svg className="h-6 w-6" viewBox="0 0 24 24" fill="currentColor">
          <path d="M12.017 0C5.396 0 .029 5.367.029 11.987c0 5.079 3.158 9.417 7.618 11.174-.105-.949-.199-2.403.041-3.439.219-.937 1.406-5.957 1.406-5.957s-.359-.72-.359-1.781c0-1.663.967-2.911 2.168-2.911 1.024 0 1.518.769 1.518 1.688 0 1.029-.653 2.567-.992 3.992-.285 1.193.6 2.165 1.775 2.165 2.128 0 3.768-2.245 3.768-5.487 0-2.861-2.063-4.869-5.008-4.869-3.41 0-5.409 2.562-5.409 5.199 0 1.033.394 2.143.889 2.741.099.12.112.225.085.345-.09.375-.293 1.199-.334 1.363-.053.225-.172.271-.402.165-1.495-.69-2.433-2.878-2.433-4.646 0-3.776 2.748-7.252 7.92-7.252 4.158 0 7.392 2.967 7.392 6.923 0 4.135-2.607 7.462-6.233 7.462-1.214 0-2.357-.629-2.748-1.378 0 0-.599 2.282-.744 2.840-.282 1.084-1.064 2.456-1.549 3.235C9.584 23.815 10.77 24 12.017 24c6.624 0 11.99-5.367 11.99-11.987C24.007 5.367 18.641.001 12.017.001z" />
        </svg>
      ),
      color: "bg-yellow-400",
      premium: true,
      shareUrl: "#",
    },
    {
      name: "YouTube",
      icon: () => (
        <svg className="h-6 w-6" viewBox="0 0 24 24" fill="currentColor">
          <path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z" />
        </svg>
      ),
      color: "bg-red-600",
      premium: true,
      shareUrl: "#",
    },
  ]

  const handleCopyUrl = async () => {
    try {
      await navigator.clipboard.writeText(generateShareUrl())
      setCopiedUrl(true)
      setTimeout(() => setCopiedUrl(false), 2000)
    } catch (err) {
      console.error("Erreur lors de la copie:", err)
    }
  }

  const handleSocialShare = (platform: any) => {
    if (!isPremium && platform.premium) {
      alert("Cette fonctionnalité nécessite un accès Premium !")
      return
    }

    if (platform.name === "Instagram") {
      handleCopyUrl()
      alert("URL copiée ! Collez-la dans votre story ou post Instagram.")
      return
    }

    if (platform.name === "Snapchat") {
      handleCopyUrl()
      alert("URL copiée ! Partagez-la dans votre story Snapchat.")
      return
    }

    if (platform.name === "YouTube") {
      handleCopyUrl()
      alert("URL copiée ! Utilisez-la dans la description de votre vidéo YouTube.")
      return
    }

    if (platform.name === "TikTok") {
      handleCopyUrl()
      alert("URL copiée ! Ajoutez-la à votre bio TikTok ou dans les commentaires.")
      return
    }

    window.open(platform.shareUrl, "_blank", "width=600,height=400")
  }

  const handleCreateFunnel = () => {
    if (!isPremium) {
      alert("La création de tunnel de vente nécessite un accès Premium !")
      return
    }
    router.push(`/dashboard/seller/funnels/create?product=${product.id}`)
  }

  const calculateDiscountedPrice = () => {
    if (!promotionSettings.isActive) return product.price

    if (promotionSettings.type === "percentage") {
      return product.price * (1 - promotionSettings.value / 100)
    } else {
      return Math.max(0, product.price - promotionSettings.value)
    }
  }

  return (
    <div className="container mx-auto py-8">
      <div className="mb-8">
        <Link
          href={`/products/${product.id}`}
          className="inline-flex items-center text-blue-600 hover:text-blue-700 mb-4"
        >
          <ArrowLeft className="h-4 w-4 mr-2" />
          Retour au produit
        </Link>

        <div className="flex justify-between items-center">
          <div>
            <h1 className="text-3xl font-bold">Partager le produit</h1>
            <p className="text-gray-500 mt-1">Maximisez vos ventes avec nos outils de partage avancés</p>
          </div>
          {!isPremium && (
            <Dialog>
              <DialogTrigger asChild>
                <Button className="bg-gradient-to-r from-yellow-400 to-yellow-600 text-white">
                  <Crown className="h-4 w-4 mr-2" />
                  Débloquer Premium
                </Button>
              </DialogTrigger>
              <DialogContent className="max-w-md">
                <DialogHeader>
                  <DialogTitle className="flex items-center">
                    <Crown className="h-5 w-5 mr-2 text-yellow-500" />
                    Accès Premium
                  </DialogTitle>
                  <DialogDescription>Débloquez toutes les fonctionnalités de partage avancées</DialogDescription>
                </DialogHeader>
                <div className="space-y-4">
                  <div className="p-4 bg-gradient-to-r from-yellow-50 to-yellow-100 rounded-lg">
                    <h3 className="font-medium mb-2">Fonctionnalités Premium :</h3>
                    <ul className="space-y-1 text-sm">
                      <li className="flex items-center">
                        <Zap className="h-4 w-4 mr-2 text-yellow-600" />
                        Tunnel de vente personnalisé
                      </li>
                      <li className="flex items-center">
                        <Target className="h-4 w-4 mr-2 text-yellow-600" />
                        Partage sur tous les réseaux
                      </li>
                      <li className="flex items-center">
                        <Gift className="h-4 w-4 mr-2 text-yellow-600" />
                        Coupons de réduction illimités
                      </li>
                      <li className="flex items-center">
                        <TrendingUp className="h-4 w-4 mr-2 text-yellow-600" />
                        Analytics avancés
                      </li>
                    </ul>
                  </div>
                  <Button
                    className="w-full bg-gradient-to-r from-yellow-400 to-yellow-600"
                    onClick={() => setIsPremium(true)}
                  >
                    Activer Premium - 29€/mois
                  </Button>
                </div>
              </DialogContent>
            </Dialog>
          )}
        </div>
      </div>

      {/* Aperçu du produit */}
      <Card className="mb-8">
        <CardContent className="p-6">
          <div className="flex items-center space-x-4">
            <img
              src={product.image || "/placeholder.svg"}
              alt={product.name}
              className="w-20 h-20 object-cover rounded-lg"
            />
            <div className="flex-1">
              <h3 className="text-xl font-bold">{product.name}</h3>
              <p className="text-gray-500">{product.description}</p>
              <div className="flex items-center space-x-4 mt-2">
                <div className="flex items-center space-x-2">
                  {promotionSettings.isActive ? (
                    <>
                      <span className="text-2xl font-bold text-green-600">
                        {calculateDiscountedPrice().toFixed(2)}€
                      </span>
                      <span className="text-lg text-gray-500 line-through">{product.price}€</span>
                      <Badge className="bg-red-100 text-red-800">
                        -{promotionSettings.value}
                        {promotionSettings.type === "percentage" ? "%" : "€"}
                      </Badge>
                    </>
                  ) : (
                    <span className="text-2xl font-bold">{product.price}€</span>
                  )}
                </div>
                <div className="flex items-center">
                  <Star className="h-4 w-4 text-yellow-500 mr-1" />
                  <span>{product.rating}</span>
                  <span className="text-gray-500 ml-1">({product.reviews} avis)</span>
                </div>
              </div>
            </div>
          </div>
        </CardContent>
      </Card>

      <div className="grid grid-cols-1 lg:grid-cols-3 gap-8">
        {/* Contenu principal */}
        <div className="lg:col-span-2">
          <Tabs defaultValue="share" className="w-full">
            <TabsList className="grid w-full grid-cols-4">
              <TabsTrigger value="share">Partage</TabsTrigger>
              <TabsTrigger value="promotions">Promotions</TabsTrigger>
              <TabsTrigger value="funnel">Tunnel</TabsTrigger>
              <TabsTrigger value="analytics">Analytics</TabsTrigger>
            </TabsList>

            <TabsContent value="share" className="space-y-6">
              {/* URL de partage */}
              <Card>
                <CardHeader>
                  <CardTitle className="flex items-center">
                    <Share2 className="h-5 w-5 mr-2" />
                    URL de partage
                  </CardTitle>
                </CardHeader>
                <CardContent className="space-y-4">
                  <div className="flex items-center space-x-2">
                    <Input value={generateShareUrl()} readOnly className="flex-1" />
                    <Button onClick={handleCopyUrl} variant="outline">
                      <Copy className="h-4 w-4 mr-2" />
                      {copiedUrl ? "Copié !" : "Copier"}
                    </Button>
                  </div>

                  <div className="space-y-2">
                    <Label htmlFor="custom-message">Message personnalisé</Label>
                    <Textarea
                      id="custom-message"
                      placeholder="Ajoutez un message personnalisé pour accompagner le partage..."
                      value={shareSettings.customMessage}
                      onChange={(e) => setShareSettings({ ...shareSettings, customMessage: e.target.value })}
                      rows={3}
                    />
                  </div>

                  <div className="flex items-center justify-between">
                    <Label>Inclure la promotion dans le partage</Label>
                    <Switch
                      checked={shareSettings.includeDiscount}
                      onCheckedChange={(checked) => setShareSettings({ ...shareSettings, includeDiscount: checked })}
                    />
                  </div>
                </CardContent>
              </Card>

              {/* Réseaux sociaux */}
              <Card>
                <CardHeader>
                  <CardTitle>Partager sur les réseaux sociaux</CardTitle>
                </CardHeader>
                <CardContent>
                  <div className="grid grid-cols-2 md:grid-cols-3 gap-4">
                    {socialPlatforms.map((platform) => (
                      <div key={platform.name} className="relative">
                        <Button
                          variant="outline"
                          className={`h-auto flex-col py-4 space-y-2 w-full ${
                            !isPremium && platform.premium ? "opacity-50" : ""
                          }`}
                          onClick={() => handleSocialShare(platform)}
                          disabled={!isPremium && platform.premium}
                        >
                          <div className={`p-3 rounded-full ${platform.color} text-white`}>
                            <platform.icon className="h-6 w-6" />
                          </div>
                          <span>{platform.name}</span>
                        </Button>
                        {!isPremium && platform.premium && (
                          <div className="absolute top-2 right-2">
                            <Crown className="h-4 w-4 text-yellow-500" />
                          </div>
                        )}
                      </div>
                    ))}
                  </div>

                  {!isPremium && (
                    <div className="mt-4 p-4 bg-yellow-50 border border-yellow-200 rounded-lg">
                      <div className="flex items-center">
                        <Lock className="h-5 w-5 text-yellow-600 mr-2" />
                        <span className="font-medium text-yellow-800">
                          Débloquez LinkedIn, Instagram, TikTok, Snapchat, YouTube et Email avec Premium
                        </span>
                      </div>
                    </div>
                  )}
                </CardContent>
              </Card>

              {/* QR Code */}
              <Card>
                <CardHeader>
                  <CardTitle className="flex items-center">
                    <QrCode className="h-5 w-5 mr-2" />
                    QR Code
                  </CardTitle>
                </CardHeader>
                <CardContent className="text-center space-y-4">
                  <div className="inline-block p-4 bg-white border rounded-lg">
                    <div className="w-48 h-48 bg-gray-100 flex items-center justify-center">
                      <QrCode className="h-16 w-16 text-gray-400" />
                    </div>
                  </div>
                  <p className="text-sm text-gray-500">QR Code pour accès direct au produit</p>
                  <Button variant="outline">
                    <Download className="h-4 w-4 mr-2" />
                    Télécharger
                  </Button>
                </CardContent>
              </Card>
            </TabsContent>

            <TabsContent value="promotions" className="space-y-6">
              <Card>
                <CardHeader>
                  <CardTitle className="flex items-center">
                    <Gift className="h-5 w-5 mr-2" />
                    Créer une promotion
                  </CardTitle>
                </CardHeader>
                <CardContent className="space-y-6">
                  <div className="flex items-center justify-between">
                    <div>
                      <Label className="text-base">Activer la promotion</Label>
                      <p className="text-sm text-gray-500">Créer une offre spéciale pour ce produit</p>
                    </div>
                    <Switch
                      checked={promotionSettings.isActive}
                      onCheckedChange={(checked) => setPromotionSettings({ ...promotionSettings, isActive: checked })}
                    />
                  </div>

                  {promotionSettings.isActive && (
                    <div className="space-y-6 p-4 bg-gray-50 rounded-lg">
                      <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div className="space-y-2">
                          <Label>Type de réduction</Label>
                          <Select
                            value={promotionSettings.type}
                            onValueChange={(value) => setPromotionSettings({ ...promotionSettings, type: value })}
                          >
                            <SelectTrigger>
                              <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                              <SelectItem value="percentage">Pourcentage (%)</SelectItem>
                              <SelectItem value="fixed">Montant fixe (€)</SelectItem>
                            </SelectContent>
                          </Select>
                        </div>

                        <div className="space-y-2">
                          <Label>Valeur de la réduction</Label>
                          <div className="flex items-center space-x-2">
                            <Slider
                              value={[promotionSettings.value]}
                              onValueChange={(value) => setPromotionSettings({ ...promotionSettings, value: value[0] })}
                              max={promotionSettings.type === "percentage" ? 50 : product.price}
                              min={1}
                              step={1}
                              className="flex-1"
                            />
                            <span className="w-16 text-center">
                              {promotionSettings.value}
                              {promotionSettings.type === "percentage" ? "%" : "€"}
                            </span>
                          </div>
                        </div>
                      </div>

                      <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div className="space-y-2">
                          <Label>Date de début</Label>
                          <Input
                            type="datetime-local"
                            value={promotionSettings.startDate}
                            onChange={(e) => setPromotionSettings({ ...promotionSettings, startDate: e.target.value })}
                          />
                        </div>

                        <div className="space-y-2">
                          <Label>Date de fin</Label>
                          <Input
                            type="datetime-local"
                            value={promotionSettings.endDate}
                            onChange={(e) => setPromotionSettings({ ...promotionSettings, endDate: e.target.value })}
                          />
                        </div>
                      </div>

                      <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div className="space-y-2">
                          <Label>Nombre d'utilisations max</Label>
                          <Input
                            type="number"
                            value={promotionSettings.maxUses}
                            onChange={(e) =>
                              setPromotionSettings({ ...promotionSettings, maxUses: Number.parseInt(e.target.value) })
                            }
                          />
                        </div>

                        <div className="space-y-2">
                          <Label>Montant minimum de commande</Label>
                          <Input
                            type="number"
                            value={promotionSettings.minOrderAmount}
                            onChange={(e) =>
                              setPromotionSettings({
                                ...promotionSettings,
                                minOrderAmount: Number.parseFloat(e.target.value),
                              })
                            }
                          />
                        </div>
                      </div>

                      <div className="space-y-2">
                        <Label>Code promo</Label>
                        <div className="flex items-center space-x-2">
                          <Input
                            value={promotionSettings.code}
                            onChange={(e) =>
                              setPromotionSettings({ ...promotionSettings, code: e.target.value.toUpperCase() })
                            }
                            placeholder="PROMO2024"
                          />
                          <Button variant="outline" onClick={generateCouponCode}>
                            Générer
                          </Button>
                        </div>
                      </div>

                      <div className="space-y-2">
                        <Label>Description de l'offre</Label>
                        <Textarea
                          value={promotionSettings.description}
                          onChange={(e) => setPromotionSettings({ ...promotionSettings, description: e.target.value })}
                          placeholder="Décrivez votre offre spéciale..."
                          rows={3}
                        />
                      </div>

                      {/* Aperçu de la promotion */}
                      <div className="p-4 bg-green-50 border border-green-200 rounded-lg">
                        <h4 className="font-medium text-green-800 mb-2">Aperçu de la promotion :</h4>
                        <div className="space-y-1 text-sm text-green-700">
                          <p>• Prix original : {product.price}€</p>
                          <p>• Prix avec réduction : {calculateDiscountedPrice().toFixed(2)}€</p>
                          <p>• Économie : {(product.price - calculateDiscountedPrice()).toFixed(2)}€</p>
                          {promotionSettings.code && <p>• Code : {promotionSettings.code}</p>}
                        </div>
                      </div>
                    </div>
                  )}
                </CardContent>
              </Card>
            </TabsContent>

            <TabsContent value="funnel" className="space-y-6">
              <Card>
                <CardHeader>
                  <CardTitle className="flex items-center">
                    <Zap className="h-5 w-5 mr-2" />
                    Tunnel de vente
                    {!isPremium && <Crown className="h-4 w-4 ml-2 text-yellow-500" />}
                  </CardTitle>
                </CardHeader>
                <CardContent className="space-y-6">
                  {!isPremium ? (
                    <div className="p-6 bg-gradient-to-r from-yellow-50 to-yellow-100 rounded-lg text-center">
                      <Crown className="h-12 w-12 text-yellow-500 mx-auto mb-4" />
                      <h3 className="text-lg font-medium text-yellow-800 mb-2">Fonctionnalité Premium</h3>
                      <p className="text-yellow-700 mb-4">
                        Créez des tunnels de vente optimisés pour maximiser vos conversions
                      </p>
                      <Button
                        className="bg-gradient-to-r from-yellow-400 to-yellow-600"
                        onClick={() => setIsPremium(true)}
                      >
                        Débloquer maintenant
                      </Button>
                    </div>
                  ) : (
                    <div className="space-y-6">
                      <div className="flex items-center justify-between">
                        <div>
                          <Label className="text-base">Activer le tunnel de vente</Label>
                          <p className="text-sm text-gray-500">Créer une page de vente dédiée pour ce produit</p>
                        </div>
                        <Switch
                          checked={funnelSettings.enabled}
                          onCheckedChange={(checked) => setFunnelSettings({ ...funnelSettings, enabled: checked })}
                        />
                      </div>

                      {funnelSettings.enabled && (
                        <div className="space-y-4 p-4 bg-blue-50 rounded-lg">
                          <div className="space-y-2">
                            <Label>Template de tunnel</Label>
                            <Select
                              value={funnelSettings.template}
                              onValueChange={(value) => setFunnelSettings({ ...funnelSettings, template: value })}
                            >
                              <SelectTrigger>
                                <SelectValue />
                              </SelectTrigger>
                              <SelectContent>
                                <SelectItem value="product-focus">Focus Produit</SelectItem>
                                <SelectItem value="testimonials">Avec Témoignages</SelectItem>
                                <SelectItem value="comparison">Comparaison</SelectItem>
                                <SelectItem value="urgency">Urgence/Scarcité</SelectItem>
                              </SelectContent>
                            </Select>
                          </div>

                          <div className="space-y-2">
                            <Label>Domaine personnalisé (optionnel)</Label>
                            <Input
                              value={funnelSettings.customDomain}
                              onChange={(e) => setFunnelSettings({ ...funnelSettings, customDomain: e.target.value })}
                              placeholder="monsite.com"
                            />
                          </div>

                          <div className="space-y-4">
                            <div className="flex items-center justify-between">
                              <Label>Optimisation SEO</Label>
                              <Switch
                                checked={funnelSettings.seoOptimized}
                                onCheckedChange={(checked) =>
                                  setFunnelSettings({ ...funnelSettings, seoOptimized: checked })
                                }
                              />
                            </div>

                            <div className="flex items-center justify-between">
                              <Label>Optimisation mobile</Label>
                              <Switch
                                checked={funnelSettings.mobileOptimized}
                                onCheckedChange={(checked) =>
                                  setFunnelSettings({ ...funnelSettings, mobileOptimized: checked })
                                }
                              />
                            </div>
                          </div>

                          <div className="flex space-x-2">
                            <Button onClick={handleCreateFunnel} className="flex-1">
                              <Zap className="h-4 w-4 mr-2" />
                              Créer le tunnel
                            </Button>
                            <Button variant="outline">
                              <Eye className="h-4 w-4 mr-2" />
                              Aperçu
                            </Button>
                          </div>
                        </div>
                      )}
                    </div>
                  )}
                </CardContent>
              </Card>
            </TabsContent>

            <TabsContent value="analytics" className="space-y-6">
              <Card>
                <CardHeader>
                  <CardTitle className="flex items-center">
                    <TrendingUp className="h-5 w-5 mr-2" />
                    Statistiques de partage
                  </CardTitle>
                </CardHeader>
                <CardContent>
                  <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div className="text-center p-4 bg-blue-50 rounded-lg">
                      <Share2 className="h-8 w-8 text-blue-600 mx-auto mb-2" />
                      <p className="text-2xl font-bold text-blue-600">{shareStats.totalShares}</p>
                      <p className="text-sm text-gray-500">Partages</p>
                    </div>

                    <div className="text-center p-4 bg-green-50 rounded-lg">
                      <Eye className="h-8 w-8 text-green-600 mx-auto mb-2" />
                      <p className="text-2xl font-bold text-green-600">{shareStats.totalClicks.toLocaleString()}</p>
                      <p className="text-sm text-gray-500">Clics</p>
                    </div>

                    <div className="text-center p-4 bg-purple-50 rounded-lg">
                      <MousePointer className="h-8 w-8 text-purple-600 mx-auto mb-2" />
                      <p className="text-2xl font-bold text-purple-600">{shareStats.conversions}</p>
                      <p className="text-sm text-gray-500">Conversions</p>
                    </div>

                    <div className="text-center p-4 bg-yellow-50 rounded-lg">
                      <DollarSign className="h-8 w-8 text-yellow-600 mx-auto mb-2" />
                      <p className="text-2xl font-bold text-yellow-600">{shareStats.revenue.toLocaleString()}€</p>
                      <p className="text-sm text-gray-500">Revenus</p>
                    </div>
                  </div>

                  <div className="mt-6 p-4 bg-gray-50 rounded-lg">
                    <h4 className="font-medium mb-2">Plateforme la plus performante</h4>
                    <div className="flex items-center justify-between">
                      <span className="flex items-center">
                        <Facebook className="h-5 w-5 text-blue-600 mr-2" />
                        {shareStats.topPlatform}
                      </span>
                      <Badge className="bg-blue-100 text-blue-800">
                        {((shareStats.conversions / shareStats.totalClicks) * 100).toFixed(1)}% CVR
                      </Badge>
                    </div>
                  </div>
                </CardContent>
              </Card>
            </TabsContent>
          </Tabs>
        </div>

        {/* Sidebar */}
        <div className="space-y-6">
          {/* Statut Premium */}
          <Card>
            <CardHeader>
              <CardTitle className="flex items-center">
                {isPremium ? (
                  <>
                    <Crown className="h-5 w-5 mr-2 text-yellow-500" />
                    Statut Premium
                  </>
                ) : (
                  <>
                    <Lock className="h-5 w-5 mr-2 text-gray-500" />
                    Accès Gratuit
                  </>
                )}
              </CardTitle>
            </CardHeader>
            <CardContent>
              {isPremium ? (
                <div className="space-y-3">
                  <div className="flex items-center text-green-600">
                    <Unlock className="h-4 w-4 mr-2" />
                    <span className="text-sm">Toutes les fonctionnalités débloquées</span>
                  </div>
                  <div className="text-xs text-gray-500">Renouvellement automatique le 15/02/2024</div>
                </div>
              ) : (
                <div className="space-y-3">
                  <div className="text-sm text-gray-600">Fonctionnalités limitées disponibles</div>
                  <Button
                    size="sm"
                    className="w-full bg-gradient-to-r from-yellow-400 to-yellow-600"
                    onClick={() => setIsPremium(true)}
                  >
                    Passer à Premium
                  </Button>
                </div>
              )}
            </CardContent>
          </Card>

          {/* Actions rapides */}
          <Card>
            <CardHeader>
              <CardTitle>Actions rapides</CardTitle>
            </CardHeader>
            <CardContent className="space-y-3">
              <Button className="w-full" onClick={handleCopyUrl}>
                <Copy className="h-4 w-4 mr-2" />
                Copier l'URL
              </Button>

              <Button variant="outline" className="w-full" onClick={() => window.open(generateShareUrl(), "_blank")}>
                <ExternalLink className="h-4 w-4 mr-2" />
                Voir le produit
              </Button>

              <Button variant="outline" className="w-full" onClick={handleCreateFunnel} disabled={!isPremium}>
                <Zap className="h-4 w-4 mr-2" />
                Créer un tunnel
              </Button>
            </CardContent>
          </Card>

          {/* Conseils */}
          <Card>
            <CardHeader>
              <CardTitle>Conseils de partage</CardTitle>
            </CardHeader>
            <CardContent className="space-y-3">
              <div className="p-3 bg-blue-50 rounded-md">
                <h4 className="font-medium text-blue-900 mb-1">🎯 Ciblage</h4>
                <p className="text-sm text-blue-700">Adaptez votre message selon la plateforme et votre audience</p>
              </div>

              <div className="p-3 bg-green-50 rounded-md">
                <h4 className="font-medium text-green-900 mb-1">⏰ Timing</h4>
                <p className="text-sm text-green-700">Partagez aux heures de forte activité de votre audience</p>
              </div>

              <div className="p-3 bg-purple-50 rounded-md">
                <h4 className="font-medium text-purple-900 mb-1">🎁 Promotions</h4>
                <p className="text-sm text-purple-700">Les offres limitées dans le temps génèrent plus d'urgence</p>
              </div>
            </CardContent>
          </Card>
        </div>
      </div>
    </div>
  )
}
