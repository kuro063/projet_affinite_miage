<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;

final class MainController extends AbstractController
{
    #[Route('/main', name: 'app_main')]
    public function index(): JsonResponse
    {
        return $this->json([
            'message' => 'Welcome to your new controller!',
            'path' => 'src/Controller/MainController.php',
        ]);
    }

    #[Route('/bonjour/{nom}', name: 'bonjour', defaults: ['nom' => 'Inconnu'])]
    public function indexbis(string $nom): Response
    {
        return $this->render('main/bonjour.html.twig', [
            'nom' => $nom,
        ]);
    }


    //#[Route('/calcul/{num}', name : 'app_calc', requirements: ['num' => '^([0-9]\d?|100)$'])]
    public function indexter(int $valeur): Response
    {
        return new Response("Voici le nombre choisi $valeur");
    }
}
