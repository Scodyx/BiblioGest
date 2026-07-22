<?php

namespace App\Controller\Admin;

use App\Entity\Livre;
use App\Form\LivreType;
use App\Repository\LivreRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/livres', name: 'app_admin_livre_')]
#[IsGranted('ROLE_ADMIN')]
class LivreController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(LivreRepository $livreRepository): Response
    {
        return $this->render('admin/livre/index.html.twig', [
            'livres' => $livreRepository->findBy([], ['titre' => 'ASC']),
        ]);
    }

    #[Route('/nouveau', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $livre = new Livre();
        $form = $this->createForm(LivreType::class, $livre);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($livre);
            $entityManager->flush();
            $this->addFlash('success', 'Le livre a été ajouté avec succès.');

            return $this->redirectToRoute('app_admin_livre_index');
        }

        return $this->render('admin/livre/new.html.twig', [
            'livre' => $livre,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\\d+'], methods: ['GET'])]
    public function show(Livre $livre): Response
    {
        return $this->render('admin/livre/show.html.twig', [
            'livre' => $livre,
        ]);
    }

    #[Route('/{id}/modifier', name: 'edit', requirements: ['id' => '\\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, Livre $livre, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(LivreType::class, $livre);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Le livre a été modifié avec succès.');

            return $this->redirectToRoute('app_admin_livre_index');
        }

        return $this->render('admin/livre/edit.html.twig', [
            'livre' => $livre,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'delete', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function delete(Request $request, Livre $livre, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('delete-livre-'.$livre->getId(), $request->request->getString('_token'))) {
            $this->addFlash('error', 'Le jeton de sécurité est invalide. Le livre n’a pas été supprimé.');

            return $this->redirectToRoute('app_admin_livre_index');
        }

        if (!$livre->getEmprunts()->isEmpty()) {
            $this->addFlash('error', 'Ce livre possède un historique d’emprunt et ne peut pas être supprimé.');

            return $this->redirectToRoute('app_admin_livre_index');
        }

        $entityManager->remove($livre);
        $entityManager->flush();
        $this->addFlash('success', 'Le livre a été supprimé avec succès.');

        return $this->redirectToRoute('app_admin_livre_index');
    }
}
