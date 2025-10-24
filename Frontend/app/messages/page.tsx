"use client"

// Types
type Contact = {
  id: string
  name: string
  avatar: string
  company: string
  type: "supplier" | "buyer"
  lastMessage: string
  lastMessageTime: string
  unreadCount: number
  online: boolean
  pinned: boolean
  archived: boolean
  rating: number
  location: string
}

type Message = {
  id: string
  senderId: string
  text: string
  time: string
  read: boolean
  type: "text" | "image" | "file" | "product"
  content?: {
    url?: string
    name?: string
    size?: string
    productId?: string
    productName?: string
    productImage?: string
    productPrice?: number
  }
}

// Données simulées
const contacts: Contact[] = [
  {
    id: "1",
    name: "TechSupply Pro",
    avatar: "/placeholder.svg?height=40&width=40",
    company: "TechSupply Pro",
    type: "supplier",
    lastMessage: "Bonjour, je vous confirme la disponibilité des produits demandés.",
    lastMessageTime: "10:23",
    unreadCount: 2,
    online: true,
    pinned: true,
    archived: false,
    rating: 4.8,
    location: "Paris, France",
  },
  {
    id: "2",
    name: "ElectroMarket",
    avatar: "/placeholder.svg?height=40&width=40",
    company: "ElectroMarket",
    type: "supplier",
    lastMessage: "Les produits seront expédiés demain comme convenu.",
    lastMessageTime: "Hier",
    unreadCount: 0,
    online: false,
    pinned: false,
    archived: false,
    rating: 4.6,
    location: "Lyon, France",
  },
  {
    id: "3",
    name: "GadgetWorld",
    avatar: "/placeholder.svg?height=40&width=40",
    company: "GadgetWorld",
    type: "supplier",
    lastMessage: "Pouvez-vous me confirmer votre commande ?",
    lastMessageTime: "Lun",
    unreadCount: 1,
    online: true,
    pinned: false,
    archived: false,
    rating: 4.5,
    location: "Marseille, France",
  },
  {
    id: "4",
    name: "SmartDevice",
    avatar: "/placeholder.svg?height=40&width=40",
    company: "SmartDevice",
    type: "supplier",
    lastMessage: "Merci pour votre commande. Nous préparons l'expédition.",
    lastMessageTime: "28/05",
    unreadCount: 0,
    online: false,
    pinned: false,
    archived: true,
    rating: 4.7,
    location: "Bordeaux, France",
  },
  {
    id: "5",
    name: "AudioVision Plus",
    avatar: "/placeholder.svg?height=40&width=40",
    company: "AudioVision Plus",
    type: "supplier",
    lastMessage: "Nous avons une nouvelle offre spéciale pour vous.",
    lastMessageTime: "25/05",
    unreadCount: 0,
    online: false,
    pinned: false,
    archived: false,
    rating: 4.4,
    location: "Toulouse, France",
  },
  {
    id: "6",
    name: "TechStore",
    avatar: "/placeholder.svg?height=40&width=40",
    company: "TechStore",
    type: "buyer",
    lastMessage: "Je souhaite commander 10 unités supplémentaires.",
    lastMessageTime: "Aujourd'hui",
    unreadCount: 3,
    online: true,
    pinned: true,
    archived: false,
    rating: 4.9,
    location: "Nantes, France",
  },
  {
    id: "7",
    name: "ElectroShop",
    avatar: "/placeholder.svg?height=40&width=40",
    company: "ElectroShop",
    type: "buyer",
    lastMessage: "Avez-vous des écouteurs sans fil en stock ?",
    lastMessageTime: "Hier",
    unreadCount: 0,
    online: false,
    pinned: false,
    archived: false,
    rating: 4.3,
    location: "Lille, France",
  },
]

// Messages simulés
const messages: Record<string, Message[]> = {
  "1": [
    {
      id: "m1",
      senderId: "1",
      text: "Bonjour, je suis intéressé par vos derniers smartphones Samsung.",
      time: "10:15",
      read: true
