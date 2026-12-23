<?php

namespace App\Entity;

use App\Repository\CategoryRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CategoryRepository::class)]
#[UniqueEntity(fields: ['nomCategory'], message: 'Cette catégorie existe déjà.')]
class Category
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100, unique: true)]
    #[Assert\NotBlank(message: 'Le nom de la catégorie est obligatoire.')]
    #[Assert\Length(max: 100, maxMessage: '100 caractères maximum.')]
    private ?string $nomCategory = null;

    /** @var Collection<int, Meuble> */
    #[ORM\OneToMany(mappedBy: 'category', targetEntity: Meuble::class)]
    #[ORM\OrderBy(['nomM' => 'ASC'])]
    private Collection $meubles;

    public function __construct()
    {
        $this->meubles = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNomCategory(): ?string
    {
        return $this->nomCategory;
    }

    public function setNomCategory(?string $nomCategory): static
    {
        $this->nomCategory = $nomCategory !== null ? trim($nomCategory) : null;

        return $this;
    }

    /** @return Collection<int, Meuble> */
    public function getMeubles(): Collection
    {
        return $this->meubles;
    }

    public function __toString(): string
    {
        return (string) $this->nomCategory;
    }
}
