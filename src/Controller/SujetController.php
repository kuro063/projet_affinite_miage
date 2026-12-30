<?php

namespace App\Controller;

use App\Service\TuteurProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class SujetController extends AbstractController
{
    #[Route('/sujets', name: 'sujet_index', methods: ['GET'])]
    public function index(TuteurProvider $provider, Request $request): Response
    {
        $tuteurs = $provider->findAll();

        // Liste unique des entreprises pour le filtre
        $entreprises = array_unique(array_column($tuteurs, 'entreprise'));
        sort($entreprises);

        // Filtre récupéré depuis l'URL (?entreprise=...)
        $entrepriseFiltre = $request->query->get('entreprise', '');

        $sujets = [];
        foreach ($tuteurs as $tuteur) {
            if ($entrepriseFiltre !== '' && $tuteur['entreprise'] !== $entrepriseFiltre) {
                continue;
            }

            foreach ($tuteur['etudiants'] as $etudiant) {
                $sujets[] = [
                    'sujet' => $etudiant['sujet'],
                    'etudiant' => $etudiant['prenom'] . ' ' . $etudiant['nom'],
                    'tuteur' => $tuteur['prenom'] . ' ' . $tuteur['nom'],
                    'entreprise' => $tuteur['entreprise'],
                    'tuteur_id' => $tuteur['id'],
                ];
            }
        }

        return $this->render('sujet/index.html.twig', [
            'sujets' => $sujets,
            'entreprises' => $entreprises,
            'entrepriseFiltre' => $entrepriseFiltre,
        ]);
    }
}