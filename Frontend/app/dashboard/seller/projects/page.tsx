"use client"

import { useState } from "react"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { Button } from "@/components/ui/button"
import { Badge } from "@/components/ui/badge"
import { Progress } from "@/components/ui/progress"
import { Avatar, AvatarFallback, AvatarImage } from "@/components/ui/avatar"
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs"
import {
  Plus,
  TrendingUp,
  Users,
  DollarSign,
  Target,
  FileText,
  PresentationIcon as PresentationChart,
  Briefcase,
  ArrowRight,
  Edit,
  Eye,
  Share2,
} from "lucide-react"
import Link from "next/link"
import { Header } from "@/components/header"
import { useStore } from "@/lib/store"

interface Project {
  id: string
  name: string
  description: string
  category: string
  stage: "idea" | "prototype" | "mvp" | "growth" | "scale"
  fundingGoal: number
  currentFunding: number
  completionPercentage: number
  createdAt: string
  lastUpdated: string
  status: "draft" | "active" | "funded" | "paused"
  team: Array<{
    name: string
    role: string
    avatar?: string
  }>
  milestones: Array<{
    title: string
    completed: boolean
    dueDate: string
  }>
  investors: Array<{
    name: string
    amount: number
    status: "interested" | "committed" | "invested"
  }>
}

export default function ProjectsPage() {
  const { user, addNotification } = useStore()
  const [activeTab, setActiveTab] = useState("overview")

  // Mock projects data
  const [projects] = useState<Project[]>([
    {
      id: "1",
      name: "EcoTech Solutions",
      description: "Plateforme de commerce électronique pour produits écologiques",
      category: "E-commerce",
      stage: "mvp",
      fundingGoal: 500000,
      currentFunding: 125000,
      completionPercentage: 75,
      createdAt: "2024-01-15",
      lastUpdated: "2024-01-20",
      status: "active",
      team: [
        { name: "Marie Dubois", role: "CEO", avatar: "/placeholder.svg" },
        { name: "Jean Martin", role: "CTO" },
        { name: "Sophie Laurent", role: "CMO" },
      ],
      milestones: [
        { title: "Étude de marché", completed: true, dueDate: "2024-01-10" },
        { title: "Développement MVP", completed: true, dueDate: "2024-02-15" },
        { title: "Tests utilisateurs", completed: false, dueDate: "2024-03-01" },
        { title: "Lancement beta", completed: false, dueDate: "2024-03-15" },
      ],
      investors: [
        { name: "TechVenture Capital", amount: 100000, status: "committed" },
        { name: "Green Invest", amount: 25000, status: "invested" },
        { name: "Innovation Fund", amount: 75000, status: "interested" },
      ],
    },
    {
      id: "2",
      name: "HealthTech AI",
      description: "Intelligence artificielle pour diagnostic médical",
      category: "HealthTech",
      stage: "prototype",
      fundingGoal: 1000000,
      currentFunding: 50000,
      completionPercentage: 45,
      createdAt: "2024-01-01",
      lastUpdated: "2024-01-18",
      status: "active",
      team: [
        { name: "Dr. Pierre Durand", role: "CEO" },
        { name: "Lisa Chen", role: "Lead AI Engineer" },
      ],
      milestones: [
        { title: "Recherche & Développement", completed: true, dueDate: "2024-01-30" },
        { title: "Prototype fonctionnel", completed: false, dueDate: "2024-02-28" },
        { title: "Validation clinique", completed: false, dueDate: "2024-04-15" },
      ],
      investors: [
        { name: "MedTech Ventures", amount: 50000, status: "invested" },
        { name: "Health Innovation", amount: 200000, status: "interested" },
      ],
    },
  ])

  const getStageColor = (stage: string) => {
    const colors = {
      idea: "bg-gray-100 text-gray-800",
      prototype: "bg-blue-100 text-blue-800",
      mvp: "bg-yellow-100 text-yellow-800",
      growth: "bg-green-100 text-green-800",
      scale: "bg-purple-100 text-purple-800",
    }
    return colors[stage as keyof typeof colors] || colors.idea
  }

  const getStatusColor = (status: string) => {
    const colors = {
      draft: "bg-gray-100 text-gray-800",
      active: "bg-green-100 text-green-800",
      funded: "bg-blue-100 text-blue-800",
      paused: "bg-orange-100 text-orange-800",
    }
    return colors[status as keyof typeof colors] || colors.draft
  }

  const totalFundingGoal = projects.reduce((sum, project) => sum + project.fundingGoal, 0)
  const totalCurrentFunding = projects.reduce((sum, project) => sum + project.currentFunding, 0)
  const averageCompletion = projects.reduce((sum, project) => sum + project.completionPercentage, 0) / projects.length

  return (
    <div className="min-h-screen bg-gray-50">
      <Header />

      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div className="flex justify-between items-center mb-8">
          <div>
            <h1 className="text-3xl font-bold text-gray-900">Développement de Projets</h1>
            <p className="text-gray-600 mt-2">Gérez vos projets et préparez vos levées de fonds</p>
          </div>
          <Link href="/dashboard/seller/projects/create">
            <Button className="bg-blue-600 hover:bg-blue-700">
              <Plus className="h-4 w-4 mr-2" />
              Nouveau Projet
            </Button>
          </Link>
        </div>

        <Tabs value={activeTab} onValueChange={setActiveTab} className="w-full">
          <TabsList className="grid w-full grid-cols-4">
            <TabsTrigger value="overview">Vue d'ensemble</TabsTrigger>
            <TabsTrigger value="projects">Mes Projets</TabsTrigger>
            <TabsTrigger value="funding">Levée de Fonds</TabsTrigger>
            <TabsTrigger value="resources">Ressources</TabsTrigger>
          </TabsList>

          <TabsContent value="overview" className="space-y-6">
            {/* Statistics Cards */}
            <div className="grid grid-cols-1 md:grid-cols-4 gap-6">
              <Card>
                <CardContent className="p-6">
                  <div className="flex items-center justify-between">
                    <div>
                      <p className="text-sm font-medium text-gray-600">Projets Actifs</p>
                      <p className="text-2xl font-bold text-gray-900">
                        {projects.filter((p) => p.status === "active").length}
                      </p>
                    </div>
                    <Briefcase className="h-8 w-8 text-blue-600" />
                  </div>
                </CardContent>
              </Card>

              <Card>
                <CardContent className="p-6">
                  <div className="flex items-center justify-between">
                    <div>
                      <p className="text-sm font-medium text-gray-600">Objectif Total</p>
                      <p className="text-2xl font-bold text-gray-900">{(totalFundingGoal / 1000000).toFixed(1)}M€</p>
                    </div>
                    <Target className="h-8 w-8 text-green-600" />
                  </div>
                </CardContent>
              </Card>

              <Card>
                <CardContent className="p-6">
                  <div className="flex items-center justify-between">
                    <div>
                      <p className="text-sm font-medium text-gray-600">Fonds Levés</p>
                      <p className="text-2xl font-bold text-gray-900">{(totalCurrentFunding / 1000).toFixed(0)}K€</p>
                    </div>
                    <DollarSign className="h-8 w-8 text-yellow-600" />
                  </div>
                </CardContent>
              </Card>

              <Card>
                <CardContent className="p-6">
                  <div className="flex items-center justify-between">
                    <div>
                      <p className="text-sm font-medium text-gray-600">Progression Moy.</p>
                      <p className="text-2xl font-bold text-gray-900">{averageCompletion.toFixed(0)}%</p>
                    </div>
                    <TrendingUp className="h-8 w-8 text-purple-600" />
                  </div>
                </CardContent>
              </Card>
            </div>

            {/* Recent Activity */}
            <Card>
              <CardHeader>
                <CardTitle>Activité Récente</CardTitle>
                <CardDescription>Dernières mises à jour de vos projets</CardDescription>
              </CardHeader>
              <CardContent>
                <div className="space-y-4">
                  {[
                    {
                      action: "Milestone complété",
                      project: "EcoTech Solutions",
                      time: "Il y a 2 heures",
                      icon: Target,
                    },
                    {
                      action: "Nouvel investisseur intéressé",
                      project: "HealthTech AI",
                      time: "Il y a 1 jour",
                      icon: Users,
                    },
                    {
                      action: "Mise à jour du business plan",
                      project: "EcoTech Solutions",
                      time: "Il y a 3 jours",
                      icon: FileText,
                    },
                  ].map((activity, index) => (
                    <div key={index} className="flex items-center space-x-4">
                      <div className="bg-blue-100 p-2 rounded-full">
                        <activity.icon className="h-4 w-4 text-blue-600" />
                      </div>
                      <div className="flex-1">
                        <p className="text-sm font-medium">{activity.action}</p>
                        <p className="text-sm text-gray-600">{activity.project}</p>
                      </div>
                      <p className="text-xs text-gray-500">{activity.time}</p>
                    </div>
                  ))}
                </div>
              </CardContent>
            </Card>
          </TabsContent>

          <TabsContent value="projects" className="space-y-6">
            <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
              {projects.map((project) => (
                <Card key={project.id} className="hover:shadow-lg transition-shadow">
                  <CardHeader>
                    <div className="flex justify-between items-start">
                      <div>
                        <CardTitle className="text-xl">{project.name}</CardTitle>
                        <CardDescription className="mt-2">{project.description}</CardDescription>
                      </div>
                      <div className="flex space-x-2">
                        <Badge className={getStageColor(project.stage)}>{project.stage.toUpperCase()}</Badge>
                        <Badge className={getStatusColor(project.status)}>{project.status}</Badge>
                      </div>
                    </div>
                  </CardHeader>
                  <CardContent className="space-y-4">
                    {/* Progress */}
                    <div>
                      <div className="flex justify-between text-sm mb-2">
                        <span>Progression du projet</span>
                        <span>{project.completionPercentage}%</span>
                      </div>
                      <Progress value={project.completionPercentage} className="h-2" />
                    </div>

                    {/* Funding */}
                    <div>
                      <div className="flex justify-between text-sm mb-2">
                        <span>Financement</span>
                        <span>{((project.currentFunding / project.fundingGoal) * 100).toFixed(0)}%</span>
                      </div>
                      <Progress value={(project.currentFunding / project.fundingGoal) * 100} className="h-2" />
                      <div className="flex justify-between text-xs text-gray-600 mt-1">
                        <span>{(project.currentFunding / 1000).toFixed(0)}K€ levés</span>
                        <span>Objectif: {(project.fundingGoal / 1000).toFixed(0)}K€</span>
                      </div>
                    </div>

                    {/* Team */}
                    <div>
                      <p className="text-sm font-medium mb-2">Équipe ({project.team.length})</p>
                      <div className="flex -space-x-2">
                        {project.team.slice(0, 4).map((member, index) => (
                          <Avatar key={index} className="h-8 w-8 border-2 border-white">
                            <AvatarImage src={member.avatar || "/placeholder.svg"} />
                            <AvatarFallback className="text-xs">
                              {member.name
                                .split(" ")
                                .map((n) => n[0])
                                .join("")}
                            </AvatarFallback>
                          </Avatar>
                        ))}
                        {project.team.length > 4 && (
                          <div className="h-8 w-8 bg-gray-100 border-2 border-white rounded-full flex items-center justify-center">
                            <span className="text-xs text-gray-600">+{project.team.length - 4}</span>
                          </div>
                        )}
                      </div>
                    </div>

                    {/* Actions */}
                    <div className="flex space-x-2 pt-4">
                      <Link href={`/dashboard/seller/projects/${project.id}`} className="flex-1">
                        <Button variant="outline" className="w-full">
                          <Eye className="h-4 w-4 mr-2" />
                          Voir
                        </Button>
                      </Link>
                      <Link href={`/dashboard/seller/projects/${project.id}/edit`} className="flex-1">
                        <Button variant="outline" className="w-full">
                          <Edit className="h-4 w-4 mr-2" />
                          Modifier
                        </Button>
                      </Link>
                      <Button
                        variant="outline"
                        onClick={() =>
                          addNotification({
                            type: "info",
                            title: "Projet partagé",
                            message: "Lien de partage copié dans le presse-papiers",
                          })
                        }
                      >
                        <Share2 className="h-4 w-4" />
                      </Button>
                    </div>
                  </CardContent>
                </Card>
              ))}
            </div>
          </TabsContent>

          <TabsContent value="funding" className="space-y-6">
            <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
              {/* Funding Overview */}
              <Card className="lg:col-span-2">
                <CardHeader>
                  <CardTitle>Aperçu des Levées de Fonds</CardTitle>
                  <CardDescription>Suivi de vos objectifs de financement</CardDescription>
                </CardHeader>
                <CardContent>
                  <div className="space-y-6">
                    {projects.map((project) => (
                      <div key={project.id} className="border rounded-lg p-4">
                        <div className="flex justify-between items-center mb-3">
                          <h4 className="font-medium">{project.name}</h4>
                          <Badge className={getStageColor(project.stage)}>{project.stage}</Badge>
                        </div>
                        <div className="space-y-2">
                          <div className="flex justify-between text-sm">
                            <span>Objectif: {(project.fundingGoal / 1000).toFixed(0)}K€</span>
                            <span>Levé: {(project.currentFunding / 1000).toFixed(0)}K€</span>
                          </div>
                          <Progress value={(project.currentFunding / project.fundingGoal) * 100} />
                          <div className="flex justify-between text-xs text-gray-600">
                            <span>{project.investors.length} investisseurs</span>
                            <span>{((project.currentFunding / project.fundingGoal) * 100).toFixed(0)}% atteint</span>
                          </div>
                        </div>
                      </div>
                    ))}
                  </div>
                </CardContent>
              </Card>

              {/* Investor Pipeline */}
              <Card>
                <CardHeader>
                  <CardTitle>Pipeline Investisseurs</CardTitle>
                  <CardDescription>Suivi des investisseurs potentiels</CardDescription>
                </CardHeader>
                <CardContent>
                  <div className="space-y-4">
                    {projects.flatMap((project) =>
                      project.investors.map((investor, index) => (
                        <div key={`${project.id}-${index}`} className="flex items-center justify-between">
                          <div>
                            <p className="font-medium text-sm">{investor.name}</p>
                            <p className="text-xs text-gray-600">{(investor.amount / 1000).toFixed(0)}K€</p>
                          </div>
                          <Badge
                            className={
                              investor.status === "invested"
                                ? "bg-green-100 text-green-800"
                                : investor.status === "committed"
                                  ? "bg-blue-100 text-blue-800"
                                  : "bg-yellow-100 text-yellow-800"
                            }
                          >
                            {investor.status}
                          </Badge>
                        </div>
                      )),
                    )}
                  </div>
                </CardContent>
              </Card>
            </div>
          </TabsContent>

          <TabsContent value="resources" className="space-y-6">
            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
              {[
                {
                  title: "Guide de Pitch Deck",
                  description: "Créez un pitch deck convaincant pour vos investisseurs",
                  icon: PresentationChart,
                  color: "bg-blue-100 text-blue-600",
                  action: "Télécharger",
                },
                {
                  title: "Template Business Plan",
                  description: "Modèle complet pour rédiger votre business plan",
                  icon: FileText,
                  color: "bg-green-100 text-green-600",
                  action: "Télécharger",
                },
                {
                  title: "Calculateur de Valorisation",
                  description: "Estimez la valorisation de votre startup",
                  icon: DollarSign,
                  color: "bg-yellow-100 text-yellow-600",
                  action: "Utiliser",
                },
                {
                  title: "Checklist Due Diligence",
                  description: "Préparez-vous pour l'audit des investisseurs",
                  icon: Target,
                  color: "bg-purple-100 text-purple-600",
                  action: "Télécharger",
                },
                {
                  title: "Base de Données Investisseurs",
                  description: "Trouvez les bons investisseurs pour votre secteur",
                  icon: Users,
                  color: "bg-red-100 text-red-600",
                  action: "Accéder",
                },
                {
                  title: "Simulateur de Levée",
                  description: "Simulez différents scénarios de financement",
                  icon: TrendingUp,
                  color: "bg-indigo-100 text-indigo-600",
                  action: "Simuler",
                },
              ].map((resource, index) => (
                <Card key={index} className="hover:shadow-lg transition-shadow cursor-pointer">
                  <CardContent className="p-6">
                    <div className={`w-12 h-12 rounded-lg ${resource.color} flex items-center justify-center mb-4`}>
                      <resource.icon className="h-6 w-6" />
                    </div>
                    <h3 className="font-semibold mb-2">{resource.title}</h3>
                    <p className="text-sm text-gray-600 mb-4">{resource.description}</p>
                    <Button
                      variant="outline"
                      className="w-full"
                      onClick={() =>
                        addNotification({
                          type: "info",
                          title: "Ressource disponible",
                          message: `${resource.title} sera bientôt disponible`,
                        })
                      }
                    >
                      {resource.action}
                      <ArrowRight className="h-4 w-4 ml-2" />
                    </Button>
                  </CardContent>
                </Card>
              ))}
            </div>
          </TabsContent>
        </Tabs>
      </div>
    </div>
  )
}
