import { Button } from "@/components/ui/button"
import { Card, CardContent } from "@/components/ui/card"
import { Badge } from "@/components/ui/badge"
import { Users, Target, Award, Globe, ArrowRight, CheckCircle } from "lucide-react"
import Link from "next/link"
import Image from "next/image"

const features = [
  {
    icon: Users,
    title: "Communauté active",
    description: "Plus de 17,500 vendeurs et fournisseurs font confiance à notre plateforme",
  },
  {
    icon: Target,
    title: "Ciblage précis",
    description: "Trouvez exactement les produits et partenaires qui correspondent à vos besoins",
  },
  {
    icon: Award,
    title: "Qualité garantie",
    description: "Système de vérification KYC et notation pour assurer la fiabilité",
  },
  {
    icon: Globe,
    title: "Portée internationale",
    description: "Connectez-vous avec des partenaires dans le monde entier",
  },
]

const team = [
  {
    name: "Sophie Martin",
    role: "CEO & Fondatrice",
    image: "/placeholder.svg?height=200&width=200",
    description: "15 ans d'expérience dans le e-commerce et les marketplaces",
  },
  {
    name: "Thomas Dubois",
    role: "CTO",
    image: "/placeholder.svg?height=200&width=200",
    description: "Expert en architecture logicielle et systèmes distribués",
  },
  {
    name: "Marie Leroy",
    role: "Head of Business",
    image: "/placeholder.svg?height=200&width=200",
    description: "Spécialiste en développement commercial et partenariats",
  },
]

const milestones = [
  { year: "2019", title: "Création de Linkmarket", description: "Lancement de la plateforme avec 50 fournisseurs" },
  { year: "2020", title: "Expansion européenne", description: "Ouverture aux marchés belge et suisse" },
  { year: "2021", title: "10,000 utilisateurs", description: "Franchissement du cap des 10,000 utilisateurs actifs" },
  { year: "2022", title: "Levée de fonds", description: "Série A de 5M€ pour accélérer la croissance" },
  { year: "2023", title: "IA et automatisation", description: "Intégration d'outils IA pour optimiser les matchings" },
  { year: "2024", title: "50,000 produits", description: "Plus de 50,000 produits disponibles sur la plateforme" },
]

export default function AboutPage() {
  return (
    <div className="min-h-screen bg-gray-50">
      {/* Header */}
      <header className="bg-white shadow-sm border-b">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="flex justify-between items-center h-16">
            <div className="flex items-center space-x-4">
              <Link href="/" className="text-2xl font-bold text-blue-600">
                Linkmarket
              </Link>
              <nav className="hidden md:flex space-x-6">
                <Link href="/marketplace" className="text-gray-600 hover:text-blue-600">
                  Marketplace
                </Link>
                <Link href="/suppliers" className="text-gray-600 hover:text-blue-600">
                  Fournisseurs
                </Link>
                <Link href="/about" className="text-blue-600 font-medium">
                  À propos
                </Link>
              </nav>
            </div>
            <div className="flex items-center space-x-4">
              <Link href="/auth/login">
                <Button variant="outline">Connexion</Button>
              </Link>
              <Link href="/auth/register">
                <Button>S'inscrire</Button>
              </Link>
            </div>
          </div>
        </div>
      </header>

      {/* Hero Section */}
      <section className="bg-gradient-to-r from-blue-600 to-purple-600 text-white py-20">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
          <h1 className="text-4xl md:text-6xl font-bold mb-6">À propos de Linkmarket</h1>
          <p className="text-xl md:text-2xl mb-8 max-w-3xl mx-auto">
            Nous révolutionnons le commerce B2B en créant des connexions authentiques entre vendeurs et fournisseurs
          </p>
          <Badge className="bg-white text-blue-600 text-lg px-6 py-2">Depuis 2019 • Plus de 100,000 transactions</Badge>
        </div>
      </section>

      {/* Mission Section */}
      <section className="py-16 bg-white">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
            <div>
              <h2 className="text-3xl font-bold mb-6">Notre mission</h2>
              <p className="text-lg text-gray-700 mb-6">
                Linkmarket a été créé avec une vision simple : démocratiser l'accès aux produits de qualité en
                connectant directement les vendeurs avec les fournisseurs, sans intermédiaires inutiles.
              </p>
              <p className="text-lg text-gray-700 mb-8">
                Nous croyons que chaque entrepreneur mérite d'avoir accès aux meilleures opportunités commerciales, peu
                importe sa taille ou sa localisation.
              </p>
              <div className="space-y-4">
                <div className="flex items-center">
                  <CheckCircle className="h-6 w-6 text-green-600 mr-3" />
                  <span>Transparence totale dans les transactions</span>
                </div>
                <div className="flex items-center">
                  <CheckCircle className="h-6 w-6 text-green-600 mr-3" />
                  <span>Outils de communication intégrés</span>
                </div>
                <div className="flex items-center">
                  <CheckCircle className="h-6 w-6 text-green-600 mr-3" />
                  <span>Système de notation et d'avis fiable</span>
                </div>
                <div className="flex items-center">
                  <CheckCircle className="h-6 w-6 text-green-600 mr-3" />
                  <span>Support client dédié</span>
                </div>
              </div>
            </div>
            <div>
              <Image
                src="/placeholder.svg?height=400&width=600"
                alt="Notre mission"
                width={600}
                height={400}
                className="rounded-lg shadow-lg"
              />
            </div>
          </div>
        </div>
      </section>

      {/* Features Section */}
      <section className="py-16 bg-gray-50">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="text-center mb-12">
            <h2 className="text-3xl font-bold mb-4">Pourquoi choisir Linkmarket ?</h2>
            <p className="text-xl text-gray-600 max-w-3xl mx-auto">
              Notre plateforme offre des fonctionnalités uniques pour optimiser vos relations commerciales
            </p>
          </div>
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
            {features.map((feature, index) => (
              <Card key={index} className="text-center hover:shadow-lg transition-shadow">
                <CardContent className="p-6">
                  <feature.icon className="h-12 w-12 text-blue-600 mx-auto mb-4" />
                  <h3 className="text-xl font-semibold mb-3">{feature.title}</h3>
                  <p className="text-gray-600">{feature.description}</p>
                </CardContent>
              </Card>
            ))}
          </div>
        </div>
      </section>

      {/* Timeline Section */}
      <section className="py-16 bg-white">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="text-center mb-12">
            <h2 className="text-3xl font-bold mb-4">Notre parcours</h2>
            <p className="text-xl text-gray-600">Les étapes clés de notre développement</p>
          </div>
          <div className="relative">
            <div className="absolute left-1/2 transform -translate-x-1/2 w-1 h-full bg-blue-200"></div>
            <div className="space-y-12">
              {milestones.map((milestone, index) => (
                <div key={index} className={`flex items-center ${index % 2 === 0 ? "flex-row" : "flex-row-reverse"}`}>
                  <div className={`w-1/2 ${index % 2 === 0 ? "pr-8 text-right" : "pl-8"}`}>
                    <Card>
                      <CardContent className="p-6">
                        <Badge className="mb-3">{milestone.year}</Badge>
                        <h3 className="text-xl font-semibold mb-2">{milestone.title}</h3>
                        <p className="text-gray-600">{milestone.description}</p>
                      </CardContent>
                    </Card>
                  </div>
                  <div className="relative z-10">
                    <div className="w-4 h-4 bg-blue-600 rounded-full border-4 border-white shadow"></div>
                  </div>
                  <div className="w-1/2"></div>
                </div>
              ))}
            </div>
          </div>
        </div>
      </section>

      {/* Team Section */}
      <section className="py-16 bg-gray-50">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="text-center mb-12">
            <h2 className="text-3xl font-bold mb-4">Notre équipe</h2>
            <p className="text-xl text-gray-600">Les visionnaires derrière Linkmarket</p>
          </div>
          <div className="grid grid-cols-1 md:grid-cols-3 gap-8">
            {team.map((member, index) => (
              <Card key={index} className="text-center hover:shadow-lg transition-shadow">
                <CardContent className="p-6">
                  <Image
                    src={member.image || "/placeholder.svg"}
                    alt={member.name}
                    width={150}
                    height={150}
                    className="rounded-full mx-auto mb-4"
                  />
                  <h3 className="text-xl font-semibold mb-1">{member.name}</h3>
                  <p className="text-blue-600 font-medium mb-3">{member.role}</p>
                  <p className="text-gray-600">{member.description}</p>
                </CardContent>
              </Card>
            ))}
          </div>
        </div>
      </section>

      {/* Values Section */}
      <section className="py-16 bg-white">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="text-center mb-12">
            <h2 className="text-3xl font-bold mb-4">Nos valeurs</h2>
            <p className="text-xl text-gray-600">Les principes qui guident notre action quotidienne</p>
          </div>
          <div className="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div className="text-center">
              <div className="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <span className="text-2xl">🤝</span>
              </div>
              <h3 className="text-xl font-semibold mb-3">Confiance</h3>
              <p className="text-gray-600">
                Nous construisons des relations durables basées sur la transparence et la fiabilité
              </p>
            </div>
            <div className="text-center">
              <div className="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <span className="text-2xl">🚀</span>
              </div>
              <h3 className="text-xl font-semibold mb-3">Innovation</h3>
              <p className="text-gray-600">Nous innovons constamment pour améliorer l'expérience de nos utilisateurs</p>
            </div>
            <div className="text-center">
              <div className="w-16 h-16 bg-purple-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <span className="text-2xl">🌍</span>
              </div>
              <h3 className="text-xl font-semibold mb-3">Accessibilité</h3>
              <p className="text-gray-600">
                Nous démocratisons l'accès au commerce international pour tous les entrepreneurs
              </p>
            </div>
          </div>
        </div>
      </section>

      {/* CTA Section */}
      <section className="py-16 bg-blue-600 text-white">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
          <h2 className="text-3xl font-bold mb-6">Rejoignez l'aventure Linkmarket</h2>
          <p className="text-xl mb-8 max-w-2xl mx-auto">
            Que vous soyez vendeur ou fournisseur, notre plateforme vous attend pour développer votre business
          </p>
          <div className="flex flex-col sm:flex-row gap-4 justify-center">
            <Link href="/auth/register?type=seller">
              <Button size="lg" variant="secondary" className="w-full sm:w-auto">
                Devenir Vendeur
                <ArrowRight className="ml-2 h-5 w-5" />
              </Button>
            </Link>
            <Link href="/auth/register?type=supplier">
              <Button
                size="lg"
                variant="outline"
                className="w-full sm:w-auto text-white border-white hover:bg-white hover:text-blue-600"
              >
                Devenir Fournisseur
                <ArrowRight className="ml-2 h-5 w-5" />
              </Button>
            </Link>
          </div>
        </div>
      </section>

      {/* Footer */}
      <footer className="bg-gray-800 text-white py-12">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="grid grid-cols-1 md:grid-cols-4 gap-8">
            <div>
              <h3 className="text-xl font-bold mb-4">Linkmarket</h3>
              <p className="text-gray-300">
                La marketplace collaborative qui connecte vendeurs et fournisseurs pour un commerce plus efficace.
              </p>
            </div>
            <div>
              <h4 className="font-semibold mb-4">Liens rapides</h4>
              <ul className="space-y-2 text-gray-300">
                <li>
                  <Link href="/marketplace" className="hover:text-white">
                    Marketplace
                  </Link>
                </li>
                <li>
                  <Link href="/suppliers" className="hover:text-white">
                    Fournisseurs
                  </Link>
                </li>
                <li>
                  <Link href="/help" className="hover:text-white">
                    Aide
                  </Link>
                </li>
                <li>
                  <Link href="/contact" className="hover:text-white">
                    Contact
                  </Link>
                </li>
              </ul>
            </div>
            <div>
              <h4 className="font-semibold mb-4">Pour les vendeurs</h4>
              <ul className="space-y-2 text-gray-300">
                <li>
                  <Link href="/dashboard/seller" className="hover:text-white">
                    Dashboard
                  </Link>
                </li>
                <li>
                  <Link href="/dashboard/seller/orders" className="hover:text-white">
                    Commandes
                  </Link>
                </li>
                <li>
                  <Link href="/dashboard/seller/analytics" className="hover:text-white">
                    Analyses
                  </Link>
                </li>
              </ul>
            </div>
            <div>
              <h4 className="font-semibold mb-4">Pour les fournisseurs</h4>
              <ul className="space-y-2 text-gray-300">
                <li>
                  <Link href="/dashboard/supplier" className="hover:text-white">
                    Dashboard
                  </Link>
                </li>
                <li>
                  <Link href="/dashboard/supplier/products" className="hover:text-white">
                    Produits
                  </Link>
                </li>
                <li>
                  <Link href="/dashboard/supplier/orders" className="hover:text-white">
                    Commandes
                  </Link>
                </li>
              </ul>
            </div>
          </div>
          <div className="border-t border-gray-700 mt-8 pt-8 text-center text-gray-300">
            <p>&copy; 2024 Linkmarket. Tous droits réservés.</p>
          </div>
        </div>
      </footer>
    </div>
  )
}
