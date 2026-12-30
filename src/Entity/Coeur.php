<?php

namespace App\Entity;

use App\Repository\CoeurRepository;
use Doctrine\ORM\Mapping as ORM;

// Q 2.1.2 :
// Type PHP = objet (?Profil), pas un entier (l'entier emetteur_id n'existe qu'en BDD).

// Q 2.1.6 :
// - emetteur et destinataire deviennent les colonnes entières (clés étrangères) emetteur_id et destinataire_id pointant vers profil(id).
// - Index unique 'coeur_unique' sur (emetteur_id, destinataire_id) pour bloquer les doublons.
// - Si un profil est supprimé définitivement, tous ses coeurs (envoyés et reçus) sont supprimés automatiquement grâce à ON DELETE CASCADE.

#[ORM\Entity(repositoryClass: CoeurRepository::class)]
#[ORM\UniqueConstraint(name: 'coeur_unique', columns: ['emetteur_id', 'destinataire_id'])]
class Coeur
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;
    
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Profil $emetteur = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Profil $destinataire = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateEnvoi = null;

    public function __construct()
    {
        $this->dateEnvoi = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmetteur(): ?Profil
    {
        return $this->emetteur;
    }

    public function setEmetteur(?Profil $emetteur): static
    {
        $this->emetteur = $emetteur;

        return $this;
    }

    public function getDestinataire(): ?Profil
    {
        return $this->destinataire;
    }

    public function setDestinataire(?Profil $destinataire): static
    {
        $this->destinataire = $destinataire;

        return $this;
    }

    public function getDateEnvoi(): ?\DateTimeImmutable
    {
        return $this->dateEnvoi;
    }

    public function setDateEnvoi(\DateTimeImmutable $dateEnvoi): static
    {
        $this->dateEnvoi = $dateEnvoi;

        return $this;
    }
}
