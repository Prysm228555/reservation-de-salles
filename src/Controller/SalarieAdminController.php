<?php

namespace App\Controller;

use App\Entity\Salarie;
use App\Form\SalarieType;
use App\Repository\SalarieRepository;
use App\Repository\SiteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[Route('/admin/salaries')]
#[IsGranted('ROLE_ADMIN')]
final class SalarieAdminController extends AbstractController
{
    #[Route('', name: 'app_salarie_admin_index', methods: ['GET'])]
    public function index(
        Request $request,
        SalarieRepository $salarieRepository,
        SiteRepository $siteRepository,
    ): Response {
        $search = trim($request->query->getString('q'));
        $role = $request->query->getString('role') ?: null;
        $siteValue = $request->query->getString('site');
        $siteId = $siteValue !== '' ? (int) $siteValue : null;
        $status = $request->query->getString('status') ?: null;

        return $this->render('salarie_admin/index.html.twig', [
            'salaries' => $salarieRepository->search($search, $role, $siteId, $status),
            'sites' => $siteRepository->findBy([], ['nom' => 'ASC']),
            'filters' => [
                'search' => $search,
                'role' => $role,
                'site' => $siteId,
                'status' => $status,
            ],
        ]);
    }

    #[Route('/new', name: 'app_salarie_admin_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
    ): Response {
        $salarie = new Salarie();
        $form = $this->createForm(SalarieType::class, $salarie);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->hashSubmittedPassword($form, $salarie, $passwordHasher);
            $entityManager->persist($salarie);
            $entityManager->flush();
            $this->addFlash('success', 'Le salarié a été créé.');

            return $this->redirectToRoute('app_salarie_admin_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('shared/form.html.twig', [
            'form' => $form,
            'page_title' => 'Ajouter un salarié',
            'page_description' => 'Créez un compte et attribuez-lui un rôle.',
            'back_route' => 'app_salarie_admin_index',
        ]);
    }

    #[Route('/{id}', name: 'app_salarie_admin_show', methods: ['GET'])]
    public function show(Salarie $salarie): Response
    {
        $currentUser = $this->getUser();
        $isOwnAccount = $currentUser instanceof Salarie
            && $currentUser->getId() !== null
            && $currentUser->getId() === $salarie->getId();

        return $this->render('shared/detail.html.twig', [
            'page_title' => $salarie->getPrenom().' '.$salarie->getNom(),
            'back_route' => 'app_salarie_admin_index',
            'edit_route' => 'app_salarie_admin_edit',
            'edit_permission' => 'ROLE_ADMIN',
            'delete_route' => !$isOwnAccount
                ? 'app_salarie_admin_delete'
                : null,
            'delete_permission' => 'ROLE_ADMIN',
            'record' => $salarie,
            'record_id' => $salarie->getId(),
            'rows' => [
                ['label' => 'Adresse e-mail', 'value' => $salarie->getEmail()],
                ['label' => 'Rôle', 'value' => $this->roleLabel($salarie->getRole())],
                ['label' => 'Statut du compte', 'value' => $salarie->isActif() ? 'Actif' : 'Inactif'],
                ['label' => 'Site', 'value' => $salarie->getSiteId()?->getNom()],
            ],
        ]);
    }

    #[Route('/{id}/edit', name: 'app_salarie_admin_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        Salarie $salarie,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
    ): Response {
        $form = $this->createForm(SalarieType::class, $salarie, ['is_edit' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->hashSubmittedPassword($form, $salarie, $passwordHasher);
            $entityManager->flush();
            $this->addFlash('success', 'Le compte salarié a été modifié.');

            return $this->redirectToRoute('app_salarie_admin_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('shared/form.html.twig', [
            'form' => $form,
            'page_title' => 'Modifier un salarié',
            'page_description' => $salarie->getPrenom().' '.$salarie->getNom(),
            'back_route' => 'app_salarie_admin_index',
        ]);
    }

    #[Route('/{id}', name: 'app_salarie_admin_delete', methods: ['POST'])]
    public function delete(Request $request, Salarie $salarie, EntityManagerInterface $entityManager): Response
    {
        $currentUser = $this->getUser();
        if (
            $currentUser instanceof Salarie
            && $currentUser->getId() !== null
            && $currentUser->getId() === $salarie->getId()
        ) {
            $this->addFlash('error', 'Vous ne pouvez pas supprimer votre propre compte.');

            return $this->redirectToRoute('app_salarie_admin_index');
        }

        if (!$this->isCsrfTokenValid('delete'.$salarie->getId(), $request->getPayload()->getString('_token'))) {
            return $this->redirectToRoute('app_salarie_admin_index');
        }

        foreach ($salarie->getReservations()->toArray() as $reservation) {
            $salarie->removeReservation($reservation);
        }

        $entityManager->remove($salarie);
        $entityManager->flush();
        $this->addFlash('success', 'Le salarié a été supprimé.');

        return $this->redirectToRoute('app_salarie_admin_index', [], Response::HTTP_SEE_OTHER);
    }

    private function hashSubmittedPassword(
        FormInterface $form,
        Salarie $salarie,
        UserPasswordHasherInterface $passwordHasher,
    ): void {
        $plainPassword = $form->get('password')->getData();
        if (is_string($plainPassword) && $plainPassword !== '') {
            $salarie->setPassword($passwordHasher->hashPassword($salarie, $plainPassword));
        }
    }

    private function roleLabel(?string $role): string
    {
        return match ($role) {
            'ROLE_SALARIE' => 'Salarié',
            'ROLE_GESTIONNAIRE' => 'Gestionnaire',
            'ROLE_ADMIN' => 'Administrateur',
            default => 'Inconnu',
        };
    }
}
