<?php

namespace App\Entity;

use App\Repository\RaceRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: RaceRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_race_race_id', columns: ['race_id'])]
class Race
{
    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_LIVE = 'live';
    public const STATUS_FINISHED = 'finished';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 30)]
    private string $raceId;

    #[ORM\ManyToOne(inversedBy: 'races')]
    #[ORM\JoinColumn(nullable: false)]
    private ?BiathlonEvent $event = null;

    #[ORM\Column(length: 255)]
    private string $name;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $discipline = null;

    #[ORM\Column(length: 1)]
    private string $gender = 'X';

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $startTime;

    #[ORM\Column(length: 20)]
    private string $status = self::STATUS_SCHEDULED;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $resultsLastFetchedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $startListLastFetchedAt = null;

    /**
     * @var Collection<int, RaceResult>
     */
    #[ORM\OneToMany(targetEntity: RaceResult::class, mappedBy: 'race', cascade: ['persist'])]
    private Collection $results;

    /**
     * @var Collection<int, RaceEntrant>
     */
    #[ORM\OneToMany(targetEntity: RaceEntrant::class, mappedBy: 'race', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $entrants;

    public function __construct()
    {
        $this->results = new ArrayCollection();
        $this->entrants = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRaceId(): string
    {
        return $this->raceId;
    }

    public function setRaceId(string $raceId): static
    {
        $this->raceId = $raceId;

        return $this;
    }

    public function getEvent(): ?BiathlonEvent
    {
        return $this->event;
    }

    public function setEvent(?BiathlonEvent $event): static
    {
        $this->event = $event;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getDiscipline(): ?string
    {
        return $this->discipline;
    }

    public function setDiscipline(?string $discipline): static
    {
        $this->discipline = $discipline;

        return $this;
    }

    public function getGender(): string
    {
        return $this->gender;
    }

    public function setGender(string $gender): static
    {
        $this->gender = strtoupper($gender);

        return $this;
    }

    public function getStartTime(): \DateTimeImmutable
    {
        return $this->startTime;
    }

    public function setStartTime(\DateTimeImmutable $startTime): static
    {
        $this->startTime = $startTime;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function isLive(): bool
    {
        return self::STATUS_LIVE === $this->status;
    }

    public function isFinished(): bool
    {
        return self::STATUS_FINISHED === $this->status;
    }

    public function getResultsLastFetchedAt(): ?\DateTimeImmutable
    {
        return $this->resultsLastFetchedAt;
    }

    public function setResultsLastFetchedAt(?\DateTimeImmutable $resultsLastFetchedAt): static
    {
        $this->resultsLastFetchedAt = $resultsLastFetchedAt;

        return $this;
    }

    public function getStartListLastFetchedAt(): ?\DateTimeImmutable
    {
        return $this->startListLastFetchedAt;
    }

    public function setStartListLastFetchedAt(?\DateTimeImmutable $startListLastFetchedAt): static
    {
        $this->startListLastFetchedAt = $startListLastFetchedAt;

        return $this;
    }

    /**
     * @return Collection<int, RaceResult>
     */
    public function getResults(): Collection
    {
        return $this->results;
    }

    /**
     * @return Collection<int, RaceEntrant>
     */
    public function getEntrants(): Collection
    {
        return $this->entrants;
    }
}
