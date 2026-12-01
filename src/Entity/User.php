<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
#[UniqueEntity(fields: ['email'], message: 'There is already an account with this email')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    // Sequentially : les règles sont testées dans l'ordre, on affiche seulement la première erreur
    #[Assert\Sequentially([
        new Assert\NotBlank(message: "L'adresse email est obligatoire."),
        new Assert\Length(max: 180, maxMessage: "L'adresse email est trop longue ({{ limit }} caractères maximum)."),
        new Assert\Regex(pattern: '/^\S+$/', message: "L'adresse email ne doit pas contenir d'espace."),
        new Assert\Regex(pattern: '/@/', message: "Il manque l'arobase (@) dans l'adresse email."),
        new Assert\Regex(pattern: '/^[^@]*@[^@]*$/', message: "L'adresse email ne doit contenir qu'une seule arobase (@)."),
        new Assert\Regex(pattern: '/^[^@]/', message: "Il manque le texte avant l'arobase (exemple : nom@site.com)."),
        new Assert\Regex(pattern: '/@[^.]/',message: "Il manque le texte après l'arobase (exemple : nom@site.com)."),
        new Assert\Regex(pattern: '/@.+\.[^.]+$/', message: "Il manque la fin de l'adresse email, comme .com ou .fr."),
        new Assert\Email(message: "L'adresse email contient un caractère interdit ou est mal écrite (exemple : nom@site.com)."),
    ])]
    private ?string $email = null;

    /**
     * @var list<string> The user roles
     */
    #[ORM\Column]
    private array $roles = [];

    /**
     * @var string The hashed password
     */
    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $created_at = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $cgu_validated_at = null;

    #[ORM\Column]
    private ?bool $is_verified = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $inactivated = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $deleted_at = null;

    #[ORM\Column(length: 255)]
    #[Assert\Regex(pattern: '/^\p{L}+$/u', message: 'Le pseudo ne peut contenir que des lettres.')]
    private ?string $pseudo = null;

    /**
     * @var Collection<int, Review>
     */
    #[ORM\OneToMany(targetEntity: Review::class, mappedBy: 'user', cascade: ['remove'])]
    private Collection $reviews;

    /**
     * @var Collection<int, Tracker>
     */
    #[ORM\OneToMany(targetEntity: Tracker::class, mappedBy: 'user', cascade: ['remove'])]
    private Collection $trackers;

    public function __construct()
    {
        $this->created_at = new \DateTimeImmutable();
        $this->is_verified = false;
        $this->reviews = new ArrayCollection();
        $this->trackers = new ArrayCollection();
    }

    public function __toString(): string
    {
        return $this->pseudo ?? $this->email ?? 'User #' . $this->id;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * @see UserInterface
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /**
     * Ensure the session doesn't contain actual password hashes by CRC32C-hashing them, as supported since Symfony 7.3.
     */
    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0" . self::class . "\0password"] = hash('crc32c', $this->password);
        
        return $data;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->created_at;
    }

    public function setCreatedAt(\DateTimeImmutable $created_at): static
    {
        $this->created_at = $created_at;

        return $this;
    }

    public function getCguValidatedAt(): ?\DateTimeImmutable
    {
        return $this->cgu_validated_at;
    }

    public function setCguValidatedAt(\DateTimeImmutable $cgu_validated_at): static
    {
        $this->cgu_validated_at = $cgu_validated_at;

        return $this;
    }

    public function isVerified(): ?bool
    {
        return $this->is_verified;
    }

    public function setIsVerified(bool $is_verified): static
    {
        $this->is_verified = $is_verified;

        return $this;
    }

    public function getInactivated(): ?\DateTimeImmutable
    {
        return $this->inactivated;
    }

    public function setInactivated(?\DateTimeImmutable $inactivated): static
    {
        $this->inactivated = $inactivated;

        return $this;
    }

    public function isBlocked(): bool
    {
        return $this->inactivated !== null;
    }

    public function setBlocked(bool $blocked): static
    {
        $this->inactivated = $blocked ? new \DateTimeImmutable() : null;

        return $this;
    }

    public function getDeletedAt(): ?\DateTimeImmutable
    {
        return $this->deleted_at;
    }

    public function setDeletedAt(?\DateTimeImmutable $deleted_at): static
    {
        $this->deleted_at = $deleted_at;

        return $this;
    }

    public function getPseudo(): ?string
    {
        return $this->pseudo;
    }

    public function setPseudo(string $pseudo): static
    {
        $this->pseudo = $pseudo;

        return $this;
    }

    /**
     * @return Collection<int, Review>
     */
    public function getReviews(): Collection
    {
        return $this->reviews;
    }

    public function addReview(Review $review): static
    {
        if (!$this->reviews->contains($review)) {
            $this->reviews->add($review);
            $review->setUser($this);
        }

        return $this;
    }

    public function removeReview(Review $review): static
    {
        if ($this->reviews->removeElement($review)) {
            if ($review->getUser() === $this) {
                $review->setUser(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Tracker>
     */
    public function getTrackers(): Collection
    {
        return $this->trackers;
    }

    public function addTracker(Tracker $tracker): static
    {
        if (!$this->trackers->contains($tracker)) {
            $this->trackers->add($tracker);
            $tracker->setUser($this);
        }

        return $this;
    }

    public function removeTracker(Tracker $tracker): static
    {
        if ($this->trackers->removeElement($tracker)) {
            if ($tracker->getUser() === $this) {
                $tracker->setUser(null);
            }
        }

        return $this;
    }
}