<?php

namespace App\Controller;

use App\Entity\Profil;
use App\Repository\CoeurRepository;
use App\Repository\ProfilRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ProfilController extends AbstractController
{
    private function profilCourant(Request $request, ProfilRepository $repo): ?Profil
    {
        $id = $request->getSession()->get('profil_id');
        $profil = $id ? $repo->find($id) : null;

        return ($profil && $profil->isActif()) ? $profil : null;
    }

    #[Route('/profils', name: 'profil_index', methods: ['GET'])]
    public function index(ProfilRepository $repo, Request $request): Response
    {
        $ville = trim((string) $request->query->get('ville', ''));
        $pseudo = trim((string) $request->query->get('pseudo', ''));

        return $this->render('profil/index.html.twig', [
            'profils' => $repo->rechercher($ville, $pseudo),
            'ville' => $ville,
            'pseudo' => $pseudo,
        ]);
    }

    #[Route('/profils/{id<\d+>}', name: 'profil_show', methods: ['GET'])]
    public function show(int $id, Request $request, ProfilRepository $repo, CoeurRepository $coeurRepo): Response
    {
        $profil = $repo->find($id);

        if (!$profil) {
            throw $this->createNotFoundException('Profil introuvable.');
        }

        // État de la relation avec le profil courant
        $moi = $this->profilCourant($request, $repo);
        $envoye = $moi && $coeurRepo->findOneBy(['emetteur' => $moi, 'destinataire' => $profil]);
        $recu = $moi && $coeurRepo->findOneBy(['emetteur' => $profil, 'destinataire' => $moi]);

        return $this->render('profil/show.html.twig', [
            'profil' => $profil,
            'moi' => $moi,
            'envoye' => $envoye,
            'recu' => $recu,
            'match' => $envoye && $recu,
        ]);
    }

    #[Route('/decouvrir', name: 'profil_decouvrir', methods: ['GET'])]
    public function decouvrir(Request $request, ProfilRepository $repo, CoeurRepository $coeurRepo): Response
    {
        $moi = $this->profilCourant($request, $repo);
        if (!$moi) {
            $this->addFlash('warning', 'Choisissez d\'abord un profil.');

            return $this->redirectToRoute('demo_connexion');
        }

        $ville = trim((string) $request->query->get('ville', ''));
        $saisieMin = trim((string) $request->query->get('ageMin', ''));
        $saisieMax = trim((string) $request->query->get('ageMax', ''));

        // Une saisie vide ou non numérique signifie « aucun filtre »
        $ageMin = ctype_digit($saisieMin) ? (int) $saisieMin : null;
        $ageMax = ctype_digit($saisieMax) ? (int) $saisieMax : null;

        $erreur = null;
        $profils = [];

        foreach ([$ageMin, $ageMax] as $age) {
            if ($age !== null && ($age < 18 || $age > 99)) {
                $erreur = 'Les âges doivent être compris entre 18 et 99 ans.';
            }
        }
        if ($erreur === null && $ageMin !== null && $ageMax !== null && $ageMin > $ageMax) {
            $erreur = 'L\'âge minimum ne peut pas dépasser l\'âge maximum.';
        }

        if ($erreur === null) {
            // Contient toujours au moins mon identifiant : NOT IN () vide serait invalide en SQL
            $exclus = [$moi->getId()];
            foreach ($coeurRepo->findBy(['emetteur' => $moi]) as $coeur) {
                $exclus[] = $coeur->getDestinataire()->getId();
            }

            $profils = $repo->decouvrir($exclus, $ville, $ageMin, $ageMax);
        }

        return $this->render('profil/decouvrir.html.twig', [
            'profils' => $profils,
            'erreur' => $erreur,
            'ville' => $ville,
            'ageMin' => $saisieMin,
            'ageMax' => $saisieMax,
        ]);
    }

    #[Route('/profils/nouveau', name: 'profil_nouveau', methods: ['GET', 'POST'])]
    public function nouveau(Request $request, ProfilRepository $repo, EntityManagerInterface $em): Response {
        $valeurs = [];
        $erreurs = [];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('profil_nouveau', $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide');
            }

            // 1. Récupération des champs avec trim()
            $valeurs = [
                'pseudo' => trim((string) $request->request->get('pseudo', '')),
                'dateNaissance' => trim((string) $request->request->get('dateNaissance', '')),
                'ville' => trim((string) $request->request->get('ville', '')),
                'description' => trim((string) $request->request->get('description', '')),
            ];

            // 2. Validation du pseudo
            if ($valeurs['pseudo'] === '' || mb_strlen($valeurs['pseudo']) > 50) { //mb_strlen compte bien les caractères accentués
                $erreurs[] = 'Le pseudo est obligatoire et ne doit pas dépasser 50 caractères.';
            } elseif ($repo->findOneBy(['pseudo' => $valeurs['pseudo']])) {
                $erreurs[] = 'Ce pseudo est déjà utilisé.';
            }

            // 3. Validation de la ville
            if ($valeurs['ville'] === '' || mb_strlen($valeurs['ville']) > 100) {
                $erreurs[] = 'La ville est obligatoire et ne doit pas dépasser 100 caractères.';
            }

            // 4. Validation de la description
            if ($valeurs['description'] === '') {
                $erreurs[] = 'La présentation est obligatoire.';
            }

            // 5. Validation de la date de naissance (format strict + au moins 18 ans)
            $dateNaissance = \DateTimeImmutable::createFromFormat('!Y-m-d', $valeurs['dateNaissance']);
            if (!$dateNaissance || $dateNaissance->format('Y-m-d') !== $valeurs['dateNaissance']) {
                $erreurs[] = 'La date de naissance est invalide.';
            } else {
                $dateLimite = (new \DateTimeImmutable('today'))->modify('-18 years');
                if ($dateNaissance > $dateLimite) {
                    $erreurs[] = 'Vous devez avoir au moins 18 ans.';
                }
            }

            if (empty($erreurs)) {
                $profil = new Profil();
                $profil->setPseudo($valeurs['pseudo']);
                $profil->setDateNaissance($dateNaissance);
                $profil->setVille($valeurs['ville']);
                $profil->setDescription($valeurs['description']);

                $em->persist($profil);
                $em->flush();

                $this->addFlash('success', 'Le profil a bien été créé.');

                return $this->redirectToRoute('profil_show', [
                    'id' => $profil->getId(),
                ]);
            }
        }

        return $this->render('profil/formulaire.html.twig', [
            'titre' => 'Nouveau profil',
            'valeurs' => $valeurs,
            'erreurs' => $erreurs,
            'action' => 'profil_nouveau',
            'parametres' => [],
            'token_id' => 'profil_nouveau',
        ]);
    }

    #[Route('/profils/{id<\d+>}/modifier', name: 'profil_modifier', methods: ['GET', 'POST'])]
    public function modifier(int $id, Request $request, ProfilRepository $repo, EntityManagerInterface $em): Response {
        $profil = $repo->find($id);
        if (!$profil) {
            throw $this->createNotFoundException('Profil introuvable.');
        }

        $valeurs = [
            'pseudo' => $profil->getPseudo(),
            'dateNaissance' => $profil->getDateNaissance()->format('Y-m-d'),
            'ville' => $profil->getVille(),
            'description' => $profil->getDescription(),
        ];

        $erreurs = [];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('profil_modifier_' . $id, $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide');
            }

            // 1. Récupération des nouvelles valeurs
            $valeurs = [
                'pseudo' => trim((string) $request->request->get('pseudo', '')),
                'dateNaissance' => trim((string) $request->request->get('dateNaissance', '')),
                'ville' => trim((string) $request->request->get('ville', '')),
                'description' => trim((string) $request->request->get('description', '')),
            ];

            // 2. Validation du pseudo (en autorisant le pseudo actuel du profil)
            if ($valeurs['pseudo'] === '' || mb_strlen($valeurs['pseudo']) > 50) {
                $erreurs[] = 'Le pseudo est obligatoire et ne doit pas dépasser 50 caractères.';
            } else {
                $existant = $repo->findOneBy(['pseudo' => $valeurs['pseudo']]);
                if ($existant && $existant->getId() !== $profil->getId()) {
                    $erreurs[] = 'Ce pseudo est déjà utilisé par un autre profil.';
                }
            }

            // 3. Validation de la ville
            if ($valeurs['ville'] === '' || mb_strlen($valeurs['ville']) > 100) {
                $erreurs[] = 'La ville est obligatoire et ne doit pas dépasser 100 caractères.';
            }

            // 4. Validation de la description
            if ($valeurs['description'] === '') {
                $erreurs[] = 'La présentation est obligatoire.';
            }

            // 5. Validation de la date de naissance
            $dateNaissance = \DateTimeImmutable::createFromFormat('!Y-m-d', $valeurs['dateNaissance']);
            if (!$dateNaissance || $dateNaissance->format('Y-m-d') !== $valeurs['dateNaissance']) {
                $erreurs[] = 'La date de naissance est invalide.';
            } else {
                $dateLimite = (new \DateTimeImmutable('today'))->modify('-18 years');
                if ($dateNaissance > $dateLimite) {
                    $erreurs[] = 'Vous devez avoir au moins 18 ans.';
                }
            }

            // 6. Mise à jour et enregistrement si aucune erreur (partie 5.4)
            if ($erreurs === []) {
                $profil->setPseudo($valeurs['pseudo']);
                $profil->setDateNaissance($dateNaissance);
                $profil->setVille($valeurs['ville']);
                $profil->setDescription($valeurs['description']);

                $em->flush();

                $this->addFlash('success', 'Profil modifié avec succès.');
                return $this->redirectToRoute('profil_show', ['id' => $profil->getId()]);
            }
        }

        return $this->render('profil/formulaire.html.twig', [
            'titre' => 'Modifier le profil',
            'valeurs' => $valeurs,
            'erreurs' => $erreurs,
            'action' => 'profil_modifier',
            'parametres' => ['id' => $id],
            'token_id' => 'profil_modifier_' . $id,
        ]);
        }
}
