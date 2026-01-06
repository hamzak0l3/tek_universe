<?php

namespace App\Controller;

use App\Repository\ProduitRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/promotion')]
#[IsGranted('ROLE_AGENT')]
class AdminPromotionController extends AbstractController
{
    #[Route('/', name: 'admin_promotion_index', methods: ['GET'])]
    public function index(ProduitRepository $produitRepository): Response
    {
        return $this->render('admin/promotion/index.html.twig', [
            'products' => $produitRepository->findBy(['isPromo' => true]),
        ]);
    }

    #[Route('/{id}/toggle', name: 'admin_promotion_toggle', methods: ['POST'])]
    public function toggle(int $id, Request $request, ProduitRepository $produitRepository, EntityManagerInterface $entityManager): Response
    {
        $product = $produitRepository->find($id);
        if ($product && $this->isCsrfTokenValid('toggle'.$product->getId(), $request->request->get('_token'))) {
            $product->setIsPromo(!$product->isPromo());
            $entityManager->flush();
            $this->addFlash('success', 'Statut promotion mis à jour.');
        }

        return $this->redirectToRoute('admin_promotion_index');
    }
}
