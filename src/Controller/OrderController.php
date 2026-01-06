<?php

namespace App\Controller;

use App\Entity\Client;
use App\Entity\Commande;
use App\Entity\LigneCommande;
use App\Service\CartService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/order')]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
class OrderController extends AbstractController
{
    public function __construct(
        private CartService $cartService,
        private EntityManagerInterface $entityManager
    ) {
    }

    /**
     * Page de validation du panier (checkout)
     */
    #[Route('/checkout', name: 'app_order_checkout')]
    public function checkout(): Response
    {
        $cartData = $this->cartService->getCartWithDetails();

        // Vérifier que le panier n'est pas vide
        if (empty($cartData['items'])) {
            $this->addFlash('warning', 'Votre panier est vide.');
            return $this->redirectToRoute('app_cart_view');
        }

        // Vérifier le stock
        $stockCheck = $this->cartService->verifyStock();
        if (!$stockCheck['isValid']) {
            foreach ($stockCheck['errors'] as $error) {
                $this->addFlash('danger', $error);
            }
            return $this->redirectToRoute('app_cart_view');
        }

        return $this->render('order/checkout.html.twig', [
            'cartItems' => $cartData['items'],
            'totals' => $cartData['totals'],
        ]);
    }

    /**
     * Créer la commande
     */
    #[Route('/create', name: 'app_order_create', methods: ['POST'])]
    public function create(Request $request): Response
    {
        // Vérifier le token CSRF
        if (!$this->isCsrfTokenValid('create_order', $request->request->get('_token'))) {
            $this->addFlash('danger', 'Token de sécurité invalide.');
            return $this->redirectToRoute('app_order_checkout');
        }

        $cartData = $this->cartService->getCartWithDetails();

        // Vérifier que le panier n'est pas vide
        if (empty($cartData['items'])) {
            $this->addFlash('warning', 'Votre panier est vide.');
            return $this->redirectToRoute('app_cart_view');
        }

        // Vérifier le stock une dernière fois
        $stockCheck = $this->cartService->verifyStock();
        if (!$stockCheck['isValid']) {
            foreach ($stockCheck['errors'] as $error) {
                $this->addFlash('danger', $error);
            }
            return $this->redirectToRoute('app_cart_view');
        }

        // Récupérer le client connecté
        $user = $this->getUser();
        if (!$user instanceof Client) {
            $this->addFlash('danger', 'Vous devez être connecté en tant que client pour passer une commande.');
            return $this->redirectToRoute('app_login');
        }

        try {
            // Démarrer une transaction
            $this->entityManager->beginTransaction();

            // Créer la commande
            $commande = new Commande();
            $commande->setClient($user);
            $commande->setReference($this->generateOrderReference());
            $commande->setDateCommande(new \DateTime());
            $commande->setStatut('en_attente');

            // Créer les lignes de commande
            foreach ($cartData['items'] as $item) {
                $ligneCommande = new LigneCommande();
                $ligneCommande->setProduit($item['product']);
                $ligneCommande->setQuantite($item['quantity']);
                $ligneCommande->setPrixUnitaire($item['prix_unitaire']);
                $ligneCommande->setCommande($commande);

                $commande->addLigneCommande($ligneCommande);

                // Décrémenter le stock
                $product = $item['product'];
                $newStock = $product->getStock() - $item['quantity'];
                $product->setStock($newStock);

                // Incrémenter le compteur de ventes
                $product->setSalesCount($product->getSalesCount() + $item['quantity']);

                $this->entityManager->persist($ligneCommande);
            }

            // Calculer et assigner les totaux
            $commande->setTotalHT(number_format($cartData['totals']['totalHT'], 2, '.', ''));
            $commande->setTotalTTC(number_format($cartData['totals']['totalTTC'], 2, '.', ''));

            // Persister la commande
            $this->entityManager->persist($commande);
            $this->entityManager->flush();

            // Valider la transaction
            $this->entityManager->commit();

            // Vider le panier
            $this->cartService->clearCart();

            $this->addFlash('success', 'Votre commande a été créée avec succès !');

            return $this->redirectToRoute('app_order_confirmation', ['id' => $commande->getId()]);

        } catch (\Exception $e) {
            // Annuler la transaction en cas d'erreur
            $this->entityManager->rollback();

            $this->addFlash('danger', 'Une erreur est survenue lors de la création de la commande: ' . $e->getMessage());
            return $this->redirectToRoute('app_cart_view');
        }
    }

    /**
     * Page de confirmation de commande
     */
    #[Route('/confirmation/{id}', name: 'app_order_confirmation')]
    public function confirmation(int $id): Response
    {
        $commande = $this->entityManager->getRepository(Commande::class)->find($id);

        if (!$commande) {
            throw $this->createNotFoundException('Commande non trouvée');
        }

        // Vérifier que la commande appartient bien au client connecté
        if ($commande->getClient() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Vous n\'avez pas accès à cette commande.');
        }

        return $this->render('order/confirmation.html.twig', [
            'commande' => $commande,
        ]);
    }

    /**
     * Historique des commandes du client
     */
    #[Route('/my-orders', name: 'app_my_orders')]
    public function myOrders(): Response
    {
        $user = $this->getUser();
        
        if (!$user instanceof Client) {
            $this->addFlash('danger', 'Vous devez être connecté en tant que client.');
            return $this->redirectToRoute('app_login');
        }

        $commandes = $this->entityManager->getRepository(Commande::class)
            ->findBy(['client' => $user], ['dateCommande' => 'DESC']);

        return $this->render('order/history.html.twig', [
            'commandes' => $commandes,
        ]);
    }

    /**
     * Voir le détail d'une commande
     */
    #[Route('/show/{id}', name: 'app_order_show')]
    public function show(int $id): Response
    {
        $commande = $this->entityManager->getRepository(Commande::class)->find($id);

        if (!$commande) {
            throw $this->createNotFoundException('Commande non trouvée');
        }

        // Vérifier que la commande appartient bien au client connecté
        if ($commande->getClient() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Vous n\'avez pas accès à cette commande.');
        }

        return $this->render('order/show.html.twig', [
            'commande' => $commande,
        ]);
    }

    /**
     * Générer une référence unique pour la commande
     * Format: CMD-YYYYMMDD-XXXXX
     */
    private function generateOrderReference(): string
    {
        $date = new \DateTime();
        $dateStr = $date->format('Ymd');

        // Compter les commandes du jour
        $qb = $this->entityManager->createQueryBuilder();
        $count = $qb->select('COUNT(c.id)')
            ->from(Commande::class, 'c')
            ->where('c.dateCommande >= :startOfDay')
            ->andWhere('c.dateCommande < :endOfDay')
            ->setParameter('startOfDay', $date->format('Y-m-d 00:00:00'))
            ->setParameter('endOfDay', $date->format('Y-m-d 23:59:59'))
            ->getQuery()
            ->getSingleScalarResult();

        $sequence = str_pad($count + 1, 5, '0', STR_PAD_LEFT);

        return "CMD-{$dateStr}-{$sequence}";
    }
}
