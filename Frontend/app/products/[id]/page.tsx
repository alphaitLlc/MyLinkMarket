"use client"

import { useState } from "react"
import { useParams, useRouter } from "next/navigation"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Badge } from "@/components/ui/badge"
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs"
import { Textarea } from "@/components/ui/textarea"
import {
  Star,
  Heart,
  ShoppingCart,
  Plus,
  Minus,
  MapPin,
  Truck,
  Shield,
  Award,
  MessageCircle,
  ThumbsUp,
  ThumbsDown,
  Flag,
  User,
  Package,
  ArrowLeft,
  Info,
  Play,
  Pause,
  Volume2,
  VolumeX,
  Maximize,
} from "lucide-react"
import Link from "next/link"
import { useStore } from "@/lib/store"
import { ProductShareWidget } from "@/components/product-share-widget"

export default function ProductPage() {
  const params = useParams()
  const router = useRouter()
  const productId = Number.parseInt(params.id as string)
  const { products, addToCart, addToFavorites, removeFromFavorites, favorites, user } = useStore()

  const product = products.find((p) => p.id === productId)
  const [quantity, setQuantity] = useState(product.minOrderQuantity || 1)
  const [selectedImage, setSelectedImage] = useState(0)
  const [newReview, setNewReview] = useState({ rating: 5, comment: "" })
  const [isVideoPlaying, setIsVideoPlaying] = useState(false)
  const [isMuted, setIsMuted] = useState(false)
  const [currentVideo, setCurrentVideo] = useState(0)
  const [showVideoModal, setShowVideoModal] = useState(false)

  if (!product) {
    return (
      <div className="container mx-auto py-8 text-center">
        <h1 className="text-2xl font-bold mb-4">Produit non trouvé</h1>
        <Link href="/marketplace">
          <Button>
            <ArrowLeft className="h-4 w-4 mr-2" />
            Retour au marketplace
          </Button>
        </Link>
      </div>
    )
  }

  const isFavorite = favorites.includes(product.id)
  const images = [product.image, product.image, product.image] // Simulated multiple images

  // Données simulées pour les avis
  const reviews = [
    {
      id: 1,
      user: "Marie L.",
      rating: 5,
      date: "2024-01-15",
      comment: "Excellent produit, très satisfaite de mon achat !",
      helpful: 12,
      verified: true,
    },
    {
      id: 2,
      user: "Pierre M.",
      rating: 4,
      date: "2024-01-10",
      comment: "Bon rapport qualité-prix, livraison rapide.",
      helpful: 8,
      verified: true,
    },
    {
      id: 3,
      user: "Sophie D.",
      rating: 5,
      date: "2024-01-05",
      comment: "Parfait ! Correspond exactement à la description.",
      helpful: 15,
      verified: false,
    },
  ]

  // Données simulées pour les vidéos
  const productVideos = [
    {
      id: 1,
      title: "Démonstration du produit",
      type: "demo",
      thumbnail: "/placeholder.svg?height=200&width=300",
      url: "https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/BigBuckBunny.mp4",
      duration: "2:30",
    },
    {
      id: 2,
      title: "Témoignage client",
      type: "testimonial",
      thumbnail: "/placeholder.svg?height=200&width=300",
      url: "https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ElephantsDream.mp4",
      duration: "1:45",
    },
    {
      id: 3,
      title: "Guide d'utilisation",
      type: "tutorial",
      thumbnail: "/placeholder.svg?height=200&width=300",
      url: "https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerBlazes.mp4",
      duration: "3:15",
    },
  ]

  const handleAddToCart = () => {
    addToCart(product, quantity)
    // Optionally show a success message
  }

  const handleToggleFavorite = () => {
    if (isFavorite) {
      removeFromFavorites(product.id)
    } else {
      addToFavorites(product.id)
    }
  }

  const handleQuantityChange = (delta: number) => {
    const minQty = product.minOrderQuantity || 1
    const newQuantity = quantity + delta
    if (newQuantity >= minQty && newQuantity <= product.stock) {
      setQuantity(newQuantity)
    }
  }

  const handleSubmitReview = () => {
    if (!user) {
      router.push("/auth/login")
      return
    }
    // Logic to submit review
    console.log("Submitting review:", newReview)
    setNewReview({ rating: 5, comment: "" })
  }

  const handleVideoPlay = (videoRef: HTMLVideoElement) => {
    if (isVideoPlaying) {
      videoRef.pause()
    } else {
      videoRef.play()
    }
    setIsVideoPlaying(!isVideoPlaying)
  }

  const handleVideoMute = (videoRef: HTMLVideoElement) => {
    videoRef.muted = !isMuted
    setIsMuted(!isMuted)
  }

  const handleVideoFullscreen = (videoRef: HTMLVideoElement) => {
    if (videoRef.requestFullscreen) {
      videoRef.requestFullscreen()
    }
  }

  return (
    <div className="container mx-auto py-8">
      <div className="mb-6">
        <Link href="/marketplace" className="inline-flex items-center text-blue-600 hover:text-blue-700 mb-4">
          <ArrowLeft className="h-4 w-4 mr-2" />
          Retour au marketplace
        </Link>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
        {/* Images du produit */}
        <div className="space-y-4">
          <div className="aspect-square bg-gray-100 rounded-lg overflow-hidden">
            <img
              src={images[selectedImage] || "/placeholder.svg"}
              alt={product.name}
              className="w-full h-full object-cover"
            />
          </div>
          <div className="grid grid-cols-3 gap-2">
            {images.map((image, index) => (
              <button
                key={index}
                onClick={() => setSelectedImage(index)}
                className={`aspect-square bg-gray-100 rounded-lg overflow-hidden border-2 ${
                  selectedImage === index ? "border-blue-500" : "border-transparent"
                }`}
              >
                <img src={image || "/placeholder.svg"} alt="" className="w-full h-full object-cover" />
              </button>
            ))}
          </div>
        </div>

        {/* Informations du produit */}
        <div className="space-y-6">
          <div>
            <div className="flex items-center justify-between mb-2">
              <Badge variant="outline">{product.category}</Badge>
              {product.isNew && <Badge className="bg-green-100 text-green-800">Nouveau</Badge>}
            </div>
            <h1 className="text-3xl font-bold mb-2">{product.name}</h1>
            <div className="flex items-center space-x-4 mb-4">
              <div className="flex items-center">
                {[...Array(5)].map((_, i) => (
                  <Star
                    key={i}
                    className={`h-5 w-5 ${
                      i < Math.floor(product.rating) ? "text-yellow-400 fill-current" : "text-gray-300"
                    }`}
                  />
                ))}
                <span className="ml-2 text-gray-600">
                  {product.rating} ({product.reviews} avis)
                </span>
              </div>
            </div>
          </div>

          <div className="space-y-4">
            <div className="flex items-center space-x-4">
              {product.discount > 0 && (
                <span className="text-2xl text-gray-500 line-through">{product.originalPrice}€</span>
              )}
              <span className="text-3xl font-bold text-blue-600">{product.price}€</span>
              {product.discount > 0 && <Badge className="bg-red-100 text-red-800">-{product.discount}%</Badge>}
            </div>

            <div className="flex items-center space-x-2 text-gray-600">
              <MapPin className="h-4 w-4" />
              <span>{product.location}</span>
            </div>

            <div className="flex items-center space-x-2">
              <Package className="h-4 w-4 text-gray-600" />
              <span className="text-gray-600">
                Stock: {product.stock > 10 ? "En stock" : `${product.stock} restant(s)`}
              </span>
            </div>

            {/* Ajouter cette section pour afficher la quantité minimale */}
            {product.minOrderQuantity && product.minOrderQuantity > 1 && (
              <div className="flex items-center space-x-2 p-3 bg-blue-50 rounded-lg border border-blue-200">
                <Info className="h-4 w-4 text-blue-600" />
                <span className="text-sm text-blue-800">
                  <strong>Commande minimale:</strong> {product.minOrderQuantity} unités
                  {product.supplierType === "business" && " (fournisseur professionnel)"}
                </span>
              </div>
            )}
          </div>

          <div className="space-y-4">
            <div className="flex items-center space-x-4">
              <div className="flex items-center border rounded-lg">
                <Button
                  variant="ghost"
                  size="sm"
                  onClick={() => handleQuantityChange(-1)}
                  disabled={quantity <= (product.minOrderQuantity || 1)}
                >
                  <Minus className="h-4 w-4" />
                </Button>
                <span className="px-4 py-2 min-w-[3rem] text-center">{quantity}</span>
                <Button
                  variant="ghost"
                  size="sm"
                  onClick={() => handleQuantityChange(1)}
                  disabled={quantity >= product.stock}
                >
                  <Plus className="h-4 w-4" />
                </Button>
              </div>
              <div className="text-sm text-gray-500">
                {product.minOrderQuantity && product.minOrderQuantity > 1 ? (
                  <span>
                    Min: {product.minOrderQuantity} | Max: {product.stock}
                  </span>
                ) : (
                  <span>sur {product.stock} disponible(s)</span>
                )}
              </div>
            </div>

            <div className="flex space-x-3">
              <Button onClick={handleAddToCart} className="flex-1" disabled={product.stock === 0}>
                <ShoppingCart className="h-4 w-4 mr-2" />
                Ajouter au panier
              </Button>
              <Button variant="outline" onClick={handleToggleFavorite}>
                <Heart className={`h-4 w-4 ${isFavorite ? "fill-current text-red-500" : ""}`} />
              </Button>
            </div>

            {/* Widget de partage */}
            <ProductShareWidget product={product} isPremium={user?.type === "supplier"} />
          </div>

          <div className="space-y-3 pt-4 border-t">
            <div className="flex items-center space-x-2 text-green-600">
              <Truck className="h-4 w-4" />
              <span className="text-sm">Livraison gratuite dès 50€</span>
            </div>
            <div className="flex items-center space-x-2 text-blue-600">
              <Shield className="h-4 w-4" />
              <span className="text-sm">Garantie satisfait ou remboursé</span>
            </div>
            <div className="flex items-center space-x-2 text-purple-600">
              <Award className="h-4 w-4" />
              <span className="text-sm">Vendeur vérifié</span>
            </div>
          </div>
        </div>
      </div>

      {/* Onglets d'informations */}
      <Tabs defaultValue="description" className="w-full">
        <TabsList className="grid w-full grid-cols-4">
          <TabsTrigger value="description">Description</TabsTrigger>
          <TabsTrigger value="videos">Vidéos ({productVideos.length})</TabsTrigger>
          <TabsTrigger value="specifications">Caractéristiques</TabsTrigger>
          <TabsTrigger value="reviews">Avis ({reviews.length})</TabsTrigger>
        </TabsList>

        <TabsContent value="description" className="mt-6">
          <Card>
            <CardContent className="p-6">
              <p className="text-gray-700 leading-relaxed">
                {product.description || "Description détaillée du produit..."}
              </p>
            </CardContent>
          </Card>
        </TabsContent>

        <TabsContent value="videos" className="mt-6">
          <div className="space-y-6">
            {/* Vidéo principale */}
            <Card>
              <CardContent className="p-6">
                <div className="aspect-video bg-black rounded-lg overflow-hidden relative group">
                  <video
                    ref={(ref) => ref && (window.mainVideo = ref)}
                    className="w-full h-full object-cover"
                    poster={productVideos[currentVideo].thumbnail}
                    onPlay={() => setIsVideoPlaying(true)}
                    onPause={() => setIsVideoPlaying(false)}
                  >
                    <source src={productVideos[currentVideo].url} type="video/mp4" />
                    Votre navigateur ne supporte pas la lecture vidéo.
                  </video>

                  {/* Contrôles vidéo personnalisés */}
                  <div className="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-30 transition-all duration-300 flex items-center justify-center">
                    <div className="flex items-center space-x-4 opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                      <Button
                        variant="secondary"
                        size="lg"
                        className="rounded-full"
                        onClick={() => window.mainVideo && handleVideoPlay(window.mainVideo)}
                      >
                        {isVideoPlaying ? <Pause className="h-6 w-6" /> : <Play className="h-6 w-6" />}
                      </Button>
                      <Button
                        variant="secondary"
                        size="sm"
                        className="rounded-full"
                        onClick={() => window.mainVideo && handleVideoMute(window.mainVideo)}
                      >
                        {isMuted ? <VolumeX className="h-5 w-5" /> : <Volume2 className="h-5 w-5" />}
                      </Button>
                      <Button
                        variant="secondary"
                        size="sm"
                        className="rounded-full"
                        onClick={() => window.mainVideo && handleVideoFullscreen(window.mainVideo)}
                      >
                        <Maximize className="h-5 w-5" />
                      </Button>
                    </div>
                  </div>

                  {/* Badge du type de vidéo */}
                  <div className="absolute top-4 left-4">
                    <Badge
                      className={`${
                        productVideos[currentVideo].type === "demo"
                          ? "bg-blue-500"
                          : productVideos[currentVideo].type === "testimonial"
                            ? "bg-green-500"
                            : "bg-purple-500"
                      }`}
                    >
                      {productVideos[currentVideo].type === "demo"
                        ? "Démonstration"
                        : productVideos[currentVideo].type === "testimonial"
                          ? "Témoignage"
                          : "Tutoriel"}
                    </Badge>
                  </div>

                  {/* Durée */}
                  <div className="absolute bottom-4 right-4">
                    <Badge variant="secondary" className="bg-black bg-opacity-70 text-white">
                      {productVideos[currentVideo].duration}
                    </Badge>
                  </div>
                </div>

                <div className="mt-4">
                  <h3 className="text-xl font-semibold mb-2">{productVideos[currentVideo].title}</h3>
                  <p className="text-gray-600">
                    {productVideos[currentVideo].type === "demo" &&
                      "Découvrez toutes les fonctionnalités de ce produit en action."}
                    {productVideos[currentVideo].type === "testimonial" &&
                      "Écoutez l'expérience de nos clients satisfaits."}
                    {productVideos[currentVideo].type === "tutorial" &&
                      "Apprenez à utiliser ce produit étape par étape."}
                  </p>
                </div>
              </CardContent>
            </Card>

            {/* Liste des vidéos */}
            <div>
              <h3 className="text-lg font-semibold mb-4">Toutes les vidéos</h3>
              <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                {productVideos.map((video, index) => (
                  <Card
                    key={video.id}
                    className={`cursor-pointer transition-all hover:shadow-lg ${
                      currentVideo === index ? "ring-2 ring-blue-500" : ""
                    }`}
                    onClick={() => setCurrentVideo(index)}
                  >
                    <CardContent className="p-4">
                      <div className="aspect-video bg-gray-100 rounded-lg overflow-hidden relative mb-3">
                        <img
                          src={video.thumbnail || "/placeholder.svg"}
                          alt={video.title}
                          className="w-full h-full object-cover"
                        />
                        <div className="absolute inset-0 bg-black bg-opacity-40 flex items-center justify-center">
                          <div className="w-12 h-12 bg-white bg-opacity-90 rounded-full flex items-center justify-center">
                            <Play className="h-6 w-6 text-gray-800 ml-1" />
                          </div>
                        </div>
                        <div className="absolute bottom-2 right-2">
                          <Badge variant="secondary" className="bg-black bg-opacity-70 text-white text-xs">
                            {video.duration}
                          </Badge>
                        </div>
                        <div className="absolute top-2 left-2">
                          <Badge
                            className={`text-xs ${
                              video.type === "demo"
                                ? "bg-blue-500"
                                : video.type === "testimonial"
                                  ? "bg-green-500"
                                  : "bg-purple-500"
                            }`}
                          >
                            {video.type === "demo" ? "Demo" : video.type === "testimonial" ? "Avis" : "Guide"}
                          </Badge>
                        </div>
                      </div>
                      <h4 className="font-medium text-sm line-clamp-2">{video.title}</h4>
                    </CardContent>
                  </Card>
                ))}
              </div>
            </div>

            {/* Statistiques vidéo */}
            <Card>
              <CardHeader>
                <CardTitle className="flex items-center">
                  <Play className="h-5 w-5 mr-2" />
                  Statistiques vidéo
                </CardTitle>
              </CardHeader>
              <CardContent>
                <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                  <div className="text-center p-4 bg-blue-50 rounded-lg">
                    <div className="text-2xl font-bold text-blue-600">1,234</div>
                    <div className="text-sm text-gray-600">Vues totales</div>
                  </div>
                  <div className="text-center p-4 bg-green-50 rounded-lg">
                    <div className="text-2xl font-bold text-green-600">89%</div>
                    <div className="text-sm text-gray-600">Taux de completion</div>
                  </div>
                  <div className="text-center p-4 bg-purple-50 rounded-lg">
                    <div className="text-2xl font-bold text-purple-600">4.8/5</div>
                    <div className="text-sm text-gray-600">Note moyenne</div>
                  </div>
                </div>
              </CardContent>
            </Card>
          </div>
        </TabsContent>

        <TabsContent value="specifications" className="mt-6">
          <Card>
            <CardContent className="p-6">
              {product.specifications ? (
                <div className="space-y-3">
                  {Object.entries(product.specifications).map(([key, value]) => (
                    <div key={key} className="flex justify-between py-2 border-b border-gray-100 last:border-b-0">
                      <span className="font-medium text-gray-700">{key}</span>
                      <span className="text-gray-600">{value}</span>
                    </div>
                  ))}
                </div>
              ) : (
                <p className="text-gray-500">Aucune spécification disponible.</p>
              )}
            </CardContent>
          </Card>
        </TabsContent>

        <TabsContent value="reviews" className="mt-6">
          <div className="space-y-6">
            {/* Résumé des avis */}
            <Card>
              <CardHeader>
                <CardTitle>Avis clients</CardTitle>
              </CardHeader>
              <CardContent>
                <div className="flex items-center space-x-8">
                  <div className="text-center">
                    <div className="text-4xl font-bold text-blue-600">{product.rating}</div>
                    <div className="flex items-center justify-center mt-1">
                      {[...Array(5)].map((_, i) => (
                        <Star
                          key={i}
                          className={`h-4 w-4 ${
                            i < Math.floor(product.rating) ? "text-yellow-400 fill-current" : "text-gray-300"
                          }`}
                        />
                      ))}
                    </div>
                    <div className="text-sm text-gray-500 mt-1">{product.reviews} avis</div>
                  </div>
                  <div className="flex-1">
                    {[5, 4, 3, 2, 1].map((stars) => (
                      <div key={stars} className="flex items-center space-x-2 mb-1">
                        <span className="text-sm w-8">{stars}★</span>
                        <div className="flex-1 bg-gray-200 rounded-full h-2">
                          <div
                            className="bg-yellow-400 h-2 rounded-full"
                            style={{
                              width: `${Math.random() * 80 + 10}%`, // Simulated data
                            }}
                          />
                        </div>
                        <span className="text-sm text-gray-500 w-8">{Math.floor(Math.random() * 50)}</span>
                      </div>
                    ))}
                  </div>
                </div>
              </CardContent>
            </Card>

            {/* Liste des avis */}
            <div className="space-y-4">
              {reviews.map((review) => (
                <Card key={review.id}>
                  <CardContent className="p-6">
                    <div className="flex justify-between items-start mb-3">
                      <div className="flex items-center space-x-3">
                        <div className="w-10 h-10 bg-gray-200 rounded-full flex items-center justify-center">
                          <User className="h-5 w-5 text-gray-500" />
                        </div>
                        <div>
                          <div className="flex items-center space-x-2">
                            <span className="font-medium">{review.user}</span>
                            {review.verified && (
                              <Badge variant="outline" className="text-green-600 border-green-600">
                                <Shield className="h-3 w-3 mr-1" />
                                Vérifié
                              </Badge>
                            )}
                          </div>
                          <div className="flex items-center space-x-2 mt-1">
                            <div className="flex">
                              {[...Array(5)].map((_, i) => (
                                <Star
                                  key={i}
                                  className={`h-4 w-4 ${
                                    i < review.rating ? "text-yellow-400 fill-current" : "text-gray-300"
                                  }`}
                                />
                              ))}
                            </div>
                            <span className="text-sm text-gray-500">{review.date}</span>
                          </div>
                        </div>
                      </div>
                    </div>
                    <p className="text-gray-700 mb-3">{review.comment}</p>
                    <div className="flex items-center space-x-4 text-sm">
                      <button className="flex items-center space-x-1 text-gray-500 hover:text-green-600">
                        <ThumbsUp className="h-4 w-4" />
                        <span>Utile ({review.helpful})</span>
                      </button>
                      <button className="flex items-center space-x-1 text-gray-500 hover:text-red-600">
                        <ThumbsDown className="h-4 w-4" />
                        <span>Pas utile</span>
                      </button>
                      <button className="flex items-center space-x-1 text-gray-500 hover:text-red-600">
                        <Flag className="h-4 w-4" />
                        <span>Signaler</span>
                      </button>
                    </div>
                  </CardContent>
                </Card>
              ))}
            </div>

            {/* Formulaire d'avis */}
            {user ? (
              <Card>
                <CardHeader>
                  <CardTitle>Laisser un avis</CardTitle>
                </CardHeader>
                <CardContent className="space-y-4">
                  <div>
                    <label className="block text-sm font-medium mb-2">Note</label>
                    <div className="flex space-x-1">
                      {[1, 2, 3, 4, 5].map((star) => (
                        <button
                          key={star}
                          onClick={() => setNewReview({ ...newReview, rating: star })}
                          className="focus:outline-none"
                        >
                          <Star
                            className={`h-6 w-6 ${
                              star <= newReview.rating ? "text-yellow-400 fill-current" : "text-gray-300"
                            }`}
                          />
                        </button>
                      ))}
                    </div>
                  </div>
                  <div>
                    <label className="block text-sm font-medium mb-2">Commentaire</label>
                    <Textarea
                      value={newReview.comment}
                      onChange={(e) => setNewReview({ ...newReview, comment: e.target.value })}
                      placeholder="Partagez votre expérience avec ce produit..."
                      rows={4}
                    />
                  </div>
                  <Button onClick={handleSubmitReview} disabled={!newReview.comment.trim()}>
                    <MessageCircle className="h-4 w-4 mr-2" />
                    Publier l'avis
                  </Button>
                </CardContent>
              </Card>
            ) : (
              <Card>
                <CardContent className="p-6 text-center">
                  <p className="text-gray-500 mb-4">Connectez-vous pour laisser un avis</p>
                  <Link href="/auth/login">
                    <Button>Se connecter</Button>
                  </Link>
                </CardContent>
              </Card>
            )}
          </div>
        </TabsContent>
      </Tabs>

      {/* Produits similaires */}
      <div className="mt-12">
        <h2 className="text-2xl font-bold mb-6">Produits similaires</h2>
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
          {products
            .filter((p) => p.category === product.category && p.id !== product.id)
            .slice(0, 4)
            .map((similarProduct) => (
              <Card key={similarProduct.id} className="hover:shadow-lg transition-shadow">
                <CardContent className="p-4">
                  <Link href={`/products/${similarProduct.id}`}>
                    <div className="aspect-square bg-gray-100 rounded-lg mb-3 overflow-hidden">
                      <img
                        src={similarProduct.image || "/placeholder.svg"}
                        alt={similarProduct.name}
                        className="w-full h-full object-cover hover:scale-105 transition-transform"
                      />
                    </div>
                    <h3 className="font-medium mb-2 line-clamp-2">{similarProduct.name}</h3>
                    <div className="flex items-center justify-between">
                      <span className="text-lg font-bold text-blue-600">{similarProduct.price}€</span>
                      <div className="flex items-center">
                        <Star className="h-4 w-4 text-yellow-400 fill-current mr-1" />
                        <span className="text-sm text-gray-600">{similarProduct.rating}</span>
                      </div>
                    </div>
                  </Link>
                </CardContent>
              </Card>
            ))}
        </div>
      </div>
    </div>
  )
}
