"use client"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { Button } from "@/components/ui/button"
import { Badge } from "@/components/ui/badge"
import { Progress } from "@/components/ui/progress"
import { Avatar, AvatarFallback, AvatarImage } from "@/components/ui/avatar"
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs"
import {
  ArrowLeft,
  Edit,
  Share2,
  Download,
  FileText,
  Mail,
  Linkedin,
  CheckCircle,
  Clock,
  AlertCircle,
} from "lucide-react"
import Link from "next/link"
import { Header } from "@/components/header"
import { useStore } from "@/lib/store"

export default function ProjectDetailPage({ params }: { params: { id: string } }) {
  const { addNotification } = useStore()

  // Mock project data
  const project = {
    id: params.id,
    name: "EcoTech Solutions",
    tagline: "L'avenir du commerce durable",
    description:
      "Plateforme de commerce électronique pour produits écologiques avec système de traçabilité blockchain et marketplace B2B intégrée.",
    category: "E-commerce",
    stage: "mvp",
    location: "Paris, France",
    website: "https://ecotech-solutions.com",
    fundingGoal: 500000,
    currentFunding: 125000,
    completionPercentage: 75,
    createdAt: "2024-01-15",
    lastUpdated: "2024-01-20",
    status: "active",

    // Problem & Solution
    problemStatement:
      "Le marché des produits écologiques manque de transparence et de traçabilité, rendant difficile pour les consommateurs de faire des choix éclairés.",
    solutionDescription:
      "Notre plateforme utilise la blockchain pour garantir la traçabilité des produits écologiques et connecte directement producteurs et consommateurs.",
    uniqueValueProposition:
      "Seule plateforme combinant e-commerce, traçabilité blockchain et marketplace B2B pour l'écosystème durable.",
    targetMarket:
      "Consommateurs soucieux de l'environnement, entreprises cherchant des fournisseurs durables, producteurs écologiques.",
    marketSize: "Marché européen des produits bio estimé à 45 milliards d'euros avec une croissance de 8% par an.",

    // Business Model
    businessModel:
      "Commission sur les ventes (5-8%), abonnements premium pour les vendeurs, services de certification et audit.",
    revenueStreams: "Commissions marketplace, abonnements SaaS, services de conseil, certifications blockchain.",
    pricingStrategy:
      "Freemium pour les petits producteurs, tarification progressive selon le volume pour les entreprises.",
    competitiveAdvantage:
      "Technologie blockchain propriétaire, réseau de partenaires certifiés, expertise en développement durable.",

    // Team
    team: [
      {
        name: "Marie Dubois",
        role: "CEO & Co-fondatrice",
        email: "marie@ecotech-solutions.com",
        linkedin: "https://linkedin.com/in/marie-dubois",
        avatar: "/placeholder.svg",
        bio: "15 ans d'expérience dans le e-commerce et le développement durable. Ex-directrice chez Vente-Privée.",
      },
      {
        name: "Jean Martin",
        role: "CTO & Co-fondateur",
        email: "jean@ecotech-solutions.com",
        linkedin: "https://linkedin.com/in/jean-martin",
        bio: "Expert blockchain et développement web. Ex-lead developer chez Ledger.",
      },
      {
        name: "Sophie Laurent",
        role: "CMO",
        email: "sophie@ecotech-solutions.com",
        linkedin: "https://linkedin.com/in/sophie-laurent",
        bio: "Spécialiste marketing digital et communication RSE. Ex-responsable marketing chez Biocoop.",
      },
    ],

    // Milestones
    milestones: [
      {
        title: "Étude de marché et validation concept",
        description: "Analyse approfondie du marché et validation du concept auprès de 100 utilisateurs potentiels",
        dueDate: "2024-01-10",
        completed: true,
        completedDate: "2024-01-08",
      },
      {
        title: "Développement MVP",
        description: "Développement de la version minimale viable avec fonctionnalités core",
        dueDate: "2024-02-15",
        completed: true,
        completedDate: "2024-02-12",
      },
      {
        title: "Tests utilisateurs et itérations",
        description: "Phase de tests avec 50 utilisateurs beta et amélioration du produit",
        dueDate: "2024-03-01",
        completed: false,
        progress: 60,
      },
      {
        title: "Lancement version beta",
        description: "Lancement public de la version beta avec 10 premiers vendeurs",
        dueDate: "2024-03-15",
        completed: false,
        progress: 0,
      },
      {
        title: "Levée de fonds Série A",
        description: "Finalisation de la levée de fonds pour accélérer la croissance",
        dueDate: "2024-04-30",
        completed: false,
        progress: 25,
      },
    ],

    // Investors
    investors: [
      {
        name: "TechVenture Capital",
        amount: 100000,
        status: "committed",
        contact: "partner@techventure.com",
        notes: "Intéressé par l'aspect blockchain et la scalabilité internationale",
      },
      {
        name: "Green Invest",
        amount: 25000,
        status: "invested",
        contact: "invest@greeninvest.fr",
        notes: "Premier investisseur, très engagé sur les questions environnementales",
      },
      {
        name: "Innovation Fund",
        amount: 75000,
        status: "interested",
        contact: "deals@innovationfund.eu",
        notes: "En phase de due diligence, demande des métriques détaillées",
      },
    ],

    // Financials
    financialProjections: [
      { year: 2024, revenue: 50000, expenses: 180000, users: 500 },
      { year: 2025, revenue: 300000, expenses: 450000, users: 2500 },
      { year: 2026, revenue: 800000, expenses: 600000, users: 8000 },
      { year: 2027, revenue: 1500000, expenses: 900000, users: 15000 },
    ],
  }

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

  const getInvestorStatusColor = (status: string) => {
    const colors = {
      interested: "bg-yellow-100 text-yellow-800",
      committed: "bg-blue-100 text-blue-800",
      invested: "bg-green-100 text-green-800",
    }
    return colors[status as keyof typeof colors] || colors.interested
  }

  return (
    <div className="min-h-screen bg-gray-50">
      <Header />

      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div className="mb-6">
          <Link
            href="/dashboard/seller/projects"
            className="inline-flex items-center text-blue-600 hover:text-blue-700"
          >
            <ArrowLeft className="h-4 w-4 mr-2" />
            Retour aux projets
          </Link>
        </div>

        {/* Header */}
        <div className="bg-white rounded-lg shadow-sm border p-6 mb-8">
          <div className="flex justify-between items-start">
            <div className="flex-1">
              <div className="flex items-center space-x-3 mb-2">
                <h1 className="text-3xl font-bold text-gray-900">{project.name}</h1>
                <Badge className={getStageColor(project.stage)}>{project.stage.toUpperCase()}</Badge>
                <Badge className={getStatusColor(project.status)}>{project.status}</Badge>
              </div>
              <p className="text-lg text-gray-600 mb-4">{project.tagline}</p>
              <p className="text-gray-700">{project.description}</p>
            </div>
            <div className="flex space-x-3">
              <Link href={`/dashboard/seller/projects/${project.id}/edit`}>
                <Button variant="outline">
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
                <Share2 className="h-4 w-4 mr-2" />
                Partager
              </Button>
              <Button variant="outline">
                <Download className="h-4 w-4 mr-2" />
                Exporter
              </Button>
            </div>
          </div>

          {/* Key Metrics */}
          <div className="grid grid-cols-1 md:grid-cols-4 gap-6 mt-6">
            <div className="text-center">
              <div className="text-2xl font-bold text-blue-600">
                {((project.currentFunding / project.fundingGoal) * 100).toFixed(0)}%
              </div>
              <div className="text-sm text-gray-600">Financement atteint</div>
              <div className="text-xs text-gray-500">
                {(project.currentFunding / 1000).toFixed(0)}K€ / {(project.fundingGoal / 1000).toFixed(0)}K€
              </div>
            </div>
            <div className="text-center">
              <div className="text-2xl font-bold text-green-600">{project.completionPercentage}%</div>
              <div className="text-sm text-gray-600">Progression</div>
              <div className="text-xs text-gray-500">Développement</div>
            </div>
            <div className="text-center">
              <div className="text-2xl font-bold text-purple-600">{project.team.length}</div>
              <div className="text-sm text-gray-600">Membres équipe</div>
              <div className="text-xs text-gray-500">Co-fondateurs & employés</div>
            </div>
            <div className="text-center">
              <div className="text-2xl font-bold text-orange-600">{project.investors.length}</div>
              <div className="text-sm text-gray-600">Investisseurs</div>
              <div className="text-xs text-gray-500">Intéressés & engagés</div>
            </div>
          </div>
        </div>

        <Tabs defaultValue="overview" className="w-full">
          <TabsList className="grid w-full grid-cols-6">
            <TabsTrigger value="overview">Vue d'ensemble</TabsTrigger>
            <TabsTrigger value="business">Business</TabsTrigger>
            <TabsTrigger value="team">Équipe</TabsTrigger>
            <TabsTrigger value="planning">Planning</TabsTrigger>
            <TabsTrigger value="funding">Financement</TabsTrigger>
            <TabsTrigger value="documents">Documents</TabsTrigger>
          </TabsList>

          <TabsContent value="overview" className="space-y-6">
            <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
              {/* Problem & Solution */}
              <Card>
                <CardHeader>
                  <CardTitle>Problème & Solution</CardTitle>
                </CardHeader>
                <CardContent className="space-y-4">
                  <div>
                    <h4 className="font-medium text-red-700 mb-2">Problème identifié</h4>
                    <p className="text-sm text-gray-700">{project.problemStatement}</p>
                  </div>
                  <div>
                    <h4 className="font-medium text-green-700 mb-2">Solution proposée</h4>
                    <p className="text-sm text-gray-700">{project.solutionDescription}</p>
                  </div>
                  <div>
                    <h4 className="font-medium text-blue-700 mb-2">Proposition de valeur unique</h4>
                    <p className="text-sm text-gray-700">{project.uniqueValueProposition}</p>
                  </div>
                </CardContent>
              </Card>

              {/* Market */}
              <Card>
                <CardHeader>
                  <CardTitle>Marché & Opportunité</CardTitle>
                </CardHeader>
                <CardContent className="space-y-4">
                  <div>
                    <h4 className="font-medium mb-2">Marché cible</h4>
                    <p className="text-sm text-gray-700">{project.targetMarket}</p>
                  </div>
                  <div>
                    <h4 className="font-medium mb-2">Taille du marché</h4>
                    <p className="text-sm text-gray-700">{project.marketSize}</p>
                  </div>
                  <div>
                    <h4 className="font-medium mb-2">Avantage concurrentiel</h4>
                    <p className="text-sm text-gray-700">{project.competitiveAdvantage}</p>
                  </div>
                </CardContent>
              </Card>
            </div>

            {/* Progress Overview */}
            <Card>
              <CardHeader>
                <CardTitle>Progression du projet</CardTitle>
                <CardDescription>Suivi des jalons et objectifs</CardDescription>
              </CardHeader>
              <CardContent>
                <div className="space-y-4">
                  {project.milestones.map((milestone, index) => (
                    <div key={index} className="flex items-center space-x-4">
                      <div className="flex-shrink-0">
                        {milestone.completed ? (
                          <CheckCircle className="h-6 w-6 text-green-600" />
                        ) : milestone.progress > 0 ? (
                          <Clock className="h-6 w-6 text-yellow-600" />
                        ) : (
                          <AlertCircle className="h-6 w-6 text-gray-400" />
                        )}
                      </div>
                      <div className="flex-1">
                        <div className="flex justify-between items-center">
                          <h4 className="font-medium">{milestone.title}</h4>
                          <span className="text-sm text-gray-500">{milestone.dueDate}</span>
                        </div>
                        <p className="text-sm text-gray-600">{milestone.description}</p>
                        {!milestone.completed && milestone.progress > 0 && (
                          <Progress value={milestone.progress} className="mt-2 h-2" />
                        )}
                      </div>
                    </div>
                  ))}
                </div>
              </CardContent>
            </Card>
          </TabsContent>

          <TabsContent value="business" className="space-y-6">
            <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
              {/* Business Model */}
              <Card>
                <CardHeader>
                  <CardTitle>Modèle économique</CardTitle>
                </CardHeader>
                <CardContent className="space-y-4">
                  <div>
                    <h4 className="font-medium mb-2">Modèle de revenus</h4>
                    <p className="text-sm text-gray-700">{project.businessModel}</p>
                  </div>
                  <div>
                    <h4 className="font-medium mb-2">Sources de revenus</h4>
                    <p className="text-sm text-gray-700">{project.revenueStreams}</p>
                  </div>
                  <div>
                    <h4 className="font-medium mb-2">Stratégie de prix</h4>
                    <p className="text-sm text-gray-700">{project.pricingStrategy}</p>
                  </div>
                </CardContent>
              </Card>

              {/* Financial Projections */}
              <Card>
                <CardHeader>
                  <CardTitle>Projections financières</CardTitle>
                </CardHeader>
                <CardContent>
                  <div className="space-y-4">
                    {project.financialProjections.map((projection, index) => (
                      <div key={index} className="border rounded-lg p-4">
                        <div className="flex justify-between items-center mb-2">
                          <h4 className="font-medium">{projection.year}</h4>
                          <Badge variant="outline">{projection.users.toLocaleString()} utilisateurs</Badge>
                        </div>
                        <div className="grid grid-cols-3 gap-4 text-sm">
                          <div>
                            <span className="text-gray-600">Revenus</span>
                            <div className="font-medium text-green-600">{(projection.revenue / 1000).toFixed(0)}K€</div>
                          </div>
                          <div>
                            <span className="text-gray-600">Dépenses</span>
                            <div className="font-medium text-red-600">{(projection.expenses / 1000).toFixed(0)}K€</div>
                          </div>
                          <div>
                            <span className="text-gray-600">Résultat</span>
                            <div
                              className={`font-medium ${projection.revenue - projection.expenses >= 0 ? "text-green-600" : "text-red-600"}`}
                            >
                              {((projection.revenue - projection.expenses) / 1000).toFixed(0)}K€
                            </div>
                          </div>
                        </div>
                      </div>
                    ))}
                  </div>
                </CardContent>
              </Card>
            </div>
          </TabsContent>

          <TabsContent value="team" className="space-y-6">
            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
              {project.team.map((member, index) => (
                <Card key={index}>
                  <CardContent className="p-6">
                    <div className="text-center">
                      <Avatar className="h-20 w-20 mx-auto mb-4">
                        <AvatarImage src={member.avatar || "/placeholder.svg"} />
                        <AvatarFallback className="text-lg">
                          {member.name
                            .split(" ")
                            .map((n) => n[0])
                            .join("")}
                        </AvatarFallback>
                      </Avatar>
                      <h3 className="font-semibold text-lg">{member.name}</h3>
                      <p className="text-blue-600 font-medium">{member.role}</p>
                      <p className="text-sm text-gray-600 mt-2">{member.bio}</p>
                    </div>
                    <div className="flex justify-center space-x-3 mt-4">
                      <Button variant="outline" size="sm">
                        <Mail className="h-4 w-4" />
                      </Button>
                      <Button variant="outline" size="sm">
                        <Linkedin className="h-4 w-4" />
                      </Button>
                    </div>
                  </CardContent>
                </Card>
              ))}
            </div>
          </TabsContent>

          <TabsContent value="planning" className="space-y-6">
            <Card>
              <CardHeader>
                <CardTitle>Roadmap du projet</CardTitle>
                <CardDescription>Jalons et échéances détaillés</CardDescription>
              </CardHeader>
              <CardContent>
                <div className="space-y-6">
                  {project.milestones.map((milestone, index) => (
                    <div key={index} className="relative">
                      {index < project.milestones.length - 1 && (
                        <div className="absolute left-3 top-8 w-0.5 h-16 bg-gray-200"></div>
                      )}
                      <div className="flex items-start space-x-4">
                        <div className="flex-shrink-0">
                          {milestone.completed ? (
                            <div className="w-6 h-6 bg-green-600 rounded-full flex items-center justify-center">
                              <CheckCircle className="h-4 w-4 text-white" />
                            </div>
                          ) : milestone.progress > 0 ? (
                            <div className="w-6 h-6 bg-yellow-600 rounded-full flex items-center justify-center">
                              <Clock className="h-4 w-4 text-white" />
                            </div>
                          ) : (
                            <div className="w-6 h-6 bg-gray-300 rounded-full"></div>
                          )}
                        </div>
                        <div className="flex-1">
                          <div className="flex justify-between items-start">
                            <div>
                              <h4 className="font-medium">{milestone.title}</h4>
                              <p className="text-sm text-gray-600 mt-1">{milestone.description}</p>
                              {!milestone.completed && milestone.progress > 0 && (
                                <div className="mt-2">
                                  <div className="flex justify-between text-sm mb-1">
                                    <span>Progression</span>
                                    <span>{milestone.progress}%</span>
                                  </div>
                                  <Progress value={milestone.progress} className="h-2" />
                                </div>
                              )}
                            </div>
                            <div className="text-right">
                              <Badge variant={milestone.completed ? "default" : "outline"}>{milestone.dueDate}</Badge>
                              {milestone.completed && milestone.completedDate && (
                                <p className="text-xs text-green-600 mt-1">Complété le {milestone.completedDate}</p>
                              )}
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                  ))}
                </div>
              </CardContent>
            </Card>
          </TabsContent>

          <TabsContent value="funding" className="space-y-6">
            <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
              {/* Funding Overview */}
              <Card>
                <CardHeader>
                  <CardTitle>Aperçu du financement</CardTitle>
                </CardHeader>
                <CardContent className="space-y-4">
                  <div className="text-center p-6 bg-blue-50 rounded-lg">
                    <div className="text-3xl font-bold text-blue-600 mb-2">
                      {(project.currentFunding / 1000).toFixed(0)}K€
                    </div>
                    <div className="text-sm text-gray-600">Fonds levés</div>
                    <Progress value={(project.currentFunding / project.fundingGoal) * 100} className="mt-4" />
                    <div className="flex justify-between text-xs text-gray-500 mt-2">
                      <span>0€</span>
                      <span>Objectif: {(project.fundingGoal / 1000).toFixed(0)}K€</span>
                    </div>
                  </div>

                  <div className="space-y-3">
                    <div className="flex justify-between">
                      <span className="text-sm text-gray-600">Pourcentage atteint</span>
                      <span className="font-medium">
                        {((project.currentFunding / project.fundingGoal) * 100).toFixed(1)}%
                      </span>
                    </div>
                    <div className="flex justify-between">
                      <span className="text-sm text-gray-600">Montant restant</span>
                      <span className="font-medium">
                        {((project.fundingGoal - project.currentFunding) / 1000).toFixed(0)}K€
                      </span>
                    </div>
                    <div className="flex justify-between">
                      <span className="text-sm text-gray-600">Nombre d'investisseurs</span>
                      <span className="font-medium">{project.investors.length}</span>
                    </div>
                  </div>
                </CardContent>
              </Card>

              {/* Investors */}
              <Card>
                <CardHeader>
                  <CardTitle>Investisseurs</CardTitle>
                </CardHeader>
                <CardContent>
                  <div className="space-y-4">
                    {project.investors.map((investor, index) => (
                      <div key={index} className="border rounded-lg p-4">
                        <div className="flex justify-between items-start mb-2">
                          <div>
                            <h4 className="font-medium">{investor.name}</h4>
                            <p className="text-sm text-gray-600">{investor.contact}</p>
                          </div>
                          <div className="text-right">
                            <div className="font-medium">{(investor.amount / 1000).toFixed(0)}K€</div>
                            <Badge className={getInvestorStatusColor(investor.status)}>{investor.status}</Badge>
                          </div>
                        </div>
                        <p className="text-sm text-gray-700">{investor.notes}</p>
                      </div>
                    ))}
                  </div>
                </CardContent>
              </Card>
            </div>
          </TabsContent>

          <TabsContent value="documents" className="space-y-6">
            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
              {[
                {
                  title: "Business Plan",
                  description: "Plan d'affaires complet avec projections financières",
                  type: "PDF",
                  size: "2.4 MB",
                  lastModified: "Il y a 2 jours",
                  icon: FileText,
                },
                {
                  title: "Pitch Deck",
                  description: "Présentation pour investisseurs (15 slides)",
                  type: "PPTX",
                  size: "8.1 MB",
                  lastModified: "Il y a 1 semaine",
                  icon: FileText,
                },
                {
                  title: "Étude de marché",
                  description: "Analyse détaillée du marché et de la concurrence",
                  type: "PDF",
                  size: "1.8 MB",
                  lastModified: "Il y a 3 semaines",
                  icon: FileText,
                },
                {
                  title: "Projections financières",
                  description: "Modèle financier sur 5 ans",
                  type: "XLSX",
                  size: "456 KB",
                  lastModified: "Il y a 1 jour",
                  icon: FileText,
                },
                {
                  title: "Due Diligence Pack",
                  description: "Documents légaux et financiers",
                  type: "ZIP",
                  size: "12.3 MB",
                  lastModified: "Il y a 1 semaine",
                  icon: FileText,
                },
                {
                  title: "Démo Produit",
                  description: "Vidéo de démonstration du MVP",
                  type: "MP4",
                  size: "45.2 MB",
                  lastModified: "Il y a 2 semaines",
                  icon: FileText,
                },
              ].map((document, index) => (
                <Card key={index} className="hover:shadow-lg transition-shadow cursor-pointer">
                  <CardContent className="p-6">
                    <div className="flex items-start justify-between mb-4">
                      <document.icon className="h-8 w-8 text-blue-600" />
                      <Badge variant="outline">{document.type}</Badge>
                    </div>
                    <h3 className="font-semibold mb-2">{document.title}</h3>
                    <p className="text-sm text-gray-600 mb-4">{document.description}</p>
                    <div className="flex justify-between text-xs text-gray-500">
                      <span>{document.size}</span>
                      <span>{document.lastModified}</span>
                    </div>
                    <Button
                      variant="outline"
                      className="w-full mt-4"
                      onClick={() =>
                        addNotification({
                          type: "info",
                          title: "Document téléchargé",
                          message: `${document.title} a été téléchargé`,
                        })
                      }
                    >
                      <Download className="h-4 w-4 mr-2" />
                      Télécharger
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
