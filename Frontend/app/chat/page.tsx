"use client"

import type React from "react"

import { useState, useRef, useEffect } from "react"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Button } from "@/components/ui/button"
import { Input } from "@/components/ui/input"
import { Badge } from "@/components/ui/badge"
import { Avatar, AvatarFallback, AvatarImage } from "@/components/ui/avatar"
import {
  Send,
  Search,
  Phone,
  Video,
  MoreVertical,
  Paperclip,
  Smile,
  ImageIcon,
  ArrowLeft,
  Plus,
  Star,
  MapPin,
} from "lucide-react"
import Link from "next/link"
import { Header } from "@/components/header"
import { useStore } from "@/lib/store"

const mockConversations = [
  {
    id: 1,
    name: "TechSupply Co",
    type: "supplier",
    avatar: "/placeholder.svg?height=40&width=40",
    lastMessage: "Parfait ! Je peux vous faire une remise sur les gros volumes.",
    timestamp: "Il y a 5 min",
    unread: 2,
    online: true,
    rating: 4.8,
    location: "Paris, France",
    verified: true,
  },
  {
    id: 2,
    name: "SportGear Ltd",
    type: "supplier",
    avatar: "/placeholder.svg?height=40&width=40",
    lastMessage: "Les nouvelles chaussures arrivent la semaine prochaine",
    timestamp: "Il y a 1h",
    unread: 0,
    online: false,
    rating: 4.6,
    location: "Lyon, France",
    verified: true,
  },
  {
    id: 3,
    name: "AudioTech",
    type: "supplier",
    avatar: "/placeholder.svg?height=40&width=40",
    lastMessage: "Voici les spécifications techniques que vous avez demandées",
    timestamp: "Il y a 3h",
    unread: 1,
    online: true,
    rating: 4.7,
    location: "Marseille, France",
    verified: false,
  },
  {
    id: 4,
    name: "ElectroShop",
    type: "buyer",
    avatar: "/placeholder.svg?height=40&width=40",
    lastMessage: "Merci pour la livraison rapide !",
    timestamp: "Hier",
    unread: 0,
    online: false,
    rating: 4.9,
    location: "Nice, France",
    verified: true,
  },
]

const mockMessages = [
  {
    id: 1,
    sender: "other",
    content: "Bonjour ! J'ai vu que vous étiez intéressé par nos smartphones Samsung.",
    timestamp: "14:30",
    type: "text",
    read: true,
  },
  {
    id: 2,
    sender: "me",
    content: "Oui, exactement ! Pouvez-vous me donner plus d'informations sur les prix pour des commandes en gros ?",
    timestamp: "14:32",
    type: "text",
    read: true,
  },
  {
    id: 3,
    sender: "other",
    content: "Bien sûr ! Pour des commandes de plus de 10 unités, je peux vous proposer une remise de 15%.",
    timestamp: "14:35",
    type: "text",
    read: true,
  },
  {
    id: 4,
    sender: "me",
    content: "C'est intéressant ! Et pour 50 unités ?",
    timestamp: "14:36",
    type: "text",
    read: true,
  },
  {
    id: 5,
    sender: "other",
    content: "Pour 50 unités, je peux monter à 25% de remise. Voici notre catalogue complet :",
    timestamp: "14:38",
    type: "text",
    read: true,
  },
  {
    id: 6,
    sender: "other",
    content: "catalogue-smartphones-2024.pdf",
    timestamp: "14:38",
    type: "file",
    read: true,
  },
  {
    id: 7,
    sender: "me",
    content: "Parfait ! Je vais étudier ça et revenir vers vous. Merci !",
    timestamp: "14:45",
    type: "text",
    read: true,
  },
  {
    id: 8,
    sender: "other",
    content: "Parfait ! Je peux vous faire une remise sur les gros volumes.",
    timestamp: "15:20",
    type: "text",
    read: false,
  },
]

export default function ChatPage() {
  const { addNotification } = useStore()
  const [selectedConversation, setSelectedConversation] = useState(mockConversations[0])
  const [newMessage, setNewMessage] = useState("")
  const [searchTerm, setSearchTerm] = useState("")
  const [messages, setMessages] = useState(mockMessages)
  const [showNewChat, setShowNewChat] = useState(false)
  const messagesEndRef = useRef<HTMLDivElement>(null)

  const scrollToBottom = () => {
    messagesEndRef.current?.scrollIntoView({ behavior: "smooth" })
  }

  useEffect(() => {
    scrollToBottom()
  }, [messages])

  const handleSendMessage = (e: React.FormEvent) => {
    e.preventDefault()
    if (newMessage.trim()) {
      const message = {
        id: Date.now(),
        sender: "me" as const,
        content: newMessage,
        timestamp: new Date().toLocaleTimeString("fr-FR", { hour: "2-digit", minute: "2-digit" }),
        type: "text" as const,
        read: true,
      }

      setMessages([...messages, message])
      setNewMessage("")

      // Simulate response after 2 seconds
      setTimeout(() => {
        const response = {
          id: Date.now() + 1,
          sender: "other" as const,
          content: "Merci pour votre message ! Je vais vous répondre dans les plus brefs délais.",
          timestamp: new Date().toLocaleTimeString("fr-FR", { hour: "2-digit", minute: "2-digit" }),
          type: "text" as const,
          read: false,
        }
        setMessages((prev) => [...prev, response])

        addNotification({
          type: "info",
          title: "Nouveau message",
          message: `${selectedConversation.name} vous a répondu`,
        })
      }, 2000)
    }
  }

  const filteredConversations = mockConversations.filter((conv) =>
    conv.name.toLowerCase().includes(searchTerm.toLowerCase()),
  )

  const handleStartNewChat = (supplierName: string) => {
    addNotification({
      type: "success",
      title: "Nouvelle conversation",
      message: `Conversation démarrée avec ${supplierName}`,
    })
    setShowNewChat(false)
  }

  return (
    <div className="min-h-screen bg-gray-50">
      <Header />

      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div className="mb-6">
          <Link href="/marketplace" className="inline-flex items-center text-blue-600 hover:text-blue-700">
            <ArrowLeft className="h-4 w-4 mr-2" />
            Retour à la marketplace
          </Link>
        </div>

        <div className="grid grid-cols-1 lg:grid-cols-4 gap-6 h-[calc(100vh-200px)]">
          {/* Conversations List */}
          <Card className="lg:col-span-1">
            <CardHeader>
              <div className="flex justify-between items-center">
                <CardTitle>Messages</CardTitle>
                <Button size="sm" onClick={() => setShowNewChat(true)}>
                  <Plus className="h-4 w-4" />
                </Button>
              </div>
              <div className="relative">
                <Search className="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 h-4 w-4" />
                <Input
                  placeholder="Rechercher une conversation..."
                  className="pl-10"
                  value={searchTerm}
                  onChange={(e) => setSearchTerm(e.target.value)}
                />
              </div>
            </CardHeader>
            <CardContent className="p-0">
              <div className="space-y-1 max-h-96 overflow-y-auto">
                {filteredConversations.map((conversation) => (
                  <div
                    key={conversation.id}
                    className={`p-4 cursor-pointer hover:bg-gray-50 border-l-4 transition-colors ${
                      selectedConversation.id === conversation.id ? "border-blue-500 bg-blue-50" : "border-transparent"
                    }`}
                    onClick={() => setSelectedConversation(conversation)}
                  >
                    <div className="flex items-center space-x-3">
                      <div className="relative">
                        <Avatar>
                          <AvatarImage src={conversation.avatar || "/placeholder.svg"} />
                          <AvatarFallback>{conversation.name.substring(0, 2).toUpperCase()}</AvatarFallback>
                        </Avatar>
                        {conversation.online && (
                          <div className="absolute -bottom-1 -right-1 w-3 h-3 bg-green-500 rounded-full border-2 border-white"></div>
                        )}
                      </div>
                      <div className="flex-1 min-w-0">
                        <div className="flex justify-between items-start">
                          <div>
                            <div className="flex items-center gap-2">
                              <p className="font-medium text-sm truncate">{conversation.name}</p>
                              {conversation.verified && <div className="w-2 h-2 bg-blue-500 rounded-full"></div>}
                            </div>
                            <div className="flex items-center gap-2 mt-1">
                              <Badge
                                variant="outline"
                                className={`text-xs ${
                                  conversation.type === "supplier"
                                    ? "text-green-600 border-green-200"
                                    : "text-blue-600 border-blue-200"
                                }`}
                              >
                                {conversation.type === "supplier" ? "Fournisseur" : "Acheteur"}
                              </Badge>
                              <div className="flex items-center text-xs text-gray-500">
                                <Star className="h-3 w-3 mr-1 fill-yellow-400 text-yellow-400" />
                                {conversation.rating}
                              </div>
                            </div>
                          </div>
                          <div className="text-right">
                            <p className="text-xs text-gray-500">{conversation.timestamp}</p>
                            {conversation.unread > 0 && (
                              <Badge className="bg-red-500 text-white text-xs mt-1">{conversation.unread}</Badge>
                            )}
                          </div>
                        </div>
                        <p className="text-sm text-gray-600 truncate mt-1">{conversation.lastMessage}</p>
                        <div className="flex items-center text-xs text-gray-500 mt-1">
                          <MapPin className="h-3 w-3 mr-1" />
                          {conversation.location}
                        </div>
                      </div>
                    </div>
                  </div>
                ))}
              </div>
            </CardContent>
          </Card>

          {/* Chat Area */}
          <Card className="lg:col-span-3 flex flex-col">
            {/* Chat Header */}
            <CardHeader className="border-b">
              <div className="flex justify-between items-center">
                <div className="flex items-center space-x-3">
                  <div className="relative">
                    <Avatar>
                      <AvatarImage src={selectedConversation.avatar || "/placeholder.svg"} />
                      <AvatarFallback>{selectedConversation.name.substring(0, 2).toUpperCase()}</AvatarFallback>
                    </Avatar>
                    {selectedConversation.online && (
                      <div className="absolute -bottom-1 -right-1 w-3 h-3 bg-green-500 rounded-full border-2 border-white"></div>
                    )}
                  </div>
                  <div>
                    <div className="flex items-center gap-2">
                      <h3 className="font-semibold">{selectedConversation.name}</h3>
                      {selectedConversation.verified && (
                        <Badge className="bg-green-100 text-green-800 text-xs">Vérifié</Badge>
                      )}
                    </div>
                    <div className="flex items-center gap-4 text-sm text-gray-600">
                      <span>{selectedConversation.online ? "En ligne" : "Hors ligne"}</span>
                      <div className="flex items-center">
                        <Star className="h-3 w-3 mr-1 fill-yellow-400 text-yellow-400" />
                        {selectedConversation.rating}
                      </div>
                      <div className="flex items-center">
                        <MapPin className="h-3 w-3 mr-1" />
                        {selectedConversation.location}
                      </div>
                    </div>
                  </div>
                </div>
                <div className="flex items-center space-x-2">
                  <Button variant="outline" size="sm">
                    <Phone className="h-4 w-4" />
                  </Button>
                  <Button variant="outline" size="sm">
                    <Video className="h-4 w-4" />
                  </Button>
                  <Button variant="outline" size="sm">
                    <MoreVertical className="h-4 w-4" />
                  </Button>
                </div>
              </div>
            </CardHeader>

            {/* Messages */}
            <CardContent className="flex-1 overflow-y-auto p-4 space-y-4">
              {messages.map((message) => (
                <div key={message.id} className={`flex ${message.sender === "me" ? "justify-end" : "justify-start"}`}>
                  <div
                    className={`max-w-xs lg:max-w-md px-4 py-2 rounded-lg ${
                      message.sender === "me" ? "bg-blue-600 text-white" : "bg-gray-200 text-gray-900"
                    }`}
                  >
                    {message.type === "file" ? (
                      <div className="flex items-center space-x-2">
                        <Paperclip className="h-4 w-4" />
                        <span className="text-sm underline cursor-pointer">{message.content}</span>
                      </div>
                    ) : (
                      <p className="text-sm">{message.content}</p>
                    )}
                    <div className="flex justify-between items-center mt-1">
                      <p className={`text-xs ${message.sender === "me" ? "text-blue-100" : "text-gray-500"}`}>
                        {message.timestamp}
                      </p>
                      {message.sender === "me" && (
                        <span className={`text-xs ${message.read ? "text-blue-200" : "text-blue-300"}`}>
                          {message.read ? "Lu" : "Envoyé"}
                        </span>
                      )}
                    </div>
                  </div>
                </div>
              ))}
              <div ref={messagesEndRef} />
            </CardContent>

            {/* Message Input */}
            <div className="border-t p-4">
              <form onSubmit={handleSendMessage} className="flex items-center space-x-2">
                <Button type="button" variant="outline" size="sm">
                  <Paperclip className="h-4 w-4" />
                </Button>
                <Button type="button" variant="outline" size="sm">
                  <ImageIcon className="h-4 w-4" />
                </Button>
                <Input
                  placeholder="Tapez votre message..."
                  value={newMessage}
                  onChange={(e) => setNewMessage(e.target.value)}
                  className="flex-1"
                />
                <Button type="button" variant="outline" size="sm">
                  <Smile className="h-4 w-4" />
                </Button>
                <Button type="submit" disabled={!newMessage.trim()}>
                  <Send className="h-4 w-4" />
                </Button>
              </form>
              <div className="mt-2 text-xs text-gray-500">
                Appuyez sur Entrée pour envoyer, Shift+Entrée pour une nouvelle ligne
              </div>
            </div>
          </Card>
        </div>

        {/* New Chat Modal */}
        {showNewChat && (
          <div className="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50">
            <Card className="w-full max-w-md">
              <CardHeader>
                <div className="flex justify-between items-center">
                  <CardTitle>Nouvelle conversation</CardTitle>
                  <Button variant="ghost" onClick={() => setShowNewChat(false)}>
                    ✕
                  </Button>
                </div>
              </CardHeader>
              <CardContent className="space-y-4">
                <div>
                  <label className="text-sm font-medium">Rechercher un fournisseur</label>
                  <Input placeholder="Nom du fournisseur..." className="mt-1" />
                </div>
                <div className="space-y-2">
                  <p className="text-sm font-medium">Fournisseurs suggérés</p>
                  {mockConversations
                    .filter((c) => c.type === "supplier")
                    .slice(0, 3)
                    .map((supplier) => (
                      <div
                        key={supplier.id}
                        className="flex items-center justify-between p-3 border rounded-lg hover:bg-gray-50 cursor-pointer"
                        onClick={() => handleStartNewChat(supplier.name)}
                      >
                        <div className="flex items-center space-x-3">
                          <Avatar className="h-8 w-8">
                            <AvatarImage src={supplier.avatar || "/placeholder.svg"} />
                            <AvatarFallback>{supplier.name.substring(0, 2)}</AvatarFallback>
                          </Avatar>
                          <div>
                            <p className="font-medium text-sm">{supplier.name}</p>
                            <div className="flex items-center text-xs text-gray-500">
                              <Star className="h-3 w-3 mr-1 fill-yellow-400 text-yellow-400" />
                              {supplier.rating}
                            </div>
                          </div>
                        </div>
                        <Button size="sm">Contacter</Button>
                      </div>
                    ))}
                </div>
              </CardContent>
            </Card>
          </div>
        )}
      </div>
    </div>
  )
}
