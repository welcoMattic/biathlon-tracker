<?php

namespace App\Entity;

use App\Repository\AthleteRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: AthleteRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_athlete_ibu_id', columns: ['ibu_id'])]
class Athlete
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20)]
    private string $ibuId;

    #[ORM\Column(length: 100)]
    private string $familyName;

    #[ORM\Column(length: 100)]
    private string $givenName;

    #[ORM\Column(length: 3)]
    private string $nation;

    #[ORM\Column(length: 1)]
    private string $gender;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $birthDate = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $photoUrl = null;

    #[ORM\Column]
    private bool $active = true;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    /**
     * @var Collection<int, RaceResult>
     */
    #[ORM\OneToMany(targetEntity: RaceResult::class, mappedBy: 'athlete')]
    private Collection $results;

    /**
     * @var Collection<int, CupStanding>
     */
    #[ORM\OneToMany(targetEntity: CupStanding::class, mappedBy: 'athlete')]
    private Collection $cupStandings;

    public function __construct()
    {
        $this->results = new ArrayCollection();
        $this->cupStandings = new ArrayCollection();
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getIbuId(): string
    {
        return $this->ibuId;
    }

    public function setIbuId(string $ibuId): static
    {
        $this->ibuId = $ibuId;
        $this->touch();

        return $this;
    }

    public function getFamilyName(): string
    {
        return $this->familyName;
    }

    public function setFamilyName(string $familyName): static
    {
        $this->familyName = $familyName;
        $this->touch();

        return $this;
    }

    public function getGivenName(): string
    {
        return $this->givenName;
    }

    public function setGivenName(string $givenName): static
    {
        $this->givenName = $givenName;
        $this->touch();

        return $this;
    }

    public function getFullName(): string
    {
        return sprintf('%s %s', $this->familyName, $this->givenName);
    }

    public function getNation(): string
    {
        return $this->nation;
    }

    public function setNation(string $nation): static
    {
        $this->nation = strtoupper($nation);
        $this->touch();

        return $this;
    }

    public function getGender(): string
    {
        return $this->gender;
    }

    public function setGender(string $gender): static
    {
        $this->gender = strtoupper($gender);
        $this->touch();

        return $this;
    }

    public function getBirthDate(): ?\DateTimeImmutable
    {
        return $this->birthDate;
    }

    public function setBirthDate(?\DateTimeImmutable $birthDate): static
    {
        $this->birthDate = $birthDate;
        $this->touch();

        return $this;
    }

    public function getPhotoUrl(): ?string
    {
        return $this->photoUrl;
    }

    public function setPhotoUrl(?string $photoUrl): static
    {
        $this->photoUrl = $photoUrl;
        $this->touch();

        return $this;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): static
    {
        $this->active = $active;
        $this->touch();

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

    /**
     * @return Collection<int, RaceResult>
     */
    public function getResults(): Collection
    {
        return $this->results;
    }

    /**
     * @return Collection<int, CupStanding>
     */
    public function getCupStandings(): Collection
    {
        return $this->cupStandings;
    }

    private function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }
}
