<?php

namespace App\Controller;

use App\Repository\ProduitRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ProductController extends AbstractController
{
    #[Route('/product/{id}', name: 'app_product_show')]
    public function show(int $id, ProduitRepository $produitRepository): Response
    {
        $product = $produitRepository->find($id);
        if (!$product) {
            throw $this->createNotFoundException('Produit non trouvé');
        }

        return $this->render('product/show.html.twig', [
            'product' => $product,
            'similarProducts' => $produitRepository->findSimilarProducts($product),
        ]);
    }

    #[Route('/new-products', name: 'app_new_products')]
    public function newProducts(Request $request, ProduitRepository $produitRepository): Response
    {
        $page = $request->query->getInt('page', 1);
        $products = $produitRepository->findNewProducts($page, 12);

        return $this->render('product/new.html.twig', [
            'products' => $products,
            'currentPage' => $page,
        ]);
    }

    #[Route('/best-sellers', name: 'app_best_sellers')]
    public function bestSellers(ProduitRepository $produitRepository): Response
    {
        return $this->render('product/best_sellers.html.twig', [
            'bestOfWeek' => $produitRepository->findBestOfWeek(12),
            'bestOfMonth' => $produitRepository->findBestOfMonth(12),
            'bestOfYear' => $produitRepository->findBestOfYear(12),
        ]);
    }
}
