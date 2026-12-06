<?php

namespace App\Entity;

use App\Repository\RaceResultRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: RaceResultRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_race_result_race_athlete', columns: ['race_id', 'athlete_id'])]
class RaceResult
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'results')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Race $race = null;

    #[ORM\ManyToOne(inversedBy: 'results')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Athlete $athlete = null;

    #[ORM\Column(nullable: true)]
    private ?int $rank = null;

    #[ORM\Column(nullable: true)]
    private ?int $bib = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $resultTime = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $behind = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $shooting = null;

    #[ORM\Column(nullable: true)]
    private ?int $shootingMisses = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $runTime = null;

    #[ORM\Column(nullable: true)]
    private ?int $leg = null;

    #[ORM\Column(nullable: true)]
    private ?int $legRank = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $status = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRace(): ?Race
    {
        return $this->race;
    }

    public function setRace(?Race $race): static
    {
        $this->race = $race;

        return $this;
    }

    public function getAthlete(): ?Athlete
    {
        return $this->athlete;
    }

    public function setAthlete(?Athlete $athlete): static
    {
        $this->athlete = $athlete;

        return $this;
    }

    public function getRank(): ?int
    {
        return $this->rank;
    }

    public function setRank(?int $rank): static
    {
        $this->rank = $rank;

        return $this;
    }

    public function getBib(): ?int
    {
        return $this->bib;
    }

    public function setBib(?int $bib): static
    {
        $this->bib = $bib;

        return $this;
    }

    public function getResultTime(): ?string
    {
        return $this->resultTime;
    }

    public function setResultTime(?string $resultTime): static
    {
        $this->resultTime = $resultTime;

        return $this;
    }

    public function getBehind(): ?string
    {
        return $this->behind;
    }

    public function setBehind(?string $behind): static
    {
        $this->behind = $behind;

        return $this;
    }

    public function getShooting(): ?string
    {
        return $this->shooting;
    }

    public function setShooting(?string $shooting): static
    {
        $this->shooting = $shooting;

        return $this;
    }

    public function getShootingMisses(): ?int
    {
        return $this->shootingMisses;
    }

    public function setShootingMisses(?int $shootingMisses): static
    {
        $this->shootingMisses = $shootingMisses;

        return $this;
    }

    public function getRunTime(): ?string
    {
        return $this->runTime;
    }

    public function setRunTime(?string $runTime): static
    {
        $this->runTime = $runTime;

        return $this;
    }

    public function getLeg(): ?int
    {
        return $this->leg;
    }

    public function setLeg(?int $leg): static
    {
        $this->leg = $leg;

        return $this;
    }

    public function getLegRank(): ?int
    {
        return $this->legRank;
    }

    public function setLegRank(?int $legRank): static
    {
        $this->legRank = $legRank;

        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(?string $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }
}
