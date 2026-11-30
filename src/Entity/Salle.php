<?php

namespace App\Entity;

use App\Repository\SalleRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SalleRepository::class)]
class Salle
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $nom = null;

    #[ORM\Column]
    private ?int $etage = null;

    #[ORM\Column]
    private ?int $capacite = null;

    #[ORM\ManyToOne(inversedBy: 'salles')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Site $site_id = null;

    /**
     * @var Collection<int, SalleEquipement>
     */
    #[ORM\ManyToMany(targetEntity: SalleEquipement::class, mappedBy: 'salle_id')]
    private Collection $salleEquipements;

    /**
     * @var Collection<int, Reservation>
     */
    #[ORM\OneToMany(targetEntity: Reservation::class, mappedBy: 'salle_id')]
    private Collection $reservations;

    public function __construct()
    {
        $this->salleEquipements = new ArrayCollection();
        $this->reservations = new ArrayCollection();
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

    public function getEtage(): ?string
    {
        return $this->etage;
    }

    public function setEtage(string $etage): static
    {
        $this->etage = $etage;

        return $this;
    }

    public function getCapacite(): ?int
    {
        return $this->capacite;
    }

    public function setCapacite(int $capacite): static
    {
        $this->capacite = $capacite;

        return $this;
    }

    public function getSiteId(): ?Site
    {
        return $this->site_id;
    }

    public function setSiteId(?Site $site_id): static
    {
        $this->site_id = $site_id;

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
            $salleEquipement->addSalleId($this);
        }

        return $this;
    }

    public function removeSalleEquipement(SalleEquipement $salleEquipement): static
    {
        if ($this->salleEquipements->removeElement($salleEquipement)) {
            $salleEquipement->removeSalleId($this);
        }

        return $this;
    }

    /**
     * @return Collection<int, Reservation>
     */
    public function getReservations(): Collection
    {
        return $this->reservations;
    }

    public function addReservation(Reservation $reservation): static
    {
        if (!$this->reservations->contains($reservation)) {
            $this->reservations->add($reservation);
            $reservation->setSalleId($this);
        }

        return $this;
    }

    public function removeReservation(Reservation $reservation): static
    {
        if ($this->reservations->removeElement($reservation)) {
            // set the owning side to null (unless already changed)
            if ($reservation->getSalleId() === $this) {
                $reservation->setSalleId(null);
            }
        }

        return $this;
    }
}
