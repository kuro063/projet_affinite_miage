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

class ProfilController extends AbstractController
{
    // Retourne le profil choisi dans la session (ou null)
    private function profilCourant(Request $request, ProfilRepository $repo): ?Profil
    {
        $id = $request->getSession()->get('profil_id');
        if (!$id) {
            return null;
        }

        return $repo->findOneBy(['id' => $id, 'actif' => true]);
    }

    // Récupère les champs du formulaire
    private function lireFormulaire(Request $request): array
    {
        return [
            'pseudo' => trim((string) $request->request->get('pseudo', '')),
            'dateNaissance' => trim((string) $request->request->get('dateNaissance', '')),
            'ville' => trim((string) $request->request->get('ville', '')),
            'description' => trim((string) $request->request->get('description', '')),
        ];
    }

    // Vérifie les champs et retourne la liste des erreurs
    private function verifier(array $valeurs, Profil $profil, ProfilRepository $repo): array
    {
        $erreurs = [];

        // Pseudo
        if ($valeurs['pseudo'] === '' || mb_strlen($valeurs['pseudo']) > 50) {
            $erreurs[] = 'Le pseudo est obligatoire et ne doit pas dépasser 50 caractères.';
        } else {
            $existant = $repo->findOneBy(['pseudo' => $valeurs['pseudo']]);
            // On a le droit de garder son propre pseudo
            if ($existant && $existant->getId() !== $profil->getId()) {
                $erreurs[] = 'Ce pseudo est déjà utilisé.';
            }
        }

        // Ville
        if ($valeurs['ville'] === '' || mb_strlen($valeurs['ville']) > 100) {
            $erreurs[] = 'La ville est obligatoire et ne doit pas dépasser 100 caractères.';
        }

        // Présentation
        if ($valeurs['description'] === '') {
            $erreurs[] = 'La présentation est obligatoire.';
        }

        // Date de naissance (il faut avoir 18 ans)
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $valeurs['dateNaissance']);
        if (!$date || $date->format('Y-m-d') !== $valeurs['dateNaissance']) {
            $erreurs[] = 'La date de naissance est invalide.';
        } elseif ($date > new \DateTimeImmutable('today -18 years')) {
            $erreurs[] = 'Vous devez avoir au moins 18 ans.';
        }

        return $erreurs;
    }

    // Copie les valeurs du formulaire dans le profil
    private function remplir(Profil $profil, array $valeurs): void
    {
        $profil->setPseudo($valeurs['pseudo']);
        $profil->setDateNaissance(new \DateTimeImmutable($valeurs['dateNaissance']));
        $profil->setVille($valeurs['ville']);
        $profil->setDescription($valeurs['description']);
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
        $profil = $repo->findOneBy(['id' => $id, 'actif' => true]);
        if (!$profil) {
            throw $this->createNotFoundException('Profil introuvable.');
        }

        $moi = $this->profilCourant($request, $repo);
        $envoye = false;
        $recu = false;

        if ($moi) {
            $envoye = $coeurRepo->findOneBy(['emetteur' => $moi, 'destinataire' => $profil]) !== null;
            $recu = $coeurRepo->findOneBy(['emetteur' => $profil, 'destinataire' => $moi]) !== null;
        }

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

        // Si l'âge est vide ou n'est pas un nombre, on ne filtre pas
        $ageMin = ctype_digit($saisieMin) ? (int) $saisieMin : null;
        $ageMax = ctype_digit($saisieMax) ? (int) $saisieMax : null;

        $erreur = null;
        $profils = [];

        if ($ageMin !== null && ($ageMin < 18 || $ageMin > 99)) {
            $erreur = 'Les âges doivent être compris entre 18 et 99 ans.';
        } elseif ($ageMax !== null && ($ageMax < 18 || $ageMax > 99)) {
            $erreur = 'Les âges doivent être compris entre 18 et 99 ans.';
        } elseif ($ageMin !== null && $ageMax !== null && $ageMin > $ageMax) {
            $erreur = 'L\'âge minimum ne peut pas dépasser l\'âge maximum.';
        }

        if ($erreur === null) {
            // On enlève mon profil et ceux à qui j'ai déjà envoyé un coeur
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
    public function nouveau(Request $request, ProfilRepository $repo, EntityManagerInterface $em): Response
    {
        $valeurs = [];
        $erreurs = [];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('profil_nouveau', $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide');
            }

            $profil = new Profil();
            $valeurs = $this->lireFormulaire($request);
            $erreurs = $this->verifier($valeurs, $profil, $repo);

            if (empty($erreurs)) {
                $this->remplir($profil, $valeurs);
                $em->persist($profil);
                $em->flush();

                $this->addFlash('success', 'Le profil a bien été créé.');

                return $this->redirectToRoute('profil_show', ['id' => $profil->getId()]);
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
    public function modifier(int $id, Request $request, ProfilRepository $repo, EntityManagerInterface $em): Response
    {
        $profil = $repo->findOneBy(['id' => $id, 'actif' => true]);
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

            $valeurs = $this->lireFormulaire($request);
            $erreurs = $this->verifier($valeurs, $profil, $repo);

            if (empty($erreurs)) {
                $this->remplir($profil, $valeurs);
                $em->flush();

                // Si c'est mon profil, on met à jour le pseudo affiché dans le menu
                $session = $request->getSession();
                if ($session->get('profil_id') === $profil->getId()) {
                    $session->set('profil_pseudo', $profil->getPseudo());
                }

                $this->addFlash('success', 'Profil modifié avec succès.');

                return $this->redirectToRoute('profil_show', ['id' => $id]);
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
