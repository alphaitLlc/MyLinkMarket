"use client"

import { useState } from "react"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Badge } from "@/components/ui/badge"
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from "@/components/ui/dropdown-menu"
import {
  Plus,
  Search,
  Filter,
  MoreVertical,
  Eye,
  Edit,
  Share2,
  Copy,
  Trash2,
  BarChart3,
  Globe,
  Lock,
  Calendar,
  TrendingUp,
  MousePointer,
  DollarSign,
} from "lucide-react"
import Link from "next/link"

// Types
interface Funnel {
  id: string
  name: string
  slug: string
  status: "active" | "draft" | "paused"
  isPublic: boolean
  createdAt: string
  updatedAt: string
  stats: {
    views: number
    conversions: number
    conversionRate: number
    revenue: number
  }
  pages: number
}

export default function FunnelsPage() {
  const [searchTerm, setSearchTerm] = useState("")
  const [statusFilter, setStatusFilter] = useState<string>("all")

  // Données simulées
  const [funnels] = useState<Funnel[]>([
    {
      id: "1",
      name: "Promo Été 2024",
      slug: "promo-ete-2024",
      status: "active",
      isPublic: true,
      createdAt: "2024-01-15",
      updatedAt: "2024-01-20",
      stats: {
        views: 1250,
        conversions: 89,
        conversionRate: 7.12,
        revenue: 4450,
      },
      pages: 3,
    },
    {
      id: "2",
      name: "Lancement Produit X",
      slug: "lancement-produit-x",
      status: "draft",
      isPublic: false,
      createdAt: "2024-01-10",
      updatedAt: "2024-01-18",
      stats: {
        views: 0,
        conversions: 0,
        conversionRate: 0,
        revenue: 0,
      },
      pages: 4,
    },
    {
      id: "3",
      name: "Black Friday 2023",
      slug: "black-friday-2023",
      status: "paused",
      isPublic: true,
      createdAt: "2023-11-01",
      updatedAt: "2023-12-01",
      stats: {
        views: 5680,
        conversions: 342,
        conversionRate: 6.02,
        revenue: 17100,
      },
      pages: 5,
    },
  ])

  const filteredFunnels = funnels.filter((funnel) => {
    const matchesSearch = funnel.name.toLowerCase().includes(searchTerm.toLowerCase())
    const matchesStatus = statusFilter === "all" || funnel.status === statusFilter
    return matchesSearch && matchesStatus
  })

  const getStatusBadge = (status: string) => {
    switch (status) {
      case "active":
        return <Badge className="bg-green-100 text-green-800">Actif</Badge>
      case "draft":
        return <Badge variant="secondary">Brouillon</Badge>
      case "paused":
        return <Badge className="bg-yellow-100 text-yellow-800">En pause</Badge>
      default:
        return <Badge variant="secondary">{status}</Badge>
    }
  }

  const handleDuplicateFunnel = (funnelId: string) => {
    console.log("Duplicating funnel:", funnelId)
    // Logique de duplication
  }

  const handleDeleteFunnel = (funnelId: string) => {
    console.log("Deleting funnel:", funnelId)
    // Logique de suppression
  }

  const handleShareFunnel = (funnelId: string) => {
    console.log("Sharing funnel:", funnelId)
    // Ouvrir modal de partage
  }

  return (
    <div className="container mx-auto py-8">
      <div className="mb-8">
        <div className="flex justify-between items-center mb-6">
          <div>
            <h1 className="text-3xl font-bold">Tunnels de vente</h1>
            <p className="text-gray-500 mt-1">Créez et gérez vos tunnels de vente pour maximiser vos conversions</p>
          </div>
          <Link href="/dashboard/seller/funnels/templates">
            <Button>
              <Plus className="h-4 w-4 mr-2" /> Créer un tunnel
            </Button>
          </Link>
        </div>

        {/* Statistiques globales */}
        <div className="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
          <Card>
            <CardContent className="p-6">
              <div className="flex items-center justify-between">
                <div>
                  <p className="text-sm font-medium text-gray-500">Vues totales</p>
                  <p className="text-2xl font-bold">6,930</p>
                </div>
                <div className="p-3 bg-blue-100 rounded-full">
                  <Eye className="h-6 w-6 text-blue-600" />
                </div>
              </div>
              <div className="flex items-center mt-2 text-sm">
                <TrendingUp className="h-4 w-4 text-green-500 mr-1" />
                <span className="text-green-500">+12%</span>
                <span className="text-gray-500 ml-1">vs mois dernier</span>
              </div>
            </CardContent>
          </Card>

          <Card>
            <CardContent className="p-6">
              <div className="flex items-center justify-between">
                <div>
                  <p className="text-sm font-medium text-gray-500">Conversions</p>
                  <p className="text-2xl font-bold">431</p>
                </div>
                <div className="p-3 bg-green-100 rounded-full">
                  <MousePointer className="h-6 w-6 text-green-600" />
                </div>
              </div>
              <div className="flex items-center mt-2 text-sm">
                <TrendingUp className="h-4 w-4 text-green-500 mr-1" />
                <span className="text-green-500">+8%</span>
                <span className="text-gray-500 ml-1">vs mois dernier</span>
              </div>
            </CardContent>
          </Card>

          <Card>
            <CardContent className="p-6">
              <div className="flex items-center justify-between">
                <div>
                  <p className="text-sm font-medium text-gray-500">Taux de conversion</p>
                  <p className="text-2xl font-bold">6.22%</p>
                </div>
                <div className="p-3 bg-purple-100 rounded-full">
                  <BarChart3 className="h-6 w-6 text-purple-600" />
                </div>
              </div>
              <div className="flex items-center mt-2 text-sm">
                <TrendingUp className="h-4 w-4 text-green-500 mr-1" />
                <span className="text-green-500">+2.1%</span>
                <span className="text-gray-500 ml-1">vs mois dernier</span>
              </div>
            </CardContent>
          </Card>

          <Card>
            <CardContent className="p-6">
              <div className="flex items-center justify-between">
                <div>
                  <p className="text-sm font-medium text-gray-500">Revenus</p>
                  <p className="text-2xl font-bold">21,550€</p>
                </div>
                <div className="p-3 bg-yellow-100 rounded-full">
                  <DollarSign className="h-6 w-6 text-yellow-600" />
                </div>
              </div>
              <div className="flex items-center mt-2 text-sm">
                <TrendingUp className="h-4 w-4 text-green-500 mr-1" />
                <span className="text-green-500">+15%</span>
                <span className="text-gray-500 ml-1">vs mois dernier</span>
              </div>
            </CardContent>
          </Card>
        </div>

        {/* Filtres et recherche */}
        <div className="flex flex-col sm:flex-row gap-4 mb-6">
          <div className="relative flex-1">
            <Search className="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 h-4 w-4" />
            <Input
              placeholder="Rechercher un tunnel..."
              value={searchTerm}
              onChange={(e) => setSearchTerm(e.target.value)}
              className="pl-10"
            />
          </div>
          <DropdownMenu>
            <DropdownMenuTrigger asChild>
              <Button variant="outline">
                <Filter className="h-4 w-4 mr-2" />
                Statut: {statusFilter === "all" ? "Tous" : statusFilter}
              </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent>
              <DropdownMenuItem onClick={() => setStatusFilter("all")}>Tous</DropdownMenuItem>
              <DropdownMenuItem onClick={() => setStatusFilter("active")}>Actif</DropdownMenuItem>
              <DropdownMenuItem onClick={() => setStatusFilter("draft")}>Brouillon</DropdownMenuItem>
              <DropdownMenuItem onClick={() => setStatusFilter("paused")}>En pause</DropdownMenuItem>
            </DropdownMenuContent>
          </DropdownMenu>
        </div>
      </div>

      {/* Liste des tunnels */}
      <div className="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-6">
        {filteredFunnels.map((funnel) => (
          <Card key={funnel.id} className="hover:shadow-lg transition-shadow">
            <CardHeader className="pb-3">
              <div className="flex justify-between items-start">
                <div className="flex-1">
                  <CardTitle className="text-lg mb-2">{funnel.name}</CardTitle>
                  <div className="flex items-center space-x-2 mb-2">
                    {getStatusBadge(funnel.status)}
                    {funnel.isPublic ? (
                      <Badge variant="outline" className="text-green-600">
                        <Globe className="h-3 w-3 mr-1" />
                        Public
                      </Badge>
                    ) : (
                      <Badge variant="outline" className="text-gray-600">
                        <Lock className="h-3 w-3 mr-1" />
                        Privé
                      </Badge>
                    )}
                  </div>
                  <p className="text-sm text-gray-500">linkmarket.com/f/{funnel.slug}</p>
                </div>
                <DropdownMenu>
                  <DropdownMenuTrigger asChild>
                    <Button variant="ghost" size="sm">
                      <MoreVertical className="h-4 w-4" />
                    </Button>
                  </DropdownMenuTrigger>
                  <DropdownMenuContent align="end">
                    <DropdownMenuItem asChild>
                      <Link href={`/dashboard/seller/funnels/${funnel.id}/edit`}>
                        <Edit className="h-4 w-4 mr-2" />
                        Modifier
                      </Link>
                    </DropdownMenuItem>
                    <DropdownMenuItem onClick={() => window.open(`/f/${funnel.slug}`, "_blank")}>
                      <Eye className="h-4 w-4 mr-2" />
                      Aperçu
                    </DropdownMenuItem>
                    <DropdownMenuItem onClick={() => handleShareFunnel(funnel.id)}>
                      <Share2 className="h-4 w-4 mr-2" />
                      Partager
                    </DropdownMenuItem>
                    <DropdownMenuItem onClick={() => handleDuplicateFunnel(funnel.id)}>
                      <Copy className="h-4 w-4 mr-2" />
                      Dupliquer
                    </DropdownMenuItem>
                    <DropdownMenuItem onClick={() => handleDeleteFunnel(funnel.id)} className="text-red-600">
                      <Trash2 className="h-4 w-4 mr-2" />
                      Supprimer
                    </DropdownMenuItem>
                  </DropdownMenuContent>
                </DropdownMenu>
              </div>
            </CardHeader>
            <CardContent>
              <div className="space-y-4">
                {/* Statistiques du tunnel */}
                <div className="grid grid-cols-2 gap-4">
                  <div className="text-center p-3 bg-gray-50 rounded-md">
                    <p className="text-2xl font-bold text-blue-600">{funnel.stats.views.toLocaleString()}</p>
                    <p className="text-xs text-gray-500">Vues</p>
                  </div>
                  <div className="text-center p-3 bg-gray-50 rounded-md">
                    <p className="text-2xl font-bold text-green-600">{funnel.stats.conversions}</p>
                    <p className="text-xs text-gray-500">Conversions</p>
                  </div>
                </div>

                <div className="grid grid-cols-2 gap-4">
                  <div className="text-center p-3 bg-gray-50 rounded-md">
                    <p className="text-2xl font-bold text-purple-600">{funnel.stats.conversionRate.toFixed(2)}%</p>
                    <p className="text-xs text-gray-500">Taux conversion</p>
                  </div>
                  <div className="text-center p-3 bg-gray-50 rounded-md">
                    <p className="text-2xl font-bold text-yellow-600">{funnel.stats.revenue.toLocaleString()}€</p>
                    <p className="text-xs text-gray-500">Revenus</p>
                  </div>
                </div>

                {/* Informations supplémentaires */}
                <div className="flex justify-between items-center text-sm text-gray-500 pt-2 border-t">
                  <span className="flex items-center">
                    <Calendar className="h-4 w-4 mr-1" />
                    {new Date(funnel.updatedAt).toLocaleDateString()}
                  </span>
                  <span>{funnel.pages} pages</span>
                </div>

                {/* Actions rapides */}
                <div className="flex space-x-2 pt-2">
                  <Link href={`/dashboard/seller/funnels/${funnel.id}/edit`} className="flex-1">
                    <Button variant="outline" size="sm" className="w-full">
                      <Edit className="h-4 w-4 mr-2" />
                      Modifier
                    </Button>
                  </Link>
                  <Link href={`/dashboard/seller/funnels/${funnel.id}/share`} className="flex-1">
                    <Button variant="outline" size="sm" className="w-full">
                      <Share2 className="h-4 w-4 mr-2" />
                      Partager
                    </Button>
                  </Link>
                </div>
              </div>
            </CardContent>
          </Card>
        ))}
      </div>

      {filteredFunnels.length === 0 && (
        <div className="text-center py-12">
          <div className="mx-auto w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center mb-4">
            <BarChart3 className="h-12 w-12 text-gray-400" />
          </div>
          <h3 className="text-lg font-medium text-gray-900 mb-2">Aucun tunnel trouvé</h3>
          <p className="text-gray-500 mb-6">
            {searchTerm || statusFilter !== "all"
              ? "Aucun tunnel ne correspond à vos critères de recherche."
              : "Vous n'avez pas encore créé de tunnel de vente."}
          </p>
          <Link href="/dashboard/seller/funnels/templates">
            <Button>
              <Plus className="h-4 w-4 mr-2" />
              Créer votre premier tunnel
            </Button>
          </Link>
        </div>
      )}
    </div>
  )
}
