<?php

namespace App\Entity;

use App\Repository\BattleRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BattleRepository::class)]
class Battle
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 10, unique: true)]
    private ?string $code = null;

    /** waiting | theme | submit | voting | finished */
    #[ORM\Column(length: 20)]
    private ?string $status = 'waiting';

    #[ORM\Column]
    private ?int $maxPlayers = 8;

    #[ORM\Column(options: ['default' => true])]
    private bool $isPublic = true;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $componentType = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $style = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $contrainte = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $startedAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $votingStartedAt = null;

    /**
     * @var Collection<int, BattleParticipant>
     */
    #[ORM\OneToMany(
        targetEntity: BattleParticipant::class,
        mappedBy: 'battle',
        orphanRemoval: true
    )]
    #[ORM\OrderBy(['joinedAt' => 'ASC', 'id' => 'ASC'])]
    private Collection $participants;

    public function __construct()
    {
        $this->participants = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(string $code): static
    {
        $this->code = $code;

        return $this;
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

    public function getMaxPlayers(): ?int
    {
        return $this->maxPlayers;
    }

    public function setMaxPlayers(int $maxPlayers): static
    {
        $this->maxPlayers = $maxPlayers;

        return $this;
    }

    public function isPublic(): bool
    {
        return $this->isPublic;
    }

    public function setIsPublic(bool $isPublic): static
    {
        $this->isPublic = $isPublic;

        return $this;
    }

    public function getHost(): ?User
    {
        $first = $this->participants->first();
        return $first instanceof BattleParticipant ? $first->getUser() : null;
    }

    public function isHost(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        $host = $this->getHost();
        return $host !== null && $host->getId() === $user->getId();
    }

    public function getComponentType(): ?string
    {
        return $this->componentType;
    }

    public function setComponentType(?string $componentType): static
    {
        $this->componentType = $componentType;

        return $this;
    }

    public function getStyle(): ?string
    {
        return $this->style;
    }

    public function setStyle(?string $style): static
    {
        $this->style = $style;

        return $this;
    }

    public function getContrainte(): ?string
    {
        return $this->contrainte;
    }

    public function setContrainte(?string $contrainte): static
    {
        $this->contrainte = $contrainte;

        return $this;
    }

    public function getStartedAt(): ?\DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function setStartedAt(?\DateTimeImmutable $startedAt): static
    {
        $this->startedAt = $startedAt;

        return $this;
    }

    public function getVotingStartedAt(): ?\DateTimeImmutable
    {
        return $this->votingStartedAt;
    }

    public function setVotingStartedAt(?\DateTimeImmutable $votingStartedAt): static
    {
        $this->votingStartedAt = $votingStartedAt;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    /**
     * @return Collection<int, BattleParticipant>
     */
    public function getParticipants(): Collection
    {
        return $this->participants;
    }

    public function addParticipant(BattleParticipant $participant): static
    {
        if (!$this->participants->contains($participant)) {
            $this->participants->add($participant);
            $participant->setBattle($this);
        }

        return $this;
    }

    public function removeParticipant(BattleParticipant $participant): static
    {
        if ($this->participants->removeElement($participant)) {
            if ($participant->getBattle() === $this) {
                $participant->setBattle(null);
            }
        }

        return $this;
    }

    public function isFull(): bool
    {
        return $this->participants->count() >= $this->maxPlayers;
    }
}
