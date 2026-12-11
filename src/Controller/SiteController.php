<?php

namespace App\Controller;

use App\Entity\Salarie;
use App\Entity\Site;
use App\Form\SiteType;
use App\Repository\SiteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/sites')]
#[IsGranted('ROLE_SALARIE')]
final class SiteController extends AbstractController
{
    #[Route('', name: 'app_site_index', methods: ['GET'])]
    public function index(Request $request, SiteRepository $siteRepository): Response
    {
        $search = trim($request->query->getString('q'));

        return $this->render('site/index.html.twig', [
            'sites' => $siteRepository->search($search),
            'search' => $search,
        ]);
    }

    #[Route('/new', name: 'app_site_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $site = new Site();
        $form = $this->createForm(SiteType::class, $site);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($site);
            $entityManager->flush();
            $this->addFlash('success', 'Le site a été créé.');

            return $this->redirectToRoute('app_site_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('shared/form.html.twig', [
            'form' => $form,
            'page_title' => 'Ajouter un site',
            'page_description' => 'Ajoutez un nouveau site à votre organisation.',
            'back_route' => 'app_site_index',
        ]);
    }

    #[Route('/{id}', name: 'app_site_show', methods: ['GET'])]
    public function show(Site $site): Response
    {
        if (!$this->isGranted('ROLE_GESTIONNAIRE')) {
            $user = $this->getUser();

            if (!$user instanceof Salarie || $user->getSiteId()?->getId() !== $site->getId()) {
                throw $this->createNotFoundException();
            }
        }

        return $this->render('shared/detail.html.twig', [
            'page_title' => $site->getNom(),
            'back_route' => 'app_site_index',
            'edit_route' => 'app_site_edit',
            'edit_permission' => 'ROLE_ADMIN',
            'delete_route' => $site->getSalles()->count() === 0 && $site->getSalaries()->count() === 0 ? 'app_site_delete' : null,
            'delete_permission' => 'ROLE_ADMIN',
            'record' => $site,
            'record_id' => $site->getId(),
            'rows' => [
                ['label' => 'Nombre de salles', 'value' => $site->getSalles()->count()],
                ['label' => 'Nombre de salariés', 'value' => $site->getSalaries()->count()],
            ],
        ]);
    }

    #[Route('/{id}/edit', name: 'app_site_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function edit(Request $request, Site $site, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(SiteType::class, $site);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Le site a été modifié.');

            return $this->redirectToRoute('app_site_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('shared/form.html.twig', [
            'form' => $form,
            'page_title' => 'Modifier le site',
            'page_description' => $site->getNom(),
            'back_route' => 'app_site_index',
        ]);
    }

    #[Route('/{id}', name: 'app_site_delete', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(Request $request, Site $site, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('delete'.$site->getId(), $request->getPayload()->getString('_token'))) {
            return $this->redirectToRoute('app_site_index');
        }

        if ($site->getSalles()->count() > 0 || $site->getSalaries()->count() > 0) {
            $this->addFlash('error', 'Ce site ne peut pas être supprimé tant qu’il contient des salles ou des salariés.');

            return $this->redirectToRoute('app_site_index');
        }

        $entityManager->remove($site);
        $entityManager->flush();
        $this->addFlash('success', 'Le site a été supprimé.');

        return $this->redirectToRoute('app_site_index', [], Response::HTTP_SEE_OTHER);
    }
}
