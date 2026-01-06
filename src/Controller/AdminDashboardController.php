<?php

namespace App\Controller;

use App\Repository\CategorieRepository;
use App\Repository\CommandeRepository;
use App\Repository\ProduitRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_AGENT')]
class AdminDashboardController extends AbstractController
{
    #[Route('', name: 'admin_dashboard')]
    public function index(
        ProduitRepository $produitRepository,
        CategorieRepository $categorieRepository,
        CommandeRepository $commandeRepository
    ): Response {
        $stats = [
            'totalProducts' => $produitRepository->count([]),
            'totalCategories' => $categorieRepository->count([]),
            'promoProducts' => $produitRepository->count(['isPromo' => true]),
            'totalOrders' => $commandeRepository->count([]),
        ];

        return $this->render('admin/dashboard.html.twig', [
            'stats' => $stats,
            'bestSellers' => $produitRepository->findBestOfWeek(5),
            'latestOrders' => $commandeRepository->findBy([], ['dateCommande' => 'DESC'], 5),
        ]);
    }
}
