<?php

namespace App\Entity;

use App\Repository\SalleEquipementRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SalleEquipementRepository::class)]
class SalleEquipement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * @var Collection<int, Salle>
     */
    #[ORM\ManyToMany(targetEntity: Salle::class, inversedBy: 'salleEquipements')]
    private Collection $salle_id;

    /**
     * @var Collection<int, Equipement>
     */
    #[ORM\ManyToMany(targetEntity: Equipement::class, inversedBy: 'salleEquipements')]
    private Collection $equipement_id;

    public function __construct()
    {
        $this->salle_id = new ArrayCollection();
        $this->equipement_id = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return Collection<int, Salle>
     */
    public function getSalleId(): Collection
    {
        return $this->salle_id;
    }

    public function addSalleId(Salle $salleId): static
    {
        if (!$this->salle_id->contains($salleId)) {
            $this->salle_id->add($salleId);
        }

        return $this;
    }

    public function removeSalleId(Salle $salleId): static
    {
        $this->salle_id->removeElement($salleId);

        return $this;
    }

    /**
     * @return Collection<int, Equipement>
     */
    public function getEquipementId(): Collection
    {
        return $this->equipement_id;
    }

    public function addEquipementId(Equipement $equipementId): static
    {
        if (!$this->equipement_id->contains($equipementId)) {
            $this->equipement_id->add($equipementId);
        }

        return $this;
    }

    public function removeEquipementId(Equipement $equipementId): static
    {
        $this->equipement_id->removeElement($equipementId);

        return $this;
    }
}
