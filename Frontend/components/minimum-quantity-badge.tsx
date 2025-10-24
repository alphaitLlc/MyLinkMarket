import { Badge } from "@/components/ui/badge"
import { Info } from "lucide-react"

interface MinimumQuantityBadgeProps {
  minQuantity: number
  currentQuantity: number
  supplierType?: "individual" | "business"
  variant?: "default" | "warning" | "error"
}

export function MinimumQuantityBadge({
  minQuantity,
  currentQuantity,
  supplierType,
  variant = "default",
}: MinimumQuantityBadgeProps) {
  if (minQuantity <= 1) return null

  const isViolation = currentQuantity < minQuantity
  const badgeVariant = variant === "default" ? (isViolation ? "destructive" : "secondary") : variant

  return (
    <div className="flex items-center space-x-2">
      <Badge variant={badgeVariant} className="text-xs">
        <Info className="h-3 w-3 mr-1" />
        Min: {minQuantity} unités
      </Badge>
      {supplierType === "business" && (
        <Badge variant="outline" className="text-xs">
          Fournisseur Pro
        </Badge>
      )}
      {isViolation && <span className="text-xs text-red-600 font-medium">Manque {minQuantity - currentQuantity}</span>}
    </div>
  )
}
