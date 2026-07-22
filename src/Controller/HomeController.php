<?php

namespace App\Controller;

use App\Repository\LivreRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(Request $request, LivreRepository $livreRepository): Response
    {
        $recherche = trim($request->query->getString('recherche'));
        $categorie = trim($request->query->getString('categorie'));

        $livres = $livreRepository->rechercherDisponibles($recherche, $categorie);
        $categories = $livreRepository->findCategoriesDisponibles();

        return $this->render('home/index.html.twig', [
            'livres' => $livres,
            'categories' => $categories,
            'recherche' => $recherche,
            'categorie' => $categorie,
            'nombreResultats' => count($livres),
        ]);
    }
}
