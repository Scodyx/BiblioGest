<?php

namespace App\Controller\Admin;

use App\Entity\Adherent;
use App\Form\AdherentType;
use App\Repository\AdherentRepository;
use App\Repository\EmpruntRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/adherents', name: 'app_admin_adherent_')]
#[IsGranted('ROLE_ADMIN')]
class AdherentController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(AdherentRepository $adherentRepository): Response
    {
        return $this->render('admin/adherent/index.html.twig', [
            'adherents' => $adherentRepository->findBy([], ['nom' => 'ASC', 'prenom' => 'ASC']),
        ]);
    }

    #[Route('/nouveau', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $adherent = new Adherent();
        $form = $this->createForm(AdherentType::class, $adherent);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($adherent);
            $entityManager->flush();
            $this->addFlash('success', 'L’adhérent a été ajouté avec succès.');

            return $this->redirectToRoute('app_admin_adherent_index');
        }

        return $this->render('admin/adherent/new.html.twig', [
            'adherent' => $adherent,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\\d+'], methods: ['GET'])]
    public function show(Adherent $adherent, EmpruntRepository $empruntRepository): Response
    {
        return $this->render('admin/adherent/show.html.twig', [
            'adherent' => $adherent,
            'historique' => $empruntRepository->findHistoriqueByAdherent($adherent),
        ]);
    }

    #[Route('/{id}/modifier', name: 'edit', requirements: ['id' => '\\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, Adherent $adherent, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(AdherentType::class, $adherent);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'L’adhérent a été modifié avec succès.');

            return $this->redirectToRoute('app_admin_adherent_index');
        }

        return $this->render('admin/adherent/edit.html.twig', [
            'adherent' => $adherent,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'delete', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function delete(Request $request, Adherent $adherent, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('delete-adherent-'.$adherent->getId(), $request->request->getString('_token'))) {
            $this->addFlash('error', 'Le jeton de sécurité est invalide. L’adhérent n’a pas été supprimé.');

            return $this->redirectToRoute('app_admin_adherent_index');
        }

        if (!$adherent->getEmprunts()->isEmpty()) {
            $this->addFlash('error', 'Cet adhérent possède un historique d’emprunt et ne peut pas être supprimé.');

            return $this->redirectToRoute('app_admin_adherent_index');
        }

        $entityManager->remove($adherent);
        $entityManager->flush();
        $this->addFlash('success', 'L’adhérent a été supprimé avec succès.');

        return $this->redirectToRoute('app_admin_adherent_index');
    }
}
