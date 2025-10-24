"use client"

import type React from "react"

import { useState } from "react"
import { useRouter } from "next/navigation"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs"
import { Checkbox } from "@/components/ui/checkbox"
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select"
import { Textarea } from "@/components/ui/textarea"
import { Alert, AlertDescription } from "@/components/ui/alert"
import { ArrowLeft, Mail, Phone, User, Building, MapPin, Loader2 } from "lucide-react"
import Link from "next/link"
import { useSearchParams } from "next/navigation"
import { register as registerService } from "@/lib/services/auth"
import { useStore } from "@/lib/store"

export default function RegisterPage() {
  const router = useRouter()
  const searchParams = useSearchParams()
  const registerUser = useStore((state) => state.register)
  const defaultType = searchParams.get("type") || "seller"

  const [accountType, setAccountType] = useState(defaultType)
  const [step, setStep] = useState(1)
  const [isLoading, setIsLoading] = useState(false)
  const [error, setError] = useState("")
  const [formData, setFormData] = useState({
    email: "",
    phone: "",
    password: "",
    confirmPassword: "",
    firstName: "",
    lastName: "",
    companyName: "",
    businessType: "",
    address: "",
    city: "",
    country: "",
    description: "",
    acceptTerms: false,
    acceptMarketing: false,
  })

  const handleInputChange = (field: string, value: string | boolean) => {
    setFormData((prev) => ({ ...prev, [field]: value }))
    setError("")
  }

  const validateStep = (currentStep: number) => {
    switch (currentStep) {
      case 1:
        if (!formData.firstName || !formData.lastName || !formData.email || !formData.phone || !formData.password) {
          setError("Veuillez remplir tous les champs obligatoires")
          return false
        }
        if (formData.password !== formData.confirmPassword) {
          setError("Les mots de passe ne correspondent pas")
          return false
        }
        if (formData.password.length < 6) {
          setError("Le mot de passe doit contenir au moins 6 caractères")
          return false
        }
        break
      case 2:
        if (accountType === "supplier" && !formData.companyName) {
          setError("Le nom de l'entreprise est obligatoire pour les fournisseurs")
          return false
        }
        if (!formData.address || !formData.city || !formData.country) {
          setError("Veuillez remplir tous les champs d'adresse")
          return false
        }
        break
      case 3:
        if (!formData.acceptTerms) {
          setError("Vous devez accepter les conditions d'utilisation")
          return false
        }
        break
    }
    return true
  }

  const handleNext = () => {
    if (validateStep(step)) {
      setStep(step + 1)
    }
  }

  const handlePrevious = () => {
    if (step > 1) setStep(step - 1)
  }

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    if (!validateStep(3)) return

    setIsLoading(true)
    setError("")

    try {
      const result = await registerService({
        email: formData.email,
        password: formData.password,
        name: `${formData.firstName} ${formData.lastName}`,
        phone: formData.phone,
        accountType: accountType as 'seller' | 'supplier',
        companyName: formData.companyName,
        address: formData.address,
        city: formData.city,
        country: formData.country,
        description: formData.description
      });

      if (result.success) {
        // Rediriger vers le tableau de bord approprié en fonction du type de compte
        router.push(`/dashboard/${accountType}`);
      } else {
        setError(result.message || "Une erreur est survenue lors de l'inscription");
        
        // Afficher les erreurs de validation si elles existent
        if (result.errors) {
          const errorMessages = Object.values(result.errors).join('\n');
          setError(prev => prev ? `${prev}\n${errorMessages}` : errorMessages);
        }
      }
    } catch (error: any) {
      console.error('Registration error:', error);
      setError(error.message || "Une erreur inattendue est survenue. Veuillez réessayer.");
    } finally {
      setIsLoading(false);
    }
  }

  return (
    <div className="min-h-screen bg-gray-50 py-12">
      <div className="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="mb-8">
          <Link href="/" className="inline-flex items-center text-blue-600 hover:text-blue-700">
            <ArrowLeft className="h-4 w-4 mr-2" />
            Retour à l'accueil
          </Link>
        </div>

        <Card>
          <CardHeader className="text-center">
            <CardTitle className="text-2xl">Créer un compte Linkmarket</CardTitle>
            <CardDescription>Rejoignez notre marketplace collaborative</CardDescription>
          </CardHeader>
          <CardContent>
            {error && (
              <Alert className="mb-6" variant="destructive">
                <AlertDescription>{error}</AlertDescription>
              </Alert>
            )}

            {/* Type de compte */}
            <div className="mb-8">
              <Tabs value={accountType} onValueChange={setAccountType}>
                <TabsList className="grid w-full grid-cols-2">
                  <TabsTrigger value="seller">Vendeur</TabsTrigger>
                  <TabsTrigger value="supplier">Fournisseur</TabsTrigger>
                </TabsList>
                <TabsContent value="seller" className="mt-4">
                  <div className="text-center p-4 bg-blue-50 rounded-lg">
                    <User className="h-12 w-12 mx-auto mb-2 text-blue-600" />
                    <h3 className="font-semibold">Compte Vendeur</h3>
                    <p className="text-sm text-gray-600">Achetez des produits auprès de fournisseurs et revendez-les</p>
                  </div>
                </TabsContent>
                <TabsContent value="supplier" className="mt-4">
                  <div className="text-center p-4 bg-green-50 rounded-lg">
                    <Building className="h-12 w-12 mx-auto mb-2 text-green-600" />
                    <h3 className="font-semibold">Compte Fournisseur</h3>
                    <p className="text-sm text-gray-600">Mettez vos produits en ligne et vendez aux revendeurs</p>
                  </div>
                </TabsContent>
              </Tabs>
            </div>

            {/* Étapes d'inscription */}
            <div className="mb-8">
              <div className="flex items-center justify-between">
                {[1, 2, 3].map((stepNumber) => (
                  <div key={stepNumber} className="flex items-center">
                    <div
                      className={`w-8 h-8 rounded-full flex items-center justify-center text-sm font-medium ${
                        step >= stepNumber ? "bg-blue-600 text-white" : "bg-gray-200 text-gray-600"
                      }`}
                    >
                      {stepNumber}
                    </div>
                    {stepNumber < 3 && (
                      <div className={`w-16 h-1 mx-2 ${step > stepNumber ? "bg-blue-600" : "bg-gray-200"}`} />
                    )}
                  </div>
                ))}
              </div>
              <div className="flex justify-between mt-2 text-sm text-gray-600">
                <span>Informations</span>
                <span>Profil</span>
                <span>Vérification</span>
              </div>
            </div>

            <form onSubmit={handleSubmit}>
              {/* Étape 1: Informations de base */}
              {step === 1 && (
                <div className="space-y-4">
                  <div className="grid grid-cols-2 gap-4">
                    <div>
                      <Label htmlFor="firstName">Prénom *</Label>
                      <Input
                        id="firstName"
                        value={formData.firstName}
                        onChange={(e) => handleInputChange("firstName", e.target.value)}
                        required
                        disabled={isLoading}
                      />
                    </div>
                    <div>
                      <Label htmlFor="lastName">Nom *</Label>
                      <Input
                        id="lastName"
                        value={formData.lastName}
                        onChange={(e) => handleInputChange("lastName", e.target.value)}
                        required
                        disabled={isLoading}
                      />
                    </div>
                  </div>

                  <div>
                    <Label htmlFor="email">Email *</Label>
                    <div className="relative">
                      <Mail className="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 h-4 w-4" />
                      <Input
                        id="email"
                        type="email"
                        className="pl-10"
                        value={formData.email}
                        onChange={(e) => handleInputChange("email", e.target.value)}
                        required
                        disabled={isLoading}
                      />
                    </div>
                  </div>

                  <div>
                    <Label htmlFor="phone">Téléphone *</Label>
                    <div className="relative">
                      <Phone className="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 h-4 w-4" />
                      <Input
                        id="phone"
                        type="tel"
                        className="pl-10"
                        value={formData.phone}
                        onChange={(e) => handleInputChange("phone", e.target.value)}
                        required
                        disabled={isLoading}
                      />
                    </div>
                  </div>

                  <div>
                    <Label htmlFor="password">Mot de passe *</Label>
                    <Input
                      id="password"
                      type="password"
                      value={formData.password}
                      onChange={(e) => handleInputChange("password", e.target.value)}
                      required
                      disabled={isLoading}
                    />
                  </div>

                  <div>
                    <Label htmlFor="confirmPassword">Confirmer le mot de passe *</Label>
                    <Input
                      id="confirmPassword"
                      type="password"
                      value={formData.confirmPassword}
                      onChange={(e) => handleInputChange("confirmPassword", e.target.value)}
                      required
                      disabled={isLoading}
                    />
                  </div>
                </div>
              )}

              {/* Étape 2: Profil professionnel */}
              {step === 2 && (
                <div className="space-y-4">
                  {accountType === "supplier" && (
                    <>
                      <div>
                        <Label htmlFor="companyName">Nom de l'entreprise *</Label>
                        <Input
                          id="companyName"
                          value={formData.companyName}
                          onChange={(e) => handleInputChange("companyName", e.target.value)}
                          required
                          disabled={isLoading}
                        />
                      </div>

                      <div>
                        <Label htmlFor="businessType">Type d'activité</Label>
                        <Select
                          onValueChange={(value) => handleInputChange("businessType", value)}
                          disabled={isLoading}
                        >
                          <SelectTrigger>
                            <SelectValue placeholder="Sélectionnez votre activité" />
                          </SelectTrigger>
                          <SelectContent>
                            <SelectItem value="manufacturer">Fabricant</SelectItem>
                            <SelectItem value="wholesaler">Grossiste</SelectItem>
                            <SelectItem value="distributor">Distributeur</SelectItem>
                            <SelectItem value="importer">Importateur</SelectItem>
                          </SelectContent>
                        </Select>
                      </div>
                    </>
                  )}

                  <div>
                    <Label htmlFor="address">Adresse *</Label>
                    <div className="relative">
                      <MapPin className="absolute left-3 top-3 text-gray-400 h-4 w-4" />
                      <Textarea
                        id="address"
                        className="pl-10"
                        value={formData.address}
                        onChange={(e) => handleInputChange("address", e.target.value)}
                        required
                        disabled={isLoading}
                      />
                    </div>
                  </div>

                  <div className="grid grid-cols-2 gap-4">
                    <div>
                      <Label htmlFor="city">Ville *</Label>
                      <Input
                        id="city"
                        value={formData.city}
                        onChange={(e) => handleInputChange("city", e.target.value)}
                        required
                        disabled={isLoading}
                      />
                    </div>
                    <div>
                      <Label htmlFor="country">Pays *</Label>
                      <Select onValueChange={(value) => handleInputChange("country", value)} disabled={isLoading}>
                        <SelectTrigger>
                          <SelectValue placeholder="Sélectionnez votre pays" />
                        </SelectTrigger>
                        <SelectContent>
                          <SelectItem value="fr">France</SelectItem>
                          <SelectItem value="be">Belgique</SelectItem>
                          <SelectItem value="ch">Suisse</SelectItem>
                          <SelectItem value="ca">Canada</SelectItem>
                          <SelectItem value="ma">Maroc</SelectItem>
                          <SelectItem value="sn">Sénégal</SelectItem>
                          <SelectItem value="ci">Côte d'Ivoire</SelectItem>
                        </SelectContent>
                      </Select>
                    </div>
                  </div>

                  <div>
                    <Label htmlFor="description">Description de votre activité</Label>
                    <Textarea
                      id="description"
                      placeholder="Décrivez brièvement votre activité et vos produits..."
                      value={formData.description}
                      onChange={(e) => handleInputChange("description", e.target.value)}
                      disabled={isLoading}
                    />
                  </div>
                </div>
              )}

              {/* Étape 3: Vérification et conditions */}
              {step === 3 && (
                <div className="space-y-6">
                  <div className="bg-yellow-50 p-4 rounded-lg">
                    <h3 className="font-semibold text-yellow-800 mb-2">Vérification KYC</h3>
                    <p className="text-sm text-yellow-700">
                      {accountType === "supplier"
                        ? "En tant que fournisseur, vous devrez compléter une vérification KYC après l'inscription pour pouvoir vendre sur la plateforme."
                        : "Votre compte sera activé immédiatement après l'inscription."}
                    </p>
                  </div>

                  <div className="space-y-4">
                    <div className="flex items-start space-x-2">
                      <Checkbox
                        id="acceptTerms"
                        checked={formData.acceptTerms}
                        onCheckedChange={(checked) => handleInputChange("acceptTerms", checked as boolean)}
                        required
                        disabled={isLoading}
                      />
                      <Label htmlFor="acceptTerms" className="text-sm leading-5">
                        J'accepte les{" "}
                        <Link href="/terms" className="text-blue-600 hover:underline">
                          conditions d'utilisation
                        </Link>{" "}
                        et la{" "}
                        <Link href="/privacy" className="text-blue-600 hover:underline">
                          politique de confidentialité
                        </Link>
                      </Label>
                    </div>

                    <div className="flex items-start space-x-2">
                      <Checkbox
                        id="acceptMarketing"
                        checked={formData.acceptMarketing}
                        onCheckedChange={(checked) => handleInputChange("acceptMarketing", checked as boolean)}
                        disabled={isLoading}
                      />
                      <Label htmlFor="acceptMarketing" className="text-sm leading-5">
                        J'accepte de recevoir des communications marketing de Linkmarket
                      </Label>
                    </div>
                  </div>

                  <div className="bg-blue-50 p-4 rounded-lg">
                    <h3 className="font-semibold text-blue-800 mb-2">Récapitulatif</h3>
                    <div className="text-sm text-blue-700 space-y-1">
                      <p>
                        <strong>Type de compte:</strong> {accountType === "seller" ? "Vendeur" : "Fournisseur"}
                      </p>
                      <p>
                        <strong>Email:</strong> {formData.email}
                      </p>
                      <p>
                        <strong>Nom:</strong> {formData.firstName} {formData.lastName}
                      </p>
                      {formData.companyName && (
                        <p>
                          <strong>Entreprise:</strong> {formData.companyName}
                        </p>
                      )}
                    </div>
                  </div>
                </div>
              )}

              {/* Navigation */}
              <div className="flex justify-between mt-8">
                {step > 1 && (
                  <Button type="button" variant="outline" onClick={handlePrevious} disabled={isLoading}>
                    Précédent
                  </Button>
                )}
                {step < 3 ? (
                  <Button type="button" onClick={handleNext} className="ml-auto" disabled={isLoading}>
                    Suivant
                  </Button>
                ) : (
                  <Button type="submit" className="ml-auto" disabled={!formData.acceptTerms || isLoading}>
                    {isLoading && <Loader2 className="mr-2 h-4 w-4 animate-spin" />}
                    Créer mon compte
                  </Button>
                )}
              </div>
            </form>

            <div className="mt-6 text-center">
              <p className="text-sm text-gray-600">
                Vous avez déjà un compte ?{" "}
                <Link href="/auth/login" className="text-blue-600 hover:underline">
                  Se connecter
                </Link>
              </p>
            </div>
          </CardContent>
        </Card>
      </div>
    </div>
  )
}
