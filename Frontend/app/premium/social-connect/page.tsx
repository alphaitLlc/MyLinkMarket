"use client"

import { useState } from "react"
import { useRouter } from "next/navigation"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { Switch } from "@/components/ui/switch"
import { Tabs, TabsList, TabsTrigger } from "@/components/ui/tabs"
import { useToast } from "@/components/ui/use-toast"
import { Progress } from "@/components/ui/progress"
import { useStore } from "@/lib/store"
import {
  Facebook,
  Twitter,
  Instagram,
  Linkedin,
  MessageCircle,
  ArrowRight,
  ChevronRight,
  Crown,
  Lock,
} from "lucide-react"

export default function SocialConnectPage() {
  const router = useRouter()
  const { toast } = useToast()
  const { setSocialAccounts } = useStore()
  const [step, setStep] = useState(1)
  const [loading, setLoading] = useState(false)
  const [connectedAccounts, setConnectedAccounts] = useState<string[]>([])
  const [autoShareEnabled, setAutoShareEnabled] = useState(true)

  const socialNetworks = [
    {
      id: "facebook",
      name: "Facebook",
      icon: Facebook,
      color: "bg-blue-600",
      connected: connectedAccounts.includes("facebook"),
      fields: [
        { name: "email", label: "Email", type: "email" },
        { name: "password", label: "Mot de passe", type: "password" },
      ],
    },
    {
      id: "instagram",
      name: "Instagram",
      icon: Instagram,
      color: "bg-gradient-to-r from-purple-500 to-pink-500",
      connected: connectedAccounts.includes("instagram"),
      fields: [
        { name: "username", label: "Nom d'utilisateur", type: "text" },
        { name: "password", label: "Mot de passe", type: "password" },
      ],
    },
    {
      id: "twitter",
      name: "Twitter",
      icon: Twitter,
      color: "bg-sky-500",
      connected: connectedAccounts.includes("twitter"),
      fields: [
        { name: "email", label: "Email", type: "email" },
        { name: "password", label: "Mot de passe", type: "password" },
      ],
    },
    {
      id: "linkedin",
      name: "LinkedIn",
      icon: Linkedin,
      color: "bg-blue-700",
      connected: connectedAccounts.includes("linkedin"),
      fields: [
        { name: "email", label: "Email", type: "email" },
        { name: "password", label: "Mot de passe", type: "password" },
      ],
    },
    {
      id: "whatsapp",
      name: "WhatsApp",
      icon: MessageCircle,
      color: "bg-green-500",
      connected: connectedAccounts.includes("whatsapp"),
      fields: [
        { name: "phone", label: "Numéro de téléphone", type: "tel" },
        { name: "code", label: "Code de vérification", type: "text" },
      ],
    },
  ]

  const handleConnectAccount = (networkId: string) => {
    setLoading(true)

    // Simuler une connexion API
    setTimeout(() => {
      setConnectedAccounts((prev) => [...prev, networkId])
      setLoading(false)

      toast({
        title: "Compte connecté",
        description: `Votre compte ${networkId.charAt(0).toUpperCase() + networkId.slice(1)} a été connecté avec succès.`,
        variant: "success",
      })
    }, 1500)
  }

  const handleDisconnectAccount = (networkId: string) => {
    setConnectedAccounts((prev) => prev.filter((id) => id !== networkId))

    toast({
      title: "Compte déconnecté",
      description: `Votre compte ${networkId.charAt(0).toUpperCase() + networkId.slice(1)} a été déconnecté.`,
      variant: "default",
    })
  }

  const handleContinue = () => {
    if (step === 1) {
      setStep(2)
    } else {
      // Sauvegarder les comptes connectés
      setSocialAccounts(connectedAccounts)

      toast({
        title: "Configuration terminée",
        description: "Vos comptes sociaux ont été configurés avec succès.",
        variant: "success",
      })

      // Rediriger vers la page de partage automatique
      router.push("/premium/auto-share")
    }
  }

  const getProgress = () => {
    return step === 1 ? 50 : 100
  }

  return (
    <div className="container max-w-4xl py-10">
      <div className="mb-8">
        <div className="flex items-center justify-between">
          <div>
            <h1 className="text-3xl font-bold flex items-center gap-2">
              <Crown className="h-7 w-7 text-yellow-500" />
              <span>Configuration Premium</span>
            </h1>
            <p className="text-gray-500 mt-1">Connectez vos réseaux sociaux pour maximiser votre portée</p>
          </div>
          <div className="flex items-center text-sm text-gray-500">
            <span className="font-medium">Étape {step}/2</span>
          </div>
        </div>
        <Progress value={getProgress()} className="mt-4 h-2" />
      </div>

      {step === 1 && (
        <Card>
          <CardHeader>
            <CardTitle>Connectez vos réseaux sociaux</CardTitle>
            <CardDescription>Liez vos comptes pour permettre le partage automatique de vos produits</CardDescription>
          </CardHeader>
          <CardContent>
            <div className="space-y-6">
              {socialNetworks.map((network) => (
                <div key={network.id} className="flex items-center justify-between p-4 border rounded-lg">
                  <div className="flex items-center space-x-4">
                    <div className={`p-2 rounded-full ${network.color} text-white`}>
                      <network.icon className="h-5 w-5" />
                    </div>
                    <div>
                      <h3 className="font-medium">{network.name}</h3>
                      <p className="text-sm text-gray-500">{network.connected ? "Connecté" : "Non connecté"}</p>
                    </div>
                  </div>
                  {network.connected ? (
                    <Button variant="outline" size="sm" onClick={() => handleDisconnectAccount(network.id)}>
                      Déconnecter
                    </Button>
                  ) : (
                    <Button
                      variant="outline"
                      size="sm"
                      onClick={() => handleConnectAccount(network.id)}
                      disabled={loading}
                    >
                      {loading ? "Connexion..." : "Connecter"}
                    </Button>
                  )}
                </div>
              ))}
            </div>
          </CardContent>
          <CardFooter className="flex justify-between border-t pt-6">
            <div className="text-sm text-gray-500 flex items-center">
              <Lock className="h-4 w-4 mr-1" />
              <span>Vos identifiants sont sécurisés</span>
            </div>
            <Button onClick={handleContinue} disabled={connectedAccounts.length === 0}>
              Continuer
              <ChevronRight className="h-4 w-4 ml-1" />
            </Button>
          </CardFooter>
        </Card>
      )}

      {step === 2 && (
        <Card>
          <CardHeader>
            <CardTitle>Configuration du partage automatique</CardTitle>
            <CardDescription>Personnalisez comment vos produits seront partagés sur vos réseaux</CardDescription>
          </CardHeader>
          <CardContent className="space-y-6">
            <div className="space-y-4">
              <div className="flex items-center justify-between">
                <div>
                  <Label className="text-base">Activer le partage automatique</Label>
                  <p className="text-sm text-gray-500">Partagez automatiquement vos nouveaux produits</p>
                </div>
                <Switch checked={autoShareEnabled} onCheckedChange={setAutoShareEnabled} />
              </div>

              <div className="p-4 bg-blue-50 rounded-lg">
                <h3 className="font-medium text-blue-800 mb-2">Réseaux connectés ({connectedAccounts.length})</h3>
                <div className="flex flex-wrap gap-2">
                  {connectedAccounts.map((accountId) => {
                    const network = socialNetworks.find((n) => n.id === accountId)
                    if (!network) return null

                    return (
                      <div key={accountId} className="flex items-center px-3 py-1 bg-white border rounded-full">
                        <network.icon className="h-4 w-4 mr-1" />
                        <span className="text-sm">{network.name}</span>
                      </div>
                    )
                  })}
                </div>
              </div>

              <div className="space-y-2">
                <Label>Fréquence de partage</Label>
                <Tabs defaultValue="auto">
                  <TabsList className="grid w-full grid-cols-3">
                    <TabsTrigger value="auto">Automatique</TabsTrigger>
                    <TabsTrigger value="daily">Quotidien</TabsTrigger>
                    <TabsTrigger value="weekly">Hebdomadaire</TabsTrigger>
                  </TabsList>
                </Tabs>
              </div>

              <div className="space-y-2">
                <Label>Message par défaut</Label>
                <Input
                  placeholder="Découvrez mon nouveau produit sur LinkMarket ! #promo #deal"
                  defaultValue="Découvrez mon nouveau produit sur LinkMarket ! #promo #deal"
                />
                <p className="text-xs text-gray-500">
                  Variables disponibles: {"{product_name}"}, {"{price}"}, {"{discount}"}
                </p>
              </div>

              <div className="space-y-2">
                <Label>Inclure automatiquement</Label>
                <div className="grid grid-cols-2 gap-2">
                  <div className="flex items-center space-x-2">
                    <Switch id="include-image" defaultChecked />
                    <Label htmlFor="include-image">Image du produit</Label>
                  </div>
                  <div className="flex items-center space-x-2">
                    <Switch id="include-price" defaultChecked />
                    <Label htmlFor="include-price">Prix</Label>
                  </div>
                  <div className="flex items-center space-x-2">
                    <Switch id="include-link" defaultChecked />
                    <Label htmlFor="include-link">Lien d'achat</Label>
                  </div>
                  <div className="flex items-center space-x-2">
                    <Switch id="include-hashtags" defaultChecked />
                    <Label htmlFor="include-hashtags">Hashtags</Label>
                  </div>
                </div>
              </div>
            </div>
          </CardContent>
          <CardFooter className="flex justify-between border-t pt-6">
            <Button variant="outline" onClick={() => setStep(1)}>
              Retour
            </Button>
            <Button onClick={handleContinue}>
              Terminer la configuration
              <ArrowRight className="h-4 w-4 ml-1" />
            </Button>
          </CardFooter>
        </Card>
      )}
    </div>
  )
}
