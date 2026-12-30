<?php

namespace App\Controller;

use App\Service\TuteurProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class TuteurController extends AbstractController
{
    #[Route('/tuteurs', name: 'tuteur_index', methods: ['GET'])]
    public function index(TuteurProvider $provider, Request $request): Response
    {
        $tuteurs = $provider->findAll();

        // 1. Récupération des paramètres de l'URL (?sort=...&dir=...)
        $sort = $request->query->get('sort', 'nom');
        $dir = $request->query->get('dir', 'asc');
        $vue = $request->query->get('vue', 'tableau');

        // 2. Liste blanche (sécurité)
        $colonnesAutorisees = ['nom', 'entreprise', 'nb_etudiants'];
        if (!in_array($sort, $colonnesAutorisees, true)) {
            $sort = 'nom';
        }
        if (!in_array($dir, ['asc', 'desc'], true)) {
            $dir = 'asc';
        }

        // 3. Tri du tableau
        usort($tuteurs, function (array $a, array $b) use ($sort, $dir): int {
            if ($sort === 'nb_etudiants') {
                $valA = count($a['etudiants']);
                $valB = count($b['etudiants']);
            } else {
                $valA = $a[$sort];
                $valB = $b[$sort];
            }

            $comparaison = $valA <=> $valB; //Comparaison par ordre croissant (spaceship operator)

            return $dir === 'desc' ? -$comparaison : $comparaison; // "-" inverse la comparaison dans le cas d'un tri décroissant
        });

        return $this->render('tuteur/index.html.twig', [
            'tuteurs' => $tuteurs,
            'sort' => $sort,
            'dir' => $dir,
            'vue' => $vue,
        ]);
    }

    #[Route('/tuteurs/{id<\d+>}', name: 'tuteur_show', methods: ['GET'])]
    public function show(int $id, TuteurProvider $provider): Response
    {
        $tuteur = $provider->find($id);

        if ($tuteur === null) {
            throw $this->createNotFoundException('Tuteur introuvable');
        }

        return $this->render('tuteur/show.html.twig', [
            'tuteur' => $tuteur,
        ]);
    }
}