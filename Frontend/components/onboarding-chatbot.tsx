"use client"

import { useState, useEffect, useRef } from "react"
import { Button } from "@/components/ui/button"
import { Card, CardContent } from "@/components/ui/card"
import { Badge } from "@/components/ui/badge"
import {
  X,
  Send,
  Minimize2,
  Maximize2,
  Search,
  Sparkles,
  ShoppingCart,
  Star,
  BookOpen,
  Store,
  Info,
  CheckCircle,
  ChevronRight,
} from "lucide-react"
import { useStore } from "@/lib/store"
import Image from "next/image"

interface Message {
  id: string
  text: string
  isBot: boolean
  timestamp: Date
  actions?: Array<{
    label: string
    action: () => void
  }>
  products?: Array<{
    id: number
    name: string
    price: number
    image: string
    rating: number
    isNew?: boolean
    discount?: number
  }>
  suppliers?: Array<{
    id: number
    name: string
    rating: number
    image: string
    verified: boolean
    products: number
    location: string
    category?: string
  }>
  guide?: {
    title: string
    steps: Array<string>
    image?: string
  }
}

const WELCOME_MESSAGES = [
  {
    text: "👋 Salut ! Je suis votre assistant intelligent Linkmarket !",
    delay: 1000,
  },
  {
    text: "Je peux vous aider à découvrir des produits tendance, trouver les meilleurs fournisseurs et vous guider dans l'utilisation de l'application ! 🚀",
    delay: 2000,
    actions: [
      { label: "🔥 Voir les tendances", action: "showTrending" },
      { label: "📚 Guide d'utilisation", action: "showGuideMenu" },
      { label: "🏪 Meilleurs fournisseurs", action: "showTopSuppliers" },
    ],
  },
]

const QUICK_RESPONSES = [
  "🔥 Produits tendance",
  "📚 Guide d'utilisation",
  "🏪 Meilleurs fournisseurs",
  "🔍 Rechercher produit",
  "💡 Conseils d'achat",
  "❓ Aide",
]

const ADVANCED_RESPONSES: Record<string, any> = {
  tendance: {
    text: "Voici les produits les plus populaires en ce moment ! 🔥",
    action: "showTrending",
  },
  guide: {
    text: "Que souhaitez-vous apprendre sur l'application ? 📚",
    action: "showGuideMenu",
  },
  fournisseur: {
    text: "Je vais vous aider à trouver les meilleurs fournisseurs ! 🏪",
    action: "showTopSuppliers",
  },
  recherche: {
    text: "Que recherchez-vous exactement ? Je vais vous aider à trouver ! 🔍",
    action: "startSearch",
  },
  conseil: {
    text: "Je vais analyser vos préférences pour vous conseiller ! 💡",
    action: "getAdvice",
  },
  aide: {
    text: "Comment puis-je vous aider aujourd'hui ? ❓",
    action: "showHelpMenu",
  },
  default: "Je ne suis pas sûr de comprendre. Essayez 'guide', 'tendances' ou 'fournisseurs' !",
}

// Guides d'utilisation
const APP_GUIDES = [
  {
    id: "getting-started",
    title: "Premiers pas sur Linkmarket",
    steps: [
      "Créez un compte en cliquant sur 'S'inscrire' en haut à droite",
      "Choisissez votre type de compte : vendeur ou fournisseur",
      "Complétez votre profil avec vos informations professionnelles",
      "Explorez le marketplace pour découvrir les produits disponibles",
      "Ajoutez des produits à vos favoris pour les retrouver facilement",
    ],
    image: "/placeholder.svg?height=200&width=300",
  },
  {
    id: "seller-guide",
    title: "Guide du vendeur",
    steps: [
      "Accédez à votre dashboard vendeur depuis le menu principal",
      "Consultez vos statistiques de vente en temps réel",
      "Gérez vos commandes dans l'onglet 'Commandes'",
      "Créez des tunnels de vente dans la section 'Funnels'",
      "Développez vos projets et préparez des levées de fonds",
      "Utilisez les outils de partage pour promouvoir vos produits",
    ],
    image: "/placeholder.svg?height=200&width=300",
  },
  {
    id: "supplier-guide",
    title: "Guide du fournisseur",
    steps: [
      "Accédez à votre dashboard fournisseur depuis le menu principal",
      "Ajoutez vos produits dans la section 'Produits'",
      "Définissez vos quantités minimales de commande",
      "Gérez votre stock et vos prix en temps réel",
      "Suivez les commandes entrantes dans l'onglet 'Commandes'",
      "Communiquez avec les vendeurs via la messagerie intégrée",
    ],
    image: "/placeholder.svg?height=200&width=300",
  },
  {
    id: "order-process",
    title: "Processus de commande",
    steps: [
      "Ajoutez des produits à votre panier depuis le marketplace",
      "Vérifiez que vous respectez les quantités minimales",
      "Accédez à votre panier en cliquant sur l'icône en haut",
      "Vérifiez votre commande et ajustez les quantités si nécessaire",
      "Cliquez sur 'Commander' pour passer à la caisse",
      "Choisissez votre mode de paiement (CB, Mobile Money, etc.)",
      "Confirmez votre commande et suivez son statut dans 'Mes commandes'",
    ],
    image: "/placeholder.svg?height=200&width=300",
  },
  {
    id: "premium-features",
    title: "Fonctionnalités Premium",
    steps: [
      "Accédez à la page Premium depuis le menu principal",
      "Choisissez votre formule d'abonnement à 49.99€/mois",
      "Profitez du partage automatique sur les réseaux sociaux",
      "Connectez vos comptes sociaux pour une diffusion optimale",
      "Utilisez l'assistant IA avancé pour des conseils personnalisés",
      "Accédez aux statistiques avancées et aux rapports détaillés",
      "Bénéficiez d'un support prioritaire 24/7",
    ],
    image: "/placeholder.svg?height=200&width=300",
  },
  {
    id: "project-development",
    title: "Développer un projet",
    steps: [
      "Accédez à la section 'Projets' depuis votre dashboard",
      "Cliquez sur 'Nouveau projet' pour démarrer",
      "Remplissez les informations de base de votre projet",
      "Définissez votre problématique et votre solution",
      "Décrivez votre modèle économique et vos projections",
      "Ajoutez les membres de votre équipe",
      "Créez votre roadmap et définissez vos objectifs",
      "Préparez votre pitch pour les investisseurs",
    ],
    image: "/placeholder.svg?height=200&width=300",
  },
]

// Mock suppliers data
const MOCK_SUPPLIERS = [
  {
    id: 1,
    name: "TechSupply Co",
    rating: 4.8,
    image: "/placeholder.svg?height=100&width=100",
    verified: true,
    products: 124,
    location: "Paris, France",
    category: "Électronique",
  },
  {
    id: 2,
    name: "SportGear Ltd",
    rating: 4.6,
    image: "/placeholder.svg?height=100&width=100",
    verified: true,
    products: 89,
    location: "Lyon, France",
    category: "Mode",
  },
  {
    id: 3,
    name: "AudioTech",
    rating: 4.7,
    image: "/placeholder.svg?height=100&width=100",
    verified: true,
    products: 56,
    location: "Marseille, France",
    category: "Électronique",
  },
  {
    id: 4,
    name: "FashionHub",
    rating: 4.4,
    image: "/placeholder.svg?height=100&width=100",
    verified: false,
    products: 78,
    location: "Bordeaux, France",
    category: "Mode",
  },
  {
    id: 5,
    name: "WatchWorld",
    rating: 4.9,
    image: "/placeholder.svg?height=100&width=100",
    verified: true,
    products: 45,
    location: "Nice, France",
    category: "Électronique",
  },
]

export function OnboardingChatbot() {
  const [isOpen, setIsOpen] = useState(false)
  const [isMinimized, setIsMinimized] = useState(false)
  const [messages, setMessages] = useState<Message[]>([])
  const [inputValue, setInputValue] = useState("")
  const [isTyping, setIsTyping] = useState(false)
  const [searchMode, setSearchMode] = useState(false)
  const [searchType, setSearchType] = useState<"products" | "suppliers" | "guides">("products")
  const messagesEndRef = useRef<HTMLDivElement>(null)

  const { products, isNewUser, markUserAsExperienced, addToCart } = useStore()
  useEffect(() => {
    // Vérifie si l'utilisateur est nouveau et que le chat n'est pas déjà ouvert
    if (isNewUser && !isOpen) {
      // Ouvre le chat après un délai de 3 secondes
      const timer = setTimeout(() => {
        setIsOpen(true);
        showWelcomeMessages();
      }, 1000000);
      
      // Nettoie le timer si le composant est démonté avant les 3 secondes
      return () => clearTimeout(timer);
    }
  }, [isNewUser, isOpen]); // Dépendances du useEffect

  useEffect(() => {
    scrollToBottom()
  }, [messages])

  const scrollToBottom = () => {
    messagesEndRef.current?.scrollIntoView({ behavior: "smooth" })
  }

  const showWelcomeMessages = () => {
    WELCOME_MESSAGES.forEach((msg, index) => {
      setTimeout(() => {
        setIsTyping(true)
        setTimeout(() => {
          setIsTyping(false)
          addMessage(msg.text, true, msg.actions)
        }, 1000)
      }, msg.delay)
    })
  }

  const addMessage = (
    text: string,
    isBot: boolean,
    actions?: Array<{ label: string; action: string }>,
    products?: any[],
    suppliers?: any[],
    guide?: any,
  ) => {
    const message: Message = {
      id: Date.now().toString(),
      text,
      isBot,
      timestamp: new Date(),
      actions: actions?.map((action) => ({
        label: action.label,
        action: () => handleAction(action.action, action.param),
      })),
      products,
      suppliers,
      guide,
    }
    setMessages((prev) => [...prev, message])
  }

  const getTrendingProducts = () => {
    return products
      .filter((p) => p.rating >= 4.5 && p.reviews >= 100)
      .sort((a, b) => b.reviews - a.reviews)
      .slice(0, 3)
  }

  const getNewProducts = () => {
    return products
      .filter((p) => p.isNew)
      .sort((a, b) => b.id - a.id)
      .slice(0, 3)
  }

  const getBestOffers = () => {
    return products
      .filter((p) => p.discount >= 20)
      .sort((a, b) => b.discount - a.discount)
      .slice(0, 3)
  }

  const getTopRated = () => {
    return products.sort((a, b) => b.rating - a.rating).slice(0, 3)
  }

  const getTopSuppliers = (category?: string) => {
    let filtered = [...MOCK_SUPPLIERS]

    if (category) {
      filtered = filtered.filter((s) => s.category?.toLowerCase() === category.toLowerCase())
    }

    return filtered.sort((a, b) => b.rating - a.rating).slice(0, 3)
  }

  const searchProducts = (query: string) => {
    return products
      .filter(
        (p) =>
          p.name.toLowerCase().includes(query.toLowerCase()) ||
          p.category.toLowerCase().includes(query.toLowerCase()) ||
          p.supplier.toLowerCase().includes(query.toLowerCase()),
      )
      .slice(0, 3)
  }

  const searchSuppliers = (query: string) => {
    return MOCK_SUPPLIERS.filter(
      (s) =>
        s.name.toLowerCase().includes(query.toLowerCase()) ||
        s.category?.toLowerCase().includes(query.toLowerCase()) ||
        s.location.toLowerCase().includes(query.toLowerCase()),
    ).slice(0, 3)
  }

  const searchGuides = (query: string) => {
    return APP_GUIDES.filter(
      (g) =>
        g.title.toLowerCase().includes(query.toLowerCase()) ||
        g.steps.some((step) => step.toLowerCase().includes(query.toLowerCase())),
    )
  }

  const getPersonalizedAdvice = () => {
    const advice = [
      "💡 Conseil : Les produits avec plus de 100 avis sont généralement plus fiables !",
      "🎯 Astuce : Vérifiez toujours les spécifications avant d'acheter de l'électronique.",
      "💰 Bon plan : Les produits avec 25%+ de réduction sont d'excellentes affaires !",
      "⭐ Recommandation : Privilégiez les fournisseurs vérifiés pour plus de sécurité.",
      "🏪 Astuce pro : Les fournisseurs avec une note supérieure à 4.7 sont les plus fiables.",
      "📦 Information : Commandez toujours au moins 12 articles pour les fournisseurs professionnels.",
    ]
    return advice[Math.floor(Math.random() * advice.length)]
  }

  const handleAction = (action: string, param?: string) => {
    switch (action) {
      case "showTrending":
        const trending = getTrendingProducts()
        addMessage("Voici les produits les plus populaires ! 🔥", true, [], trending)
        break

      case "showNew":
        const newProducts = getNewProducts()
        addMessage("Découvrez nos dernières nouveautés ! ✨", true, [], newProducts)
        break

      case "getAdvice":
        const advice = getPersonalizedAdvice()
        addMessage(advice, true)
        setTimeout(() => {
          addMessage("Voulez-vous que je vous montre des produits recommandés ?", true, [
            { label: "Oui, montrez-moi !", action: "showRecommended" },
            { label: "Non merci", action: "dismiss" },
          ])
        }, 2000)
        break

      case "showOffers":
        const offers = getBestOffers()
        addMessage("Voici les meilleures promotions ! 💰", true, [], offers)
        break

      case "showTopRated":
        const topRated = getTopRated()
        addMessage("Voici nos produits les mieux notés ! ⭐", true, [], topRated)
        break

      case "showTopSuppliers":
        const topSuppliers = getTopSuppliers()
        addMessage(
          "Voici les meilleurs fournisseurs selon les évaluations ! 🏆",
          true,
          [
            { label: "Électronique", action: "filterSuppliers", param: "Électronique" },
            { label: "Mode", action: "filterSuppliers", param: "Mode" },
            { label: "Tous", action: "showTopSuppliers" },
          ],
          undefined,
          topSuppliers,
        )
        break

      case "filterSuppliers":
        if (param) {
          const filteredSuppliers = getTopSuppliers(param)
          addMessage(
            `Voici les meilleurs fournisseurs en ${param} ! 🏆`,
            true,
            [
              { label: "Électronique", action: "filterSuppliers", param: "Électronique" },
              { label: "Mode", action: "filterSuppliers", param: "Mode" },
              { label: "Tous", action: "showTopSuppliers" },
            ],
            undefined,
            filteredSuppliers,
          )
        }
        break

      case "showGuideMenu":
        addMessage("Quel guide souhaitez-vous consulter ? 📚", true, [
          { label: "🚀 Premiers pas", action: "showGuide", param: "getting-started" },
          { label: "🛒 Vendeur", action: "showGuide", param: "seller-guide" },
          { label: "🏪 Fournisseur", action: "showGuide", param: "supplier-guide" },
          { label: "📦 Commandes", action: "showGuide", param: "order-process" },
          { label: "✨ Premium", action: "showGuide", param: "premium-features" },
          { label: "💼 Projets", action: "showGuide", param: "project-development" },
        ])
        break

      case "showGuide":
        if (param) {
          const guide = APP_GUIDES.find((g) => g.id === param)
          if (guide) {
            addMessage(
              `Voici le guide : ${guide.title} 📚`,
              true,
              [{ label: "Retour aux guides", action: "showGuideMenu" }],
              undefined,
              undefined,
              guide,
            )
          }
        }
        break

      case "showHelpMenu":
        addMessage("Comment puis-je vous aider aujourd'hui ? ❓", true, [
          { label: "Guide d'utilisation", action: "showGuideMenu" },
          { label: "Rechercher un produit", action: "startProductSearch" },
          { label: "Trouver un fournisseur", action: "startSupplierSearch" },
          { label: "Processus de commande", action: "showGuide", param: "order-process" },
          { label: "Fonctionnalités Premium", action: "showGuide", param: "premium-features" },
        ])
        break

      case "startSearch":
      case "startProductSearch":
        setSearchMode(true)
        setSearchType("products")
        addMessage("Tapez le nom du produit que vous recherchez... 🔍", true)
        break

      case "startSupplierSearch":
        setSearchMode(true)
        setSearchType("suppliers")
        addMessage("Tapez le nom ou la catégorie du fournisseur que vous recherchez... 🔍", true)
        break

      case "startGuideSearch":
        setSearchMode(true)
        setSearchType("guides")
        addMessage("Tapez ce que vous cherchez à apprendre... 🔍", true)
        break

      case "showRecommended":
        const recommended = products.filter((p) => p.rating >= 4.6).slice(0, 3)
        addMessage("Voici mes recommandations personnalisées ! 🎯", true, [], recommended)
        break

      case "dismiss":
        addMessage("Parfait ! Je reste disponible pour vous aider. N'hésitez pas ! 😊", true)
        markUserAsExperienced()
        break

      case "goToMarketplace":
        window.location.href = "/marketplace"
        break

      case "goToProjects":
        window.location.href = "/dashboard/seller/projects"
        break

      case "goPremium":
        window.location.href = "/premium"
        break

      case "goToSupplier":
        if (param) {
          window.location.href = `/suppliers/${param}`
        }
        break
    }
  }

  const handleSendMessage = () => {
    if (!inputValue.trim()) return

    addMessage(inputValue, false)
    const userMessage = inputValue.toLowerCase()
    setInputValue("")

    if (searchMode) {
      setIsTyping(true)
      setTimeout(() => {
        setIsTyping(false)

        if (searchType === "products") {
          const searchResults = searchProducts(userMessage)
          if (searchResults.length > 0) {
            addMessage(
              `J'ai trouvé ${searchResults.length} produit(s) pour "${userMessage}" ! 🎉`,
              true,
              [],
              searchResults,
            )
          } else {
            addMessage(`Désolé, aucun produit trouvé pour "${userMessage}". Essayez avec d'autres mots-clés ! 😔`, true)
          }
        } else if (searchType === "suppliers") {
          const searchResults = searchSuppliers(userMessage)
          if (searchResults.length > 0) {
            addMessage(
              `J'ai trouvé ${searchResults.length} fournisseur(s) pour "${userMessage}" ! 🎉`,
              true,
              [],
              undefined,
              searchResults,
            )
          } else {
            addMessage(
              `Désolé, aucun fournisseur trouvé pour "${userMessage}". Essayez avec d'autres mots-clés ! 😔`,
              true,
            )
          }
        } else if (searchType === "guides") {
          const searchResults = searchGuides(userMessage)
          if (searchResults.length > 0) {
            addMessage(
              `J'ai trouvé ${searchResults.length} guide(s) pour "${userMessage}" ! 📚`,
              true,
              searchResults.map((guide) => ({
                label: guide.title,
                action: "showGuide",
                param: guide.id,
              })),
            )
          } else {
            addMessage(`Désolé, aucun guide trouvé pour "${userMessage}". Essayez avec d'autres mots-clés ! 😔`, true, [
              { label: "Voir tous les guides", action: "showGuideMenu" },
            ])
          }
        }

        setSearchMode(false)
      }, 1500)
      return
    }

    setIsTyping(true)
    setTimeout(() => {
      setIsTyping(false)

      let response = ADVANCED_RESPONSES.default
      for (const [keyword, reply] of Object.entries(ADVANCED_RESPONSES)) {
        if (userMessage.includes(keyword)) {
          response = reply
          break
        }
      }

      if (typeof response === "object" && response.action) {
        addMessage(response.text, true)
        setTimeout(() => handleAction(response.action), 1000)
      } else {
        addMessage(response, true)
      }
    }, 1500)
  }

  const handleQuickResponse = (response: string) => {
    addMessage(response, false)

    setIsTyping(true)
    setTimeout(() => {
      setIsTyping(false)

      const lowerResponse = response.toLowerCase()

      if (lowerResponse.includes("tendance")) {
        handleAction("showTrending")
      } else if (lowerResponse.includes("guide")) {
        handleAction("showGuideMenu")
      } else if (lowerResponse.includes("fournisseur")) {
        handleAction("showTopSuppliers")
      } else if (lowerResponse.includes("rechercher")) {
        handleAction("startSearch")
      } else if (lowerResponse.includes("conseil")) {
        handleAction("getAdvice")
      } else if (lowerResponse.includes("aide")) {
        handleAction("showHelpMenu")
      }
    }, 1000)
  }

  const handleAddToCart = (product: any) => {
    addToCart(product, product.minOrderQuantity || 1)
    addMessage(`✅ ${product.name} ajouté au panier !`, true, [
      { label: "Voir le panier", action: "goToCart" },
      { label: "Continuer shopping", action: "showTrending" },
    ])
  }

  if (!isOpen) {
    return (
      <Button
        onClick={() => setIsOpen(true)}
        className="fixed bottom-6 right-6 h-14 w-14 rounded-full bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-700 hover:to-purple-700 shadow-lg z-50 animate-pulse"
        size="icon"
      >
        <Sparkles className="h-6 w-6 text-white" />
      </Button>
    )
  }

  return (
    <Card
      className={`fixed bottom-6 right-6 w-96 shadow-xl z-50 transition-all duration-300 ${
        isMinimized ? "h-14" : "h-[500px]"
      }`}
    >
      <div className="flex items-center justify-between p-3 bg-gradient-to-r from-blue-600 to-purple-600 text-white rounded-t-lg">
        <div className="flex items-center gap-2">
          <div className="w-8 h-8 bg-white/20 rounded-full flex items-center justify-center">
            <Sparkles className="h-4 w-4" />
          </div>
          <div>
            <h3 className="font-semibold text-sm">Assistant IA Linkmarket</h3>
            <p className="text-xs opacity-90">🔥 Guide & Conseiller</p>
          </div>
        </div>
        <div className="flex gap-1">
          <Button
            variant="ghost"
            size="icon"
            className="h-8 w-8 text-white hover:bg-white/20"
            onClick={() => setIsMinimized(!isMinimized)}
          >
            {isMinimized ? <Maximize2 className="h-4 w-4" /> : <Minimize2 className="h-4 w-4" />}
          </Button>
          <Button
            variant="ghost"
            size="icon"
            className="h-8 w-8 text-white hover:bg-white/20"
            onClick={() => setIsOpen(false)}
          >
            <X className="h-4 w-4" />
          </Button>
        </div>
      </div>

      {!isMinimized && (
        <CardContent className="p-0 flex flex-col h-[440px]">
          <div className="flex-1 overflow-y-auto p-3 space-y-3">
            {messages.map((message) => (
              <div key={message.id} className={`flex ${message.isBot ? "justify-start" : "justify-end"}`}>
                <div
                  className={`max-w-[85%] p-3 rounded-lg text-sm ${
                    message.isBot
                      ? "bg-gradient-to-r from-gray-100 to-gray-50 text-gray-800 border"
                      : "bg-gradient-to-r from-blue-600 to-purple-600 text-white"
                  }`}
                >
                  {message.text}

                  {message.actions && (
                    <div className="flex flex-wrap gap-1 mt-2">
                      {message.actions.map((action, index) => (
                        <Button
                          key={index}
                          variant="outline"
                          size="sm"
                          className="h-7 text-xs hover:bg-blue-50"
                          onClick={action.action}
                        >
                          {action.label}
                        </Button>
                      ))}
                    </div>
                  )}

                  {message.products && message.products.length > 0 && (
                    <div className="mt-3 space-y-2">
                      {message.products.map((product) => (
                        <div key={product.id} className="bg-white rounded-lg p-2 border shadow-sm">
                          <div className="flex gap-2">
                            <Image
                              src={product.image || "/placeholder.svg"}
                              alt={product.name}
                              width={50}
                              height={50}
                              className="rounded object-cover"
                            />
                            <div className="flex-1 min-w-0">
                              <h4 className="font-medium text-xs text-gray-900 truncate">{product.name}</h4>
                              <div className="flex items-center gap-1 mt-1">
                                <span className="font-bold text-sm text-blue-600">{product.price}€</span>
                                {product.discount && (
                                  <Badge variant="destructive" className="text-xs px-1 py-0">
                                    -{product.discount}%
                                  </Badge>
                                )}
                                {product.isNew && (
                                  <Badge variant="secondary" className="text-xs px-1 py-0">
                                    ✨ Nouveau
                                  </Badge>
                                )}
                              </div>
                              <div className="flex items-center gap-1 mt-1">
                                <Star className="h-3 w-3 fill-yellow-400 text-yellow-400" />
                                <span className="text-xs text-gray-600">{product.rating}</span>
                              </div>
                              <Button
                                size="sm"
                                className="w-full mt-2 h-6 text-xs"
                                onClick={() => handleAddToCart(product)}
                              >
                                <ShoppingCart className="h-3 w-3 mr-1" />
                                Ajouter
                              </Button>
                            </div>
                          </div>
                        </div>
                      ))}
                    </div>
                  )}

                  {message.suppliers && message.suppliers.length > 0 && (
                    <div className="mt-3 space-y-2">
                      {message.suppliers.map((supplier) => (
                        <div key={supplier.id} className="bg-white rounded-lg p-2 border shadow-sm">
                          <div className="flex gap-2">
                            <Image
                              src={supplier.image || "/placeholder.svg"}
                              alt={supplier.name}
                              width={50}
                              height={50}
                              className="rounded object-cover"
                            />
                            <div className="flex-1 min-w-0">
                              <div className="flex items-center gap-1">
                                <h4 className="font-medium text-xs text-gray-900 truncate">{supplier.name}</h4>
                                {supplier.verified && <CheckCircle className="h-3 w-3 text-green-500 fill-green-500" />}
                              </div>
                              <div className="flex items-center gap-1 mt-1">
                                <Star className="h-3 w-3 fill-yellow-400 text-yellow-400" />
                                <span className="text-xs text-gray-600">{supplier.rating}</span>
                              </div>
                              <div className="flex items-center gap-1 mt-1 text-xs text-gray-500">
                                <Store className="h-3 w-3" />
                                <span>{supplier.products} produits</span>
                                <span className="mx-1">•</span>
                                <span>{supplier.location}</span>
                              </div>
                              <Button
                                size="sm"
                                className="w-full mt-2 h-6 text-xs"
                                onClick={() => handleAction("goToSupplier", supplier.id.toString())}
                              >
                                <Info className="h-3 w-3 mr-1" />
                                Voir profil
                              </Button>
                            </div>
                          </div>
                        </div>
                      ))}
                    </div>
                  )}

                  {message.guide && (
                    <div className="mt-3 bg-white rounded-lg border p-3">
                      <h4 className="font-medium text-sm flex items-center gap-1 text-blue-700">
                        <BookOpen className="h-4 w-4" />
                        {message.guide.title}
                      </h4>
                      {message.guide.image && (
                        <div className="my-2">
                          <Image
                            src={message.guide.image || "/placeholder.svg"}
                            alt={message.guide.title}
                            width={250}
                            height={150}
                            className="rounded-md w-full object-cover"
                          />
                        </div>
                      )}
                      <ol className="mt-2 space-y-1 list-decimal list-inside text-xs text-gray-700">
                        {message.guide.steps.map((step, index) => (
                          <li key={index} className="flex items-start">
                            <ChevronRight className="h-3 w-3 mt-0.5 mr-1 text-blue-500 flex-shrink-0" />
                            <span>{step}</span>
                          </li>
                        ))}
                      </ol>
                    </div>
                  )}
                </div>
              </div>
            ))}

            {isTyping && (
              <div className="flex justify-start">
                <div className="bg-gradient-to-r from-gray-100 to-gray-50 p-3 rounded-lg border">
                  <div className="flex space-x-1">
                    <div className="w-2 h-2 bg-blue-400 rounded-full animate-bounce"></div>
                    <div
                      className="w-2 h-2 bg-purple-400 rounded-full animate-bounce"
                      style={{ animationDelay: "0.1s" }}
                    ></div>
                    <div
                      className="w-2 h-2 bg-blue-400 rounded-full animate-bounce"
                      style={{ animationDelay: "0.2s" }}
                    ></div>
                  </div>
                </div>
              </div>
            )}
            <div ref={messagesEndRef} />
          </div>

          {/* Quick responses */}
          <div className="p-2 border-t bg-gray-50">
            <div className="flex flex-wrap gap-1 mb-2">
              {QUICK_RESPONSES.map((response, index) => (
                <Button
                  key={index}
                  variant="outline"
                  size="sm"
                  className="h-6 text-xs hover:bg-blue-50"
                  onClick={() => handleQuickResponse(response)}
                >
                  {response}
                </Button>
              ))}
            </div>
          </div>

          {/* Input */}
          <div className="p-3 border-t">
            <div className="flex gap-2">
              <input
                type="text"
                value={inputValue}
                onChange={(e) => setInputValue(e.target.value)}
                onKeyPress={(e) => e.key === "Enter" && handleSendMessage()}
                placeholder={
                  searchMode
                    ? searchType === "products"
                      ? "Rechercher un produit..."
                      : searchType === "suppliers"
                        ? "Rechercher un fournisseur..."
                        : "Rechercher un guide..."
                    : "Comment puis-je vous aider ?"
                }
                className="flex-1 px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
              />
              <Button
                onClick={handleSendMessage}
                size="icon"
                className="h-10 w-10 bg-gradient-to-r from-blue-600 to-purple-600"
              >
                {searchMode ? <Search className="h-4 w-4" /> : <Send className="h-4 w-4" />}
              </Button>
            </div>
          </div>
        </CardContent>
      )}
    </Card>
  )
}
