"use client"

import { useState } from "react"
import { Button } from "@/components/ui/button"
import { Card, CardContent } from "@/components/ui/card"
import { Badge } from "@/components/ui/badge"
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
  DialogTrigger,
} from "@/components/ui/dialog"
import { Share2, Facebook, Twitter, MessageCircle, Copy, Gift, Crown, Zap, ExternalLink } from "lucide-react"
import Link from "next/link"
import type { Product } from "@/lib/store"

interface ProductShareWidgetProps {
  product: Product
  isPremium?: boolean
}

export function ProductShareWidget({ product, isPremium = false }: ProductShareWidgetProps) {
  const [isOpen, setIsOpen] = useState(false)
  const [copiedUrl, setCopiedUrl] = useState(false)

  const shareUrl = `https://linkmarket.com/products/${product.id}`

  const quickSharePlatforms = [
    {
      name: "Facebook",
      icon: Facebook,
      color: "bg-blue-600",
      shareUrl: `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(shareUrl)}`,
    },
    {
      name: "Twitter",
      icon: Twitter,
      color: "bg-sky-500",
      shareUrl: `https://twitter.com/intent/tweet?url=${encodeURIComponent(shareUrl)}&text=${encodeURIComponent(`Découvrez ${product.name}`)}`,
    },
    {
      name: "WhatsApp",
      icon: MessageCircle,
      color: "bg-green-500",
      shareUrl: `https://wa.me/?text=${encodeURIComponent(`${product.name} - ${shareUrl}`)}`,
    },
  ]

  const handleCopyUrl = async () => {
    try {
      await navigator.clipboard.writeText(shareUrl)
      setCopiedUrl(true)
      setTimeout(() => setCopiedUrl(false), 2000)
    } catch (err) {
      console.error("Erreur lors de la copie:", err)
    }
  }

  const handleQuickShare = (platform: any) => {
    window.open(platform.shareUrl, "_blank", "width=600,height=400")
  }

  return (
    <Dialog open={isOpen} onOpenChange={setIsOpen}>
      <DialogTrigger asChild>
        <Button variant="outline" className="w-full">
          <Share2 className="h-4 w-4 mr-2" />
          Partager ce produit
        </Button>
      </DialogTrigger>
      <DialogContent className="max-w-md">
        <DialogHeader>
          <DialogTitle className="flex items-center">
            <Share2 className="h-5 w-5 mr-2" />
            Partager le produit
          </DialogTitle>
          <DialogDescription>Partagez "{product.name}" et augmentez vos ventes</DialogDescription>
        </DialogHeader>

        <div className="space-y-6">
          {/* Aperçu du produit */}
          <div className="flex items-center space-x-3 p-3 bg-gray-50 rounded-lg">
            <img
              src={product.image || "/placeholder.svg"}
              alt={product.name}
              className="w-12 h-12 object-cover rounded"
            />
            <div className="flex-1 min-w-0">
              <h4 className="font-medium truncate">{product.name}</h4>
              <p className="text-sm text-gray-500">{product.price}€</p>
            </div>
          </div>

          {/* Partage rapide */}
          <div className="space-y-3">
            <h4 className="font-medium">Partage rapide</h4>
            <div className="grid grid-cols-3 gap-3">
              {quickSharePlatforms.map((platform) => (
                <Button
                  key={platform.name}
                  variant="outline"
                  className="h-auto flex-col py-3 space-y-1"
                  onClick={() => handleQuickShare(platform)}
                >
                  <div className={`p-2 rounded-full ${platform.color} text-white`}>
                    <platform.icon className="h-4 w-4" />
                  </div>
                  <span className="text-xs">{platform.name}</span>
                </Button>
              ))}
            </div>
          </div>

          {/* Copier l'URL */}
          <div className="space-y-2">
            <h4 className="font-medium">Lien direct</h4>
            <div className="flex items-center space-x-2">
              <input
                type="text"
                value={shareUrl}
                readOnly
                className="flex-1 px-3 py-2 text-sm border rounded-md bg-gray-50"
              />
              <Button size="sm" onClick={handleCopyUrl}>
                <Copy className="h-4 w-4" />
              </Button>
            </div>
            {copiedUrl && <p className="text-xs text-green-600">URL copiée dans le presse-papiers !</p>}
          </div>

          {/* Fonctionnalités avancées */}
          <Card className="border-dashed">
            <CardContent className="p-4 text-center space-y-3">
              <div className="flex items-center justify-center space-x-2">
                <Zap className="h-5 w-5 text-blue-600" />
                <span className="font-medium">Fonctionnalités avancées</span>
                {!isPremium && <Crown className="h-4 w-4 text-yellow-500" />}
              </div>

              <div className="space-y-2 text-sm text-gray-600">
                <div className="flex items-center justify-center space-x-1">
                  <Gift className="h-4 w-4" />
                  <span>Coupons de réduction</span>
                </div>
                <div className="flex items-center justify-center space-x-1">
                  <Zap className="h-4 w-4" />
                  <span>Tunnel de vente personnalisé</span>
                </div>
                <div className="flex items-center justify-center space-x-1">
                  <Share2 className="h-4 w-4" />
                  <span>Analytics de partage</span>
                </div>
              </div>

              <Link href={`/products/${product.id}/share`} className="block">
                <Button className="w-full" onClick={() => setIsOpen(false)}>
                  <ExternalLink className="h-4 w-4 mr-2" />
                  Ouvrir les options avancées
                </Button>
              </Link>

              {!isPremium && (
                <div className="pt-2 border-t">
                  <Badge className="bg-gradient-to-r from-yellow-400 to-yellow-600 text-white">
                    <Crown className="h-3 w-3 mr-1" />
                    Premium requis
                  </Badge>
                </div>
              )}
            </CardContent>
          </Card>
        </div>
      </DialogContent>
    </Dialog>
  )
}
