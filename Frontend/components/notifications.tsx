"use client"

import { useEffect, useState } from "react"
import { Card, CardContent } from "@/components/ui/card"
import { Button } from "@/components/ui/button"
import { X, CheckCircle, AlertCircle, Info, AlertTriangle } from "lucide-react"
import { useStore } from "@/lib/store"

export function NotificationSystem() {
  const { notifications, markNotificationAsRead } = useStore()
  const [visibleNotifications, setVisibleNotifications] = useState<any[]>([])

  useEffect(() => {
    // Show only the 3 most recent unread notifications
    const unreadNotifications = notifications.filter((n) => !n.read).slice(0, 3)
    setVisibleNotifications(unreadNotifications)
  }, [notifications])

  const getIcon = (type: string) => {
    switch (type) {
      case "success":
        return <CheckCircle className="h-5 w-5 text-green-600" />
      case "error":
        return <AlertCircle className="h-5 w-5 text-red-600" />
      case "warning":
        return <AlertTriangle className="h-5 w-5 text-yellow-600" />
      default:
        return <Info className="h-5 w-5 text-blue-600" />
    }
  }

  const getBorderColor = (type: string) => {
    switch (type) {
      case "success":
        return "border-l-green-500"
      case "error":
        return "border-l-red-500"
      case "warning":
        return "border-l-yellow-500"
      default:
        return "border-l-blue-500"
    }
  }

  const handleDismiss = (id: number) => {
    markNotificationAsRead(id)
    setVisibleNotifications((prev) => prev.filter((n) => n.id !== id))
  }

  if (visibleNotifications.length === 0) return null

  return (
    <div className="fixed top-20 right-4 z-50 space-y-2 w-80">
      {visibleNotifications.map((notification) => (
        <Card
          key={notification.id}
          className={`border-l-4 ${getBorderColor(notification.type)} shadow-lg animate-in slide-in-from-right`}
        >
          <CardContent className="p-4">
            <div className="flex items-start space-x-3">
              {getIcon(notification.type)}
              <div className="flex-1 min-w-0">
                <p className="font-medium text-sm">{notification.title}</p>
                <p className="text-sm text-gray-600 mt-1">{notification.message}</p>
                <p className="text-xs text-gray-500 mt-2">
                  {new Date(notification.timestamp).toLocaleTimeString("fr-FR", {
                    hour: "2-digit",
                    minute: "2-digit",
                  })}
                </p>
              </div>
              <Button variant="ghost" size="sm" className="h-6 w-6 p-0" onClick={() => handleDismiss(notification.id)}>
                <X className="h-4 w-4" />
              </Button>
            </div>
          </CardContent>
        </Card>
      ))}
    </div>
  )
}
