<?php

namespace App\DataFixtures;

use App\Entity\Equipement;
use App\Entity\Reservation;
use App\Entity\Salle;
use App\Entity\SalleEquipement;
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
                    $salleEquipement = new SalleEquipement();
                    $salleEquipement->addSalleId($salle);
                    $salleEquipement->addEquipementId($equipments[$equipmentIndex]);
                    $manager->persist($salleEquipement);
                }
            }
        }

        $employees = [
            ['Martin', 'Élodie', 'elodie.martin@example.fr', 'ROLE_ADMIN'],
            ['Dubois', 'Lucas', 'lucas.dubois@example.fr', 'ROLE_USER'],
            ['Bernard', 'Camille', 'camille.bernard@example.fr', 'ROLE_USER'],
            ['Petit', 'Thomas', 'thomas.petit@example.fr', 'ROLE_USER'],
            ['Robert', 'Julie', 'julie.robert@example.fr', 'ROLE_USER'],
            ['Richard', 'Nicolas', 'nicolas.richard@example.fr', 'ROLE_USER'],
            ['Durand', 'Sophie', 'sophie.durand@example.fr', 'ROLE_USER'],
            ['Leroy', 'Antoine', 'antoine.leroy@example.fr', 'ROLE_USER'],
            ['Moreau', 'Laura', 'laura.moreau@example.fr', 'ROLE_USER'],
            ['Simon', 'Maxime', 'maxime.simon@example.fr', 'ROLE_USER'],
            ['Laurent', 'Emma', 'emma.laurent@example.fr', 'ROLE_USER'],
            ['Lefèvre', 'Hugo', 'hugo.lefevre@example.fr', 'ROLE_USER'],
            ['Michel', 'Manon', 'manon.michel@example.fr', 'ROLE_USER'],
            ['Garcia', 'Julien', 'julien.garcia@example.fr', 'ROLE_USER'],
            ['David', 'Chloé', 'chloe.david@example.fr', 'ROLE_USER'],
            ['Bertrand', 'Arthur', 'arthur.bertrand@example.fr', 'ROLE_USER'],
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

        $reservationSlots = [
            ['2026-11-23', 'Matin', 'Terminée'],
            ['2026-11-23', 'Après-midi', 'Terminée'],
            ['2026-11-24', 'Matin', 'Terminée'],
            ['2026-11-25', 'Après-midi', 'Annulée'],
            ['2026-11-28', 'Matin', 'Terminée'],
            ['2026-12-01', 'Matin', 'Confirmée'],
            ['2026-12-01', 'Après-midi', 'Confirmée'],
            ['2026-12-02', 'Matin', 'Confirmée'],
            ['2026-12-03', 'Après-midi', 'Confirmée'],
            ['2026-12-04', 'Matin', 'Confirmée'],
            ['2026-12-05', 'Matin', 'Confirmée'],
            ['2026-12-07', 'Matin', 'Confirmée'],
            ['2026-12-07', 'Après-midi', 'Confirmée'],
            ['2026-12-08', 'Matin', 'Confirmée'],
            ['2026-12-09', 'Après-midi', 'Confirmée'],
            ['2026-12-10', 'Matin', 'Confirmée'],
            ['2026-12-11', 'Après-midi', 'Confirmée'],
            ['2026-12-12', 'Matin', 'Confirmée'],
            ['2026-12-14', 'Matin', 'Confirmée'],
            ['2026-12-15', 'Après-midi', 'Confirmée'],
        ];

        foreach ($reservationSlots as $index => [$date, $creneau, $statut]) {
            $reservation = (new Reservation())
                ->setDateReservation(new \DateTime($date))
                ->setCreneau($creneau)
                ->setStatut($statut)
                ->setSalleId($rooms[($index * 2) % count($rooms)])
                ->setSalarieId($salaries[$index % count($salaries)]);

            $manager->persist($reservation);
        }

        $manager->flush();
    }
}
