<?php

namespace App\Controller;

use App\Service\CartService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/cart')]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
class CartController extends AbstractController
{
    public function __construct(
        private CartService $cartService
    ) {
    }

    /**
     * Afficher le panier
     */
    #[Route('', name: 'app_cart_view')]
    public function view(): Response
    {
        $cartData = $this->cartService->getCartWithDetails();

        return $this->render('cart/view.html.twig', [
            'cartItems' => $cartData['items'],
            'totals' => $cartData['totals'],
        ]);
    }

    /**
     * Ajouter un produit au panier
     */
    #[Route('/add/{id}', name: 'app_cart_add', methods: ['POST'])]
    public function add(int $id, Request $request): Response
    {
        // Vérifier le token CSRF
        if (!$this->isCsrfTokenValid('add_to_cart_' . $id, $request->request->get('_token'))) {
            $this->addFlash('danger', 'Token de sécurité invalide.');
            return $this->redirectToRoute('app_product_show', ['id' => $id]);
        }

        $quantity = max(1, (int)$request->request->get('quantity', 1));
        
        $result = $this->cartService->addToCart($id, $quantity);

        if ($result['success']) {
            $this->addFlash('success', $result['message']);
        } else {
            $this->addFlash('danger', $result['message']);
        }

        // Rediriger vers la page du produit ou le panier selon le choix
        $redirect = $request->request->get('redirect', 'product');
        
        if ($redirect === 'cart') {
            return $this->redirectToRoute('app_cart_view');
        }

        return $this->redirectToRoute('app_product_show', ['id' => $id]);
    }

    /**
     * Mettre à jour la quantité d'un produit
     */
    #[Route('/update/{id}', name: 'app_cart_update', methods: ['POST'])]
    public function update(int $id, Request $request): Response
    {
        // Vérifier le token CSRF
        if (!$this->isCsrfTokenValid('update_cart_' . $id, $request->request->get('_token'))) {
            $this->addFlash('danger', 'Token de sécurité invalide.');
            return $this->redirectToRoute('app_cart_view');
        }

        $quantity = max(0, (int)$request->request->get('quantity', 1));
        
        $result = $this->cartService->updateQuantity($id, $quantity);

        if ($result['success']) {
            $this->addFlash('success', $result['message']);
        } else {
            $this->addFlash('danger', $result['message']);
        }

        return $this->redirectToRoute('app_cart_view');
    }

    /**
     * Supprimer un produit du panier
     */
    #[Route('/remove/{id}', name: 'app_cart_remove', methods: ['POST'])]
    public function remove(int $id, Request $request): Response
    {
        // Vérifier le token CSRF
        if (!$this->isCsrfTokenValid('remove_from_cart_' . $id, $request->request->get('_token'))) {
            $this->addFlash('danger', 'Token de sécurité invalide.');
            return $this->redirectToRoute('app_cart_view');
        }

        $result = $this->cartService->removeFromCart($id);

        if ($result['success']) {
            $this->addFlash('success', $result['message']);
        } else {
            $this->addFlash('warning', $result['message']);
        }

        return $this->redirectToRoute('app_cart_view');
    }

    /**
     * Vider le panier
     */
    #[Route('/clear', name: 'app_cart_clear', methods: ['POST'])]
    public function clear(Request $request): Response
    {
        // Vérifier le token CSRF
        if (!$this->isCsrfTokenValid('clear_cart', $request->request->get('_token'))) {
            $this->addFlash('danger', 'Token de sécurité invalide.');
            return $this->redirectToRoute('app_cart_view');
        }

        $this->cartService->clearCart();
        $this->addFlash('success', 'Le panier a été vidé.');

        return $this->redirectToRoute('app_cart_view');
    }
}
