<?php

namespace App\Controller;

use App\Entity\Coeur;
use App\Entity\Profil;
use App\Repository\CoeurRepository;
use App\Repository\ProfilRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CoeurController extends AbstractController
{
    private function profilCourant(Request $request, ProfilRepository $repo): ?Profil
    {
        $id = $request->getSession()->get('profil_id');
        $profil = $id ? $repo->find($id) : null;

        return ($profil && $profil->isActif()) ? $profil : null;
    }

    #[Route('/profils/{id<\d+>}/coeur', name: 'coeur_envoyer', methods: ['POST'])]
    public function envoyer(int $id, Request $request, ProfilRepository $profilRepo, CoeurRepository $coeurRepo, EntityManagerInterface $em): Response
    {
        // a) Jeton CSRF
        if (!$this->isCsrfTokenValid('coeur_envoyer_' . $id, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }

        // b) Profil courant obligatoire
        $moi = $this->profilCourant($request, $profilRepo);
        if (!$moi) {
            $this->addFlash('warning', 'Choisissez d\'abord un profil.');

            return $this->redirectToRoute('demo_connexion');
        }

        // c) Destinataire existant et actif
        $cible = $profilRepo->find($id);
        if (!$cible || !$cible->isActif()) {
            throw $this->createNotFoundException('Profil introuvable');
        }

        if ($cible->getId() === $moi->getId()) {
            // d) Pas de coeur à soi-même
            $this->addFlash('error', 'Vous ne pouvez pas vous envoyer un cœur à vous-même.');
        } elseif ($coeurRepo->findOneBy(['emetteur' => $moi, 'destinataire' => $cible])) {
            // e) Pas de doublon
            $this->addFlash('warning', 'Vous avez déjà envoyé un cœur à ' . $cible->getPseudo() . '.');
        } else {
            // f) Enregistrement
            $coeur = new Coeur();
            $coeur->setEmetteur($moi);
            $coeur->setDestinataire($cible);
            $em->persist($coeur);
            $em->flush();

            // g) Match si le coeur inverse existe déjà
            if ($coeurRepo->findOneBy(['emetteur' => $cible, 'destinataire' => $moi])) {
                $this->addFlash('success', 'C\'est un match avec ' . $cible->getPseudo() . ' !');
            } else {
                $this->addFlash('success', 'Cœur envoyé à ' . $cible->getPseudo() . '.');
            }
        }

        // h) Retour à la fiche
        return $this->redirectToRoute('profil_show', ['id' => $id]);
    }

    #[Route('/mes-coeurs', name: 'coeur_mes_coeurs', methods: ['GET'])]
    public function mesCoeurs(Request $request, ProfilRepository $profilRepo, CoeurRepository $coeurRepo): Response
    {
        $moi = $this->profilCourant($request, $profilRepo);
        if (!$moi) {
            $this->addFlash('warning', 'Choisissez d\'abord un profil.');

            return $this->redirectToRoute('demo_connexion');
        }

        return $this->render('coeur/mes_coeurs.html.twig', [
            'matchs' => $coeurRepo->findMatchs($moi),
            'envoyes' => $coeurRepo->findBy(['emetteur' => $moi], ['dateEnvoi' => 'DESC']),
            'recus' => $coeurRepo->findBy(['destinataire' => $moi], ['dateEnvoi' => 'DESC']),
        ]);
    }

    #[Route('/coeurs/{id<\d+>}/retirer', name: 'coeur_retirer', methods: ['POST'])]
    public function retirer(int $id, Request $request, ProfilRepository $profilRepo, CoeurRepository $coeurRepo, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('coeur_retirer_' . $id, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }

        $coeur = $coeurRepo->find($id);
        if (!$coeur) {
            throw $this->createNotFoundException('Cœur introuvable');
        }

        // Le bouton masqué ne protège rien : on revérifie l'émetteur côté serveur.
        $moi = $this->profilCourant($request, $profilRepo);
        if (!$moi || $coeur->getEmetteur()->getId() !== $moi->getId()) {
            throw $this->createAccessDeniedException('Ce cœur ne vous appartient pas');
        }

        $em->remove($coeur);
        $em->flush();

        $this->addFlash('success', 'Le cœur a été retiré.');

        return $this->redirectToRoute('coeur_mes_coeurs');
    }
}
