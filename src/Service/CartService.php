<?php

namespace App\Service;

use App\Entity\Produit;
use App\Repository\ProduitRepository;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Service de gestion du panier en session
 */
class CartService
{
    private const CART_SESSION_KEY = 'cart';

    public function __construct(
        private RequestStack $requestStack,
        private ProduitRepository $produitRepository
    ) {
    }

    /**
     * Récupérer la session
     */
    private function getSession()
    {
        return $this->requestStack->getSession();
    }

    /**
     * Ajouter un produit au panier
     * 
     * @param int $productId ID du produit
     * @param int $quantity Quantité à ajouter
     * @return array ['success' => bool, 'message' => string]
     */
    public function addToCart(int $productId, int $quantity = 1): array
    {
        $product = $this->produitRepository->find($productId);
        
        if (!$product) {
            return ['success' => false, 'message' => 'Produit non trouvé'];
        }

        // Vérifier le stock disponible
        $cart = $this->getCart();
        $currentQuantity = $cart['items'][$productId]['quantity'] ?? 0;
        $newQuantity = $currentQuantity + $quantity;

        if ($newQuantity > $product->getStockDisponible()) {
            return [
                'success' => false, 
                'message' => 'Stock insuffisant. Stock disponible: ' . $product->getStockDisponible()
            ];
        }

        // Déterminer le prix (promo ou normal)
        $price = $product->isIsPromo() && $product->getPromoPrice() 
            ? $product->getPromoPrice() 
            : $product->getPrixHT();

        // Ajouter ou mettre à jour
        $session = $this->getSession();
        $cart['items'][$productId] = [
            'product_id' => $productId,
            'quantity' => $newQuantity,
            'prix_unitaire' => $price
        ];

        $session->set(self::CART_SESSION_KEY, $cart);

        return ['success' => true, 'message' => 'Produit ajouté au panier'];
    }

    /**
     * Mettre à jour la quantité d'un produit
     * 
     * @param int $productId ID du produit
     * @param int $quantity Nouvelle quantité
     * @return array ['success' => bool, 'message' => string]
     */
    public function updateQuantity(int $productId, int $quantity): array
    {
        if ($quantity <= 0) {
            return $this->removeFromCart($productId);
        }

        $product = $this->produitRepository->find($productId);
        
        if (!$product) {
            return ['success' => false, 'message' => 'Produit non trouvé'];
        }

        // Vérifier le stock
        if ($quantity > $product->getStockDisponible()) {
            return [
                'success' => false, 
                'message' => 'Stock insuffisant. Stock disponible: ' . $product->getStockDisponible()
            ];
        }

        $cart = $this->getCart();
        
        if (!isset($cart['items'][$productId])) {
            return ['success' => false, 'message' => 'Produit non trouvé dans le panier'];
        }

        $cart['items'][$productId]['quantity'] = $quantity;
        
        $session = $this->getSession();
        $session->set(self::CART_SESSION_KEY, $cart);

        return ['success' => true, 'message' => 'Quantité mise à jour'];
    }

    /**
     * Supprimer un produit du panier
     * 
     * @param int $productId ID du produit
     * @return array ['success' => bool, 'message' => string]
     */
    public function removeFromCart(int $productId): array
    {
        $cart = $this->getCart();
        
        if (!isset($cart['items'][$productId])) {
            return ['success' => false, 'message' => 'Produit non trouvé dans le panier'];
        }

        unset($cart['items'][$productId]);
        
        $session = $this->getSession();
        $session->set(self::CART_SESSION_KEY, $cart);

        return ['success' => true, 'message' => 'Produit supprimé du panier'];
    }

    /**
     * Vider complètement le panier
     */
    public function clearCart(): void
    {
        $session = $this->getSession();
        $session->remove(self::CART_SESSION_KEY);
    }

    /**
     * Récupérer le panier
     * 
     * @return array Structure: ['items' => [...]]
     */
    public function getCart(): array
    {
        $session = $this->getSession();
        $cart = $session->get(self::CART_SESSION_KEY, ['items' => []]);
        
        // S'assurer de la structure
        if (!isset($cart['items'])) {
            $cart['items'] = [];
        }

        return $cart;
    }

    /**
     * Récupérer les détails du panier avec les produits
     * 
     * @return array ['items' => [...], 'totals' => [...]]
     */
    public function getCartWithDetails(): array
    {
        $cart = $this->getCart();
        $cartItems = [];

        foreach ($cart['items'] as $item) {
            $product = $this->produitRepository->find($item['product_id']);
            
            if ($product) {
                $cartItems[] = [
                    'product' => $product,
                    'quantity' => $item['quantity'],
                    'prix_unitaire' => $item['prix_unitaire'],
                    'subtotal' => (float)$item['prix_unitaire'] * $item['quantity']
                ];
            }
        }

        return [
            'items' => $cartItems,
            'totals' => $this->getCartTotal()
        ];
    }

    /**
     * Calculer les totaux du panier
     * 
     * @return array ['totalHT' => float, 'totalTVA' => float, 'totalTTC' => float]
     */
    public function getCartTotal(): array
    {
        $cart = $this->getCart();
        $totalHT = 0;
        $totalTTC = 0;

        foreach ($cart['items'] as $item) {
            $product = $this->produitRepository->find($item['product_id']);
            
            if ($product) {
                $subtotalHT = (float)$item['prix_unitaire'] * $item['quantity'];
                $subtotalTTC = (float)$product->getPrixTTC() * $item['quantity'];
                
                $totalHT += $subtotalHT;
                $totalTTC += $subtotalTTC;
            }
        }

        $totalTVA = $totalTTC - $totalHT;

        return [
            'totalHT' => round($totalHT, 2),
            'totalTVA' => round($totalTVA, 2),
            'totalTTC' => round($totalTTC, 2)
        ];
    }

    /**
     * Compter le nombre total d'articles dans le panier
     * 
     * @return int Nombre total d'articles
     */
    public function getCartItemsCount(): int
    {
        $cart = $this->getCart();
        $count = 0;

        foreach ($cart['items'] as $item) {
            $count += $item['quantity'];
        }

        return $count;
    }

    /**
     * Vérifier la disponibilité du stock pour tous les produits du panier
     * 
     * @return array ['isValid' => bool, 'errors' => array]
     */
    public function verifyStock(): array
    {
        $cart = $this->getCart();
        $errors = [];

        foreach ($cart['items'] as $item) {
            $product = $this->produitRepository->find($item['product_id']);
            
            if (!$product) {
                $errors[] = "Produit ID {$item['product_id']} non trouvé";
                continue;
            }

            if ($item['quantity'] > $product->getStockDisponible()) {
                $errors[] = "{$product->getNom()}: stock insuffisant (disponible: {$product->getStockDisponible()}, demandé: {$item['quantity']})";
            }

            if ($product->getEtat() !== 'disponible') {
                $errors[] = "{$product->getNom()}: produit non disponible";
            }
        }

        return [
            'isValid' => empty($errors),
            'errors' => $errors
        ];
    }
}
