<?php

namespace App\Controller;

use App\Entity\Categorie;
use App\Entity\Produit;
use App\Entity\Reclamation;
use App\Form\CategorieType;
use App\Form\ProductType;
use App\Repository\CategorieRepository;
use App\Repository\ProduitRepository;
use App\Repository\ReclamationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/agent')]
class AgentController extends AbstractController
{
    #[Route('/', name: 'agent_dashboard')]
    public function dashboard(
        ProduitRepository $produitRepository,
        CategorieRepository $categorieRepository,
        ReclamationRepository $reclamationRepository
    ): Response {
        $stats = [
            'totalProducts' => count($produitRepository->findAll()),
            'totalCategories' => count($categorieRepository->findAll()),
            'pendingClaims' => count($reclamationRepository->findBy(['statut' => 'ouverte'])),
            'processingClaims' => count($reclamationRepository->findBy(['statut' => 'en_cours'])),
        ];

        $recentClaims = $reclamationRepository->findBy([], ['dateCreation' => 'DESC'], 5);

        return $this->render('agent/dashboard.html.twig', [
            'stats' => $stats,
            'recentClaims' => $recentClaims,
        ]);
    }

    // ========== PRODUCT MANAGEMENT ==========

    #[Route('/products', name: 'agent_product_index')]
    public function productIndex(ProduitRepository $produitRepository): Response
    {
        $products = $produitRepository->findAll();

        return $this->render('agent/product/index.html.twig', [
            'products' => $products,
        ]);
    }

    #[Route('/products/new', name: 'agent_product_new')]
    public function productNew(Request $request, EntityManagerInterface $em): Response
    {
        $product = new Produit();
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile $imageFile */
            $imageFile = $form->get('image')->getData();

            if ($imageFile) {
                $newFilename = uniqid().'.'.$imageFile->guessExtension();

                try {
                    $imageFile->move(
                        $this->getParameter('products_images_directory'),
                        $newFilename
                    );
                    $product->setImage($newFilename);
                } catch (FileException $e) {
                    $this->addFlash('error', 'Erreur lors de l\'upload de l\'image');
                }
            }

            $em->persist($product);
            $em->flush();

            $this->addFlash('success', 'Produit créé avec succès.');
            return $this->redirectToRoute('agent_product_index');
        }

        return $this->render('agent/product/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/products/{id}', name: 'agent_product_show', requirements: ['id' => '\d+'])]
    public function productShow(Produit $product): Response
    {
        return $this->render('agent/product/show.html.twig', [
            'product' => $product,
        ]);
    }

    #[Route('/products/{id}/edit', name: 'agent_product_edit')]
    public function productEdit(Request $request, Produit $product, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile $imageFile */
            $imageFile = $form->get('image')->getData();

            if ($imageFile) {
                $newFilename = uniqid().'.'.$imageFile->guessExtension();

                try {
                    $imageFile->move(
                        $this->getParameter('products_images_directory'),
                        $newFilename
                    );
                    
                    // Optionnel: supprimer l'ancienne image si elle existe
                    if ($product->getImage()) {
                        $oldImagePath = $this->getParameter('products_images_directory').'/'.$product->getImage();
                        if (file_exists($oldImagePath)) {
                            unlink($oldImagePath);
                        }
                    }

                    $product->setImage($newFilename);
                } catch (FileException $e) {
                    $this->addFlash('error', 'Erreur lors de l\'upload de l\'image');
                }
            }

            $em->flush();

            $this->addFlash('success', 'Produit modifié avec succès.');
            return $this->redirectToRoute('agent_product_index');
        }

        return $this->render('agent/product/edit.html.twig', [
            'product' => $product,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/products/{id}/delete', name: 'agent_product_delete', methods: ['POST'])]
    public function productDelete(Request $request, Produit $product, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete'.$product->getId(), $request->request->get('_token'))) {
            $em->remove($product);
            $em->flush();

            $this->addFlash('success', 'Produit supprimé avec succès.');
        }

        return $this->redirectToRoute('agent_product_index');
    }

    // ========== CATEGORY MANAGEMENT ==========

    #[Route('/categories', name: 'agent_category_index')]
    public function categoryIndex(CategorieRepository $categorieRepository): Response
    {
        $categories = $categorieRepository->findAll();

        return $this->render('agent/category/index.html.twig', [
            'categories' => $categories,
        ]);
    }

    #[Route('/categories/new', name: 'agent_category_new')]
    public function categoryNew(Request $request, EntityManagerInterface $em): Response
    {
        $category = new Categorie();
        $form = $this->createForm(CategorieType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($category);
            $em->flush();

            $this->addFlash('success', 'Catégorie créée avec succès.');
            return $this->redirectToRoute('agent_category_index');
        }

        return $this->render('agent/category/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/categories/{id}', name: 'agent_category_show', requirements: ['id' => '\d+'])]
    public function categoryShow(Categorie $category): Response
    {
        return $this->render('agent/category/show.html.twig', [
            'category' => $category,
        ]);
    }

    #[Route('/categories/{id}/edit', name: 'agent_category_edit')]
    public function categoryEdit(Request $request, Categorie $category, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(CategorieType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', 'Catégorie modifiée avec succès.');
            return $this->redirectToRoute('agent_category_index');
        }

        return $this->render('agent/category/edit.html.twig', [
            'category' => $category,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/categories/{id}/delete', name: 'agent_category_delete', methods: ['POST'])]
    public function categoryDelete(Request $request, Categorie $category, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete'.$category->getId(), $request->request->get('_token'))) {
            $em->remove($category);
            $em->flush();

            $this->addFlash('success', 'Catégorie supprimée avec succès.');
        }

        return $this->redirectToRoute('agent_category_index');
    }

    // ========== RECLAMATION MANAGEMENT ==========

    #[Route('/reclamations', name: 'agent_reclamation_index')]
    public function reclamationIndex(ReclamationRepository $reclamationRepository, Request $request): Response
    {
        $status = $request->query->get('status');
        $type = $request->query->get('type');

        $criteria = [];
        if ($status) {
            $criteria['statut'] = $status;
        }
        if ($type) {
            $criteria['type'] = $type;
        }

        $reclamations = empty($criteria) 
            ? $reclamationRepository->findBy([], ['dateCreation' => 'DESC'])
            : $reclamationRepository->findBy($criteria, ['dateCreation' => 'DESC']);

        return $this->render('agent/reclamation/index.html.twig', [
            'reclamations' => $reclamations,
            'currentStatus' => $status,
            'currentType' => $type,
        ]);
    }

    #[Route('/reclamations/{id}', name: 'agent_reclamation_show')]
    public function reclamationShow(Reclamation $reclamation): Response
    {
        return $this->render('agent/reclamation/show.html.twig', [
            'reclamation' => $reclamation,
        ]);
    }

    #[Route('/reclamations/{id}/process', name: 'agent_reclamation_process', methods: ['POST'])]
    public function reclamationProcess(
        Request $request,
        Reclamation $reclamation,
        EntityManagerInterface $em
    ): Response {
        if ($this->isCsrfTokenValid('process'.$reclamation->getId(), $request->request->get('_token'))) {
            $statut = $request->request->get('statut');
            $decision = $request->request->get('decision');

            $reclamation->setStatut($statut);
            if ($decision) {
                $reclamation->setDecision($decision);
            }
            
            // Assign the agent if not already assigned
            if (!$reclamation->getAgent()) {
                // Assuming the logged-in user is an agent
                // You would need to get the current agent from session/security
                // For now, we'll just save without agent assignment
            }

            $em->flush();

            $this->addFlash('success', 'Réclamation traitée avec succès.');
        }

        return $this->redirectToRoute('agent_reclamation_show', ['id' => $reclamation->getId()]);
    }
}
