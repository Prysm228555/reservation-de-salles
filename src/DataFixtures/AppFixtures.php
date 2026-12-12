<?php

namespace App\DataFixtures;

use App\Entity\Equipement;
use App\Entity\Reservation;
use App\Entity\Salle;
use App\Entity\Salarie;
use App\Entity\Site;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $siteNames = [
            'Limoges',
            'Lagord',
            'Malaunay',
            'Sillé-le-Guillaume',
            'Le Haillan',
            'Nantes',
            'Saint-Priest',
            'Vezin-le-Coquet',
        ];

        $sites = [];
        foreach ($siteNames as $index => $siteName) {
            $site = (new Site())->setNom($siteName);
            $manager->persist($site);
            $sites[] = $site;
            $this->addReference('site-'.$index, $site);
        }

        $equipmentNames = [
            'Vidéoprojecteur',
            'Système de call conf audio/vidéo',
            "Réseau d'ordinateur",
            'Climatiseur',
            'Machine à café',
        ];

        $equipments = [];
        foreach ($equipmentNames as $index => $equipmentName) {
            $equipement = (new Equipement())->setNom($equipmentName);
            $manager->persist($equipement);
            $equipments[] = $equipement;
            $this->addReference('equipement-'.$index, $equipement);
        }

        $roomNames = ['Salle Alpha', 'Salle Beta', 'Salle Gamma'];
        $rooms = [];
        foreach ($sites as $siteIndex => $site) {
            foreach ($roomNames as $roomIndex => $roomName) {
                $salle = (new Salle())
                    ->setNom(sprintf('%s %d', $roomName, $siteIndex + 1))
                    ->setEtage(($roomIndex + 1) % 4)
                    ->setCapacite([6, 12, 20][$roomIndex])
                    ->setSiteId($site);

                $manager->persist($salle);
                $rooms[] = $salle;
                $this->addReference(sprintf('salle-%d-%d', $siteIndex, $roomIndex), $salle);

                $equipmentIndexes = match ($roomIndex) {
                    0 => [0, 2],
                    1 => [0, 1, 3, 4],
                    2 => [0, 1, 2, 3, 4],
                };

                foreach ($equipmentIndexes as $equipmentIndex) {
                    $salle->addEquipement($equipments[$equipmentIndex]);
                }
            }
        }

        $employees = [
            ['Martin', 'Élodie', 'elodie.martin@example.fr', 'ROLE_ADMIN'],
            ['Dubois', 'Lucas', 'lucas.dubois@example.fr', 'ROLE_GESTIONNAIRE'],
            ['Bernard', 'Camille', 'camille.bernard@example.fr', 'ROLE_SALARIE'],
            ['Petit', 'Thomas', 'thomas.petit@example.fr', 'ROLE_SALARIE'],
            ['Robert', 'Julie', 'julie.robert@example.fr', 'ROLE_SALARIE'],
            ['Richard', 'Nicolas', 'nicolas.richard@example.fr', 'ROLE_SALARIE'],
            ['Durand', 'Sophie', 'sophie.durand@example.fr', 'ROLE_SALARIE'],
            ['Leroy', 'Antoine', 'antoine.leroy@example.fr', 'ROLE_SALARIE'],
            ['Moreau', 'Laura', 'laura.moreau@example.fr', 'ROLE_SALARIE'],
            ['Simon', 'Maxime', 'maxime.simon@example.fr', 'ROLE_SALARIE'],
            ['Laurent', 'Emma', 'emma.laurent@example.fr', 'ROLE_SALARIE'],
            ['Lefèvre', 'Hugo', 'hugo.lefevre@example.fr', 'ROLE_SALARIE'],
            ['Michel', 'Manon', 'manon.michel@example.fr', 'ROLE_SALARIE'],
            ['Garcia', 'Julien', 'julien.garcia@example.fr', 'ROLE_SALARIE'],
            ['David', 'Chloé', 'chloe.david@example.fr', 'ROLE_SALARIE'],
            ['Bertrand', 'Arthur', 'arthur.bertrand@example.fr', 'ROLE_SALARIE'],
        ];

        $salaries = [];
        foreach ($employees as $index => [$nom, $prenom, $email, $role]) {
            $salarie = (new Salarie())
                ->setNom($nom)
                ->setPrenom($prenom)
                ->setEmail($email)
                ->setPassword(password_hash('password', PASSWORD_BCRYPT))
                ->setRole($role)
                ->setActif(true)
                ->setSiteId($sites[$index % count($sites)]);

            $manager->persist($salarie);
            $salaries[] = $salarie;
            $this->addReference('salarie-'.$index, $salarie);
        }

        $reservationSlots = [];
        $periods = [
            '2026-11-23',
            '2026-11-24',
            '2026-11-25',
            '2026-11-26',
            '2026-11-27',
            '2026-11-30',
            '2026-12-01',
            '2026-12-02',
            '2026-12-03',
            '2026-12-04',
            '2026-12-07',
            '2026-12-08',
            '2026-12-09',
            '2026-12-10',
            '2026-12-11',
            '2026-12-14',
            '2026-12-15',
            '2026-12-16',
            '2026-12-17',
            '2026-12-18',
            '2026-12-21',
            '2026-12-22',
            '2026-12-23',
            '2026-12-24',
            '2026-12-28',
            '2026-12-29',
            '2026-12-30',
            '2026-12-31',
        ];

        foreach ($periods as $dayIndex => $date) {
            $reservationCount = $dayIndex < 15 ? 3 : 2;
            $isPast = $date < '2026-12-12';

            foreach (['Matin', 'Après-midi'] as $slotIndex => $creneau) {
                $roomCount = $reservationCount === 3 && $slotIndex === 1 ? 2 : $reservationCount;
                for ($reservationIndex = 0; $reservationIndex < $roomCount; ++$reservationIndex) {
                    $roomIndex = ($dayIndex * 5 + $slotIndex * 7 + $reservationIndex * 3) % count($rooms);
                    $employeeIndex = ($dayIndex * 3 + $slotIndex * 5 + $reservationIndex * 2) % count($salaries);

                    $status = $isPast
                        ? ((($dayIndex + $reservationIndex) % 7 === 0) ? 'Annulée' : 'Terminée')
                        : ((($dayIndex + $reservationIndex) % 9 === 0) ? 'Annulée' : 'Confirmée');

                    $reservationSlots[] = [$date, $creneau, $status, $roomIndex, $employeeIndex];
                }
            }
        }

        foreach ($reservationSlots as [$date, $creneau, $statut, $roomIndex, $employeeIndex]) {
            $reservation = (new Reservation())
                ->setDateReservation(new \DateTime($date))
                ->setCreneau($creneau)
                ->setStatut($statut)
                ->setSalleId($rooms[$roomIndex])
                ->setSalarieId($salaries[$employeeIndex]);

            $manager->persist($reservation);
        }

        $manager->flush();
    }
}
