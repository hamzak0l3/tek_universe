<?php

namespace App\Controller;

use App\Repository\CategorieRepository;
use App\Repository\ProduitRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class CategoryController extends AbstractController
{
    #[Route('/categories', name: 'app_categories')]
    public function index(CategorieRepository $categorieRepository): Response
    {
        return $this->render('category/index.html.twig', [
            'categories' => $categorieRepository->findAllWithProductCount(),
        ]);
    }

    #[Route('/category/{id}', name: 'app_category_show')]
    public function show(int $id, Request $request, CategorieRepository $categorieRepository, ProduitRepository $produitRepository): Response
    {
        $category = $categorieRepository->find($id);
        if (!$category) {
            throw $this->createNotFoundException('Catégorie non trouvée');
        }

        $filters = [
            'minPrice' => $request->query->get('minPrice'),
            'maxPrice' => $request->query->get('maxPrice'),
            'promoOnly' => $request->query->getBoolean('promoOnly'),
            'sort' => $request->query->get('sort', 'newest'),
        ];

        $page = $request->query->getInt('page', 1);
        $products = $produitRepository->findByCategory($category, $filters, $page);

        return $this->render('category/show.html.twig', [
            'category' => $category,
            'products' => $products,
            'filters' => $filters,
            'currentPage' => $page,
        ]);
    }

    /**
     * Renders the category menu in the layout
     */
    public function menu(CategorieRepository $categorieRepository): Response
    {
        return $this->render('layout/_category_menu.html.twig', [
            'categories' => $categorieRepository->findAll(),
        ]);
    }
}
