"use client"

import { useState } from "react"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Badge } from "@/components/ui/badge"
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from "@/components/ui/dialog"
import { Crown, Zap, Target, Gift, Share2, BarChart3, Megaphone, Check, X } from "lucide-react"

interface PremiumUpgradeModalProps {
  isOpen: boolean
  onClose: () => void
  onUpgrade: () => void
  feature?: string
}

export function PremiumUpgradeModal({ isOpen, onClose, onUpgrade, feature }: PremiumUpgradeModalProps) {
  const [selectedPlan, setSelectedPlan] = useState("monthly")

  const plans = [
    {
      id: "monthly",
      name: "Mensuel",
      price: 29,
      period: "mois",
      popular: false,
    },
    {
      id: "yearly",
      name: "Annuel",
      price: 290,
      period: "an",
      popular: true,
      savings: "2 mois gratuits",
    },
  ]

  const features = [
    {
      icon: Zap,
      title: "Tunnels de vente illimités",
      description: "Créez autant de tunnels que vous voulez",
      free: false,
      premium: true,
    },
    {
      icon: Share2,
      title: "Partage sur tous les réseaux",
      description: "LinkedIn, Instagram, Email et plus",
      free: false,
      premium: true,
    },
    {
      icon: Gift,
      title: "Coupons de réduction",
      description: "Créez des promotions personnalisées",
      free: "Limité",
      premium: true,
    },
    {
      icon: Target,
      title: "Analytics avancés",
      description: "Suivi détaillé des performances",
      free: false,
      premium: true,
    },
    {
      icon: BarChart3,
      title: "Rapports détaillés",
      description: "Exportez vos données",
      free: false,
      premium: true,
    },
    {
      icon: Megaphone,
      title: "Campagnes publicitaires",
      description: "Boostez vos produits",
      free: false,
      premium: true,
    },
  ]

  const handleUpgrade = () => {
    onUpgrade()
    onClose()
  }

  return (
    <Dialog open={isOpen} onOpenChange={onClose}>
      <DialogContent className="max-w-4xl max-h-[90vh] overflow-y-auto">
        <DialogHeader>
          <DialogTitle className="flex items-center text-2xl">
            <Crown className="h-6 w-6 mr-2 text-yellow-500" />
            Passez à Premium
          </DialogTitle>
          <DialogDescription>
            {feature
              ? `Débloquez ${feature} et toutes les fonctionnalités avancées`
              : "Débloquez toutes les fonctionnalités pour maximiser vos ventes"}
          </DialogDescription>
        </DialogHeader>

        <div className="space-y-8">
          {/* Plans tarifaires */}
          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
            {plans.map((plan) => (
              <Card
                key={plan.id}
                className={`cursor-pointer transition-all ${
                  selectedPlan === plan.id ? "ring-2 ring-blue-500 border-blue-500" : "hover:border-gray-300"
                } ${plan.popular ? "relative" : ""}`}
                onClick={() => setSelectedPlan(plan.id)}
              >
                {plan.popular && (
                  <div className="absolute -top-3 left-1/2 transform -translate-x-1/2">
                    <Badge className="bg-gradient-to-r from-blue-500 to-purple-600 text-white">Le plus populaire</Badge>
                  </div>
                )}
                <CardHeader className="text-center pb-2">
                  <CardTitle className="text-lg">{plan.name}</CardTitle>
                  <div className="space-y-1">
                    <div className="text-3xl font-bold">
                      {plan.price}€<span className="text-lg font-normal text-gray-500">/{plan.period}</span>
                    </div>
                    {plan.savings && (
                      <Badge variant="outline" className="text-green-600 border-green-600">
                        {plan.savings}
                      </Badge>
                    )}
                  </div>
                </CardHeader>
                <CardContent className="pt-2">
                  <div className="text-center text-sm text-gray-500">
                    {plan.id === "yearly" && <span>Soit {(plan.price / 12).toFixed(0)}€/mois</span>}
                  </div>
                </CardContent>
              </Card>
            ))}
          </div>

          {/* Comparaison des fonctionnalités */}
          <div className="space-y-4">
            <h3 className="text-lg font-semibold">Comparaison des fonctionnalités</h3>
            <div className="overflow-x-auto">
              <table className="w-full">
                <thead>
                  <tr className="border-b">
                    <th className="text-left py-3 px-4">Fonctionnalité</th>
                    <th className="text-center py-3 px-4 w-24">Gratuit</th>
                    <th className="text-center py-3 px-4 w-24 bg-gradient-to-r from-yellow-50 to-yellow-100">
                      <div className="flex items-center justify-center">
                        <Crown className="h-4 w-4 text-yellow-600 mr-1" />
                        Premium
                      </div>
                    </th>
                  </tr>
                </thead>
                <tbody>
                  {features.map((feature, index) => (
                    <tr key={index} className="border-b border-gray-100">
                      <td className="py-4 px-4">
                        <div className="flex items-center space-x-3">
                          <div className="p-2 bg-blue-50 rounded-lg">
                            <feature.icon className="h-4 w-4 text-blue-600" />
                          </div>
                          <div>
                            <div className="font-medium">{feature.title}</div>
                            <div className="text-sm text-gray-500">{feature.description}</div>
                          </div>
                        </div>
                      </td>
                      <td className="text-center py-4 px-4">
                        {feature.free === true ? (
                          <Check className="h-5 w-5 text-green-500 mx-auto" />
                        ) : feature.free === false ? (
                          <X className="h-5 w-5 text-red-500 mx-auto" />
                        ) : (
                          <span className="text-xs text-gray-500">{feature.free}</span>
                        )}
                      </td>
                      <td className="text-center py-4 px-4 bg-gradient-to-r from-yellow-50 to-yellow-100">
                        {feature.premium ? (
                          <Check className="h-5 w-5 text-green-500 mx-auto" />
                        ) : (
                          <X className="h-5 w-5 text-red-500 mx-auto" />
                        )}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </div>

          {/* Témoignages */}
          <div className="space-y-4">
            <h3 className="text-lg font-semibold">Ce que disent nos utilisateurs Premium</h3>
            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
              <Card className="bg-gradient-to-br from-blue-50 to-blue-100">
                <CardContent className="p-4">
                  <div className="flex items-center space-x-2 mb-2">
                    {[...Array(5)].map((_, i) => (
                      <div key={i} className="w-4 h-4 bg-yellow-400 rounded-full" />
                    ))}
                  </div>
                  <p className="text-sm text-gray-700 mb-2">
                    "Mes ventes ont augmenté de 300% depuis que j'utilise les tunnels de vente Premium !"
                  </p>
                  <p className="text-xs text-gray-500">- Marie, Vendeuse</p>
                </CardContent>
              </Card>
              <Card className="bg-gradient-to-br from-green-50 to-green-100">
                <CardContent className="p-4">
                  <div className="flex items-center space-x-2 mb-2">
                    {[...Array(5)].map((_, i) => (
                      <div key={i} className="w-4 h-4 bg-yellow-400 rounded-full" />
                    ))}
                  </div>
                  <p className="text-sm text-gray-700 mb-2">
                    "Les analytics détaillés m'aident à optimiser mes campagnes en temps réel."
                  </p>
                  <p className="text-xs text-gray-500">- Pierre, Fournisseur</p>
                </CardContent>
              </Card>
            </div>
          </div>

          {/* Actions */}
          <div className="flex space-x-4 pt-4 border-t">
            <Button variant="outline" onClick={onClose} className="flex-1">
              Peut-être plus tard
            </Button>
            <Button
              onClick={handleUpgrade}
              className="flex-1 bg-gradient-to-r from-yellow-400 to-yellow-600 hover:from-yellow-500 hover:to-yellow-700"
            >
              <Crown className="h-4 w-4 mr-2" />
              Passer à Premium - {plans.find((p) => p.id === selectedPlan)?.price}€
            </Button>
          </div>

          <div className="text-center text-xs text-gray-500">
            Annulation possible à tout moment • Garantie satisfait ou remboursé 30 jours
          </div>
        </div>
      </DialogContent>
    </Dialog>
  )
}
