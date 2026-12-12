<?php

namespace App\Controller;

use App\Entity\Salle;
use App\Entity\Salarie;
use App\Entity\Site;
use App\Form\SalleType;
use App\Repository\SalleRepository;
use App\Repository\SiteRepository;
use App\Repository\EquipementRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/salles')]
#[IsGranted('ROLE_SALARIE')]
final class SalleController extends AbstractController
{
    #[Route('', name: 'app_salle_index', methods: ['GET'])]
    public function index(
        Request $request,
        SalleRepository $salleRepository,
        SiteRepository $siteRepository,
        EquipementRepository $equipementRepository,
    ): Response {
        $user = $this->getUser();
        if (!$user instanceof Salarie) {
            throw $this->createAccessDeniedException();
        }

        $isManager = $this->isGranted('ROLE_GESTIONNAIRE');
        $userSite = $user->getSiteId();
        $search = trim($request->query->getString('q'));
        $siteId = $userSite?->getId() ?? 0;
        $capacityValue = $request->query->getString('capacity');
        $minimumCapacity = $capacityValue !== '' ? (int) $capacityValue : null;
        $equipmentValue = $request->query->getString('equipment');
        $equipmentId = $equipmentValue !== '' ? (int) $equipmentValue : null;

        return $this->render('salle/index.html.twig', [
            'salles' => $salleRepository->search($search, $siteId, $minimumCapacity, $equipmentId),
            'sites' => $userSite === null ? [] : [$userSite],
            'equipements' => $equipementRepository->findBy([], ['nom' => 'ASC']),
            'can_manage' => $isManager,
            'filters' => [
                'search' => $search,
                'site' => null,
                'capacity' => $minimumCapacity,
                'equipment' => $equipmentId,
                'all' => false,
            ],
        ]);
    }

    #[Route('/new', name: 'app_salle_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_GESTIONNAIRE')]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $salle = new Salle();
        $form = $this->createForm(SalleType::class, $salle, [
            'site' => $this->siteScope(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($salle);
            $entityManager->flush();
            $this->addFlash('success', 'La salle a été créée.');

            return $this->redirectToRoute('app_gestionnaire_salles', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('shared/form.html.twig', [
            'form' => $form,
            'page_title' => 'Ajouter une salle',
            'page_description' => 'Renseignez les caractéristiques et le site de la salle.',
            'back_route' => 'app_gestionnaire_salles',
        ]);
    }

    #[Route('/{id}', name: 'app_salle_show', methods: ['GET'])]
    public function show(Salle $salle): Response
    {
        $this->denyUnlessSiteAccess($salle);

        return $this->render('shared/detail.html.twig', [
            'page_title' => $salle->getNom(),
            'back_route' => $this->isGranted('ROLE_GESTIONNAIRE')
                ? 'app_gestionnaire_salles'
                : 'app_salle_index',
            'edit_route' => 'app_salle_edit',
            'edit_permission' => 'ROLE_GESTIONNAIRE',
            'delete_route' => $salle->getReservations()->count() === 0 ? 'app_salle_delete' : null,
            'delete_permission' => 'ROLE_GESTIONNAIRE',
            'record' => $salle,
            'record_id' => $salle->getId(),
            'rows' => [
                ['label' => 'Étage', 'value' => $salle->getEtage()],
                ['label' => 'Capacité', 'value' => $salle->getCapacite().' personnes'],
                ['label' => 'Site', 'value' => $salle->getSiteId()?->getNom()],
                ['label' => 'Équipements', 'value' => implode(', ', $salle->getEquipements()->map(static fn ($equipement): ?string => $equipement->getNom())->toArray()) ?: 'Aucun'],
            ],
        ]);
    }

    #[Route('/{id}/edit', name: 'app_salle_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_GESTIONNAIRE')]
    public function edit(Request $request, Salle $salle, EntityManagerInterface $entityManager): Response
    {
        $this->denyUnlessSiteAccess($salle);
        $form = $this->createForm(SalleType::class, $salle, [
            'site' => $this->siteScope(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'La salle a été modifiée.');

            return $this->redirectToRoute('app_gestionnaire_salles', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('shared/form.html.twig', [
            'form' => $form,
            'page_title' => 'Modifier la salle',
            'page_description' => $salle->getNom(),
            'back_route' => 'app_gestionnaire_salles',
        ]);
    }

    #[Route('/{id}', name: 'app_salle_delete', methods: ['POST'])]
    #[IsGranted('ROLE_GESTIONNAIRE')]
    public function delete(Request $request, Salle $salle, EntityManagerInterface $entityManager): Response
    {
        $this->denyUnlessSiteAccess($salle);

        if (!$this->isCsrfTokenValid('delete'.$salle->getId(), $request->getPayload()->getString('_token'))) {
            return $this->redirectToRoute('app_gestionnaire_salles');
        }

        if ($salle->getReservations()->count() > 0) {
            $this->addFlash('error', 'Cette salle ne peut pas être supprimée car elle possède des réservations.');

            return $this->redirectToRoute('app_gestionnaire_salles');
        }

        $entityManager->remove($salle);
        $entityManager->flush();
        $this->addFlash('success', 'La salle a été supprimée.');

        return $this->redirectToRoute('app_gestionnaire_salles', [], Response::HTTP_SEE_OTHER);
    }

    private function siteScope(): ?Site
    {
        if ($this->isGranted('ROLE_ADMIN')) {
            return null;
        }

        $user = $this->getUser();
        if (!$user instanceof Salarie || $user->getSiteId() === null) {
            throw $this->createAccessDeniedException();
        }

        return $user->getSiteId();
    }

    private function denyUnlessSiteAccess(Salle $salle): void
    {
        if ($this->isGranted('ROLE_ADMIN')) {
            return;
        }

        $user = $this->getUser();
        $userSiteId = $user instanceof Salarie ? $user->getSiteId()?->getId() : null;
        if ($userSiteId === null || $salle->getSiteId()?->getId() !== $userSiteId) {
            throw $this->createNotFoundException();
        }
    }
}
