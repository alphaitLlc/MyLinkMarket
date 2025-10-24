"use client"

import { useState } from "react"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Badge } from "@/components/ui/badge"
import { ArrowLeft, Search, Eye, Zap, Star, Crown, Rocket } from "lucide-react"
import Link from "next/link"
import Image from "next/image"

// Types
interface Template {
  id: string
  name: string
  description: string
  category: string
  difficulty: "beginner" | "intermediate" | "advanced"
  conversionRate: number
  preview: string
  features: string[]
  isPremium: boolean
  pages: number
  estimatedTime: string
}

export default function FunnelTemplatesPage() {
  const [searchTerm, setSearchTerm] = useState("")
  const [categoryFilter, setCategoryFilter] = useState<string>("all")

  // Données simulées des templates
  const [templates] = useState<Template[]>([
    {
      id: "1",
      name: "E-commerce Classique",
      description: "Template parfait pour vendre des produits physiques avec une approche directe et efficace",
      category: "ecommerce",
      difficulty: "beginner",
      conversionRate: 8.5,
      preview: "/placeholder.svg?height=200&width=300",
      features: ["Page produit optimisée", "Checkout simplifié", "Témoignages clients", "Garantie satisfaction"],
      isPremium: false,
      pages: 3,
      estimatedTime: "30 min",
    },
    {
      id: "2",
      name: "Webinaire Premium",
      description: "Tunnel complet pour promouvoir et vendre vos formations en ligne via webinaire",
      category: "education",
      difficulty: "intermediate",
      conversionRate: 12.3,
      preview: "/placeholder.svg?height=200&width=300",
      features: ["Page d'inscription", "Rappels email", "Replay automatique", "Offre limitée"],
      isPremium: true,
      pages: 5,
      estimatedTime: "1h 30min",
    },
    {
      id: "3",
      name: "SaaS Trial",
      description: "Convertissez vos visiteurs en utilisateurs d'essai puis en clients payants",
      category: "saas",
      difficulty: "advanced",
      conversionRate: 15.7,
      preview: "/placeholder.svg?height=200&width=300",
      features: ["Essai gratuit", "Onboarding guidé", "Pricing flexible", "Social proof"],
      isPremium: true,
      pages: 4,
      estimatedTime: "2h",
    },
    {
      id: "4",
      name: "Lead Magnet",
      description: "Capturez des leads qualifiés avec un aimant à prospects irrésistible",
      category: "lead-generation",
      difficulty: "beginner",
      conversionRate: 25.1,
      preview: "/placeholder.svg?height=200&width=300",
      features: ["Opt-in optimisé", "Livraison automatique", "Séquence email", "Segmentation"],
      isPremium: false,
      pages: 2,
      estimatedTime: "20 min",
    },
    {
      id: "5",
      name: "Consultation Expert",
      description: "Vendez vos services de consultation avec un tunnel professionnel",
      category: "services",
      difficulty: "intermediate",
      conversionRate: 18.9,
      preview: "/placeholder.svg?height=200&width=300",
      features: ["Calendrier intégré", "Questionnaire pré-appel", "Témoignages vidéo", "Garantie résultats"],
      isPremium: false,
      pages: 4,
      estimatedTime: "1h",
    },
    {
      id: "6",
      name: "Lancement Produit",
      description: "Créez l'anticipation et maximisez les ventes lors du lancement de votre produit",
      category: "launch",
      difficulty: "advanced",
      conversionRate: 22.4,
      preview: "/placeholder.svg?height=200&width=300",
      features: ["Compte à rebours", "Early bird", "Bonus exclusifs", "Scarcité"],
      isPremium: true,
      pages: 6,
      estimatedTime: "3h",
    },
  ])

  const categories = [
    { id: "all", name: "Tous", count: templates.length },
    { id: "ecommerce", name: "E-commerce", count: templates.filter((t) => t.category === "ecommerce").length },
    { id: "education", name: "Formation", count: templates.filter((t) => t.category === "education").length },
    { id: "saas", name: "SaaS", count: templates.filter((t) => t.category === "saas").length },
    {
      id: "lead-generation",
      name: "Lead Gen",
      count: templates.filter((t) => t.category === "lead-generation").length,
    },
    { id: "services", name: "Services", count: templates.filter((t) => t.category === "services").length },
    { id: "launch", name: "Lancement", count: templates.filter((t) => t.category === "launch").length },
  ]

  const filteredTemplates = templates.filter((template) => {
    const matchesSearch =
      template.name.toLowerCase().includes(searchTerm.toLowerCase()) ||
      template.description.toLowerCase().includes(searchTerm.toLowerCase())
    const matchesCategory = categoryFilter === "all" || template.category === categoryFilter
    return matchesSearch && matchesCategory
  })

  const getDifficultyBadge = (difficulty: string) => {
    switch (difficulty) {
      case "beginner":
        return <Badge className="bg-green-100 text-green-800">Débutant</Badge>
      case "intermediate":
        return <Badge className="bg-yellow-100 text-yellow-800">Intermédiaire</Badge>
      case "advanced":
        return <Badge className="bg-red-100 text-red-800">Avancé</Badge>
      default:
        return <Badge variant="secondary">{difficulty}</Badge>
    }
  }

  return (
    <div className="container mx-auto py-8">
      <div className="mb-8">
        <Link
          href="/dashboard/seller/funnels"
          className="inline-flex items-center text-blue-600 hover:text-blue-700 mb-4"
        >
          <ArrowLeft className="h-4 w-4 mr-2" />
          Retour aux tunnels
        </Link>

        <div className="mb-6">
          <h1 className="text-3xl font-bold mb-2">Templates de tunnels de vente</h1>
          <p className="text-gray-500">
            Choisissez un template optimisé pour votre secteur et commencez à convertir dès maintenant
          </p>
        </div>

        {/* Filtres */}
        <div className="flex flex-col lg:flex-row gap-4 mb-8">
          <div className="relative flex-1">
            <Search className="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 h-4 w-4" />
            <Input
              placeholder="Rechercher un template..."
              value={searchTerm}
              onChange={(e) => setSearchTerm(e.target.value)}
              className="pl-10"
            />
          </div>

          <div className="flex flex-wrap gap-2">
            {categories.map((category) => (
              <Button
                key={category.id}
                variant={categoryFilter === category.id ? "default" : "outline"}
                size="sm"
                onClick={() => setCategoryFilter(category.id)}
                className="whitespace-nowrap"
              >
                {category.name} ({category.count})
              </Button>
            ))}
          </div>
        </div>
      </div>

      {/* Templates Grid */}
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        {filteredTemplates.map((template) => (
          <Card key={template.id} className="hover:shadow-lg transition-shadow overflow-hidden">
            <div className="relative">
              <Image
                src={template.preview || "/placeholder.svg"}
                alt={template.name}
                width={300}
                height={200}
                className="w-full h-48 object-cover"
              />
              {template.isPremium && (
                <div className="absolute top-3 right-3">
                  <Badge className="bg-gradient-to-r from-yellow-400 to-yellow-600 text-white">
                    <Crown className="h-3 w-3 mr-1" />
                    Premium
                  </Badge>
                </div>
              )}
              <div className="absolute top-3 left-3">
                <Badge className="bg-blue-600 text-white">
                  <Zap className="h-3 w-3 mr-1" />
                  {template.conversionRate}% CVR
                </Badge>
              </div>
            </div>

            <CardHeader className="pb-3">
              <div className="flex justify-between items-start mb-2">
                <CardTitle className="text-lg">{template.name}</CardTitle>
                {getDifficultyBadge(template.difficulty)}
              </div>
              <p className="text-sm text-gray-600 line-clamp-2">{template.description}</p>
            </CardHeader>

            <CardContent className="pt-0">
              <div className="space-y-4">
                {/* Caractéristiques */}
                <div>
                  <h4 className="font-medium text-sm mb-2">Caractéristiques incluses:</h4>
                  <div className="space-y-1">
                    {template.features.slice(0, 3).map((feature, index) => (
                      <div key={index} className="flex items-center text-sm text-gray-600">
                        <Star className="h-3 w-3 text-yellow-500 mr-2 flex-shrink-0" />
                        {feature}
                      </div>
                    ))}
                    {template.features.length > 3 && (
                      <p className="text-xs text-gray-500">+{template.features.length - 3} autres...</p>
                    )}
                  </div>
                </div>

                {/* Métadonnées */}
                <div className="flex justify-between items-center text-sm text-gray-500 pt-2 border-t">
                  <span>{template.pages} pages</span>
                  <span>{template.estimatedTime}</span>
                </div>

                {/* Actions */}
                <div className="flex space-x-2 pt-2">
                  <Button variant="outline" size="sm" className="flex-1">
                    <Eye className="h-4 w-4 mr-2" />
                    Aperçu
                  </Button>
                  <Link href={`/dashboard/seller/funnels/create?template=${template.id}`} className="flex-1">
                    <Button size="sm" className="w-full">
                      <Rocket className="h-4 w-4 mr-2" />
                      Utiliser
                    </Button>
                  </Link>
                </div>
              </div>
            </CardContent>
          </Card>
        ))}
      </div>

      {filteredTemplates.length === 0 && (
        <div className="text-center py-12">
          <div className="mx-auto w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center mb-4">
            <Search className="h-12 w-12 text-gray-400" />
          </div>
          <h3 className="text-lg font-medium text-gray-900 mb-2">Aucun template trouvé</h3>
          <p className="text-gray-500 mb-6">Aucun template ne correspond à vos critères de recherche.</p>
          <Button
            onClick={() => {
              setSearchTerm("")
              setCategoryFilter("all")
            }}
          >
            Réinitialiser les filtres
          </Button>
        </div>
      )}
    </div>
  )
}
