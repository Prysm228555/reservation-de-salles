<?php

namespace App\Controller;

use App\Entity\Salarie;
use App\Form\AccountPasswordType;
use App\Form\AccountProfileType;
use App\Repository\SalarieRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[Route('/compte', name: 'app_account_')]
#[IsGranted('ROLE_SALARIE')]
final class AccountController extends AbstractController
{
    #[Route('', name: 'profile', methods: ['GET', 'POST'])]
    public function profile(
        Request $request,
        SalarieRepository $salarieRepository,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        Security $security,
    ): Response {
        $user = $this->getUser();
        if (!$user instanceof Salarie) {
            throw $this->createAccessDeniedException();
        }

        $originalNom = $user->getNom() ?? '';
        $originalPrenom = $user->getPrenom() ?? '';
        $originalEmail = $user->getEmail();
        $profileForm = $this->createForm(AccountProfileType::class, $user);
        $passwordForm = $this->createForm(AccountPasswordType::class);
        $profileForm->handleRequest($request);
        $passwordForm->handleRequest($request);

        if ($profileForm->isSubmitted() && $profileForm->isValid()) {
            $existingUser = $salarieRepository->findOneBy(['email' => $user->getEmail()]);
            if ($existingUser !== null && $existingUser->getId() !== $user->getId()) {
                $profileForm->get('email')->addError(new FormError('Cette adresse e-mail est déjà utilisée.'));
            } else {
                $entityManager->flush();
                if ($originalEmail !== $user->getEmail()) {
                    $security->login($user);
                }
                $this->addFlash('success', 'Votre profil a été mis à jour.');

                return $this->redirectToRoute('app_account_profile', [], Response::HTTP_SEE_OTHER);
            }
        }

        if ($profileForm->isSubmitted()) {
            $user->setNom($originalNom);
            $user->setPrenom($originalPrenom);
            $user->setEmail($originalEmail ?? '');
        }

        if ($passwordForm->isSubmitted() && $passwordForm->isValid()) {
            $currentPassword = $passwordForm->get('currentPassword')->getData();
            if (!is_string($currentPassword) || !$passwordHasher->isPasswordValid($user, $currentPassword)) {
                $passwordForm->get('currentPassword')->addError(new FormError('Le mot de passe actuel est incorrect.'));
            } else {
                $newPassword = $passwordForm->get('newPassword')->getData();
                if (!is_string($newPassword)) {
                    throw new \LogicException('A valid new password must be a string.');
                }

                $user->setPassword($passwordHasher->hashPassword($user, $newPassword));
                $entityManager->flush();
                $security->login($user);
                $this->addFlash('success', 'Votre mot de passe a été modifié.');

                return $this->redirectToRoute('app_account_profile', [], Response::HTTP_SEE_OTHER);
            }
        }

        return $this->render('account/profile.html.twig', [
            'profile_form' => $profileForm,
            'password_form' => $passwordForm,
        ]);
    }
}
