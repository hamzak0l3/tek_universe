<?php

namespace App\Controller;

use App\Repository\ProduitRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(ProduitRepository $produitRepository): Response
    {
        return $this->render('home/index.html.twig', [
            'promoProducts' => $produitRepository->findPromoProducts(4),
            'newProducts' => $produitRepository->findNewProducts(1, 4),
            'bestOfWeek' => $produitRepository->findBestOfWeek(4),
            'bestOfMonth' => $produitRepository->findBestOfMonth(4),
            'bestOfYear' => $produitRepository->findBestOfYear(4),
        ]);
    }
}
