<?php

namespace App\Repository;

use App\Entity\ReservationSettings;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ReservationSettings>
 */
class ReservationSettingsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ReservationSettings::class);
    }

    public function getSettings(): ReservationSettings
    {
        return $this->find(1) ?? new ReservationSettings();
    }
}
