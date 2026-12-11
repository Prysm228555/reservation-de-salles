<?php

namespace App\Controller;

use App\Entity\Equipement;
use App\Form\EquipementType;
use App\Repository\EquipementRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/gestionnaire/equipements')]
#[IsGranted('ROLE_ADMIN')]
final class EquipementController extends AbstractController
{
    #[Route('', name: 'app_equipement_index', methods: ['GET'])]
    #[IsGranted('ROLE_GESTIONNAIRE')]
    public function index(Request $request, EquipementRepository $equipementRepository): Response
    {
        $search = trim($request->query->getString('q'));

        return $this->render('equipement/index.html.twig', [
            'equipements' => $equipementRepository->search($search),
            'search' => $search,
        ]);
    }

    #[Route('/new', name: 'app_equipement_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_GESTIONNAIRE')]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $equipement = new Equipement();
        $form = $this->createForm(EquipementType::class, $equipement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($equipement);
            $entityManager->flush();
            $this->addFlash('success', 'L’équipement a été créé.');

            return $this->redirectToRoute('app_equipement_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('shared/form.html.twig', [
            'form' => $form,
            'page_title' => 'Ajouter un équipement',
            'page_description' => 'Ajoutez un équipement disponible dans les salles.',
            'back_route' => 'app_equipement_index',
        ]);
    }

    #[Route('/{id}', name: 'app_equipement_show', methods: ['GET'])]
    #[IsGranted('ROLE_GESTIONNAIRE')]
    public function show(Equipement $equipement): Response
    {
        return $this->render('shared/detail.html.twig', [
            'page_title' => $equipement->getNom(),
            'back_route' => 'app_equipement_index',
            'edit_route' => 'app_equipement_edit',
            'edit_permission' => 'ROLE_GESTIONNAIRE',
            'delete_route' => 'app_equipement_delete',
            'delete_permission' => 'ROLE_GESTIONNAIRE',
            'record' => $equipement,
            'record_id' => $equipement->getId(),
            'rows' => [
                ['label' => 'Nombre de salles équipées', 'value' => $equipement->getSalles()->count()],
            ],
        ]);
    }

    #[Route('/{id}/edit', name: 'app_equipement_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_GESTIONNAIRE')]
    public function edit(Request $request, Equipement $equipement, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(EquipementType::class, $equipement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'L’équipement a été modifié.');

            return $this->redirectToRoute('app_equipement_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('shared/form.html.twig', [
            'form' => $form,
            'page_title' => 'Modifier un équipement',
            'page_description' => $equipement->getNom(),
            'back_route' => 'app_equipement_index',
        ]);
    }

    #[Route('/{id}', name: 'app_equipement_delete', methods: ['POST'])]
    #[IsGranted('ROLE_GESTIONNAIRE')]
    public function delete(Request $request, Equipement $equipement, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$equipement->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($equipement);
            $entityManager->flush();
            $this->addFlash('success', 'L’équipement a été supprimé.');
        }

        return $this->redirectToRoute('app_equipement_index', [], Response::HTTP_SEE_OTHER);
    }
}
