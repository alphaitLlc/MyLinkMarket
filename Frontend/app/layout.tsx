import type React from "react"
import type { Metadata } from "next"
import { Inter } from "next/font/google"
import "./globals.css"
import { NotificationSystem } from "@/components/notifications"
import { QuickOrderWidget } from "@/components/quick-order"
import { OnboardingChatbot } from "@/components/onboarding-chatbot"
import { ThemeProvider } from "@/contexts/ThemeContext"

const inter = Inter({ subsets: ["latin"] })

export const metadata: Metadata = {
  title: "Linkmarket - Marketplace B2B",
  description: "Plateforme de mise en relation entre vendeurs et fournisseurs",
    generator: 'v0.dev'
}

export default function RootLayout({
  children,
}: {
  children: React.ReactNode
}) {
  return (
    <html lang="fr" suppressHydrationWarning>
      <body className={`${inter.className} bg-background text-foreground`}>
        <ThemeProvider>
          {children}
          <NotificationSystem />
          <QuickOrderWidget />
          <OnboardingChatbot />
        </ThemeProvider>
      </body>
    </html>
  )
}
