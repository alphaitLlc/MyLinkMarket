"use client"

interface Message {
  role: "user" | "assistant"
  content: string
  timestamp: Date
}

interface PremiumAIAssistantProps {
  onClose: () => void
}

export function
\
