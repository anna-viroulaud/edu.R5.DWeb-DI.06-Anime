<?php

namespace App\Controller;

use App\Entity\Anime;
use App\Entity\Review;
use App\Entity\Tracker;
use App\Entity\User;
use App\Form\AnimeType;
use App\Form\ReviewType;
use App\Form\TrackerType;
use App\Repository\AnimeRepository;
use App\Repository\GenreRepository;
use App\Repository\ReviewRepository;
use App\Repository\StudioRepository;
use App\Repository\TrackerRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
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

    // Fiche d'un anime + formulaires d'avis et de suivi (traités ici, comme les autres formulaires).
    // Les deux formulaires envoient vers cette même page : Symfony traite seulement celui qui a été envoyé.
    #[Route('/animes/{id}', name: 'app_anime_show', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function show(Anime $anime, Request $request, ReviewRepository $reviews, TrackerRepository $trackers, EntityManagerInterface $em): Response
    {
        $this->notFoundIfDeleted($anime);

        $reviewForm = null;
        $trackerForm = null;
        $tracker = null;
        /** @var User|null $user */ // getUser() renvoie toujours notre entité User (ou null)
        $user = $this->getUser();

        // Les formulaires ne concernent que les membres connectés
        if ($user) {
            // Avis : s'il a déjà noté cet anime, on modifie son avis au lieu d'en créer un 2e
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
                $this->saveOnce($em, $review);

                return $this->redirectToRoute('app_anime_show', ['id' => $anime->getId()]);
            }

            // Suivi : même principe, un seul suivi par membre et par anime
            $tracker = $trackers->findOneBy(['anime' => $anime, 'user' => $user]);
            $newTracker = $tracker ?? new Tracker();
            if (!$tracker) {
                $newTracker->setUser($user);
                $newTracker->setAnime($anime);
                $newTracker->setStatus('plan_to_watch'); // statut coché par défaut
                $newTracker->setEpisodesWatched(0);
            }

            $trackerForm = $this->createForm(TrackerType::class, $newTracker);
            $trackerForm->handleRequest($request);

            if ($trackerForm->isSubmitted() && $trackerForm->isValid()) {
                $newTracker->applyEpisodesRule(); // 0 / nombre saisi / tous, selon le statut
                $newTracker->setUpdatedAt(new \DateTimeImmutable());
                $this->saveOnce($em, $newTracker);

                return $this->redirectToRoute('app_anime_show', ['id' => $anime->getId()]);
            }
        }

        return $this->render('anime/show.html.twig', [
            'anime' => $anime,
            'reviews' => $reviews->findBy(['anime' => $anime], ['createdAt' => 'DESC']),
            'average' => $reviews->findAverageRating($anime), // calculée par la base (AVG)
            'breakdown' => $reviews->findRatingBreakdown($anime), // % de notes 5, 4, 3, 2, 1
            'canEdit' => $this->canEdit($anime),
            'tracker' => $tracker,
            'reviewForm' => $reviewForm,
            'trackerForm' => $trackerForm,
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

    // Enregistre un avis ou un suivi.
    // Double clic sur le bouton : deux envois arrivent en même temps, le 2e est refusé par la
    // contrainte unique (un seul avis / suivi par membre et par anime). Le 1er est déjà enregistré,
    // donc on ignore simplement le 2e au lieu d'afficher une erreur 500.
    private function saveOnce(EntityManagerInterface $em, Review|Tracker $entity): void
    {
        try {
            $em->persist($entity);
            $em->flush();
        } catch (UniqueConstraintViolationException) {
            // déjà enregistré par l'autre envoi : rien à faire
        }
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
