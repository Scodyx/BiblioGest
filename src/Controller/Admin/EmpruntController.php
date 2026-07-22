<?php

namespace App\Controller\Admin;

use App\Entity\Adherent;
use App\Entity\Emprunt;
use App\Entity\Livre;
use App\Form\NouvelEmpruntType;
use App\Repository\EmpruntRepository;
use App\Service\EmpruntManager;
use DomainException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/emprunts', name: 'app_admin_emprunt_')]
#[IsGranted('ROLE_ADMIN')]
class EmpruntController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(EmpruntRepository $empruntRepository): Response
    {
        return $this->render('admin/emprunt/index.html.twig', [
            'emprunts' => $empruntRepository->findAllWithRelations(),
        ]);
    }

    #[Route('/nouveau', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request, EmpruntManager $empruntManager): Response
    {
        $form = $this->createForm(NouvelEmpruntType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $livre = $form->get('livre')->getData();
            $adherent = $form->get('adherent')->getData();

            if (!$livre instanceof Livre || !$adherent instanceof Adherent) {
                throw new \LogicException('Le livre et l’adhérent sélectionnés sont invalides.');
            }

            try {
                $empruntManager->emprunter($livre, $adherent);
                $this->addFlash('success', 'L’emprunt a été enregistré avec succès.');

                return $this->redirectToRoute('app_admin_emprunt_index');
            } catch (DomainException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }
        }

        return $this->render('admin/emprunt/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\\d+'], methods: ['GET'])]
    public function show(Emprunt $emprunt): Response
    {
        return $this->render('admin/emprunt/show.html.twig', [
            'emprunt' => $emprunt,
        ]);
    }

    #[Route('/{id}/retour', name: 'return', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function return(Request $request, Emprunt $emprunt, EmpruntManager $empruntManager): Response
    {
        if (!$this->isCsrfTokenValid('return-emprunt-'.$emprunt->getId(), $request->request->getString('_token'))) {
            $this->addFlash('error', 'Le jeton de sécurité est invalide. Le retour n’a pas été enregistré.');

            return $this->redirectToRoute('app_admin_emprunt_index');
        }

        try {
            $empruntManager->retourner($emprunt);
            $this->addFlash('success', 'Le retour a été enregistré avec succès.');
        } catch (DomainException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('app_admin_emprunt_index');
    }
}
