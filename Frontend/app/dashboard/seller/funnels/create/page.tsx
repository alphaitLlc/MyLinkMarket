"use client"

import type React from "react"

import { useState, useEffect } from "react"
import { useRouter, useSearchParams } from "next/navigation"
import { Button } from "@/components/ui/button"
import { Card, CardContent } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs"
import { Textarea } from "@/components/ui/textarea"
import { Switch } from "@/components/ui/switch"
import { ArrowLeft, Save, Eye, Settings, Layout, ImageIcon, FileText } from "lucide-react"
import Link from "next/link"
import { useStore } from "@/lib/store"
import { FunnelEditor } from "@/components/funnel-editor"

export default function CreateFunnelPage() {
  const router = useRouter()
  const searchParams = useSearchParams()
  const templateId = searchParams.get("template")
  const { products } = useStore()

  const [funnelData, setFunnelData] = useState({
    name: "",
    slug: "",
    description: "",
    isPublic: true,
    pages: [
      {
        id: "page-1",
        name: "Page d'accueil",
        slug: "accueil",
        content: {
          sections: [
            {
              id: "section-1",
              type: "hero",
              settings: {
                title: "Titre principal accrocheur",
                subtitle: "Sous-titre explicatif qui détaille votre offre",
                buttonText: "Acheter maintenant",
                buttonUrl: "#pricing",
                image: "/placeholder.svg?height=400&width=600",
                backgroundColor: "#ffffff",
                textColor: "#000000",
              },
            },
            {
              id: "section-2",
              type: "features",
              settings: {
                title: "Caractéristiques",
                features: [
                  { title: "Caractéristique 1", description: "Description de la caractéristique 1", icon: "Star" },
                  { title: "Caractéristique 2", description: "Description de la caractéristique 2", icon: "Shield" },
                  { title: "Caractéristique 3", description: "Description de la caractéristique 3", icon: "Zap" },
                ],
              },
            },
            {
              id: "section-3",
              type: "testimonials",
              settings: {
                title: "Ce que disent nos clients",
                testimonials: [
                  {
                    name: "Client 1",
                    role: "Profession",
                    text: "Témoignage du client 1",
                    avatar: "/placeholder.svg?height=100&width=100",
                  },
                  {
                    name: "Client 2",
                    role: "Profession",
                    text: "Témoignage du client 2",
                    avatar: "/placeholder.svg?height=100&width=100",
                  },
                ],
              },
            },
            {
              id: "section-4",
              type: "pricing",
              settings: {
                title: "Nos offres",
                plans: [
                  {
                    name: "Basique",
                    price: "29€",
                    features: ["Fonctionnalité 1", "Fonctionnalité 2"],
                    buttonText: "Choisir",
                  },
                  {
                    name: "Premium",
                    price: "49€",
                    features: ["Fonctionnalité 1", "Fonctionnalité 2", "Fonctionnalité 3"],
                    buttonText: "Choisir",
                    highlighted: true,
                  },
                ],
              },
            },
            {
              id: "section-5",
              type: "cta",
              settings: {
                title: "Prêt à commencer ?",
                subtitle: "Rejoignez des milliers de clients satisfaits dès aujourd'hui",
                buttonText: "Acheter maintenant",
                buttonUrl: "#pricing",
                backgroundColor: "#f8f9fa",
              },
            },
          ],
        },
      },
      {
        id: "page-2",
        name: "Page de paiement",
        slug: "paiement",
        content: {
          sections: [
            {
              id: "section-1",
              type: "checkout",
              settings: {
                title: "Finaliser votre commande",
                productId: products[0]?.id || 1,
                showQuantity: true,
                collectShipping: true,
              },
            },
          ],
        },
      },
      {
        id: "page-3",
        name: "Page de confirmation",
        slug: "merci",
        content: {
          sections: [
            {
              id: "section-1",
              type: "confirmation",
              settings: {
                title: "Merci pour votre commande !",
                message: "Votre commande a été traitée avec succès. Vous recevrez un email de confirmation sous peu.",
                showOrderDetails: true,
                nextSteps: [
                  "Vérifiez votre email pour la confirmation",
                  "Suivez votre commande dans votre compte",
                  "Contactez-nous pour toute question",
                ],
              },
            },
          ],
        },
      },
    ],
  })

  const [activeTab, setActiveTab] = useState("content")
  const [currentPageIndex, setCurrentPageIndex] = useState(0)

  useEffect(() => {
    // Si un template est spécifié, charger ses données
    if (templateId) {
      // Ici, on simulerait un appel API pour récupérer les données du template
      console.log(`Loading template with ID: ${templateId}`)
      // Pour l'exemple, on garde les données par défaut
    }
  }, [templateId])

  const handleNameChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const name = e.target.value
    // Générer automatiquement un slug à partir du nom
    const slug = name
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, "-")
      .replace(/(^-|-$)/g, "")

    setFunnelData({
      ...funnelData,
      name,
      slug,
    })
  }

  const handleSlugChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const slug = e.target.value
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, "-")
      .replace(/(^-|-$)/g, "")

    setFunnelData({
      ...funnelData,
      slug,
    })
  }

  const handleSaveFunnel = () => {
    // Ici, on simulerait un appel API pour sauvegarder le tunnel
    console.log("Saving funnel:", funnelData)
    router.push("/dashboard/seller/funnels")
  }

  const handlePreviewFunnel = () => {
    // Ouvrir l'aperçu dans un nouvel onglet
    window.open(`/preview/funnel/${funnelData.slug}`, "_blank")
  }

  return (
    <div className="container mx-auto py-8">
      <div className="mb-8">
        <Link
          href="/dashboard/seller/funnels"
          className="inline-flex items-center text-blue-600 hover:text-blue-700 mb-4"
        >
          <ArrowLeft className="h-4 w-4 mr-2" />
          Retour aux tunnels de vente
        </Link>
        <div className="flex justify-between items-center">
          <div>
            <h1 className="text-3xl font-bold">Créer un tunnel de vente</h1>
            <p className="text-gray-500 mt-1">Personnalisez votre tunnel de vente pour maximiser les conversions</p>
          </div>
          <div className="flex space-x-3">
            <Button variant="outline" onClick={handlePreviewFunnel}>
              <Eye className="h-4 w-4 mr-2" /> Aperçu
            </Button>
            <Button onClick={handleSaveFunnel}>
              <Save className="h-4 w-4 mr-2" /> Enregistrer
            </Button>
          </div>
        </div>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-4 gap-8">
        {/* Sidebar */}
        <div className="lg:col-span-1">
          <Card>
            <CardContent className="p-4">
              <div className="space-y-6">
                <div className="space-y-2">
                  <Label htmlFor="funnel-name">Nom du tunnel</Label>
                  <Input
                    id="funnel-name"
                    value={funnelData.name}
                    onChange={handleNameChange}
                    placeholder="Ex: Promo Été 2023"
                  />
                </div>

                <div className="space-y-2">
                  <Label htmlFor="funnel-slug">Slug (URL)</Label>
                  <div className="flex items-center space-x-2">
                    <span className="text-gray-500 text-sm">linkmarket.com/f/</span>
                    <Input
                      id="funnel-slug"
                      value={funnelData.slug}
                      onChange={handleSlugChange}
                      placeholder="promo-ete-2023"
                      className="flex-1"
                    />
                  </div>
                </div>

                <div className="space-y-2">
                  <Label htmlFor="funnel-description">Description</Label>
                  <Textarea
                    id="funnel-description"
                    value={funnelData.description}
                    onChange={(e) => setFunnelData({ ...funnelData, description: e.target.value })}
                    placeholder="Décrivez brièvement ce tunnel de vente"
                    rows={3}
                  />
                </div>

                <div className="flex items-center justify-between">
                  <Label htmlFor="funnel-public">Accessible publiquement</Label>
                  <Switch
                    id="funnel-public"
                    checked={funnelData.isPublic}
                    onCheckedChange={(checked) => setFunnelData({ ...funnelData, isPublic: checked })}
                  />
                </div>

                <div className="pt-4 border-t">
                  <h3 className="font-medium mb-3">Pages du tunnel</h3>
                  <div className="space-y-2">
                    {funnelData.pages.map((page, index) => (
                      <div
                        key={page.id}
                        className={`p-3 rounded-md cursor-pointer flex justify-between items-center ${
                          index === currentPageIndex ? "bg-blue-50 border border-blue-200" : "hover:bg-gray-50"
                        }`}
                        onClick={() => setCurrentPageIndex(index)}
                      >
                        <span className="font-medium">{page.name}</span>
                        <span className="text-xs text-gray-500">{page.slug}</span>
                      </div>
                    ))}
                  </div>
                </div>
              </div>
            </CardContent>
          </Card>
        </div>

        {/* Main Content */}
        <div className="lg:col-span-3">
          <Tabs value={activeTab} onValueChange={setActiveTab} className="w-full">
            <TabsList className="grid w-full grid-cols-4">
              <TabsTrigger value="content">
                <Layout className="h-4 w-4 mr-2" /> Contenu
              </TabsTrigger>
              <TabsTrigger value="design">
                <ImageIcon className="h-4 w-4 mr-2" /> Design
              </TabsTrigger>
              <TabsTrigger value="settings">
                <Settings className="h-4 w-4 mr-2" /> Paramètres
              </TabsTrigger>
              <TabsTrigger value="seo">
                <FileText className="h-4 w-4 mr-2" /> SEO
              </TabsTrigger>
            </TabsList>

            <TabsContent value="content" className="mt-6">
              <Card>
                <CardContent className="p-6">
                  <FunnelEditor
                    page={funnelData.pages[currentPageIndex]}
                    onUpdate={(updatedPage) => {
                      const newPages = [...funnelData.pages]
                      newPages[currentPageIndex] = updatedPage
                      setFunnelData({ ...funnelData, pages: newPages })
                    }}
                  />
                </CardContent>
              </Card>
            </TabsContent>

            <TabsContent value="design" className="mt-6">
              <Card>
                <CardContent className="p-6">
                  <h3 className="text-lg font-medium mb-4">Personnalisation du design</h3>
                  <p className="text-gray-500">
                    Personnalisez l'apparence de votre tunnel de vente avec les options ci-dessous.
                  </p>

                  {/* Design options would go here */}
                  <div className="mt-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div className="space-y-2">
                      <Label>Couleur principale</Label>
                      <div className="flex items-center space-x-2">
                        <input
                          type="color"
                          className="w-10 h-10 rounded"
                          defaultValue="#3b82f6"
                          onChange={(e) => console.log("Primary color:", e.target.value)}
                        />
                        <Input
                          defaultValue="#3b82f6"
                          className="w-24"
                          onChange={(e) => console.log("Primary color hex:", e.target.value)}
                        />
                      </div>
                    </div>

                    <div className="space-y-2">
                      <Label>Couleur secondaire</Label>
                      <div className="flex items-center space-x-2">
                        <input
                          type="color"
                          className="w-10 h-10 rounded"
                          defaultValue="#f59e0b"
                          onChange={(e) => console.log("Secondary color:", e.target.value)}
                        />
                        <Input
                          defaultValue="#f59e0b"
                          className="w-24"
                          onChange={(e) => console.log("Secondary color hex:", e.target.value)}
                        />
                      </div>
                    </div>

                    <div className="space-y-2">
                      <Label>Police de titre</Label>
                      <select
                        className="w-full p-2 border rounded-md"
                        defaultValue="Inter"
                        onChange={(e) => console.log("Title font:", e.target.value)}
                      >
                        <option>Inter</option>
                        <option>Roboto</option>
                        <option>Montserrat</option>
                        <option>Open Sans</option>
                      </select>
                    </div>

                    <div className="space-y-2">
                      <Label>Police de texte</Label>
                      <select
                        className="w-full p-2 border rounded-md"
                        defaultValue="Inter"
                        onChange={(e) => console.log("Text font:", e.target.value)}
                      >
                        <option>Inter</option>
                        <option>Roboto</option>
                        <option>Montserrat</option>
                        <option>Open Sans</option>
                      </select>
                    </div>
                  </div>
                </CardContent>
              </Card>
            </TabsContent>

            <TabsContent value="settings" className="mt-6">
              <Card>
                <CardContent className="p-6">
                  <h3 className="text-lg font-medium mb-4">Paramètres du tunnel</h3>

                  <div className="space-y-6">
                    <div className="flex items-center justify-between">
                      <div>
                        <Label className="block mb-1">Suivi Google Analytics</Label>
                        <p className="text-sm text-gray-500">Activer le suivi Google Analytics sur ce tunnel</p>
                      </div>
                      <Switch />
                    </div>

                    <div className="flex items-center justify-between">
                      <div>
                        <Label className="block mb-1">Pixel Facebook</Label>
                        <p className="text-sm text-gray-500">Activer le pixel Facebook sur ce tunnel</p>
                      </div>
                      <Switch />
                    </div>

                    <div className="flex items-center justify-between">
                      <div>
                        <Label className="block mb-1">Protection par mot de passe</Label>
                        <p className="text-sm text-gray-500">Protéger l'accès au tunnel par un mot de passe</p>
                      </div>
                      <Switch />
                    </div>

                    <div className="flex items-center justify-between">
                      <div>
                        <Label className="block mb-1">Notifications par email</Label>
                        <p className="text-sm text-gray-500">Recevoir un email à chaque conversion</p>
                      </div>
                      <Switch defaultChecked />
                    </div>
                  </div>
                </CardContent>
              </Card>
            </TabsContent>

            <TabsContent value="seo" className="mt-6">
              <Card>
                <CardContent className="p-6">
                  <h3 className="text-lg font-medium mb-4">Optimisation SEO</h3>

                  <div className="space-y-6">
                    <div className="space-y-2">
                      <Label htmlFor="seo-title">Titre SEO</Label>
                      <Input
                        id="seo-title"
                        placeholder="Titre pour les moteurs de recherche"
                        onChange={(e) => console.log("SEO title:", e.target.value)}
                      />
                      <p className="text-xs text-gray-500">60 caractères maximum recommandés</p>
                    </div>

                    <div className="space-y-2">
                      <Label htmlFor="seo-description">Description SEO</Label>
                      <Textarea
                        id="seo-description"
                        placeholder="Description pour les moteurs de recherche"
                        rows={3}
                        onChange={(e) => console.log("SEO description:", e.target.value)}
                      />
                      <p className="text-xs text-gray-500">160 caractères maximum recommandés</p>
                    </div>

                    <div className="space-y-2">
                      <Label htmlFor="seo-keywords">Mots-clés</Label>
                      <Input
                        id="seo-keywords"
                        placeholder="mot-clé1, mot-clé2, mot-clé3"
                        onChange={(e) => console.log("SEO keywords:", e.target.value)}
                      />
                      <p className="text-xs text-gray-500">Séparés par des virgules</p>
                    </div>

                    <div className="space-y-2">
                      <Label htmlFor="seo-image">Image Open Graph</Label>
                      <div className="border-2 border-dashed rounded-md p-4 text-center">
                        <p className="text-sm text-gray-500">Déposez une image ici ou</p>
                        <Button variant="outline" size="sm" className="mt-2">
                          Parcourir
                        </Button>
                      </div>
                      <p className="text-xs text-gray-500">Recommandé: 1200 x 630 pixels</p>
                    </div>
                  </div>
                </CardContent>
              </Card>
            </TabsContent>
          </Tabs>
        </div>
      </div>
    </div>
  )
}
