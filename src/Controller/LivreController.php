<?php

namespace App\Controller;

use App\Repository\LivreRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class LivreController extends AbstractController
{
    #[Route('/livres/{id}', name: 'app_livre_show', methods: ['GET'], requirements: ['id' => '\\d+'])]
    public function show(int $id, LivreRepository $livreRepository): Response
    {
        $livre = $livreRepository->findForPublicShow($id);

        if ($livre === null) {
            throw $this->createNotFoundException('Le livre demandé n\'existe pas.');
        }

        return $this->render('livre/show.html.twig', [
            'livre' => $livre,
        ]);
    }
}
