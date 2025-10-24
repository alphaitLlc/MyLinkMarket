"use client"

import { useState } from "react"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { Textarea } from "@/components/ui/textarea"
import { Switch } from "@/components/ui/switch"
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs"
import {
  ArrowLeft,
  Copy,
  Share2,
  Facebook,
  Twitter,
  Linkedin,
  Instagram,
  MessageCircle,
  Mail,
  QrCode,
  Download,
  ExternalLink,
  Smartphone,
  Monitor,
  Tablet,
  BarChart3,
  Eye,
  MousePointer,
  TrendingUp,
} from "lucide-react"
import Link from "next/link"
import { useParams } from "next/navigation"

export default function ShareFunnelPage() {
  const params = useParams()
  const funnelId = params.id as string

  // Données simulées du tunnel
  const [funnel] = useState({
    id: funnelId,
    name: "Promo Été 2024",
    slug: "promo-ete-2024",
    url: `https://linkmarket.com/f/promo-ete-2024`,
    qrCode: "/placeholder.svg?height=200&width=200",
    stats: {
      totalShares: 156,
      clicksFromShares: 1240,
      conversionsFromShares: 89,
      shareConversionRate: 7.18,
    },
  })

  const [shareSettings, setShareSettings] = useState({
    enableTracking: true,
    customMessage: "",
    utmSource: "",
    utmMedium: "",
    utmCampaign: "",
  })

  const [copiedUrl, setCopiedUrl] = useState(false)

  const socialPlatforms = [
    {
      name: "Facebook",
      icon: Facebook,
      color: "bg-blue-600",
      shareUrl: `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(funnel.url)}`,
    },
    {
      name: "Twitter",
      icon: Twitter,
      color: "bg-sky-500",
      shareUrl: `https://twitter.com/intent/tweet?url=${encodeURIComponent(funnel.url)}&text=${encodeURIComponent(`Découvrez ${funnel.name}`)}`,
    },
    {
      name: "LinkedIn",
      icon: Linkedin,
      color: "bg-blue-700",
      shareUrl: `https://www.linkedin.com/sharing/share-offsite/?url=${encodeURIComponent(funnel.url)}`,
    },
    {
      name: "Instagram",
      icon: Instagram,
      color: "bg-gradient-to-r from-purple-500 to-pink-500",
      shareUrl: "#", // Instagram ne permet pas le partage direct d'URL
    },
    {
      name: "WhatsApp",
      icon: MessageCircle,
      color: "bg-green-500",
      shareUrl: `https://wa.me/?text=${encodeURIComponent(`${funnel.name} - ${funnel.url}`)}`,
    },
    {
      name: "Email",
      icon: Mail,
      color: "bg-gray-600",
      shareUrl: `mailto:?subject=${encodeURIComponent(funnel.name)}&body=${encodeURIComponent(`Découvrez ${funnel.name}: ${funnel.url}`)}`,
    },
  ]

  const handleCopyUrl = async () => {
    try {
      await navigator.clipboard.writeText(funnel.url)
      setCopiedUrl(true)
      setTimeout(() => setCopiedUrl(false), 2000)
    } catch (err) {
      console.error("Erreur lors de la copie:", err)
    }
  }

  const handleSocialShare = (platform: (typeof socialPlatforms)[0]) => {
    if (platform.name === "Instagram") {
      // Pour Instagram, on copie juste l'URL
      handleCopyUrl()
      alert("URL copiée ! Collez-la dans votre story ou post Instagram.")
      return
    }

    window.open(platform.shareUrl, "_blank", "width=600,height=400")
  }

  const generateTrackingUrl = () => {
    const url = new URL(funnel.url)
    if (shareSettings.utmSource) url.searchParams.set("utm_source", shareSettings.utmSource)
    if (shareSettings.utmMedium) url.searchParams.set("utm_medium", shareSettings.utmMedium)
    if (shareSettings.utmCampaign) url.searchParams.set("utm_campaign", shareSettings.utmCampaign)
    return url.toString()
  }

  return (
    <div className="container mx-auto py-8">
      <div className="mb-8">
        <Link
          href="/dashboard/seller/funnels"
          className="inline-flex items-center text-blue-600 hover:text-blue-700 mb-4"
        >
          <ArrowLeft className="h-4 w-4 mr-2" />
          Retour aux tunnels
        </Link>

        <div className="flex justify-between items-center">
          <div>
            <h1 className="text-3xl font-bold">Partager le tunnel</h1>
            <p className="text-gray-500 mt-1">Partagez "{funnel.name}" sur vos réseaux et canaux préférés</p>
          </div>
          <Button variant="outline" onClick={() => window.open(funnel.url, "_blank")}>
            <ExternalLink className="h-4 w-4 mr-2" />
            Voir le tunnel
          </Button>
        </div>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-3 gap-8">
        {/* Colonne principale */}
        <div className="lg:col-span-2 space-y-6">
          <Tabs defaultValue="share" className="w-full">
            <TabsList className="grid w-full grid-cols-3">
              <TabsTrigger value="share">Partage</TabsTrigger>
              <TabsTrigger value="tracking">Suivi</TabsTrigger>
              <TabsTrigger value="embed">Intégration</TabsTrigger>
            </TabsList>

            <TabsContent value="share" className="space-y-6">
              {/* URL de partage */}
              <Card>
                <CardHeader>
                  <CardTitle className="flex items-center">
                    <Share2 className="h-5 w-5 mr-2" />
                    URL de partage
                  </CardTitle>
                </CardHeader>
                <CardContent className="space-y-4">
                  <div className="flex items-center space-x-2">
                    <Input value={funnel.url} readOnly className="flex-1" />
                    <Button onClick={handleCopyUrl} variant="outline">
                      <Copy className="h-4 w-4 mr-2" />
                      {copiedUrl ? "Copié !" : "Copier"}
                    </Button>
                  </div>

                  <div className="space-y-2">
                    <Label htmlFor="custom-message">Message personnalisé (optionnel)</Label>
                    <Textarea
                      id="custom-message"
                      placeholder="Ajoutez un message personnalisé pour accompagner le lien..."
                      value={shareSettings.customMessage}
                      onChange={(e) => setShareSettings({ ...shareSettings, customMessage: e.target.value })}
                      rows={3}
                    />
                  </div>
                </CardContent>
              </Card>

              {/* Réseaux sociaux */}
              <Card>
                <CardHeader>
                  <CardTitle>Partager sur les réseaux sociaux</CardTitle>
                </CardHeader>
                <CardContent>
                  <div className="grid grid-cols-2 md:grid-cols-3 gap-4">
                    {socialPlatforms.map((platform) => (
                      <Button
                        key={platform.name}
                        variant="outline"
                        className="h-auto flex-col py-4 space-y-2"
                        onClick={() => handleSocialShare(platform)}
                      >
                        <div className={`p-3 rounded-full ${platform.color} text-white`}>
                          <platform.icon className="h-6 w-6" />
                        </div>
                        <span>{platform.name}</span>
                      </Button>
                    ))}
                  </div>
                </CardContent>
              </Card>

              {/* QR Code */}
              <Card>
                <CardHeader>
                  <CardTitle className="flex items-center">
                    <QrCode className="h-5 w-5 mr-2" />
                    QR Code
                  </CardTitle>
                </CardHeader>
                <CardContent className="text-center space-y-4">
                  <div className="inline-block p-4 bg-white border rounded-lg">
                    <img src={funnel.qrCode || "/placeholder.svg"} alt="QR Code" className="w-48 h-48 mx-auto" />
                  </div>
                  <p className="text-sm text-gray-500">Scannez ce QR code pour accéder directement au tunnel</p>
                  <Button variant="outline">
                    <Download className="h-4 w-4 mr-2" />
                    Télécharger le QR Code
                  </Button>
                </CardContent>
              </Card>
            </TabsContent>

            <TabsContent value="tracking" className="space-y-6">
              <Card>
                <CardHeader>
                  <CardTitle>Paramètres de suivi</CardTitle>
                </CardHeader>
                <CardContent className="space-y-6">
                  <div className="flex items-center justify-between">
                    <div>
                      <Label className="text-base">Activer le suivi des partages</Label>
                      <p className="text-sm text-gray-500">Suivre les clics et conversions depuis les partages</p>
                    </div>
                    <Switch
                      checked={shareSettings.enableTracking}
                      onCheckedChange={(checked) => setShareSettings({ ...shareSettings, enableTracking: checked })}
                    />
                  </div>

                  {shareSettings.enableTracking && (
                    <div className="space-y-4 p-4 bg-gray-50 rounded-md">
                      <h4 className="font-medium">Paramètres UTM</h4>
                      <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div className="space-y-2">
                          <Label htmlFor="utm-source">Source UTM</Label>
                          <Input
                            id="utm-source"
                            placeholder="facebook, twitter, email..."
                            value={shareSettings.utmSource}
                            onChange={(e) => setShareSettings({ ...shareSettings, utmSource: e.target.value })}
                          />
                        </div>
                        <div className="space-y-2">
                          <Label htmlFor="utm-medium">Medium UTM</Label>
                          <Input
                            id="utm-medium"
                            placeholder="social, email, referral..."
                            value={shareSettings.utmMedium}
                            onChange={(e) => setShareSettings({ ...shareSettings, utmMedium: e.target.value })}
                          />
                        </div>
                        <div className="space-y-2">
                          <Label htmlFor="utm-campaign">Campagne UTM</Label>
                          <Input
                            id="utm-campaign"
                            placeholder="promo-ete-2024..."
                            value={shareSettings.utmCampaign}
                            onChange={(e) => setShareSettings({ ...shareSettings, utmCampaign: e.target.value })}
                          />
                        </div>
                      </div>

                      {(shareSettings.utmSource || shareSettings.utmMedium || shareSettings.utmCampaign) && (
                        <div className="space-y-2">
                          <Label>URL avec suivi</Label>
                          <div className="flex items-center space-x-2">
                            <Input value={generateTrackingUrl()} readOnly className="flex-1 text-sm" />
                            <Button
                              variant="outline"
                              size="sm"
                              onClick={() => navigator.clipboard.writeText(generateTrackingUrl())}
                            >
                              <Copy className="h-4 w-4" />
                            </Button>
                          </div>
                        </div>
                      )}
                    </div>
                  )}
                </CardContent>
              </Card>
            </TabsContent>

            <TabsContent value="embed" className="space-y-6">
              <Card>
                <CardHeader>
                  <CardTitle>Code d'intégration</CardTitle>
                </CardHeader>
                <CardContent className="space-y-4">
                  <div className="space-y-2">
                    <Label>Iframe</Label>
                    <Textarea
                      value={`<iframe src="${funnel.url}" width="100%" height="600" frameborder="0"></iframe>`}
                      readOnly
                      rows={3}
                      className="font-mono text-sm"
                    />
                  </div>

                  <div className="space-y-2">
                    <Label>Lien HTML</Label>
                    <Textarea
                      value={`<a href="${funnel.url}" target="_blank">${funnel.name}</a>`}
                      readOnly
                      rows={2}
                      className="font-mono text-sm"
                    />
                  </div>

                  <div className="space-y-2">
                    <Label>Bouton personnalisé</Label>
                    <Textarea
                      value={`<button onclick="window.open('${funnel.url}', '_blank')" style="background: #3b82f6; color: white; padding: 12px 24px; border: none; border-radius: 6px; cursor: pointer;">${funnel.name}</button>`}
                      readOnly
                      rows={3}
                      className="font-mono text-sm"
                    />
                  </div>
                </CardContent>
              </Card>

              <Card>
                <CardHeader>
                  <CardTitle>Aperçu responsive</CardTitle>
                </CardHeader>
                <CardContent>
                  <div className="flex justify-center space-x-4 mb-4">
                    <Button variant="outline" size="sm">
                      <Monitor className="h-4 w-4 mr-2" />
                      Desktop
                    </Button>
                    <Button variant="outline" size="sm">
                      <Tablet className="h-4 w-4 mr-2" />
                      Tablette
                    </Button>
                    <Button variant="outline" size="sm">
                      <Smartphone className="h-4 w-4 mr-2" />
                      Mobile
                    </Button>
                  </div>
                  <div className="border rounded-lg p-4 bg-gray-50">
                    <p className="text-center text-gray-500">Aperçu du tunnel sur différents appareils</p>
                  </div>
                </CardContent>
              </Card>
            </TabsContent>
          </Tabs>
        </div>

        {/* Sidebar avec statistiques */}
        <div className="space-y-6">
          <Card>
            <CardHeader>
              <CardTitle className="flex items-center">
                <BarChart3 className="h-5 w-5 mr-2" />
                Statistiques de partage
              </CardTitle>
            </CardHeader>
            <CardContent className="space-y-4">
              <div className="text-center p-4 bg-blue-50 rounded-lg">
                <p className="text-2xl font-bold text-blue-600">{funnel.stats.totalShares}</p>
                <p className="text-sm text-gray-500">Partages totaux</p>
              </div>

              <div className="grid grid-cols-2 gap-4">
                <div className="text-center p-3 bg-gray-50 rounded-md">
                  <div className="flex items-center justify-center mb-1">
                    <Eye className="h-4 w-4 text-gray-600 mr-1" />
                  </div>
                  <p className="text-lg font-bold">{funnel.stats.clicksFromShares.toLocaleString()}</p>
                  <p className="text-xs text-gray-500">Clics</p>
                </div>
                <div className="text-center p-3 bg-gray-50 rounded-md">
                  <div className="flex items-center justify-center mb-1">
                    <MousePointer className="h-4 w-4 text-gray-600 mr-1" />
                  </div>
                  <p className="text-lg font-bold">{funnel.stats.conversionsFromShares}</p>
                  <p className="text-xs text-gray-500">Conversions</p>
                </div>
              </div>

              <div className="text-center p-4 bg-green-50 rounded-lg">
                <div className="flex items-center justify-center mb-1">
                  <TrendingUp className="h-4 w-4 text-green-600 mr-1" />
                </div>
                <p className="text-2xl font-bold text-green-600">{funnel.stats.shareConversionRate}%</p>
                <p className="text-sm text-gray-500">Taux de conversion</p>
              </div>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle>Conseils de partage</CardTitle>
            </CardHeader>
            <CardContent className="space-y-3">
              <div className="p-3 bg-blue-50 rounded-md">
                <h4 className="font-medium text-blue-900 mb-1">📱 Réseaux sociaux</h4>
                <p className="text-sm text-blue-700">
                  Ajoutez une image accrocheuse et un message personnel pour augmenter l'engagement
                </p>
              </div>

              <div className="p-3 bg-green-50 rounded-md">
                <h4 className="font-medium text-green-900 mb-1">📧 Email</h4>
                <p className="text-sm text-green-700">
                  Personnalisez le sujet et ajoutez une valeur claire pour le destinataire
                </p>
              </div>

              <div className="p-3 bg-purple-50 rounded-md">
                <h4 className="font-medium text-purple-900 mb-1">🔗 Liens directs</h4>
                <p className="text-sm text-purple-700">
                  Utilisez des paramètres UTM pour suivre la performance de chaque canal
                </p>
              </div>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle>Actions rapides</CardTitle>
            </CardHeader>
            <CardContent className="space-y-3">
              <Button className="w-full" onClick={handleCopyUrl}>
                <Copy className="h-4 w-4 mr-2" />
                Copier l'URL
              </Button>

              <Button variant="outline" className="w-full" onClick={() => window.open(funnel.url, "_blank")}>
                <ExternalLink className="h-4 w-4 mr-2" />
                Ouvrir le tunnel
              </Button>

              <Link href={`/dashboard/seller/funnels/${funnelId}/edit`} className="block">
                <Button variant="outline" className="w-full">
                  Modifier le tunnel
                </Button>
              </Link>
            </CardContent>
          </Card>
        </div>
      </div>
    </div>
  )
}
