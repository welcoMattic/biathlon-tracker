<?php

namespace App\Entity;

use App\Repository\RaceEntrantRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: RaceEntrantRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_entrant_race_bib_leg', columns: ['race_id', 'bib', 'leg'])]
#[ORM\Index(name: 'idx_entrant_race_order', columns: ['race_id', 'start_order'])]
class RaceEntrant
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'entrants')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Race $race = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?Athlete $athlete = null;

    #[ORM\Column(length: 8)]
    private string $bib;

    #[ORM\Column(nullable: true)]
    private ?int $leg = null;

    #[ORM\Column(nullable: true)]
    private ?int $startOrder = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $startTime = null;

    #[ORM\Column(length: 255)]
    private string $name;

    #[ORM\Column(length: 3)]
    private string $nation;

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

    public function getBib(): string
    {
        return $this->bib;
    }

    public function setBib(string $bib): static
    {
        $this->bib = $bib;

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

    public function getStartOrder(): ?int
    {
        return $this->startOrder;
    }

    public function setStartOrder(?int $startOrder): static
    {
        $this->startOrder = $startOrder;

        return $this;
    }

    public function getStartTime(): ?\DateTimeImmutable
    {
        return $this->startTime;
    }

    public function setStartTime(?\DateTimeImmutable $startTime): static
    {
        $this->startTime = $startTime;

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

    public function getNation(): string
    {
        return $this->nation;
    }

    public function setNation(string $nation): static
    {
        $this->nation = strtoupper($nation);

        return $this;
    }
}
