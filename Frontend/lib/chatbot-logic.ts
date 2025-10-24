export interface ChatbotState {
  isNewUser: boolean
  hasSeenWelcome: boolean
  currentStep: string
  userPreferences: {
    language: string
    notifications: boolean
  }
}

export const CHATBOT_STEPS = {
  WELCOME: "welcome",
  MARKETPLACE_TOUR: "marketplace_tour",
  DASHBOARD_TOUR: "dashboard_tour",
  PROJECTS_TOUR: "projects_tour",
  PREMIUM_INTRO: "premium_intro",
  COMPLETED: "completed",
}

export const CHATBOT_MESSAGES = {
  [CHATBOT_STEPS.WELCOME]: [
    "👋 Bienvenue sur Linkmarket ! Je suis votre assistant personnel.",
    "Je vais vous aider à découvrir toutes nos fonctionnalités étape par étape.",
  ],
  [CHATBOT_STEPS.MARKETPLACE_TOUR]: [
    "🛒 Commençons par le Marketplace !",
    "Ici vous pouvez découvrir des milliers de produits B2B de fournisseurs vérifiés.",
    "Vous pouvez filtrer par catégorie, prix, et même négocier directement avec les vendeurs.",
  ],
  [CHATBOT_STEPS.DASHBOARD_TOUR]: [
    "📊 Votre Dashboard est votre centre de contrôle !",
    "Gérez vos commandes, suivez vos ventes, et accédez à toutes vos fonctionnalités.",
    "Selon votre profil (vendeur/fournisseur), vous aurez des outils spécialisés.",
  ],
  [CHATBOT_STEPS.PROJECTS_TOUR]: [
    "🚀 La section Projets est unique !",
    "Développez vos projets d'entreprise et préparez vos levées de fonds.",
    "Créez des business plans, gérez votre équipe, et trouvez des investisseurs.",
  ],
  [CHATBOT_STEPS.PREMIUM_INTRO]: [
    "⭐ Découvrez Linkmarket Premium !",
    "Partagez automatiquement sur les réseaux sociaux, accédez à des outils avancés.",
    "Pour seulement 49.99€/mois, boostez votre présence en ligne !",
  ],
}

export function getContextualHelp(pathname: string): string[] {
  switch (pathname) {
    case "/":
      return [
        "Vous êtes sur la page d'accueil de Linkmarket !",
        "Explorez le marketplace ou créez votre compte pour commencer.",
      ]
    case "/marketplace":
      return [
        "Bienvenue dans le Marketplace !",
        "Utilisez les filtres pour trouver exactement ce que vous cherchez.",
        "Cliquez sur un produit pour voir les détails et contacter le vendeur.",
      ]
    case "/dashboard/seller":
      return [
        "Voici votre tableau de bord vendeur !",
        "Suivez vos ventes, gérez vos commandes et analysez vos performances.",
      ]
    case "/dashboard/seller/projects":
      return [
        "Gérez vos projets d'entreprise ici !",
        "Créez des projets, développez vos idées et préparez vos levées de fonds.",
      ]
    case "/premium":
      return ["Découvrez tous les avantages Premium !", "Partage automatique, outils avancés, et bien plus encore."]
    default:
      return ["Je suis là pour vous aider !", "N'hésitez pas à me poser des questions sur Linkmarket."]
  }
}

export function analyzeUserMessage(message: string): {
  intent: string
  confidence: number
  suggestedActions: string[]
} {
  const lowerMessage = message.toLowerCase()

  // Simple intent recognition
  if (lowerMessage.includes("aide") || lowerMessage.includes("help")) {
    return {
      intent: "help_request",
      confidence: 0.9,
      suggestedActions: ["show_help_menu", "start_tour"],
    }
  }

  if (lowerMessage.includes("marketplace") || lowerMessage.includes("produit")) {
    return {
      intent: "marketplace_interest",
      confidence: 0.8,
      suggestedActions: ["go_to_marketplace", "explain_marketplace"],
    }
  }

  if (lowerMessage.includes("projet") || lowerMessage.includes("business")) {
    return {
      intent: "project_interest",
      confidence: 0.8,
      suggestedActions: ["go_to_projects", "explain_projects"],
    }
  }

  if (lowerMessage.includes("premium") || lowerMessage.includes("payant")) {
    return {
      intent: "premium_interest",
      confidence: 0.8,
      suggestedActions: ["go_to_premium", "explain_premium"],
    }
  }

  return {
    intent: "general_question",
    confidence: 0.5,
    suggestedActions: ["provide_general_help"],
  }
}
