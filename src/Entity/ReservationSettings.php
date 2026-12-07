<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class ReservationSettings
{
    #[ORM\Id]
    #[ORM\Column(type: Types::SMALLINT)]
    private int $id = 1;

    /**
     * @var int[]
     */
    #[ORM\Column(type: Types::JSON)]
    private array $allowedDays = [1, 2, 3, 4, 5];

    /**
     * @return int[]
     */
    public function getAllowedDays(): array
    {
        return $this->allowedDays;
    }

    /**
     * @param int[] $allowedDays
     */
    public function setAllowedDays(array $allowedDays): static
    {
        $this->allowedDays = array_values(array_unique(array_map('intval', $allowedDays)));

        return $this;
    }
}
