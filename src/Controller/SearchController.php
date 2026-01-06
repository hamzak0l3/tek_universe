<?php

namespace App\Controller;

use App\Repository\CategorieRepository;
use App\Repository\ProduitRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class SearchController extends AbstractController
{
    #[Route('/search', name: 'app_search')]
    public function index(Request $request, ProduitRepository $produitRepository, CategorieRepository $categorieRepository): Response
    {
        $query = $request->query->get('q', '');
        $categoryId = $request->query->get('category');
        $page = $request->query->getInt('page', 1);

        $category = $categoryId ? $categorieRepository->find($categoryId) : null;
        
        $products = $produitRepository->searchProducts($query, $category, $page);

        return $this->render('search/index.html.twig', [
            'products' => $products,
            'query' => $query,
            'currentCategory' => $category,
            'categories' => $categorieRepository->findAll(),
            'currentPage' => $page,
        ]);
    }
}
