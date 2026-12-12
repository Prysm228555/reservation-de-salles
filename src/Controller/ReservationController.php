<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Entity\Salarie;
use App\Entity\Site;
use App\Form\ReservationType;
use App\Repository\ReservationRepository;
use App\Repository\ReservationSettingsRepository;
use App\Repository\SalarieRepository;
use App\Repository\SalleRepository;
use App\Security\ReservationVoter;
use App\Service\ReservationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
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
        $siteId = $user->getSiteId()?->getId() ?? 0;
        $search = trim($request->query->getString('q'));
        $status = $request->query->getString('status') ?: null;
        $date = $request->query->getString('date') ?: null;
        $roomValue = $request->query->getString('room');
        $roomId = $roomValue !== '' ? (int) $roomValue : null;

        return $this->render('reservation/index.html.twig', [
            'reservations' => $reservationRepository->search(
                null,
                $search,
                $status,
                $date,
                $roomId,
                $siteId,
            ),
            'salles' => $user->getSiteId() === null
                ? []
                : $salleRepository->findBy(['site_id' => $user->getSiteId()], ['nom' => 'ASC']),
            'filters' => [
                'search' => $search,
                'status' => $status,
                'date' => $date,
                'room' => $roomId,
                'all' => false,
            ],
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

        $form = $this->createForm(ReservationType::class, $reservation, [
            'can_manage' => $canManage,
            'site' => $this->reservationSite($user),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->denyAccessUnlessGranted(ReservationVoter::CREATE, $reservation);
            $errors = $reservationService->create($reservation, $user, $settingsRepository->getSettings()->getAllowedDays());
            if ($errors === []) {
                $this->addFlash('success', 'La réservation a été créée.');

                return $this->redirectToRoute(
                    'app_reservation_index',
                    [],
                    Response::HTTP_SEE_OTHER,
                );
            }

            $this->addReservationErrors($form, $errors);
        }

        return $this->render('shared/form.html.twig', [
            'form' => $form,
            'page_title' => 'Nouvelle réservation',
            'page_description' => 'Choisissez une salle, une date et un créneau.',
            'back_route' => 'app_reservation_index',
            'availability_url' => $this->generateUrl('app_reservation_availability'),
        ]);
    }

    #[Route('/availability', name: 'app_reservation_availability', methods: ['GET'])]
    public function availability(
        Request $request,
        ReservationSettingsRepository $settingsRepository,
        ReservationService $reservationService,
        ReservationRepository $reservationRepository,
        SalleRepository $salleRepository,
        SalarieRepository $salarieRepository,
    ): JsonResponse {
        $user = $this->currentSalarie();
        $canManage = $this->isGranted('ROLE_GESTIONNAIRE');
        $isAdmin = $this->isGranted('ROLE_ADMIN');
        $site = $user->getSiteId();
        $existingReservation = null;
        $reservationValue = $request->query->getString('reservation');
        $existingId = $reservationValue !== '' ? (int) $reservationValue : 0;
        if ($existingId !== 0) {
            $existingReservation = $reservationRepository->find($existingId);
            if ($existingReservation === null) {
                throw $this->createNotFoundException();
            }
            $this->denyAccessUnlessGranted(ReservationVoter::EDIT, $existingReservation);
        }

        $dateValue = $request->query->getString('date');
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $dateValue) === 1
            ? \DateTime::createFromFormat('!Y-m-d', $dateValue)
            : false;
        if ($date === false || $date->format('Y-m-d') !== $dateValue) {
            return $this->json([
                'valid' => false,
                'errors' => ['Veuillez sélectionner une date valide.'],
            ]);
        }

        $roomValue = $request->query->getString('room');
        $roomId = $roomValue !== '' ? (int) $roomValue : 0;
        $employeeValue = $request->query->getString('employee');
        $employeeId = $employeeValue !== '' ? (int) $employeeValue : 0;
        $room = $roomId > 0 ? $salleRepository->find($roomId) : null;
        if (!$isAdmin && ($site === null || $room?->getSiteId()?->getId() !== $site->getId())) {
            return $this->json([
                'valid' => false,
                'errors' => ['Veuillez choisir une salle de votre site.'],
            ]);
        }
        $employee = $canManage
            ? ($employeeId > 0 ? $salarieRepository->find($employeeId) : null)
            : $user;
        if (!$isAdmin && ($site === null || $employee?->getSiteId()?->getId() !== $site->getId())) {
            return $this->json([
                'valid' => false,
                'errors' => ['Veuillez choisir un salarié de votre site.'],
            ]);
        }
        $status = $request->query->getString('status');
        if (!in_array($status, ['Confirmée', 'Terminée', 'Annulée'], true)) {
            $status = 'Confirmée';
        }

        $reservation = (new Reservation())
            ->setDateReservation($date)
            ->setCreneau($request->query->getString('slot'))
            ->setSalleId($room)
            ->setSalarieId($employee)
            ->setStatut($status);
        if ($existingReservation !== null) {
            $existingId = $existingReservation->getId();
            if ($existingId === null) {
                throw new \LogicException('A persisted reservation must have an identifier.');
            }
            $reservation->setId($existingId);
        }

        $errors = $reservationService->validateAvailability(
            $reservation,
            $settingsRepository->getSettings()->getAllowedDays(),
        );

        return $this->json(['valid' => $errors === [], 'errors' => $errors]);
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
        $canManage = $this->isGranted('ROLE_GESTIONNAIRE');
        $form = $this->createForm(ReservationType::class, $reservation, [
            'can_manage' => $canManage,
            'site' => $this->reservationSite($this->currentSalarie()),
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

                return $this->redirectToRoute(
                    'app_reservation_index',
                    [],
                    Response::HTTP_SEE_OTHER,
                );
            }

            $this->addReservationErrors($form, $errors);
        }

        return $this->render('shared/form.html.twig', [
            'form' => $form,
            'page_title' => 'Modifier la réservation',
            'page_description' => 'Mettez à jour les informations de cette réservation.',
            'back_route' => 'app_reservation_index',
            'availability_url' => $this->generateUrl('app_reservation_availability', [
                'reservation' => $reservation->getId(),
            ]),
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

    private function reservationSite(Salarie $user): ?Site
    {
        if ($this->isGranted('ROLE_ADMIN')) {
            return null;
        }

        return $user->getSiteId() ?? throw $this->createAccessDeniedException();
    }

    /**
     * @param string[] $errors
     */
    private function addReservationErrors(FormInterface $form, array $errors): void
    {
        foreach ($errors as $error) {
            $field = match (true) {
                str_starts_with($error, 'Le créneau'),
                str_starts_with($error, 'Cette salle'),
                str_starts_with($error, 'Vous avez déjà') => 'creneau',
                str_starts_with($error, 'Veuillez sélectionner une salle') => 'salle_id',
                str_starts_with($error, 'Veuillez sélectionner un salarié') => 'salarie_id',
                default => 'date_reservation',
            };
            $form->get($field)->addError(new FormError($error));
        }
    }
}
