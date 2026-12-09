<?php

namespace App\Controller;

use App\Entity\Tracker;
use App\Entity\User;
use App\Repository\TrackerRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ProfileController extends AbstractController
{
    #[Route('/profile', name: 'app_profile', methods: ['GET'])]
    public function index(TrackerRepository $trackers): Response
    {
        /** @var User $user */ // la page est réservée aux membres connectés (access_control)
        $user = $this->getUser();

        // Suivis sans les animes supprimés (filtrés par la base)
        $visible = $trackers->findVisibleByUser($user);

        // Nombre d'animes par statut, pour les compteurs en haut du profil
        $counts = array_fill_keys(array_keys(Tracker::STATUSES), 0);
        foreach ($visible as $tracker) {
            ++$counts[(string) $tracker->getStatus()];
        }

        return $this->render('profile/index.html.twig', [
            'trackers' => $visible,
            'counts' => $counts,
            'statuses' => Tracker::STATUSES,
        ]);
    }
}
