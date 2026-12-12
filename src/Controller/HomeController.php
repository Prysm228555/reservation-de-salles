<?php

namespace App\Controller;

use App\Entity\Salarie;
use App\Repository\ReservationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(ReservationRepository $reservationRepository): Response
    {
        $user = $this->getUser();
        if (!$user instanceof Salarie) {
            return $this->render('home/landing.html.twig');
        }

        return $this->render('home/index.html.twig', [
            'upcomingReservations' => $reservationRepository->findUpcomingForEmployee($user),
        ]);
    }
}
