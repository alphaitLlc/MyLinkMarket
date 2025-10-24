"use client"

import { useState, useEffect } from "react"
import { useRouter } from "next/navigation"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from "@/components/ui/card"
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs"
import { Badge } from "@/components/ui/badge"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { Switch } from "@/components/ui/switch"
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select"
import { Textarea } from "@/components/ui/textarea"
import { useToast } from "@/components/ui/use-toast"
import { useStore } from "@/lib/store"
import { PremiumAIAssistant } from "@/components/premium-ai-assistant"
import {
  Crown,
  Share2,
  Calendar,
  BarChart3,
  Settings,
  Clock,
  Check,
  Facebook,
  Twitter,
  Instagram,
  Linkedin,
  MessageCircle,
  Sparkles,
  Target,
  Rocket,
  PlusCircle,
  Trash2,
  Edit,
  Eye,
} from "lucide-react"

export default function AutoSharePage() {
  const router = useRouter()
  const { toast } = useToast()
  const { products, socialAccounts } = useStore()
  const [showAssistant, setShowAssistant] = useState(false)
  const [selectedProducts, setSelectedProducts] = useState<number[]>([])
  const [schedules, setSchedules] = useState<any[]>([])
  const [isCreatingSchedule, setIsCreatingSchedule] = useState(false)
  const [newSchedule, setNewSchedule] = useState({
    product: "",
    networks: [] as string[],
    date: "",
    time: "",
    message: "",
  })

  // Simuler des données de partage
  useEffect(() => {
    const demoSchedules = [
      {
        id: 1,
        productId: 1,
        networks: ["facebook", "twitter", "instagram"],
        date: "2025-06-10",
        time: "14:30",
        message: "Découvrez notre nouveau Smartphone Samsung Galaxy S24 Ultra ! #tech #promo",
        status: "scheduled",
      },
      {
        id: 2,
        productId: 2,
        networks: ["facebook", "linkedin"],
        date: "2025-06-12",
        time: "10:00",
        message: "Nouvelles chaussures Nike Air Max disponibles ! #mode #sport",
        status: "scheduled",
      },
      {
        id: 3,
        productId: 3,
        networks: ["instagram", "twitter"],
        date: "2025-06-08",
        time: "18:15",
        message: "Casque Audio Bluetooth Premium en promotion ! #audio #musique",
        status: "completed",
      },
    ]

    setSchedules(demoSchedules)
  }, [])

  const handleToggleProduct = (productId: number) => {
    setSelectedProducts((prev) =>
      prev.includes(productId) ? prev.filter((id) => id !== productId) : [...prev, productId],
    )
  }

  const handleCreateSchedule = () => {
    setIsCreatingSchedule(true)
  }

  const handleSaveSchedule = () => {
    const newId = Math.max(0, ...schedules.map((s) => s.id)) + 1
    const productId = Number.parseInt(newSchedule.product)

    setSchedules([
      ...schedules,
      {
        id: newId,
        productId,
        networks: newSchedule.networks,
        date: newSchedule.date,
        time: newSchedule.time,
        message: newSchedule.message,
        status: "scheduled",
      },
    ])

    setIsCreatingSchedule(false)
    setNewSchedule({
      product: "",
      networks: [],
      date: "",
      time: "",
      message: "",
    })

    toast({
      title: "Partage programmé",
      description: "Votre partage a été programmé avec succès.",
      variant: "success",
    })
  }

  const handleDeleteSchedule = (id: number) => {
    setSchedules(schedules.filter((s) => s.id !== id))

    toast({
      title: "Partage supprimé",
      description: "Le partage programmé a été supprimé.",
      variant: "default",
    })
  }

  const handleShareNow = (productId: number) => {
    toast({
      title: "Partage en cours",
      description: "Votre produit est en cours de partage sur vos réseaux sociaux.",
      variant: "default",
    })

    setTimeout(() => {
      toast({
        title: "Partage réussi",
        description: "Votre produit a été partagé avec succès sur vos réseaux sociaux.",
        variant: "success",
      })
    }, 2000)
  }

  const getNetworkIcon = (networkId: string) => {
    switch (networkId) {
      case "facebook":
        return <Facebook className="h-4 w-4" />
      case "twitter":
        return <Twitter className="h-4 w-4" />
      case "instagram":
        return <Instagram className="h-4 w-4" />
      case "linkedin":
        return <Linkedin className="h-4 w-4" />
      case "whatsapp":
        return <MessageCircle className="h-4 w-4" />
      default:
        return <Share2 className="h-4 w-4" />
    }
  }

  const getProductById = (id: number) => {
    return products.find((p) => p.id === id)
  }

  const toggleNetworkSelection = (networkId: string) => {
    setNewSchedule((prev) => ({
      ...prev,
      networks: prev.networks.includes(networkId)
        ? prev.networks.filter((id) => id !== networkId)
        : [...prev.networks, networkId],
    }))
  }

  return (
    <div className="container max-w-6xl py-10">
      <div className="mb-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
          <h1 className="text-3xl font-bold flex items-center gap-2">
            <Crown className="h-7 w-7 text-yellow-500" />
            <span>Partage Automatique</span>
          </h1>
          <p className="text-gray-500 mt-1">Gérez et programmez le partage de vos produits sur vos réseaux sociaux</p>
        </div>
        <div className="flex items-center gap-3">
          <Button
            variant="outline"
            className="flex items-center gap-2"
            onClick={() => setShowAssistant(!showAssistant)}
          >
            <Sparkles className="h-4 w-4 text-purple-500" />
            {showAssistant ? "Masquer l'assistant" : "Assistant IA"}
          </Button>
          <Button className="bg-gradient-to-r from-yellow-400 to-yellow-600" onClick={handleCreateSchedule}>
            <PlusCircle className="h-4 w-4 mr-2" />
            Nouveau partage
          </Button>
        </div>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-3 gap-8">
        {/* Colonne principale */}
        <div className="lg:col-span-2 space-y-6">
          <Tabs defaultValue="scheduled">
            <TabsList className="grid w-full grid-cols-3">
              <TabsTrigger value="scheduled">
                <Calendar className="h-4 w-4 mr-2" />
                Programmés
              </TabsTrigger>
              <TabsTrigger value="history">
                <Clock className="h-4 w-4 mr-2" />
                Historique
              </TabsTrigger>
              <TabsTrigger value="analytics">
                <BarChart3 className="h-4 w-4 mr-2" />
                Analytics
              </TabsTrigger>
            </TabsList>

            <TabsContent value="scheduled" className="space-y-4 pt-4">
              {isCreatingSchedule ? (
                <Card>
                  <CardHeader>
                    <CardTitle className="flex items-center">
                      <PlusCircle className="h-5 w-5 mr-2" />
                      Nouveau partage programmé
                    </CardTitle>
                    <CardDescription>Configurez les détails de votre partage automatique</CardDescription>
                  </CardHeader>
                  <CardContent className="space-y-4">
                    <div className="space-y-2">
                      <Label htmlFor="product">Produit</Label>
                      <Select
                        value={newSchedule.product}
                        onValueChange={(value) => setNewSchedule({ ...newSchedule, product: value })}
                      >
                        <SelectTrigger>
                          <SelectValue placeholder="Sélectionnez un produit" />
                        </SelectTrigger>
                        <SelectContent>
                          {products.map((product) => (
                            <SelectItem key={product.id} value={product.id.toString()}>
                              {product.name}
                            </SelectItem>
                          ))}
                        </SelectContent>
                      </Select>
                    </div>

                    <div className="space-y-2">
                      <Label>Réseaux sociaux</Label>
                      <div className="flex flex-wrap gap-2">
                        {socialAccounts.map((networkId) => (
                          <Button
                            key={networkId}
                            type="button"
                            variant={newSchedule.networks.includes(networkId) ? "default" : "outline"}
                            size="sm"
                            className="flex items-center gap-2"
                            onClick={() => toggleNetworkSelection(networkId)}
                          >
                            {getNetworkIcon(networkId)}
                            <span>{networkId.charAt(0).toUpperCase() + networkId.slice(1)}</span>
                            {newSchedule.networks.includes(networkId) && <Check className="h-3 w-3 ml-1" />}
                          </Button>
                        ))}
                      </div>
                    </div>

                    <div className="grid grid-cols-2 gap-4">
                      <div className="space-y-2">
                        <Label htmlFor="date">Date</Label>
                        <Input
                          id="date"
                          type="date"
                          value={newSchedule.date}
                          onChange={(e) => setNewSchedule({ ...newSchedule, date: e.target.value })}
                        />
                      </div>
                      <div className="space-y-2">
                        <Label htmlFor="time">Heure</Label>
                        <Input
                          id="time"
                          type="time"
                          value={newSchedule.time}
                          onChange={(e) => setNewSchedule({ ...newSchedule, time: e.target.value })}
                        />
                      </div>
                    </div>

                    <div className="space-y-2">
                      <Label htmlFor="message">Message</Label>
                      <Textarea
                        id="message"
                        placeholder="Entrez votre message de partage..."
                        value={newSchedule.message}
                        onChange={(e) => setNewSchedule({ ...newSchedule, message: e.target.value })}
                        rows={3}
                      />
                      <p className="text-xs text-gray-500">
                        Variables disponibles: {"{product_name}"}, {"{price}"}, {"{discount}"}
                      </p>
                    </div>
                  </CardContent>
                  <CardFooter className="flex justify-between border-t pt-4">
                    <Button variant="outline" onClick={() => setIsCreatingSchedule(false)}>
                      Annuler
                    </Button>
                    <Button onClick={handleSaveSchedule}>Programmer le partage</Button>
                  </CardFooter>
                </Card>
              ) : schedules.filter((s) => s.status === "scheduled").length > 0 ? (
                schedules
                  .filter((s) => s.status === "scheduled")
                  .map((schedule) => {
                    const product = getProductById(schedule.productId)
                    if (!product) return null

                    return (
                      <Card key={schedule.id}>
                        <CardContent className="p-6">
                          <div className="flex items-center justify-between mb-4">
                            <div className="flex items-center space-x-3">
                              <img
                                src={product.image || "/placeholder.svg"}
                                alt={product.name}
                                className="w-12 h-12 object-cover rounded-md"
                              />
                              <div>
                                <h3 className="font-medium">{product.name}</h3>
                                <p className="text-sm text-gray-500">
                                  {schedule.date} à {schedule.time}
                                </p>
                              </div>
                            </div>
                            <Badge className="bg-blue-100 text-blue-800">Programmé</Badge>
                          </div>

                          <p className="text-sm mb-4">{schedule.message}</p>

                          <div className="flex items-center justify-between">
                            <div className="flex -space-x-2">
                              {schedule.networks.map((networkId: string) => (
                                <div
                                  key={networkId}
                                  className={`w-8 h-8 rounded-full flex items-center justify-center ${
                                    networkId === "facebook"
                                      ? "bg-blue-600"
                                      : networkId === "twitter"
                                        ? "bg-sky-500"
                                        : networkId === "instagram"
                                          ? "bg-gradient-to-r from-purple-500 to-pink-500"
                                          : networkId === "linkedin"
                                            ? "bg-blue-700"
                                            : "bg-green-500"
                                  } text-white`}
                                >
                                  {getNetworkIcon(networkId)}
                                </div>
                              ))}
                            </div>
                            <div className="flex items-center space-x-2">
                              <Button size="sm" variant="outline">
                                <Edit className="h-4 w-4 mr-1" />
                                Modifier
                              </Button>
                              <Button
                                size="sm"
                                variant="outline"
                                className="text-red-600 hover:text-red-700"
                                onClick={() => handleDeleteSchedule(schedule.id)}
                              >
                                <Trash2 className="h-4 w-4" />
                              </Button>
                            </div>
                          </div>
                        </CardContent>
                      </Card>
                    )
                  })
              ) : (
                <div className="text-center py-12 bg-gray-50 rounded-lg">
                  <Calendar className="h-12 w-12 text-gray-400 mx-auto mb-4" />
                  <h3 className="text-lg font-medium text-gray-600 mb-2">Aucun partage programmé</h3>
                  <p className="text-gray-500 mb-6">Vous n'avez pas encore programmé de partage automatique</p>
                  <Button onClick={handleCreateSchedule}>
                    <PlusCircle className="h-4 w-4 mr-2" />
                    Créer un partage
                  </Button>
                </div>
              )}
            </TabsContent>

            <TabsContent value="history" className="space-y-4 pt-4">
              {schedules
                .filter((s) => s.status === "completed")
                .map((schedule) => {
                  const product = getProductById(schedule.productId)
                  if (!product) return null

                  return (
                    <Card key={schedule.id}>
                      <CardContent className="p-6">
                        <div className="flex items-center justify-between mb-4">
                          <div className="flex items-center space-x-3">
                            <img
                              src={product.image || "/placeholder.svg"}
                              alt={product.name}
                              className="w-12 h-12 object-cover rounded-md"
                            />
                            <div>
                              <h3 className="font-medium">{product.name}</h3>
                              <p className="text-sm text-gray-500">
                                {schedule.date} à {schedule.time}
                              </p>
                            </div>
                          </div>
                          <Badge className="bg-green-100 text-green-800">Partagé</Badge>
                        </div>

                        <p className="text-sm mb-4">{schedule.message}</p>

                        <div className="flex items-center justify-between">
                          <div className="flex -space-x-2">
                            {schedule.networks.map((networkId: string) => (
                              <div
                                key={networkId}
                                className={`w-8 h-8 rounded-full flex items-center justify-center ${
                                  networkId === "facebook"
                                    ? "bg-blue-600"
                                    : networkId === "twitter"
                                      ? "bg-sky-500"
                                      : networkId === "instagram"
                                        ? "bg-gradient-to-r from-purple-500 to-pink-500"
                                        : networkId === "linkedin"
                                          ? "bg-blue-700"
                                          : "bg-green-500"
                                } text-white`}
                              >
                                {getNetworkIcon(networkId)}
                              </div>
                            ))}
                          </div>
                          <div className="flex items-center space-x-2">
                            <Button size="sm" variant="outline">
                              <BarChart3 className="h-4 w-4 mr-1" />
                              Statistiques
                            </Button>
                            <Button size="sm" variant="outline">
                              <Share2 className="h-4 w-4 mr-1" />
                              Repartager
                            </Button>
                          </div>
                        </div>
                      </CardContent>
                    </Card>
                  )
                })}

              {schedules.filter((s) => s.status === "completed").length === 0 && (
                <div className="text-center py-12 bg-gray-50 rounded-lg">
                  <Clock className="h-12 w-12 text-gray-400 mx-auto mb-4" />
                  <h3 className="text-lg font-medium text-gray-600 mb-2">Aucun historique</h3>
                  <p className="text-gray-500">Vous n'avez pas encore partagé de produits</p>
                </div>
              )}
            </TabsContent>

            <TabsContent value="analytics" className="pt-4">
              <Card>
                <CardHeader>
                  <CardTitle>Statistiques de partage</CardTitle>
                  <CardDescription>Performances de vos partages sur les réseaux sociaux</CardDescription>
                </CardHeader>
                <CardContent>
                  <div className="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                    <div className="text-center p-4 bg-blue-50 rounded-lg">
                      <Share2 className="h-8 w-8 text-blue-600 mx-auto mb-2" />
                      <p className="text-2xl font-bold text-blue-600">24</p>
                      <p className="text-sm text-gray-500">Partages</p>
                    </div>
                    <div className="text-center p-4 bg-green-50 rounded-lg">
                      <Eye className="h-8 w-8 text-green-600 mx-auto mb-2" />
                      <p className="text-2xl font-bold text-green-600">1,245</p>
                      <p className="text-sm text-gray-500">Vues</p>
                    </div>
                    <div className="text-center p-4 bg-purple-50 rounded-lg">
                      <Target className="h-8 w-8 text-purple-600 mx-auto mb-2" />
                      <p className="text-2xl font-bold text-purple-600">87</p>
                      <p className="text-sm text-gray-500">Clics</p>
                    </div>
                    <div className="text-center p-4 bg-yellow-50 rounded-lg">
                      <Rocket className="h-8 w-8 text-yellow-600 mx-auto mb-2" />
                      <p className="text-2xl font-bold text-yellow-600">7.2%</p>
                      <p className="text-sm text-gray-500">Conversion</p>
                    </div>
                  </div>

                  <div className="p-4 bg-gray-50 rounded-lg text-center">
                    <p className="text-gray-500">Graphiques détaillés disponibles dans le tableau de bord Analytics</p>
                    <Button variant="outline" className="mt-2">
                      <BarChart3 className="h-4 w-4 mr-2" />
                      Voir les analytics détaillés
                    </Button>
                  </div>
                </CardContent>
              </Card>
            </TabsContent>
          </Tabs>
        </div>

        {/* Colonne latérale */}
        <div className="space-y-6">
          {showAssistant && <PremiumAIAssistant onClose={() => setShowAssistant(false)} />}

          <Card>
            <CardHeader>
              <CardTitle>Partage rapide</CardTitle>
              <CardDescription>Partagez instantanément vos produits sur vos réseaux</CardDescription>
            </CardHeader>
            <CardContent className="space-y-4">
              {products.slice(0, 3).map((product) => (
                <div
                  key={product.id}
                  className={`flex items-center justify-between p-3 border rounded-lg ${
                    selectedProducts.includes(product.id) ? "border-blue-500 bg-blue-50" : ""
                  }`}
                >
                  <div className="flex items-center space-x-3">
                    <img
                      src={product.image || "/placeholder.svg"}
                      alt={product.name}
                      className="w-10 h-10 object-cover rounded-md"
                    />
                    <div>
                      <h3 className="font-medium text-sm">{product.name}</h3>
                      <p className="text-xs text-gray-500">{product.price}€</p>
                    </div>
                  </div>
                  <Button size="sm" variant="outline" onClick={() => handleShareNow(product.id)}>
                    <Share2 className="h-4 w-4 mr-1" />
                    Partager
                  </Button>
                </div>
              ))}

              <Button variant="outline" className="w-full">
                <PlusCircle className="h-4 w-4 mr-2" />
                Voir tous les produits
              </Button>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle>Paramètres de partage</CardTitle>
            </CardHeader>
            <CardContent className="space-y-4">
              <div className="flex items-center justify-between">
                <Label htmlFor="auto-share">Partage automatique</Label>
                <Switch id="auto-share" defaultChecked />
              </div>
              <div className="flex items-center justify-between">
                <Label htmlFor="include-price">Inclure le prix</Label>
                <Switch id="include-price" defaultChecked />
              </div>
              <div className="flex items-center justify-between">
                <Label htmlFor="include-hashtags">Inclure les hashtags</Label>
                <Switch id="include-hashtags" defaultChecked />
              </div>
              <div className="flex items-center justify-between">
                <Label htmlFor="optimize-timing">Optimiser l'heure</Label>
                <Switch id="optimize-timing" defaultChecked />
              </div>

              <Button variant="outline" className="w-full">
                <Settings className="h-4 w-4 mr-2" />
                Tous les paramètres
              </Button>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle>Réseaux connectés</CardTitle>
            </CardHeader>
            <CardContent className="space-y-3">
              {socialAccounts.length > 0 ? (
                socialAccounts.map((networkId) => (
                  <div key={networkId} className="flex items-center justify-between">
                    <div className="flex items-center">
                      <div
                        className={`w-8 h-8 rounded-full flex items-center justify-center mr-3 ${
                          networkId === "facebook"
                            ? "bg-blue-600"
                            : networkId === "twitter"
                              ? "bg-sky-500"
                              : networkId === "instagram"
                                ? "bg-gradient-to-r from-purple-500 to-pink-500"
                                : networkId === "linkedin"
                                  ? "bg-blue-700"
                                  : "bg-green-500"
                        } text-white`}
                      >
                        {getNetworkIcon(networkId)}
                      </div>
                      <span>{networkId.charAt(0).toUpperCase() + networkId.slice(1)}</span>
                    </div>
                    <Badge className="bg-green-100 text-green-800">Connecté</Badge>
                  </div>
                ))
              ) : (
                <div className="text-center py-4">
                  <p className="text-gray-500 mb-2">Aucun réseau connecté</p>
                  <Button variant="outline" size="sm" onClick={() => router.push("/premium/social-connect")}>
                    Connecter des réseaux
                  </Button>
                </div>
              )}

              <Button variant="outline" className="w-full" onClick={() => router.push("/premium/social-connect")}>
                <PlusCircle className="h-4 w-4 mr-2" />
                Gérer les connexions
              </Button>
            </CardContent>
          </Card>
        </div>
      </div>
    </div>
  )
}
