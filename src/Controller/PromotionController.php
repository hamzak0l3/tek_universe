<?php

namespace App\Controller;

use App\Repository\ProduitRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class PromotionController extends AbstractController
{
    #[Route('/promotions', name: 'app_promotions')]
    public function index(ProduitRepository $produitRepository): Response
    {
        return $this->render('promotion/index.html.twig', [
            'products' => $produitRepository->findPromoProducts(20),
        ]);
    }
}
