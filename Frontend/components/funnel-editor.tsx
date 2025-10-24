"use client"

import { useState } from "react"
import { Button } from "@/components/ui/button"
import { Card, CardContent } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { Textarea } from "@/components/ui/textarea"
import {
  ArrowUp,
  ArrowDown,
  Trash2,
  Plus,
  Settings,
  Move,
  ChevronDown,
  ChevronUp,
  ImageIcon,
  Type,
  Grid,
  MessageSquare,
  Tag,
  Clock,
  ShoppingCart,
} from "lucide-react"

// Types
interface Section {
  id: string
  type: string
  settings: Record<string, any>
}

interface Page {
  id: string
  name: string
  slug: string
  content: {
    sections: Section[]
  }
}

interface FunnelEditorProps {
  page: Page
  onUpdate: (updatedPage: Page) => void
}

// Section components
const sectionTypes = [
  { id: "hero", name: "Bannière Héro", icon: ImageIcon },
  { id: "features", name: "Caractéristiques", icon: Grid },
  { id: "testimonials", name: "Témoignages", icon: MessageSquare },
  { id: "pricing", name: "Tarification", icon: Tag },
  { id: "cta", name: "Appel à l'action", icon: Type },
  { id: "countdown", name: "Compte à rebours", icon: Clock },
  { id: "checkout", name: "Paiement", icon: ShoppingCart },
  { id: "confirmation", name: "Confirmation", icon: ShoppingCart },
]

export function FunnelEditor({ page, onUpdate }: FunnelEditorProps) {
  const [expandedSection, setExpandedSection] = useState<string | null>(null)
  const [showAddSection, setShowAddSection] = useState(false)

  const handleDragEnd = (sourceIndex: number, destinationIndex: number) => {
    if (destinationIndex === -1) return

    const sections = Array.from(page.content.sections)
    const [removed] = sections.splice(sourceIndex, 1)
    sections.splice(destinationIndex, 0, removed)

    onUpdate({
      ...page,
      content: {
        ...page.content,
        sections,
      },
    })
  }

  const handleAddSection = (type: string) => {
    const newSection: Section = {
      id: `section-${Date.now()}`,
      type,
      settings: getDefaultSettingsForType(type),
    }

    onUpdate({
      ...page,
      content: {
        ...page.content,
        sections: [...page.content.sections, newSection],
      },
    })

    setShowAddSection(false)
    setExpandedSection(newSection.id)
  }

  const handleRemoveSection = (sectionId: string) => {
    onUpdate({
      ...page,
      content: {
        ...page.content,
        sections: page.content.sections.filter((section) => section.id !== sectionId),
      },
    })
  }

  const handleMoveSection = (sectionId: string, direction: "up" | "down") => {
    const sectionIndex = page.content.sections.findIndex((section) => section.id === sectionId)
    if (
      (direction === "up" && sectionIndex === 0) ||
      (direction === "down" && sectionIndex === page.content.sections.length - 1)
    ) {
      return
    }

    const sections = Array.from(page.content.sections)
    const [removed] = sections.splice(sectionIndex, 1)
    sections.splice(direction === "up" ? sectionIndex - 1 : sectionIndex + 1, 0, removed)

    onUpdate({
      ...page,
      content: {
        ...page.content,
        sections,
      },
    })
  }

  const handleUpdateSectionSettings = (sectionId: string, settings: Record<string, any>) => {
    onUpdate({
      ...page,
      content: {
        ...page.content,
        sections: page.content.sections.map((section) =>
          section.id === sectionId ? { ...section, settings } : section,
        ),
      },
    })
  }

  const getDefaultSettingsForType = (type: string): Record<string, any> => {
    switch (type) {
      case "hero":
        return {
          title: "Titre principal accrocheur",
          subtitle: "Sous-titre explicatif qui détaille votre offre",
          buttonText: "Acheter maintenant",
          buttonUrl: "#pricing",
          image: "/placeholder.svg?height=400&width=600",
          backgroundColor: "#ffffff",
          textColor: "#000000",
        }
      case "features":
        return {
          title: "Caractéristiques",
          features: [
            { title: "Caractéristique 1", description: "Description de la caractéristique 1", icon: "Star" },
            { title: "Caractéristique 2", description: "Description de la caractéristique 2", icon: "Shield" },
            { title: "Caractéristique 3", description: "Description de la caractéristique 3", icon: "Zap" },
          ],
        }
      case "testimonials":
        return {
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
        }
      case "pricing":
        return {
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
        }
      case "cta":
        return {
          title: "Prêt à commencer ?",
          subtitle: "Rejoignez des milliers de clients satisfaits dès aujourd'hui",
          buttonText: "Acheter maintenant",
          buttonUrl: "#pricing",
          backgroundColor: "#f8f9fa",
        }
      case "countdown":
        return {
          title: "Offre à durée limitée",
          endDate: new Date(Date.now() + 7 * 24 * 60 * 60 * 1000).toISOString(),
          buttonText: "Profiter de l'offre",
          buttonUrl: "#pricing",
        }
      case "checkout":
        return {
          title: "Finaliser votre commande",
          productId: 1,
          showQuantity: true,
          collectShipping: true,
        }
      case "confirmation":
        return {
          title: "Merci pour votre commande !",
          message: "Votre commande a été traitée avec succès. Vous recevrez un email de confirmation sous peu.",
          showOrderDetails: true,
          nextSteps: [
            "Vérifiez votre email pour la confirmation",
            "Suivez votre commande dans votre compte",
            "Contactez-nous pour toute question",
          ],
        }
      default:
        return {}
    }
  }

  const renderSectionSettings = (section: Section) => {
    switch (section.type) {
      case "hero":
        return (
          <div className="space-y-4">
            <div className="space-y-2">
              <Label>Titre</Label>
              <Input
                value={section.settings.title || ""}
                onChange={(e) =>
                  handleUpdateSectionSettings(section.id, { ...section.settings, title: e.target.value })
                }
              />
            </div>
            <div className="space-y-2">
              <Label>Sous-titre</Label>
              <Textarea
                value={section.settings.subtitle || ""}
                onChange={(e) =>
                  handleUpdateSectionSettings(section.id, { ...section.settings, subtitle: e.target.value })
                }
                rows={2}
              />
            </div>
            <div className="grid grid-cols-2 gap-4">
              <div className="space-y-2">
                <Label>Texte du bouton</Label>
                <Input
                  value={section.settings.buttonText || ""}
                  onChange={(e) =>
                    handleUpdateSectionSettings(section.id, { ...section.settings, buttonText: e.target.value })
                  }
                />
              </div>
              <div className="space-y-2">
                <Label>URL du bouton</Label>
                <Input
                  value={section.settings.buttonUrl || ""}
                  onChange={(e) =>
                    handleUpdateSectionSettings(section.id, { ...section.settings, buttonUrl: e.target.value })
                  }
                />
              </div>
            </div>
            <div className="space-y-2">
              <Label>Image</Label>
              <div className="flex items-center space-x-2">
                <Input
                  value={section.settings.image || ""}
                  onChange={(e) =>
                    handleUpdateSectionSettings(section.id, { ...section.settings, image: e.target.value })
                  }
                />
                <Button variant="outline" size="sm">
                  <ImageIcon className="h-4 w-4" />
                </Button>
              </div>
            </div>
            <div className="grid grid-cols-2 gap-4">
              <div className="space-y-2">
                <Label>Couleur de fond</Label>
                <div className="flex items-center space-x-2">
                  <input
                    type="color"
                    value={section.settings.backgroundColor || "#ffffff"}
                    onChange={(e) =>
                      handleUpdateSectionSettings(section.id, { ...section.settings, backgroundColor: e.target.value })
                    }
                    className="w-10 h-10 rounded"
                  />
                  <Input
                    value={section.settings.backgroundColor || "#ffffff"}
                    onChange={(e) =>
                      handleUpdateSectionSettings(section.id, { ...section.settings, backgroundColor: e.target.value })
                    }
                    className="w-24"
                  />
                </div>
              </div>
              <div className="space-y-2">
                <Label>Couleur du texte</Label>
                <div className="flex items-center space-x-2">
                  <input
                    type="color"
                    value={section.settings.textColor || "#000000"}
                    onChange={(e) =>
                      handleUpdateSectionSettings(section.id, { ...section.settings, textColor: e.target.value })
                    }
                    className="w-10 h-10 rounded"
                  />
                  <Input
                    value={section.settings.textColor || "#000000"}
                    onChange={(e) =>
                      handleUpdateSectionSettings(section.id, { ...section.settings, textColor: e.target.value })
                    }
                    className="w-24"
                  />
                </div>
              </div>
            </div>
          </div>
        )

      case "features":
        return (
          <div className="space-y-4">
            <div className="space-y-2">
              <Label>Titre de la section</Label>
              <Input
                value={section.settings.title || ""}
                onChange={(e) =>
                  handleUpdateSectionSettings(section.id, { ...section.settings, title: e.target.value })
                }
              />
            </div>
            <div className="space-y-4">
              <Label>Caractéristiques</Label>
              {(section.settings.features || []).map((feature: any, index: number) => (
                <div key={index} className="p-4 border rounded-md space-y-2">
                  <Input
                    placeholder="Titre de la caractéristique"
                    value={feature.title || ""}
                    onChange={(e) => {
                      const newFeatures = [...(section.settings.features || [])]
                      newFeatures[index] = { ...feature, title: e.target.value }
                      handleUpdateSectionSettings(section.id, { ...section.settings, features: newFeatures })
                    }}
                  />
                  <Textarea
                    placeholder="Description"
                    value={feature.description || ""}
                    onChange={(e) => {
                      const newFeatures = [...(section.settings.features || [])]
                      newFeatures[index] = { ...feature, description: e.target.value }
                      handleUpdateSectionSettings(section.id, { ...section.settings, features: newFeatures })
                    }}
                    rows={2}
                  />
                </div>
              ))}
            </div>
          </div>
        )

      default:
        return (
          <div className="p-4 bg-gray-50 rounded-md">
            <p className="text-sm text-gray-500">Paramètres pour la section de type "{section.type}"</p>
          </div>
        )
    }
  }

  const getSectionTypeName = (type: string) => {
    const sectionType = sectionTypes.find((t) => t.id === type)
    return sectionType ? sectionType.name : type
  }

  return (
    <div className="space-y-6">
      <div className="flex justify-between items-center">
        <h3 className="text-lg font-medium">Contenu de la page: {page.name}</h3>
        <Button onClick={() => setShowAddSection(!showAddSection)}>
          <Plus className="h-4 w-4 mr-2" /> Ajouter une section
        </Button>
      </div>

      {showAddSection && (
        <Card>
          <CardContent className="p-4">
            <h4 className="font-medium mb-4">Choisir un type de section</h4>
            <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
              {sectionTypes.map((type) => (
                <Button
                  key={type.id}
                  variant="outline"
                  className="h-auto flex-col py-4 space-y-2"
                  onClick={() => handleAddSection(type.id)}
                >
                  <type.icon className="h-6 w-6" />
                  <span>{type.name}</span>
                </Button>
              ))}
            </div>
          </CardContent>
        </Card>
      )}

      <div className="space-y-4">
        {page.content.sections.map((section, index) => (
          <div key={section.id} className="border rounded-md overflow-hidden">
            <div className="bg-gray-50 p-3 flex justify-between items-center">
              <div className="flex items-center space-x-3">
                <div className="cursor-move">
                  <Move className="h-5 w-5 text-gray-400" />
                </div>
                <h4 className="font-medium">{getSectionTypeName(section.type)}</h4>
              </div>
              <div className="flex items-center space-x-2">
                <Button
                  variant="ghost"
                  size="sm"
                  onClick={() => handleMoveSection(section.id, "up")}
                  disabled={index === 0}
                >
                  <ArrowUp className="h-4 w-4" />
                </Button>
                <Button
                  variant="ghost"
                  size="sm"
                  onClick={() => handleMoveSection(section.id, "down")}
                  disabled={index === page.content.sections.length - 1}
                >
                  <ArrowDown className="h-4 w-4" />
                </Button>
                <Button
                  variant="ghost"
                  size="sm"
                  onClick={() => setExpandedSection(expandedSection === section.id ? null : section.id)}
                >
                  <Settings className="h-4 w-4 mr-1" />
                  {expandedSection === section.id ? (
                    <ChevronUp className="h-4 w-4" />
                  ) : (
                    <ChevronDown className="h-4 w-4" />
                  )}
                </Button>
                <Button
                  variant="ghost"
                  size="sm"
                  onClick={() => handleRemoveSection(section.id)}
                  className="text-red-500 hover:text-red-700 hover:bg-red-50"
                >
                  <Trash2 className="h-4 w-4" />
                </Button>
              </div>
            </div>

            {expandedSection === section.id && <div className="p-4 border-t">{renderSectionSettings(section)}</div>}
          </div>
        ))}
      </div>

      {page.content.sections.length === 0 && (
        <div className="text-center py-12 border-2 border-dashed rounded-md">
          <p className="text-gray-500">Aucune section dans cette page</p>
          <Button variant="outline" className="mt-4" onClick={() => setShowAddSection(true)}>
            <Plus className="h-4 w-4 mr-2" /> Ajouter une section
          </Button>
        </div>
      )}
    </div>
  )
}
