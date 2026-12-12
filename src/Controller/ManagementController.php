<?php

namespace App\Controller;

use App\Entity\Salarie;
use App\Repository\EquipementRepository;
use App\Repository\ReservationRepository;
use App\Repository\SalleRepository;
use App\Repository\SiteRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/gestionnaire', name: 'app_gestionnaire_')]
#[IsGranted('ROLE_GESTIONNAIRE')]
final class ManagementController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(
        ReservationRepository $reservationRepository,
        SalleRepository $salleRepository,
        EquipementRepository $equipementRepository,
    ): Response {
        $user = $this->currentSalarie();
        $isAdmin = $this->isGranted('ROLE_ADMIN');
        $siteId = $user->getSiteId()?->getId() ?? 0;
        $dashboard = [
            'reservation_count' => $isAdmin ? $reservationRepository->count([]) : $reservationRepository->countForSite($siteId),
            'salle_count' => $isAdmin ? $salleRepository->count([]) : $salleRepository->countForSite($siteId),
        ];

        if ($isAdmin) {
            $dashboard['equipement_count'] = $equipementRepository->count([]);
        }

        return $this->render('management/index.html.twig', $dashboard);
    }

    #[Route('/reservations', name: 'reservations', methods: ['GET'])]
    public function reservations(
        Request $request,
        ReservationRepository $reservationRepository,
        SalleRepository $salleRepository,
    ): Response {
        $search = trim($request->query->getString('q'));
        $status = $request->query->getString('status') ?: null;
        $date = $request->query->getString('date') ?: null;
        $roomValue = $request->query->getString('room');
        $roomId = $roomValue !== '' ? (int) $roomValue : null;
        $user = $this->currentSalarie();
        $siteId = $this->isGranted('ROLE_ADMIN') ? null : ($user->getSiteId()?->getId() ?? 0);

        return $this->render('reservation/index.html.twig', [
            'reservations' => $reservationRepository->search(null, $search, $status, $date, $roomId, $siteId),
            'salles' => $siteId === null
                ? $salleRepository->findBy([], ['nom' => 'ASC'])
                : $salleRepository->findBy(['site_id' => $user->getSiteId()], ['nom' => 'ASC']),
            'filters' => [
                'search' => $search,
                'status' => $status,
                'date' => $date,
                'room' => $roomId,
                'all' => true,
            ],
        ]);
    }

    #[Route('/salles', name: 'salles', methods: ['GET'])]
    public function salles(
        Request $request,
        SalleRepository $salleRepository,
        SiteRepository $siteRepository,
        EquipementRepository $equipementRepository,
    ): Response {
        $search = trim($request->query->getString('q'));
        $siteValue = $request->query->getString('site');
        $siteId = $siteValue !== '' ? (int) $siteValue : null;
        $capacityValue = $request->query->getString('capacity');
        $minimumCapacity = $capacityValue !== '' ? (int) $capacityValue : null;
        $equipmentValue = $request->query->getString('equipment');
        $equipmentId = $equipmentValue !== '' ? (int) $equipmentValue : null;
        $user = $this->currentSalarie();
        $isAdmin = $this->isGranted('ROLE_ADMIN');
        $effectiveSiteId = $isAdmin ? $siteId : ($user->getSiteId()?->getId() ?? 0);

        return $this->render('salle/index.html.twig', [
            'salles' => $salleRepository->search($search, $effectiveSiteId, $minimumCapacity, $equipmentId),
            'sites' => $isAdmin
                ? $siteRepository->findBy([], ['nom' => 'ASC'])
                : ($user->getSiteId() === null ? [] : [$user->getSiteId()]),
            'equipements' => $equipementRepository->findBy([], ['nom' => 'ASC']),
            'can_manage' => true,
            'filters' => [
                'search' => $search,
                'site' => $effectiveSiteId,
                'capacity' => $minimumCapacity,
                'equipment' => $equipmentId,
                'all' => true,
            ],
        ]);
    }

    private function currentSalarie(): Salarie
    {
        $user = $this->getUser();
        if (!$user instanceof Salarie) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }
}
