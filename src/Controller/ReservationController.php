<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Entity\Salarie;
use App\Form\ReservationType;
use App\Repository\ReservationRepository;
use App\Repository\ReservationHistoryRepository;
use App\Repository\ReservationSettingsRepository;
use App\Repository\SalleRepository;
use App\Security\ReservationVoter;
use App\Service\ReservationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/reservations')]
#[IsGranted('ROLE_SALARIE')]
final class ReservationController extends AbstractController
{
    #[Route('', name: 'app_reservation_index', methods: ['GET'])]
    public function index(
        Request $request,
        ReservationRepository $reservationRepository,
        SalleRepository $salleRepository,
    ): Response {
        $user = $this->currentSalarie();
        $owner = $this->isGranted('ROLE_GESTIONNAIRE') ? null : $user;
        $search = trim($request->query->getString('q'));
        $status = $request->query->getString('status') ?: null;
        $date = $request->query->getString('date') ?: null;
        $roomId = $request->query->getInt('room') ?: null;

        return $this->render('reservation/index.html.twig', [
            'reservations' => $reservationRepository->search($owner, $search, $status, $date, $roomId),
            'salles' => $salleRepository->findBy([], ['nom' => 'ASC']),
            'filters' => [
                'search' => $search,
                'status' => $status,
                'date' => $date,
                'room' => $roomId,
            ],
        ]);
    }

    #[Route('/historique', name: 'app_reservation_history', methods: ['GET'])]
    public function history(
        ReservationRepository $reservationRepository,
        ReservationHistoryRepository $historyRepository,
    ): Response {
        $user = $this->currentSalarie();
        $isManager = $this->isGranted('ROLE_GESTIONNAIRE');

        return $this->render('reservation/history.html.twig', [
            'pastReservations' => $reservationRepository->findPast($isManager ? null : $user),
            'historyEntries' => $historyRepository->findForUser($isManager ? null : $user->getId()),
        ]);
    }

    #[Route('/new', name: 'app_reservation_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        ReservationSettingsRepository $settingsRepository,
        ReservationService $reservationService,
    ): Response {
        $user = $this->currentSalarie();
        $canManage = $this->isGranted('ROLE_GESTIONNAIRE');
        $reservation = (new Reservation())
            ->setDateReservation(new \DateTime())
            ->setStatut('Confirmée');

        if (!$canManage) {
            $reservation->setSalarieId($user);
        }

        $form = $this->createForm(ReservationType::class, $reservation, ['can_manage' => $canManage]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->denyAccessUnlessGranted(ReservationVoter::CREATE, $reservation);
            $errors = $reservationService->create($reservation, $user, $settingsRepository->getSettings()->getAllowedDays());
            if ($errors === []) {
                $this->addFlash('success', 'La réservation a été créée.');

                return $this->redirectToRoute('app_reservation_index', [], Response::HTTP_SEE_OTHER);
            }

            $this->addReservationErrors($form, $errors);
        }

        return $this->render('shared/form.html.twig', [
            'form' => $form,
            'page_title' => 'Nouvelle réservation',
            'page_description' => 'Choisissez une salle, une date et un créneau.',
            'back_route' => 'app_reservation_index',
        ]);
    }

    #[Route('/{id}', name: 'app_reservation_show', methods: ['GET'])]
    public function show(Reservation $reservation): Response
    {
        $this->denyAccessUnlessGranted(ReservationVoter::VIEW, $reservation);

        return $this->render('shared/detail.html.twig', [
            'page_title' => 'Détail de la réservation',
            'back_route' => 'app_reservation_index',
            'edit_route' => 'app_reservation_edit',
            'edit_permission' => ReservationVoter::EDIT,
            'delete_route' => 'app_reservation_delete',
            'delete_permission' => ReservationVoter::DELETE,
            'record' => $reservation,
            'record_id' => $reservation->getId(),
            'rows' => [
                ['label' => 'Date', 'value' => $reservation->getDateReservation()?->format('d/m/Y')],
                ['label' => 'Créneau', 'value' => $reservation->getCreneau()],
                ['label' => 'Statut', 'value' => $reservation->getStatut()],
                ['label' => 'Salle', 'value' => $reservation->getSalleId()?->getNom()],
                ['label' => 'Salarié', 'value' => $reservation->getSalarieId()?->getPrenom().' '.$reservation->getSalarieId()?->getNom()],
            ],
        ]);
    }

    #[Route('/{id}/edit', name: 'app_reservation_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        Reservation $reservation,
        ReservationSettingsRepository $settingsRepository,
        ReservationService $reservationService,
    ): Response {
        $this->denyAccessUnlessGranted(ReservationVoter::EDIT, $reservation);
        $beforeData = $reservationService->snapshot($reservation);
        $form = $this->createForm(ReservationType::class, $reservation, [
            'can_manage' => $this->isGranted('ROLE_GESTIONNAIRE'),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->denyAccessUnlessGranted(ReservationVoter::EDIT, $reservation);
            $errors = $reservationService->update(
                $reservation,
                $this->currentSalarie(),
                $settingsRepository->getSettings()->getAllowedDays(),
                $beforeData,
            );
            if ($errors === []) {
                $this->addFlash('success', 'La réservation a été modifiée.');

                return $this->redirectToRoute('app_reservation_index', [], Response::HTTP_SEE_OTHER);
            }

            $this->addReservationErrors($form, $errors);
        }

        return $this->render('shared/form.html.twig', [
            'form' => $form,
            'page_title' => 'Modifier la réservation',
            'page_description' => 'Mettez à jour les informations de cette réservation.',
            'back_route' => 'app_reservation_index',
        ]);
    }

    #[Route('/{id}', name: 'app_reservation_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        Reservation $reservation,
        ReservationService $reservationService,
    ): Response {
        $this->denyAccessUnlessGranted(ReservationVoter::DELETE, $reservation);

        if ($this->isCsrfTokenValid('delete'.$reservation->getId(), $request->getPayload()->getString('_token'))) {
            $reservationService->delete($reservation, $this->currentSalarie());
            $this->addFlash('success', 'La réservation a été supprimée.');
        }

        return $this->redirectToRoute('app_reservation_index', [], Response::HTTP_SEE_OTHER);
    }

    private function currentSalarie(): Salarie
    {
        $user = $this->getUser();
        if (!$user instanceof Salarie) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }

    /**
     * @param string[] $errors
     */
    private function addReservationErrors(FormInterface $form, array $errors): void
    {
        foreach ($errors as $error) {
            $field = str_starts_with($error, 'Le créneau') ? 'creneau' : 'date_reservation';
            $form->get($field)->addError(new FormError($error));
        }
    }
}
