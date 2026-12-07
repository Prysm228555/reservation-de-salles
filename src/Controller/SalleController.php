<?php

namespace App\Controller;

use App\Entity\Salle;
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
        $search = trim($request->query->getString('q'));
        $siteId = $request->query->getInt('site') ?: null;
        $minimumCapacity = $request->query->getInt('capacity') ?: null;
        $equipmentId = $request->query->getInt('equipment') ?: null;

        return $this->render('salle/index.html.twig', [
            'salles' => $salleRepository->search($search, $siteId, $minimumCapacity, $equipmentId),
            'sites' => $siteRepository->findBy([], ['nom' => 'ASC']),
            'equipements' => $equipementRepository->findBy([], ['nom' => 'ASC']),
            'filters' => [
                'search' => $search,
                'site' => $siteId,
                'capacity' => $minimumCapacity,
                'equipment' => $equipmentId,
            ],
        ]);
    }

    #[Route('/new', name: 'app_salle_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_GESTIONNAIRE')]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $salle = new Salle();
        $form = $this->createForm(SalleType::class, $salle);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($salle);
            $entityManager->flush();
            $this->addFlash('success', 'La salle a été créée.');

            return $this->redirectToRoute('app_salle_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('shared/form.html.twig', [
            'form' => $form,
            'page_title' => 'Ajouter une salle',
            'page_description' => 'Renseignez les caractéristiques et le site de la salle.',
            'back_route' => 'app_salle_index',
        ]);
    }

    #[Route('/{id}', name: 'app_salle_show', methods: ['GET'])]
    public function show(Salle $salle): Response
    {
        return $this->render('shared/detail.html.twig', [
            'page_title' => $salle->getNom(),
            'back_route' => 'app_salle_index',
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
        $form = $this->createForm(SalleType::class, $salle);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'La salle a été modifiée.');

            return $this->redirectToRoute('app_salle_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('shared/form.html.twig', [
            'form' => $form,
            'page_title' => 'Modifier la salle',
            'page_description' => $salle->getNom(),
            'back_route' => 'app_salle_index',
        ]);
    }

    #[Route('/{id}', name: 'app_salle_delete', methods: ['POST'])]
    #[IsGranted('ROLE_GESTIONNAIRE')]
    public function delete(Request $request, Salle $salle, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('delete'.$salle->getId(), $request->getPayload()->getString('_token'))) {
            return $this->redirectToRoute('app_salle_index');
        }

        if ($salle->getReservations()->count() > 0) {
            $this->addFlash('error', 'Cette salle ne peut pas être supprimée car elle possède des réservations.');

            return $this->redirectToRoute('app_salle_index');
        }

        $entityManager->remove($salle);
        $entityManager->flush();
        $this->addFlash('success', 'La salle a été supprimée.');

        return $this->redirectToRoute('app_salle_index', [], Response::HTTP_SEE_OTHER);
    }
}
