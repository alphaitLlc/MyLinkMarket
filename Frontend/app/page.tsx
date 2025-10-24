"use client"

import { Button } from "@/components/ui/button"
import { Card, CardContent } from "@/components/ui/card"
import { Badge } from "@/components/ui/badge"
import { Input } from "@/components/ui/input"
import { Search, Star, TrendingUp, Package, Users, MessageCircle } from "lucide-react"
import Link from "next/link"
import Image from "next/image"
import { Header } from "@/components/header"
import { useEffect } from "react"
import { useStore } from "@/lib/store"

const categories = [
  { name: "Électronique", icon: "📱", count: 1250 },
  { name: "Mode", icon: "👕", count: 890 },
  { name: "Maison", icon: "🏠", count: 650 },
  { name: "Sport", icon: "⚽", count: 420 },
  { name: "Beauté", icon: "💄", count: 380 },
  { name: "Voyage", icon: "✈️", count: 290 },
]

const stats = [
  { label: "Fournisseurs actifs", value: "2,500+", icon: Package },
  { label: "Vendeurs inscrits", value: "15,000+", icon: Users },
  { label: "Produits disponibles", value: "50,000+", icon: TrendingUp },
  { label: "Commandes traitées", value: "100,000+", icon: MessageCircle },
]

export default function HomePage() {
  const { products, fetchProducts, loading, error } = useStore()

  useEffect(() => {
    fetchProducts()
  }, [fetchProducts])

  return (
    <div className="min-h-screen bg-background">
      <Header />

      {/* Hero Section */}
      <section className="relative overflow-hidden bg-gradient-to-br from-primary/5 via-background to-secondary/10 py-20 md:py-32">
        <div className="absolute inset-0 opacity-10">
          <div className="absolute inset-0 bg-[url('/grid.svg')] [mask-image:linear-gradient(180deg,white,rgba(255,255,255,0))]"></div>
        </div>
        <div className="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
          <div className="inline-block px-4 py-2 rounded-full bg-primary/10 text-primary text-sm font-medium mb-6">
            🌟 La marketplace B2B de confiance
          </div>
          <h1 className="text-4xl md:text-6xl font-bold mb-6 bg-clip-text text-transparent bg-gradient-to-r from-primary to-primary/70">
            Connectez-vous avec les meilleurs fournisseurs
          </h1>
          <p className="text-xl md:text-2xl text-muted-foreground mb-10 max-w-3xl mx-auto leading-relaxed">
            Une plateforme complète pour trouver des produits de qualité, négocier les meilleurs prix et développer votre activité.
          </p>
          <div className="flex flex-col sm:flex-row gap-4 justify-center max-w-md mx-auto">
            <Link href="/auth/register?type=seller" className="w-full sm:w-auto">
              <Button size="lg" className="w-full bg-gradient-to-r from-primary to-primary/90 hover:from-primary/90 hover:to-primary/80 transition-all duration-300 transform hover:-translate-y-0.5 shadow-lg hover:shadow-primary/20">
                Commencer à vendre
              </Button>
            </Link>
            <Link href="/marketplace" className="w-full sm:w-auto">
              <Button size="lg" variant="outline" className="w-full border-2 border-primary/20 hover:border-primary/40 transition-colors duration-300">
                Explorer la marketplace
              </Button>
            </Link>
          </div>
          
          <div className="mt-16 relative max-w-3xl mx-auto bg-background/80 backdrop-blur-sm p-1 rounded-2xl shadow-xl border border-border/50">
            <div className="relative">
              <Search className="absolute left-4 top-1/2 transform -translate-y-1/2 h-5 w-5 text-muted-foreground" />
              <Input 
                placeholder="Rechercher des produits, fournisseurs..." 
                className="pl-12 pr-32 py-6 text-lg border-0 focus-visible:ring-2 focus-visible:ring-primary/30" 
              />
              <Link href="/marketplace" className="absolute right-2 top-1/2 transform -translate-y-1/2">
                <Button className="h-10 px-6 bg-gradient-to-r from-primary to-primary/90 hover:from-primary/90 hover:to-primary/80 transition-all duration-300">
                  Rechercher
                </Button>
              </Link>
            </div>
          </div>
        </div>
      </section>

      {/* Stats Section */}
      <section className="py-16 bg-muted/20">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="text-center max-w-3xl mx-auto mb-16">
            <h2 className="text-4xl font-bold mb-4">Une communauté en pleine croissance</h2>
            <p className="text-xl text-muted-foreground">Rejoignez des milliers de professionnels qui font confiance à notre plateforme</p>
          </div>
          <div className="grid md:grid-cols-2 lg:grid-cols-4 gap-8">
            {stats.map((stat, index) => {
              const Icon = stat.icon
              return (
                <div 
                  key={index} 
                  className="group relative overflow-hidden bg-card rounded-xl p-6 shadow-sm hover:shadow-lg transition-all duration-300 hover:-translate-y-1 border border-border/50"
                >
                  <div className="absolute inset-0 bg-gradient-to-br from-primary/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                  <div className="relative z-10">
                    <div className="w-16 h-16 bg-primary/10 rounded-xl flex items-center justify-center text-primary text-2xl mb-6 mx-auto group-hover:scale-110 transition-transform duration-300">
                      <Icon className="h-8 w-8" />
                    </div>
                    <h3 className="text-3xl font-bold mb-2 bg-gradient-to-r from-primary to-primary/70 bg-clip-text text-transparent">{stat.value}</h3>
                    <p className="text-muted-foreground text-lg">{stat.label}</p>
                  </div>
                </div>
              )
            })}
          </div>
        </div>
      </section>

      {/* Featured Products */}
      <section className="py-16 bg-background">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="text-center mb-16">
            <h2 className="text-4xl font-bold mb-4">Produits populaires</h2>
            <p className="text-xl text-muted-foreground max-w-2xl mx-auto">Découvrez nos produits les plus demandés par les professionnels</p>
          </div>
          
          {loading ? (
            <div className="text-center py-12">Chargement des produits...</div>
          ) : error ? (
            <div className="text-center text-red-500 py-12">Erreur: {error}</div>
          ) : (
            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
              {products.slice(0, 4).map((product) => (
                <div 
                  key={product.id} 
                  className="group relative bg-card rounded-2xl overflow-hidden shadow-sm hover:shadow-xl transition-all duration-300 hover:-translate-y-1 border border-border/50"
                >
                  <Link href={`/products/${product.id}`} className="block">
                    <div className="relative overflow-hidden">
                      <div className="aspect-square w-full bg-muted/20">
                        <Image
                          src={product.image}
                          alt={product.name}
                          width={400}
                          height={400}
                          className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                        />
                      </div>
                      {product.originalPrice > product.price && (
                        <div className="absolute top-3 right-3">
                          <Badge className="bg-red-500 hover:bg-red-600 text-white px-3 py-1 text-sm font-medium">
                            -{Math.round(((product.originalPrice - product.price) / product.originalPrice) * 100)}%
                          </Badge>
                        </div>
                      )}
                      <div className="absolute inset-0 bg-gradient-to-t from-black/40 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300 flex items-end p-4">
                        <Button 
                          className="w-full transform translate-y-2 group-hover:translate-y-0 opacity-0 group-hover:opacity-100 transition-all duration-300"
                          variant="default"
                          size="sm"
                        >
                          Voir les détails
                        </Button>
                      </div>
                    </div>
                    
                    <div className="p-5">
                      <div className="flex justify-between items-start mb-2">
                        <h3 className="font-semibold text-lg line-clamp-2 leading-tight">
                          {product.name}
                        </h3>
                        <div className="flex items-center space-x-1 bg-muted/50 px-2 py-1 rounded-full">
                          <Star className="h-4 w-4 fill-yellow-400 text-yellow-400" />
                          <span className="text-sm font-medium">{product.rating || 'N/A'}</span>
                        </div>
                      </div>
                      
                      <div className="mt-3">
                        <div className="flex items-baseline gap-2">
                          <span className="text-2xl font-bold text-foreground">{product.price}€</span>
                          {product.originalPrice > product.price && (
                            <span className="text-sm text-muted-foreground line-through">{product.originalPrice}€</span>
                          )}
                        </div>
                        
                        <div className="mt-3 flex items-center justify-between">
                          <div className="flex items-center space-x-2">
                            <div className="w-8 h-8 rounded-full bg-primary/10 flex items-center justify-center text-primary font-medium text-sm">
                              {product.supplier[0]?.toUpperCase()}
                            </div>
                            <span className="text-sm text-muted-foreground">{product.supplier}</span>
                          </div>
                          <Badge 
                            variant={product.stock > 0 ? "default" : "secondary"}
                            className="text-xs px-2 py-1"
                          >
                            {product.stock > 0 ? `En stock (${product.stock})` : 'Rupture'}
                          </Badge>
                        </div>
                      </div>
                    </div>
                  </Link>
                </div>
              ))}
            </div>
          )}
          
          <div className="mt-12 text-center">
            <Link href="/marketplace">
              <Button 
                variant="outline" 
                size="lg" 
                className="border-2 border-primary/20 hover:border-primary/40 px-8 py-6 text-base font-medium transition-colors"
              >
                Voir tous les produits
                <svg xmlns="http://www.w3.org/2000/svg" className="h-5 w-5 ml-2" viewBox="0 0 20 20" fill="currentColor">
                  <path fillRule="evenodd" d="M10.293 5.293a1 1 0 011.414 0l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414-1.414L12.586 11H5a1 1 0 110-2h7.586l-2.293-2.293a1 1 0 010-1.414z" clipRule="evenodd" />
                </svg>
              </Button>
            </Link>
          </div>
        </div>
      </section>
      
      {/* Categories Section */}
      <section className="py-16 bg-muted/10">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="text-center mb-12">
            <h2 className="text-4xl font-bold mb-4">Parcourir par catégorie</h2>
            <p className="text-xl text-muted-foreground max-w-2xl mx-auto">Trouvez les produits qui correspondent à votre activité</p>
          </div>
          
          <div className="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-6">
            {categories.map((category, index) => (
              <Link 
                key={index} 
                href={`/marketplace?category=${category.name}`}
                className="group"
              >
                <div className="bg-card hover:bg-card/80 border border-border/50 rounded-xl p-6 text-center transition-all duration-300 hover:shadow-lg hover:-translate-y-1">
                  <div className="w-16 h-16 bg-primary/10 rounded-xl flex items-center justify-center text-3xl mb-4 mx-auto group-hover:scale-110 transition-transform duration-300">
                    {category.icon}
                  </div>
                  <h3 className="font-semibold mb-1">{category.name}</h3>
                  <p className="text-sm text-muted-foreground">{category.count} produits</p>
                </div>
              </Link>
            ))}
          </div>
        </div>
      </section>

      {/* Reste du code inchangé */}
      {/* ... */}
    </div>
  )
}