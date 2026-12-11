<?php

namespace App\Controller;

use App\Form\ReservationSettingsType;
use App\Repository\ReservationHistoryRepository;
use App\Repository\ReservationRepository;
use App\Repository\ReservationSettingsRepository;
use App\Repository\SalarieRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin', name: 'app_admin_')]
#[IsGranted('ROLE_ADMIN')]
final class AdminController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(SalarieRepository $salarieRepository): Response
    {
        return $this->render('admin/index.html.twig', [
            'salarie_count' => $salarieRepository->count([]),
        ]);
    }

    #[Route('/history', name: 'history', methods: ['GET'])]
    public function history(
        ReservationRepository $reservationRepository,
        ReservationHistoryRepository $historyRepository,
    ): Response {
        return $this->render('reservation/history.html.twig', [
            'pastReservations' => $reservationRepository->findPast(null),
            'historyEntries' => $historyRepository->findForUser(null),
        ]);
    }

    #[Route('/reservation-settings', name: 'reservation_settings', methods: ['GET', 'POST'])]
    public function reservationSettings(
        Request $request,
        ReservationSettingsRepository $settingsRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        $settings = $settingsRepository->getSettings();
        $form = $this->createForm(ReservationSettingsType::class, $settings);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($settings);
            $entityManager->flush();
            $this->addFlash('success', 'Les jours autorisés ont été mis à jour.');

            return $this->redirectToRoute('app_admin_reservation_settings', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('shared/form.html.twig', [
            'form' => $form,
            'page_title' => 'Jours de réservation',
            'page_description' => 'Choisissez les jours pendant lesquels les salariés peuvent réserver une salle.',
            'back_route' => 'app_admin_index',
        ]);
    }
}
