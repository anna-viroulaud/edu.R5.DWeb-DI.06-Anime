<?php

namespace App\Controller;

use App\Entity\Anime;
use App\Entity\Review;
use App\Entity\Tracker;
use App\Entity\User;
use App\Form\AnimeType;
use App\Form\ReviewType;
use App\Repository\AnimeRepository;
use App\Repository\GenreRepository;
use App\Repository\ReviewRepository;
use App\Repository\StudioRepository;
use App\Repository\TrackerRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class AnimeController extends AbstractController
{
    // Catalogue : liste des animes (non supprimés), avec filtres genre / studio / année
    #[Route('/animes', name: 'app_anime_index', methods: ['GET'])]
    public function index(Request $request, AnimeRepository $animes, GenreRepository $genres, StudioRepository $studios): Response
    {
        // Valeurs choisies dans l'URL, ex : /animes?genre=3&year=2023 (0 = pas de filtre)
        $genre = (int) $request->query->get('genre');
        $studio = (int) $request->query->get('studio');
        $year = (int) $request->query->get('year');

        return $this->render('anime/index.html.twig', [
            'animes' => $animes->findByFilters($genre, $studio, $year),
            'genres' => $genres->findBy([], ['name' => 'ASC']),
            'studios' => $studios->findBy([], ['name' => 'ASC']),
            'years' => $animes->findYears(),
            'currentGenre' => $genre,
            'currentStudio' => $studio,
            'currentYear' => $year,
        ]);
    }

    // Fiche d'un anime + formulaire d'avis (traité ici, comme les autres formulaires)
    #[Route('/animes/{id}', name: 'app_anime_show', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function show(Anime $anime, Request $request, ReviewRepository $reviews, TrackerRepository $trackers, EntityManagerInterface $em): Response
    {
        $this->notFoundIfDeleted($anime);

        // Formulaire d'avis : seulement pour un membre connecté.
        // S'il a déjà noté cet anime, on modifie son avis au lieu d'en créer un 2e.
        $reviewForm = null;
        /** @var User|null $user */ // getUser() renvoie toujours notre entité User (ou null)
        $user = $this->getUser();
        if ($user) {
            $review = $reviews->findOneBy(['anime' => $anime, 'user' => $user]);
            if (!$review) {
                $review = new Review();
                $review->setUser($user);
                $review->setAnime($anime);
                $review->setCreatedAt(new \DateTimeImmutable()); // date fixée une seule fois, à la création
            }

            $reviewForm = $this->createForm(ReviewType::class, $review);
            $reviewForm->handleRequest($request);

            if ($reviewForm->isSubmitted() && $reviewForm->isValid()) {
                $em->persist($review);
                $em->flush();

                return $this->redirectToRoute('app_anime_show', ['id' => $anime->getId()]);
            }
        }

        $animeReviews = $reviews->findBy(['anime' => $anime], ['createdAt' => 'DESC']);
        $average = $reviews->findAverageRating($anime); // calculée par la base (AVG)

        // Le suivi du membre connecté (null s'il n'en a pas ou s'il n'est pas connecté)
        $tracker = null;
        if ($this->getUser()) {
            $tracker = $trackers->findOneBy(['anime' => $anime, 'user' => $this->getUser()]);
        }

        return $this->render('anime/show.html.twig', [
            'anime' => $anime,
            'reviews' => $animeReviews,
            'average' => $average,
            'canEdit' => $this->canEdit($anime),
            'tracker' => $tracker,
            'statuses' => Tracker::STATUSES,
            'reviewForm' => $reviewForm,
        ]);
    }

    // Un membre connecté ajoute une fiche
    #[Route('/animes/new', name: 'app_anime_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $anime = new Anime();
        $anime->setIsFeatured(false);
        $form = $this->createForm(AnimeType::class, $anime);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var User $user */
            $user = $this->getUser();
            $anime->setCreatedBy($user);
            $em->persist($anime);
            $em->flush();

            return $this->redirectToRoute('app_anime_show', ['id' => $anime->getId()]);
        }

        return $this->render('anime/form.html.twig', ['form' => $form, 'anime' => null]);
    }

    // Modifier : seulement l'auteur de la fiche (ou un admin)
    #[Route('/animes/{id}/edit', name: 'app_anime_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Anime $anime, Request $request, EntityManagerInterface $em): Response
    {
        $this->notFoundIfDeleted($anime);
        if (!$this->canEdit($anime)) {
            throw $this->createAccessDeniedException("You didn't create this anime.");
        }

        $form = $this->createForm(AnimeType::class, $anime);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            return $this->redirectToRoute('app_anime_show', ['id' => $anime->getId()]);
        }

        return $this->render('anime/form.html.twig', ['form' => $form, 'anime' => $anime]);
    }

    // Supprimer : seulement l'auteur de la fiche (ou un admin)
    #[Route('/animes/{id}/delete', name: 'app_anime_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Anime $anime, Request $request, EntityManagerInterface $em): Response
    {
        $this->notFoundIfDeleted($anime);
        if (!$this->canEdit($anime)) {
            throw $this->createAccessDeniedException("You didn't create this anime.");
        }
        $this->checkCsrf($request, 'delete'.$anime->getId());

        $anime->setDeletedAt(new \DateTimeImmutable()); // la fiche est masquée, pas effacée
        $em->flush();

        return $this->redirectToRoute('app_anime_index');
    }

    #[Route('/animes/{id}/track', name: 'app_anime_track', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function track(Anime $anime, Request $request, TrackerRepository $trackers, EntityManagerInterface $em): Response
    {
        $this->notFoundIfDeleted($anime);
        $this->denyAccessUnlessGranted('ROLE_USER');
        $this->checkCsrf($request, 'track'.$anime->getId());
        /** @var User $user */
        $user = $this->getUser();

        $tracker = $trackers->findOneBy(['anime' => $anime, 'user' => $user]);
        if (!$tracker) {
            $tracker = new Tracker();
            $tracker->setUser($user);
            $tracker->setAnime($anime);
        }

        $status = $request->request->getString('status');
        if (!isset(Tracker::STATUSES[$status])) {
            $status = 'plan_to_watch';
        }

        // Épisodes vus : 0 si "À voir", le nombre saisi si "En cours", tous si "Terminé"
        $total = $anime->getEpisodesCount();
        $episodes = 0;
        if ($status === 'watching') {
            $episodes = max(0, (int) $request->request->get('episodes'));
            if ($total) {
                $episodes = min($episodes, $total); // jamais plus que le total
            }
        } elseif ($status === 'completed') {
            $episodes = $total ?? 0;
        }

        $tracker->setStatus($status);
        $tracker->setEpisodesWatched($episodes);
        $tracker->setUpdatedAt(new \DateTimeImmutable());

        $em->persist($tracker);
        $em->flush();

        return $this->redirectToRoute('app_anime_show', ['id' => $anime->getId()]);
    }

    // Une fiche supprimée (masquée) se comporte comme si elle n'existait pas : erreur 404
    private function notFoundIfDeleted(Anime $anime): void
    {
        if ($anime->getDeletedAt()) {
            throw $this->createNotFoundException();
        }
    }

    // Refuse le formulaire si son jeton CSRF (champ caché _token) n'est pas le bon :
    // ça empêche un autre site d'envoyer le formulaire à la place du membre
    private function checkCsrf(Request $request, string $id): void
    {
        if (!$this->isCsrfTokenValid($id, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token, please reload the page.');
        }
    }

    // true si l'utilisateur connecté est l'auteur de la fiche ou un admin
    private function canEdit(Anime $anime): bool
    {
        $user = $this->getUser();

        return $user && ($anime->getCreatedBy() === $user || $this->isGranted('ROLE_ADMIN'));
    }
}
