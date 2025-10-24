"use client"

import { useState } from "react"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { Button } from "@/components/ui/button"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { Textarea } from "@/components/ui/textarea"
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select"
import { Progress } from "@/components/ui/progress"
import {
  ArrowLeft,
  Save,
  Eye,
  Plus,
  X,
  Upload,
  Users,
  Target,
  DollarSign,
  Calendar,
  FileText,
  Lightbulb,
  TrendingUp,
} from "lucide-react"
import Link from "next/link"
import { Header } from "@/components/header"
import { useStore } from "@/lib/store"
import { useRouter } from "next/navigation"

interface TeamMember {
  name: string
  role: string
  email: string
  linkedin?: string
}

interface Milestone {
  title: string
  description: string
  dueDate: string
  completed: boolean
}

interface FinancialProjection {
  year: number
  revenue: number
  expenses: number
  profit: number
}

export default function CreateProjectPage() {
  const { addNotification } = useStore()
  const router = useRouter()
  const [currentStep, setCurrentStep] = useState(0)
  const [formData, setFormData] = useState({
    // Basic Info
    name: "",
    tagline: "",
    description: "",
    category: "",
    stage: "",
    location: "",
    website: "",

    // Problem & Solution
    problemStatement: "",
    solutionDescription: "",
    uniqueValueProposition: "",
    targetMarket: "",
    marketSize: "",

    // Business Model
    businessModel: "",
    revenueStreams: "",
    pricingStrategy: "",
    competitiveAdvantage: "",

    // Funding
    fundingGoal: "",
    fundingPurpose: "",
    previousFunding: "",
    currentRunway: "",

    // Team
    team: [] as TeamMember[],

    // Milestones
    milestones: [] as Milestone[],

    // Financials
    financialProjections: [] as FinancialProjection[],
  })

  const steps = [
    { id: "basic", title: "Informations de base", icon: FileText },
    { id: "problem", title: "Problème & Solution", icon: Lightbulb },
    { id: "business", title: "Modèle économique", icon: TrendingUp },
    { id: "funding", title: "Financement", icon: DollarSign },
    { id: "team", title: "Équipe", icon: Users },
    { id: "planning", title: "Planification", icon: Calendar },
    { id: "review", title: "Révision", icon: Eye },
  ]

  const addTeamMember = () => {
    setFormData({
      ...formData,
      team: [...formData.team, { name: "", role: "", email: "", linkedin: "" }],
    })
  }

  const removeTeamMember = (index: number) => {
    setFormData({
      ...formData,
      team: formData.team.filter((_, i) => i !== index),
    })
  }

  const addMilestone = () => {
    setFormData({
      ...formData,
      milestones: [...formData.milestones, { title: "", description: "", dueDate: "", completed: false }],
    })
  }

  const removeMilestone = (index: number) => {
    setFormData({
      ...formData,
      milestones: formData.milestones.filter((_, i) => i !== index),
    })
  }

  const handleSave = () => {
    addNotification({
      type: "success",
      title: "Projet sauvegardé",
      message: "Votre projet a été sauvegardé avec succès",
    })
  }

  const handleSubmit = () => {
    addNotification({
      type: "success",
      title: "Projet créé",
      message: "Votre projet a été créé et est maintenant visible par les investisseurs",
    })
    router.push("/dashboard/seller/projects")
  }

  const completionPercentage = () => {
    const requiredFields = [
      formData.name,
      formData.description,
      formData.category,
      formData.stage,
      formData.problemStatement,
      formData.solutionDescription,
      formData.fundingGoal,
    ]
    const completedFields = requiredFields.filter((field) => field.trim() !== "").length
    return Math.round((completedFields / requiredFields.length) * 100)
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

        <div className="grid grid-cols-1 lg:grid-cols-4 gap-8">
          {/* Sidebar Navigation */}
          <div className="lg:col-span-1">
            <Card>
              <CardHeader>
                <CardTitle className="text-lg">Création de Projet</CardTitle>
                <CardDescription>Progression: {completionPercentage()}%</CardDescription>
                <Progress value={completionPercentage()} className="mt-2" />
              </CardHeader>
              <CardContent className="p-0">
                <nav className="space-y-1">
                  {steps.map((step, index) => (
                    <button
                      key={step.id}
                      onClick={() => setCurrentStep(index)}
                      className={`w-full flex items-center px-4 py-3 text-left text-sm font-medium rounded-none border-l-4 transition-colors ${
                        currentStep === index
                          ? "border-blue-500 bg-blue-50 text-blue-700"
                          : "border-transparent text-gray-600 hover:bg-gray-50"
                      }`}
                    >
                      <step.icon className="h-4 w-4 mr-3" />
                      {step.title}
                    </button>
                  ))}
                </nav>
              </CardContent>
            </Card>

            <Card className="mt-6">
              <CardContent className="p-4">
                <div className="flex space-x-2">
                  <Button variant="outline" onClick={handleSave} className="flex-1">
                    <Save className="h-4 w-4 mr-2" />
                    Sauvegarder
                  </Button>
                  <Button variant="outline">
                    <Eye className="h-4 w-4 mr-2" />
                    Aperçu
                  </Button>
                </div>
              </CardContent>
            </Card>
          </div>

          {/* Main Content */}
          <div className="lg:col-span-3">
            <Card>
              <CardHeader>
                <CardTitle>{steps[currentStep].title}</CardTitle>
                <CardDescription>
                  Étape {currentStep + 1} sur {steps.length}
                </CardDescription>
              </CardHeader>
              <CardContent className="space-y-6">
                {/* Step 0: Basic Info */}
                {currentStep === 0 && (
                  <div className="space-y-6">
                    <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                      <div>
                        <Label htmlFor="name">Nom du projet *</Label>
                        <Input
                          id="name"
                          value={formData.name}
                          onChange={(e) => setFormData({ ...formData, name: e.target.value })}
                          placeholder="Ex: EcoTech Solutions"
                        />
                      </div>
                      <div>
                        <Label htmlFor="tagline">Slogan</Label>
                        <Input
                          id="tagline"
                          value={formData.tagline}
                          onChange={(e) => setFormData({ ...formData, tagline: e.target.value })}
                          placeholder="Ex: L'avenir du commerce durable"
                        />
                      </div>
                    </div>

                    <div>
                      <Label htmlFor="description">Description du projet *</Label>
                      <Textarea
                        id="description"
                        value={formData.description}
                        onChange={(e) => setFormData({ ...formData, description: e.target.value })}
                        placeholder="Décrivez votre projet en quelques phrases..."
                        rows={4}
                      />
                    </div>

                    <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
                      <div>
                        <Label htmlFor="category">Secteur *</Label>
                        <Select
                          value={formData.category}
                          onValueChange={(value) => setFormData({ ...formData, category: value })}
                        >
                          <SelectTrigger>
                            <SelectValue placeholder="Choisir un secteur" />
                          </SelectTrigger>
                          <SelectContent>
                            <SelectItem value="ecommerce">E-commerce</SelectItem>
                            <SelectItem value="fintech">FinTech</SelectItem>
                            <SelectItem value="healthtech">HealthTech</SelectItem>
                            <SelectItem value="edtech">EdTech</SelectItem>
                            <SelectItem value="saas">SaaS</SelectItem>
                            <SelectItem value="marketplace">Marketplace</SelectItem>
                            <SelectItem value="other">Autre</SelectItem>
                          </SelectContent>
                        </Select>
                      </div>
                      <div>
                        <Label htmlFor="stage">Stade de développement *</Label>
                        <Select
                          value={formData.stage}
                          onValueChange={(value) => setFormData({ ...formData, stage: value })}
                        >
                          <SelectTrigger>
                            <SelectValue placeholder="Stade actuel" />
                          </SelectTrigger>
                          <SelectContent>
                            <SelectItem value="idea">Idée</SelectItem>
                            <SelectItem value="prototype">Prototype</SelectItem>
                            <SelectItem value="mvp">MVP</SelectItem>
                            <SelectItem value="growth">Croissance</SelectItem>
                            <SelectItem value="scale">Scale-up</SelectItem>
                          </SelectContent>
                        </Select>
                      </div>
                      <div>
                        <Label htmlFor="location">Localisation</Label>
                        <Input
                          id="location"
                          value={formData.location}
                          onChange={(e) => setFormData({ ...formData, location: e.target.value })}
                          placeholder="Ex: Paris, France"
                        />
                      </div>
                    </div>

                    <div>
                      <Label htmlFor="website">Site web</Label>
                      <Input
                        id="website"
                        value={formData.website}
                        onChange={(e) => setFormData({ ...formData, website: e.target.value })}
                        placeholder="https://www.example.com"
                      />
                    </div>
                  </div>
                )}

                {/* Step 1: Problem & Solution */}
                {currentStep === 1 && (
                  <div className="space-y-6">
                    <div>
                      <Label htmlFor="problemStatement">Problème identifié *</Label>
                      <Textarea
                        id="problemStatement"
                        value={formData.problemStatement}
                        onChange={(e) => setFormData({ ...formData, problemStatement: e.target.value })}
                        placeholder="Quel problème votre projet résout-il ?"
                        rows={4}
                      />
                    </div>

                    <div>
                      <Label htmlFor="solutionDescription">Solution proposée *</Label>
                      <Textarea
                        id="solutionDescription"
                        value={formData.solutionDescription}
                        onChange={(e) => setFormData({ ...formData, solutionDescription: e.target.value })}
                        placeholder="Comment votre solution résout-elle ce problème ?"
                        rows={4}
                      />
                    </div>

                    <div>
                      <Label htmlFor="uniqueValueProposition">Proposition de valeur unique</Label>
                      <Textarea
                        id="uniqueValueProposition"
                        value={formData.uniqueValueProposition}
                        onChange={(e) => setFormData({ ...formData, uniqueValueProposition: e.target.value })}
                        placeholder="Qu'est-ce qui vous différencie de la concurrence ?"
                        rows={3}
                      />
                    </div>

                    <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                      <div>
                        <Label htmlFor="targetMarket">Marché cible</Label>
                        <Textarea
                          id="targetMarket"
                          value={formData.targetMarket}
                          onChange={(e) => setFormData({ ...formData, targetMarket: e.target.value })}
                          placeholder="Qui sont vos clients cibles ?"
                          rows={3}
                        />
                      </div>
                      <div>
                        <Label htmlFor="marketSize">Taille du marché</Label>
                        <Textarea
                          id="marketSize"
                          value={formData.marketSize}
                          onChange={(e) => setFormData({ ...formData, marketSize: e.target.value })}
                          placeholder="Quelle est la taille de votre marché ?"
                          rows={3}
                        />
                      </div>
                    </div>
                  </div>
                )}

                {/* Step 2: Business Model */}
                {currentStep === 2 && (
                  <div className="space-y-6">
                    <div>
                      <Label htmlFor="businessModel">Modèle économique</Label>
                      <Textarea
                        id="businessModel"
                        value={formData.businessModel}
                        onChange={(e) => setFormData({ ...formData, businessModel: e.target.value })}
                        placeholder="Comment votre entreprise génère-t-elle des revenus ?"
                        rows={4}
                      />
                    </div>

                    <div>
                      <Label htmlFor="revenueStreams">Sources de revenus</Label>
                      <Textarea
                        id="revenueStreams"
                        value={formData.revenueStreams}
                        onChange={(e) => setFormData({ ...formData, revenueStreams: e.target.value })}
                        placeholder="Quelles sont vos différentes sources de revenus ?"
                        rows={3}
                      />
                    </div>

                    <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                      <div>
                        <Label htmlFor="pricingStrategy">Stratégie de prix</Label>
                        <Textarea
                          id="pricingStrategy"
                          value={formData.pricingStrategy}
                          onChange={(e) => setFormData({ ...formData, pricingStrategy: e.target.value })}
                          placeholder="Comment fixez-vous vos prix ?"
                          rows={3}
                        />
                      </div>
                      <div>
                        <Label htmlFor="competitiveAdvantage">Avantage concurrentiel</Label>
                        <Textarea
                          id="competitiveAdvantage"
                          value={formData.competitiveAdvantage}
                          onChange={(e) => setFormData({ ...formData, competitiveAdvantage: e.target.value })}
                          placeholder="Qu'est-ce qui vous donne un avantage ?"
                          rows={3}
                        />
                      </div>
                    </div>
                  </div>
                )}

                {/* Step 3: Funding */}
                {currentStep === 3 && (
                  <div className="space-y-6">
                    <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                      <div>
                        <Label htmlFor="fundingGoal">Objectif de financement *</Label>
                        <Input
                          id="fundingGoal"
                          type="number"
                          value={formData.fundingGoal}
                          onChange={(e) => setFormData({ ...formData, fundingGoal: e.target.value })}
                          placeholder="500000"
                        />
                        <p className="text-sm text-gray-600 mt-1">Montant en euros</p>
                      </div>
                      <div>
                        <Label htmlFor="currentRunway">Runway actuel</Label>
                        <Input
                          id="currentRunway"
                          value={formData.currentRunway}
                          onChange={(e) => setFormData({ ...formData, currentRunway: e.target.value })}
                          placeholder="12 mois"
                        />
                      </div>
                    </div>

                    <div>
                      <Label htmlFor="fundingPurpose">Utilisation des fonds</Label>
                      <Textarea
                        id="fundingPurpose"
                        value={formData.fundingPurpose}
                        onChange={(e) => setFormData({ ...formData, fundingPurpose: e.target.value })}
                        placeholder="Comment utiliserez-vous les fonds levés ?"
                        rows={4}
                      />
                    </div>

                    <div>
                      <Label htmlFor="previousFunding">Financement précédent</Label>
                      <Textarea
                        id="previousFunding"
                        value={formData.previousFunding}
                        onChange={(e) => setFormData({ ...formData, previousFunding: e.target.value })}
                        placeholder="Avez-vous déjà levé des fonds ? Combien et auprès de qui ?"
                        rows={3}
                      />
                    </div>
                  </div>
                )}

                {/* Step 4: Team */}
                {currentStep === 4 && (
                  <div className="space-y-6">
                    <div className="flex justify-between items-center">
                      <h3 className="text-lg font-medium">Membres de l'équipe</h3>
                      <Button onClick={addTeamMember} variant="outline">
                        <Plus className="h-4 w-4 mr-2" />
                        Ajouter un membre
                      </Button>
                    </div>

                    {formData.team.map((member, index) => (
                      <Card key={index}>
                        <CardContent className="p-4">
                          <div className="flex justify-between items-start mb-4">
                            <h4 className="font-medium">Membre {index + 1}</h4>
                            <Button variant="ghost" size="sm" onClick={() => removeTeamMember(index)}>
                              <X className="h-4 w-4" />
                            </Button>
                          </div>
                          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                              <Label>Nom complet</Label>
                              <Input
                                value={member.name}
                                onChange={(e) => {
                                  const newTeam = [...formData.team]
                                  newTeam[index].name = e.target.value
                                  setFormData({ ...formData, team: newTeam })
                                }}
                                placeholder="Jean Dupont"
                              />
                            </div>
                            <div>
                              <Label>Rôle</Label>
                              <Input
                                value={member.role}
                                onChange={(e) => {
                                  const newTeam = [...formData.team]
                                  newTeam[index].role = e.target.value
                                  setFormData({ ...formData, team: newTeam })
                                }}
                                placeholder="CEO, CTO, CMO..."
                              />
                            </div>
                            <div>
                              <Label>Email</Label>
                              <Input
                                type="email"
                                value={member.email}
                                onChange={(e) => {
                                  const newTeam = [...formData.team]
                                  newTeam[index].email = e.target.value
                                  setFormData({ ...formData, team: newTeam })
                                }}
                                placeholder="jean@example.com"
                              />
                            </div>
                            <div>
                              <Label>LinkedIn (optionnel)</Label>
                              <Input
                                value={member.linkedin || ""}
                                onChange={(e) => {
                                  const newTeam = [...formData.team]
                                  newTeam[index].linkedin = e.target.value
                                  setFormData({ ...formData, team: newTeam })
                                }}
                                placeholder="https://linkedin.com/in/..."
                              />
                            </div>
                          </div>
                        </CardContent>
                      </Card>
                    ))}

                    {formData.team.length === 0 && (
                      <div className="text-center py-8 text-gray-500">
                        <Users className="h-12 w-12 mx-auto mb-4 opacity-50" />
                        <p>Aucun membre d'équipe ajouté</p>
                        <p className="text-sm">Cliquez sur "Ajouter un membre" pour commencer</p>
                      </div>
                    )}
                  </div>
                )}

                {/* Step 5: Planning */}
                {currentStep === 5 && (
                  <div className="space-y-6">
                    <div className="flex justify-between items-center">
                      <h3 className="text-lg font-medium">Jalons du projet</h3>
                      <Button onClick={addMilestone} variant="outline">
                        <Plus className="h-4 w-4 mr-2" />
                        Ajouter un jalon
                      </Button>
                    </div>

                    {formData.milestones.map((milestone, index) => (
                      <Card key={index}>
                        <CardContent className="p-4">
                          <div className="flex justify-between items-start mb-4">
                            <h4 className="font-medium">Jalon {index + 1}</h4>
                            <Button variant="ghost" size="sm" onClick={() => removeMilestone(index)}>
                              <X className="h-4 w-4" />
                            </Button>
                          </div>
                          <div className="space-y-4">
                            <div>
                              <Label>Titre du jalon</Label>
                              <Input
                                value={milestone.title}
                                onChange={(e) => {
                                  const newMilestones = [...formData.milestones]
                                  newMilestones[index].title = e.target.value
                                  setFormData({ ...formData, milestones: newMilestones })
                                }}
                                placeholder="Ex: Lancement de la version beta"
                              />
                            </div>
                            <div>
                              <Label>Description</Label>
                              <Textarea
                                value={milestone.description}
                                onChange={(e) => {
                                  const newMilestones = [...formData.milestones]
                                  newMilestones[index].description = e.target.value
                                  setFormData({ ...formData, milestones: newMilestones })
                                }}
                                placeholder="Décrivez ce jalon..."
                                rows={2}
                              />
                            </div>
                            <div>
                              <Label>Date d'échéance</Label>
                              <Input
                                type="date"
                                value={milestone.dueDate}
                                onChange={(e) => {
                                  const newMilestones = [...formData.milestones]
                                  newMilestones[index].dueDate = e.target.value
                                  setFormData({ ...formData, milestones: newMilestones })
                                }}
                              />
                            </div>
                          </div>
                        </CardContent>
                      </Card>
                    ))}

                    {formData.milestones.length === 0 && (
                      <div className="text-center py-8 text-gray-500">
                        <Target className="h-12 w-12 mx-auto mb-4 opacity-50" />
                        <p>Aucun jalon défini</p>
                        <p className="text-sm">Ajoutez des jalons pour structurer votre projet</p>
                      </div>
                    )}
                  </div>
                )}

                {/* Step 6: Review */}
                {currentStep === 6 && (
                  <div className="space-y-6">
                    <div className="bg-blue-50 border border-blue-200 rounded-lg p-4">
                      <h3 className="font-medium text-blue-900 mb-2">Révision finale</h3>
                      <p className="text-blue-700 text-sm">
                        Vérifiez toutes les informations avant de soumettre votre projet. Une fois publié, il sera
                        visible par les investisseurs potentiels.
                      </p>
                    </div>

                    <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                      <Card>
                        <CardHeader>
                          <CardTitle className="text-lg">Informations générales</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2">
                          <div>
                            <span className="font-medium">Nom:</span> {formData.name || "Non renseigné"}
                          </div>
                          <div>
                            <span className="font-medium">Secteur:</span> {formData.category || "Non renseigné"}
                          </div>
                          <div>
                            <span className="font-medium">Stade:</span> {formData.stage || "Non renseigné"}
                          </div>
                          <div>
                            <span className="font-medium">Objectif:</span>{" "}
                            {formData.fundingGoal
                              ? `${Number.parseInt(formData.fundingGoal).toLocaleString()}€`
                              : "Non renseigné"}
                          </div>
                        </CardContent>
                      </Card>

                      <Card>
                        <CardHeader>
                          <CardTitle className="text-lg">Équipe & Planning</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2">
                          <div>
                            <span className="font-medium">Membres d'équipe:</span> {formData.team.length}
                          </div>
                          <div>
                            <span className="font-medium">Jalons définis:</span> {formData.milestones.length}
                          </div>
                          <div>
                            <span className="font-medium">Progression:</span> {completionPercentage()}%
                          </div>
                        </CardContent>
                      </Card>
                    </div>

                    <div className="flex justify-center">
                      <Button onClick={handleSubmit} className="bg-green-600 hover:bg-green-700 px-8">
                        <Upload className="h-4 w-4 mr-2" />
                        Publier le projet
                      </Button>
                    </div>
                  </div>
                )}

                {/* Navigation */}
                <div className="flex justify-between pt-6 border-t">
                  <Button
                    variant="outline"
                    onClick={() => setCurrentStep(Math.max(0, currentStep - 1))}
                    disabled={currentStep === 0}
                  >
                    Précédent
                  </Button>
                  <Button
                    onClick={() => setCurrentStep(Math.min(steps.length - 1, currentStep + 1))}
                    disabled={currentStep === steps.length - 1}
                  >
                    Suivant
                  </Button>
                </div>
              </CardContent>
            </Card>
          </div>
        </div>
      </div>
    </div>
  )
}
