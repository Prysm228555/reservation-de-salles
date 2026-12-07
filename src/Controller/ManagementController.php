<?php

namespace App\Controller;

use App\Repository\EquipementRepository;
use App\Repository\ReservationRepository;
use App\Repository\SalleRepository;
use App\Repository\SiteRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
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
        SiteRepository $siteRepository,
        EquipementRepository $equipementRepository,
    ): Response {
        return $this->render('management/index.html.twig', [
            'reservation_count' => $reservationRepository->count([]),
            'salle_count' => $salleRepository->count([]),
            'site_count' => $siteRepository->count([]),
            'equipement_count' => $equipementRepository->count([]),
        ]);
    }
}
