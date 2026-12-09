<?php

namespace App\Entity;

use App\Repository\TrackerRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

// Un seul suivi par membre et par anime : la base refuse les doublons
#[ORM\Entity(repositoryClass: TrackerRepository::class)]
#[ORM\UniqueConstraint(name: 'unique_tracker', columns: ['user_id', 'anime_id'])]
class Tracker
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Please choose a status.')]
    #[Assert\Choice(choices: ['plan_to_watch', 'watching', 'completed'], message: 'This status does not exist.')]
    private ?string $status = null;

    #[ORM\Column]
    #[Assert\PositiveOrZero(message: 'The number of episodes cannot be negative.')]
    private ?int $episodesWatched = null;

    #[ORM\Column] // date ET heure (avant : seulement la date)
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\ManyToOne(inversedBy: 'trackers')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    #[ORM\ManyToOne(inversedBy: 'trackers')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Anime $anime = null;

    public const STATUSES = [
        'plan_to_watch' => 'Plan to watch',
        'watching' => 'Watching',
        'completed' => 'Completed',
    ];

    public function __construct()
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    // Règle des épisodes vus, appliquée après l'envoi du formulaire :
    // 0 si "Plan to watch", tous si "Completed", et jamais plus que le total de l'anime
    public function applyEpisodesRule(): void
    {
        $total = $this->anime?->getEpisodesCount();

        if ('plan_to_watch' === $this->status) {
            $this->episodesWatched = 0;
        } elseif ('completed' === $this->status) {
            $this->episodesWatched = $total ?? 0;
        } elseif ($total && $this->episodesWatched > $total) {
            $this->episodesWatched = $total;
        }
    }

    // Pourcentage d'épisodes vus (null si on ne connaît pas le nombre total d'épisodes)
    public function getProgressPercent(): ?int
    {
        $total = $this->anime?->getEpisodesCount();
        if (!$total) {
            return null;
        }

        return (int) round(($this->episodesWatched ?? 0) / $total * 100);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getEpisodesWatched(): ?int
    {
        return $this->episodesWatched;
    }

    public function setEpisodesWatched(int $episodesWatched): static
    {
        $this->episodesWatched = $episodesWatched;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getAnime(): ?Anime
    {
        return $this->anime;
    }

    public function setAnime(?Anime $anime): static
    {
        $this->anime = $anime;

        return $this;
    }
}
