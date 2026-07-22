<?php

namespace App\Entity;

use App\Repository\LivreRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: LivreRepository::class)]
#[UniqueEntity(fields: ['isbn'], message: 'Cet ISBN est déjà utilisé.')] 
class Livre
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le titre ne peut pas être vide.')]
    #[Assert\Length(max: 255)]
    private string $titre;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'L\'auteur ne peut pas être vide.')]
    #[Assert\Length(max: 255)]
    private string $auteur;

    #[ORM\Column(length: 17, unique: true)]
    #[Assert\NotBlank(message: 'L\'ISBN ne peut pas être vide.')]
    #[Assert\Length(max: 17)]
    private string $isbn;

    #[ORM\Column(type: 'integer')]
    #[Assert\Positive(message: 'L\'année de publication doit être positive.')] 
    private int $anneePublication;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'La catégorie ne peut pas être vide.')]
    #[Assert\Length(max: 100)]
    private string $categorie;

    #[ORM\Column(type: 'boolean', options: ['default' => true])]
    private bool $disponible = true;

    #[ORM\OneToMany(mappedBy: 'livre', targetEntity: Emprunt::class)]
    private Collection $emprunts;

    public function __construct()
    {
        $this->emprunts = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitre(): string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): self
    {
        $this->titre = $titre;

        return $this;
    }

    public function getAuteur(): string
    {
        return $this->auteur;
    }

    public function setAuteur(string $auteur): self
    {
        $this->auteur = $auteur;

        return $this;
    }

    public function getIsbn(): string
    {
        return $this->isbn;
    }

    public function setIsbn(string $isbn): self
    {
        $this->isbn = $isbn;

        return $this;
    }

    public function getAnneePublication(): int
    {
        return $this->anneePublication;
    }

    public function setAnneePublication(int $anneePublication): self
    {
        $this->anneePublication = $anneePublication;

        return $this;
    }

    public function getCategorie(): string
    {
        return $this->categorie;
    }

    public function setCategorie(string $categorie): self
    {
        $this->categorie = $categorie;

        return $this;
    }

    public function isDisponible(): bool
    {
        return $this->disponible;
    }

    public function setDisponible(bool $disponible): self
    {
        $this->disponible = $disponible;

        return $this;
    }

    /**
     * @return Collection<int, Emprunt>
     */
    public function getEmprunts(): Collection
    {
        return $this->emprunts;
    }

    public function addEmprunt(Emprunt $emprunt): self
    {
        if (!$this->emprunts->contains($emprunt)) {
            $this->emprunts->add($emprunt);
            $emprunt->setLivre($this);
        }

        return $this;
    }
}
