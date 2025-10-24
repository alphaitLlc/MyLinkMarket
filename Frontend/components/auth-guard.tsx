"use client"

import type React from "react"

import { useEffect } from "react"
import { useRouter } from "next/navigation"
import { useStore } from "@/lib/store"

interface AuthGuardProps {
  children: React.ReactNode
  requireAuth?: boolean
  redirectTo?: string
}

export function AuthGuard({ children, requireAuth = true, redirectTo = "/auth/login" }: AuthGuardProps) {
  const { isAuthenticated } = useStore()
  const router = useRouter()

  useEffect(() => {
    if (requireAuth && !isAuthenticated) {
      router.push(redirectTo)
    }
  }, [isAuthenticated, requireAuth, redirectTo, router])

  if (requireAuth && !isAuthenticated) {
    return null
  }

  return <>{children}</>
}
