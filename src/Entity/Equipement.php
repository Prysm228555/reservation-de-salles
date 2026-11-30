<?php

namespace App\Entity;

use App\Repository\EquipementRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EquipementRepository::class)]
class Equipement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $nom = null;

    /**
     * @var Collection<int, SalleEquipement>
     */
    #[ORM\ManyToMany(targetEntity: SalleEquipement::class, mappedBy: 'equipement_id')]
    private Collection $salleEquipements;

    public function __construct()
    {
        $this->salleEquipements = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): static
    {
        $this->id = $id;

        return $this;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    /**
     * @return Collection<int, SalleEquipement>
     */
    public function getSalleEquipements(): Collection
    {
        return $this->salleEquipements;
    }

    public function addSalleEquipement(SalleEquipement $salleEquipement): static
    {
        if (!$this->salleEquipements->contains($salleEquipement)) {
            $this->salleEquipements->add($salleEquipement);
            $salleEquipement->addEquipementId($this);
        }

        return $this;
    }

    public function removeSalleEquipement(SalleEquipement $salleEquipement): static
    {
        if ($this->salleEquipements->removeElement($salleEquipement)) {
            $salleEquipement->removeEquipementId($this);
        }

        return $this;
    }
}
