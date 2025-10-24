"use client"

import type React from "react"

import { useState } from "react"
import { useRouter } from "next/navigation"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from "@/components/ui/card"
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs"
import { Badge } from "@/components/ui/badge"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { useToast } from "@/components/ui/use-toast"
import { useStore } from "@/lib/store"
import {
  Crown,
  CreditCard,
  Check,
  Share2,
  Zap,
  BarChart3,
  Target,
  Gift,
  Lock,
  Shield,
  Calendar,
  Users,
  MessageSquareText,
} from "lucide-react"

export default function PremiumPage() {
  const router = useRouter()
  const { toast } = useToast()
  const { setPremiumStatus } = useStore()
  const [paymentStep, setPaymentStep] = useState<"details" | "processing" | "success">("details")
  const [paymentMethod, setPaymentMethod] = useState<"card" | "paypal">("card")
  const [loading, setLoading] = useState(false)
  const [formData, setFormData] = useState({
    cardNumber: "",
    cardName: "",
    expiry: "",
    cvc: "",
    email: "",
  })

  const handleInputChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const { name, value } = e.target
    setFormData((prev) => ({ ...prev, [name]: value }))
  }

  const handlePaymentSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    setLoading(true)
    setPaymentStep("processing")

    // Simuler un traitement de paiement
    await new Promise((resolve) => setTimeout(resolve, 2000))

    setPaymentStep("success")
    setPremiumStatus(true)
    setLoading(false)

    toast({
      title: "Félicitations ! 🎉",
      description: "Votre compte Premium a été activé avec succès.",
      variant: "success",
    })

    // Rediriger vers la page de connexion des réseaux sociaux après 2 secondes
    setTimeout(() => {
      router.push("/premium/social-connect")
    }, 2000)
  }

  const premiumFeatures = [
    {
      icon: Share2,
      title: "Partage multi-réseaux",
      description: "Partagez sur tous les réseaux sociaux en un clic",
    },
    {
      icon: Zap,
      title: "Tunnels de vente avancés",
      description: "Créez des tunnels de vente optimisés pour la conversion",
    },
    {
      icon: BarChart3,
      title: "Analytics détaillés",
      description: "Suivez vos performances avec des rapports avancés",
    },
    {
      icon: Target,
      title: "Ciblage intelligent",
      description: "Atteignez votre audience idéale avec précision",
    },
    {
      icon: Gift,
      title: "Promotions illimitées",
      description: "Créez autant de codes promo que vous le souhaitez",
    },
    {
      icon: Calendar,
      title: "Planification de posts",
      description: "Programmez vos partages à l'avance",
    },
    {
      icon: Users,
      title: "Audience insights",
      description: "Analysez le comportement de votre audience",
    },
    {
      icon: MessageSquareText,
      title: "Assistant IA",
      description: "Bénéficiez d'un assistant intelligent pour vos partages",
    },
  ]

  return (
    <div className="container max-w-5xl py-10">
      <div className="mb-8 text-center">
        <h1 className="text-3xl font-bold flex items-center justify-center gap-2">
          <Crown className="h-8 w-8 text-yellow-500" />
          <span>LinkMarket Premium</span>
        </h1>
        <p className="text-gray-500 mt-2">Maximisez vos ventes avec nos outils avancés</p>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-3 gap-8">
        {/* Colonne de gauche - Avantages Premium */}
        <div className="md:col-span-1 space-y-6">
          <Card>
            <CardHeader>
              <CardTitle className="flex items-center">
                <Crown className="h-5 w-5 mr-2 text-yellow-500" />
                Avantages Premium
              </CardTitle>
              <CardDescription>Tout ce que vous obtenez avec Premium</CardDescription>
            </CardHeader>
            <CardContent className="space-y-4">
              {premiumFeatures.map((feature, index) => (
                <div key={index} className="flex items-start space-x-3">
                  <div className="p-1.5 rounded-full bg-yellow-100">
                    <feature.icon className="h-4 w-4 text-yellow-600" />
                  </div>
                  <div>
                    <h4 className="text-sm font-medium">{feature.title}</h4>
                    <p className="text-xs text-gray-500">{feature.description}</p>
                  </div>
                </div>
              ))}
            </CardContent>
            <CardFooter className="flex justify-center border-t pt-4">
              <Badge variant="outline" className="bg-yellow-50 text-yellow-700 border-yellow-200">
                Économisez 40% par rapport aux achats individuels
              </Badge>
            </CardFooter>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle className="text-sm">Témoignages</CardTitle>
            </CardHeader>
            <CardContent className="space-y-4">
              <div className="p-3 bg-blue-50 rounded-lg">
                <p className="text-sm italic text-blue-800">
                  "Mes ventes ont augmenté de 300% depuis que j'utilise Premium. Le partage multi-réseaux est incroyable
                  !"
                </p>
                <p className="text-xs text-blue-600 mt-2">— Marie D., Vendeuse</p>
              </div>
              <div className="p-3 bg-green-50 rounded-lg">
                <p className="text-sm italic text-green-800">
                  "L'assistant IA m'a permis d'optimiser mes tunnels de vente sans aucune connaissance technique."
                </p>
                <p className="text-xs text-green-600 mt-2">— Thomas L., Fournisseur</p>
              </div>
            </CardContent>
          </Card>
        </div>

        {/* Colonne de droite - Paiement */}
        <div className="md:col-span-2">
          <Card className="mb-6">
            <CardHeader>
              <div className="flex items-center justify-between">
                <CardTitle>Abonnement Premium</CardTitle>
                <Badge className="bg-gradient-to-r from-yellow-400 to-yellow-600 text-white">Offre de lancement</Badge>
              </div>
              <CardDescription>Accédez à toutes les fonctionnalités avancées</CardDescription>
            </CardHeader>
            <CardContent>
              <div className="flex justify-between items-center mb-6">
                <div>
                  <p className="text-3xl font-bold">49.99€</p>
                  <p className="text-sm text-gray-500">par mois</p>
                </div>
                <div className="text-right">
                  <p className="text-sm text-gray-500 line-through">79.99€</p>
                  <Badge className="bg-red-100 text-red-800">-38%</Badge>
                </div>
              </div>

              <div className="space-y-3 mb-6">
                <div className="flex items-center">
                  <Check className="h-5 w-5 text-green-500 mr-2" />
                  <span>Accès à toutes les plateformes de partage</span>
                </div>
                <div className="flex items-center">
                  <Check className="h-5 w-5 text-green-500 mr-2" />
                  <span>Tunnels de vente illimités</span>
                </div>
                <div className="flex items-center">
                  <Check className="h-5 w-5 text-green-500 mr-2" />
                  <span>Analytics avancés et rapports</span>
                </div>
                <div className="flex items-center">
                  <Check className="h-5 w-5 text-green-500 mr-2" />
                  <span>Assistant IA pour optimisation</span>
                </div>
                <div className="flex items-center">
                  <Check className="h-5 w-5 text-green-500 mr-2" />
                  <span>Support prioritaire 7j/7</span>
                </div>
              </div>

              <div className="p-3 bg-blue-50 rounded-lg mb-6">
                <div className="flex items-center">
                  <Shield className="h-5 w-5 text-blue-600 mr-2" />
                  <span className="text-sm text-blue-700">Garantie satisfait ou remboursé pendant 30 jours</span>
                </div>
              </div>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle>
                {paymentStep === "details" && "Paiement"}
                {paymentStep === "processing" && "Traitement du paiement"}
                {paymentStep === "success" && "Paiement réussi"}
              </CardTitle>
              <CardDescription>
                {paymentStep === "details" && "Entrez vos informations de paiement"}
                {paymentStep === "processing" && "Veuillez patienter pendant que nous traitons votre paiement"}
                {paymentStep === "success" && "Votre compte Premium est maintenant actif"}
              </CardDescription>
            </CardHeader>
            <CardContent>
              {paymentStep === "details" && (
                <>
                  <Tabs defaultValue="card" className="mb-6">
                    <TabsList className="grid w-full grid-cols-2">
                      <TabsTrigger value="card" onClick={() => setPaymentMethod("card")}>
                        <CreditCard className="h-4 w-4 mr-2" />
                        Carte bancaire
                      </TabsTrigger>
                      <TabsTrigger value="paypal" onClick={() => setPaymentMethod("paypal")}>
                        <svg className="h-4 w-4 mr-2" viewBox="0 0 24 24" fill="currentColor">
                          <path d="M7.076 21.337H2.47a.641.641 0 0 1-.633-.74L4.944.901C5.026.382 5.474 0 5.998 0h7.46c2.57 0 4.578.543 5.69 1.81 1.01 1.15 1.304 2.42 1.012 4.287-.023.143-.047.288-.077.437-.983 5.05-4.349 6.797-8.647 6.797h-2.19c-.524 0-.968.382-1.05.9l-1.12 7.106zm14.146-14.42a3.35 3.35 0 0 0-.607-.541c-1.384-1.028-3.63-1.205-6.21-1.205H9.294c-.167 0-.31.122-.336.288L6.44 17.453c-.007.04.005.08.029.112a.152.152 0 0 0 .115.052h3.019c.178 0 .332-.122.36-.296l.949-6.009c.025-.167.167-.289.337-.289h2.138c3.631 0 6.016-1.473 6.798-5.476.036-.182.068-.357.095-.528.291-1.865-.02-3.178-1.06-4.098z" />
                        </svg>
                        PayPal
                      </TabsTrigger>
                    </TabsList>
                    <TabsContent value="card">
                      <form onSubmit={handlePaymentSubmit} className="space-y-4 mt-4">
                        <div className="space-y-2">
                          <Label htmlFor="email">Email</Label>
                          <Input
                            id="email"
                            name="email"
                            type="email"
                            placeholder="votre@email.com"
                            required
                            value={formData.email}
                            onChange={handleInputChange}
                          />
                        </div>
                        <div className="space-y-2">
                          <Label htmlFor="cardName">Nom sur la carte</Label>
                          <Input
                            id="cardName"
                            name="cardName"
                            placeholder="Jean Dupont"
                            required
                            value={formData.cardName}
                            onChange={handleInputChange}
                          />
                        </div>
                        <div className="space-y-2">
                          <Label htmlFor="cardNumber">Numéro de carte</Label>
                          <Input
                            id="cardNumber"
                            name="cardNumber"
                            placeholder="4242 4242 4242 4242"
                            required
                            value={formData.cardNumber}
                            onChange={handleInputChange}
                          />
                        </div>
                        <div className="grid grid-cols-2 gap-4">
                          <div className="space-y-2">
                            <Label htmlFor="expiry">Date d'expiration</Label>
                            <Input
                              id="expiry"
                              name="expiry"
                              placeholder="MM/AA"
                              required
                              value={formData.expiry}
                              onChange={handleInputChange}
                            />
                          </div>
                          <div className="space-y-2">
                            <Label htmlFor="cvc">CVC</Label>
                            <Input
                              id="cvc"
                              name="cvc"
                              placeholder="123"
                              required
                              value={formData.cvc}
                              onChange={handleInputChange}
                            />
                          </div>
                        </div>
                        <Button type="submit" className="w-full bg-gradient-to-r from-yellow-400 to-yellow-600">
                          Payer 49.99€
                        </Button>
                      </form>
                    </TabsContent>
                    <TabsContent value="paypal">
                      <div className="flex flex-col items-center justify-center py-8">
                        <svg className="h-12 w-12 mb-4 text-blue-600" viewBox="0 0 24 24" fill="currentColor">
                          <path d="M7.076 21.337H2.47a.641.641 0 0 1-.633-.74L4.944.901C5.026.382 5.474 0 5.998 0h7.46c2.57 0 4.578.543 5.69 1.81 1.01 1.15 1.304 2.42 1.012 4.287-.023.143-.047.288-.077.437-.983 5.05-4.349 6.797-8.647 6.797h-2.19c-.524 0-.968.382-1.05.9l-1.12 7.106zm14.146-14.42a3.35 3.35 0 0 0-.607-.541c-1.384-1.028-3.63-1.205-6.21-1.205H9.294c-.167 0-.31.122-.336.288L6.44 17.453c-.007.04.005.08.029.112a.152.152 0 0 0 .115.052h3.019c.178 0 .332-.122.36-.296l.949-6.009c.025-.167.167-.289.337-.289h2.138c3.631 0 6.016-1.473 6.798-5.476.036-.182.068-.357.095-.528.291-1.865-.02-3.178-1.06-4.098z" />
                        </svg>
                        <p className="text-center mb-4">
                          Vous allez être redirigé vers PayPal pour finaliser votre paiement.
                        </p>
                        <Button onClick={handlePaymentSubmit} className="bg-blue-600 hover:bg-blue-700">
                          Continuer avec PayPal
                        </Button>
                      </div>
                    </TabsContent>
                  </Tabs>

                  <div className="text-xs text-gray-500 space-y-2">
                    <div className="flex items-center">
                      <Lock className="h-3 w-3 mr-1" />
                      <span>Paiement sécurisé par Stripe</span>
                    </div>
                    <p>
                      En procédant au paiement, vous acceptez nos{" "}
                      <a href="#" className="text-blue-600 hover:underline">
                        Conditions d'utilisation
                      </a>{" "}
                      et notre{" "}
                      <a href="#" className="text-blue-600 hover:underline">
                        Politique de confidentialité
                      </a>
                      .
                    </p>
                  </div>
                </>
              )}

              {paymentStep === "processing" && (
                <div className="flex flex-col items-center justify-center py-12">
                  <div className="animate-spin rounded-full h-16 w-16 border-b-2 border-yellow-500 mb-4"></div>
                  <p className="text-center text-gray-600">
                    Traitement de votre paiement en cours...
                    <br />
                    Veuillez ne pas fermer cette page.
                  </p>
                </div>
              )}

              {paymentStep === "success" && (
                <div className="flex flex-col items-center justify-center py-8">
                  <div className="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mb-4">
                    <Check className="h-8 w-8 text-green-600" />
                  </div>
                  <h3 className="text-xl font-bold text-green-600 mb-2">Paiement réussi !</h3>
                  <p className="text-center text-gray-600 mb-6">
                    Votre compte Premium est maintenant actif. Vous allez être redirigé vers la connexion des réseaux
                    sociaux.
                  </p>
                  <div className="flex items-center text-sm text-blue-600">
                    <span>Redirection en cours</span>
                    <div className="ml-2 flex space-x-1">
                      <div
                        className="w-2 h-2 rounded-full bg-blue-600 animate-bounce"
                        style={{ animationDelay: "0ms" }}
                      ></div>
                      <div
                        className="w-2 h-2 rounded-full bg-blue-600 animate-bounce"
                        style={{ animationDelay: "150ms" }}
                      ></div>
                      <div
                        className="w-2 h-2 rounded-full bg-blue-600 animate-bounce"
                        style={{ animationDelay: "300ms" }}
                      ></div>
                    </div>
                  </div>
                </div>
              )}
            </CardContent>
          </Card>
        </div>
      </div>
    </div>
  )
}
