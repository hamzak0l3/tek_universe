<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ShopController extends AbstractController
{
    #[Route('/', name: 'shop_home')]
    public function index(): Response
    {
        // Simple in-memory data just to render the homepage
        $featuredProducts = [
            [
                'name' => 'UltraBook Pro 15"',
                'category' => 'laptop',
                'price' => 1499,
                'badge' => 'New',
                'image' => 'https://via.placeholder.com/600x400?text=Laptop',
            ],
            [
                'name' => 'SmartPhone X',
                'category' => 'phone',
                'price' => 899,
                'badge' => '10% off',
                'image' => 'https://via.placeholder.com/600x400?text=Phone',
            ],
            [
                'name' => 'Mechanical Keyboard RGB',
                'category' => 'keyboard',
                'price' => 129,
                'badge' => 'Sale',
                'image' => 'https://via.placeholder.com/600x400?text=Keyboard',
            ],
            [
                'name' => 'Noise Cancelling Headphones',
                'category' => 'accessory',
                'price' => 199,
                'badge' => 'New',
                'image' => 'https://via.placeholder.com/600x400?text=Headphones',
            ],
        ];

        $categories = [
            'laptops' => 'Laptops',
            'phones' => 'Phones',
            'keyboards' => 'Keyboards',
            'accessories' => 'Accessories',
        ];

        return $this->render('shop/index.html.twig', [
            'featuredProducts' => $featuredProducts,
            'categories' => $categories,
        ]);
    }

    #[Route('/category/{slug}', name: 'shop_category')]
    public function category(string $slug): Response
    {
        $categories = [
            'laptops' => 'Laptops',
            'phones' => 'Phones',
            'keyboards' => 'Keyboards',
            'accessories' => 'Accessories',
        ];

        if (!isset($categories[$slug])) {
            throw $this->createNotFoundException();
        }

        // Example products for a category page
        $products = [
            [
                'name' => ucfirst(rtrim($slug, 's')) . ' Model A',
                'price' => 799,
            ],
            [
                'name' => ucfirst(rtrim($slug, 's')) . ' Model B',
                'price' => 999,
            ],
            [
                'name' => ucfirst(rtrim($slug, 's')) . ' Model C',
                'price' => 1199,
            ],
        ];

        return $this->render('shop/category.html.twig', [
            'slug' => $slug,
            'categoryLabel' => $categories[$slug],
            'products' => $products,
        ]);
    }
}


