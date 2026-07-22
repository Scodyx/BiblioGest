<?php

namespace App\Controller;

use App\Repository\AdherentRepository;
use App\Repository\EmpruntRepository;
use App\Repository\LivreRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class AdminController extends AbstractController
{
    #[Route('/admin', name: 'app_admin_dashboard', methods: ['GET'])]
    public function index(
        LivreRepository $livreRepository,
        AdherentRepository $adherentRepository,
        EmpruntRepository $empruntRepository,
    ): Response {
        return $this->render('admin/dashboard.html.twig', [
            'nombreLivres' => $livreRepository->count([]),
            'nombreLivresDisponibles' => $livreRepository->countDisponibles(),
            'nombreLivresIndisponibles' => $livreRepository->countIndisponibles(),
            'nombreAdherents' => $adherentRepository->count([]),
            'nombreEmprunts' => $empruntRepository->count([]),
            'nombreEmpruntsEnCours' => $empruntRepository->countEnCours(),
            'nombreEmpruntsRetournes' => $empruntRepository->countRetournes(),
            'nombreEmpruntsEnRetard' => $empruntRepository->countEnRetard(),
        ]);
    }
}
