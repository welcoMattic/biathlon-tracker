<?php

namespace App\Entity;

use App\Repository\CupRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CupRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_cup_cup_id', columns: ['cup_id'])]
class Cup
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 30)]
    private string $cupId;

    #[ORM\Column(length: 4)]
    private string $season;

    #[ORM\Column(length: 255)]
    private string $name;

    #[ORM\Column]
    private int $level = 1;

    #[ORM\Column(length: 1)]
    private string $gender = 'X';

    /**
     * @var Collection<int, CupStanding>
     */
    #[ORM\OneToMany(targetEntity: CupStanding::class, mappedBy: 'cup', cascade: ['persist'])]
    private Collection $standings;

    public function __construct()
    {
        $this->standings = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCupId(): string
    {
        return $this->cupId;
    }

    public function setCupId(string $cupId): static
    {
        $this->cupId = $cupId;

        return $this;
    }

    public function getSeason(): string
    {
        return $this->season;
    }

    public function setSeason(string $season): static
    {
        $this->season = $season;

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

    public function getLevel(): int
    {
        return $this->level;
    }

    public function setLevel(int $level): static
    {
        $this->level = $level;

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

    /**
     * @return Collection<int, CupStanding>
     */
    public function getStandings(): Collection
    {
        return $this->standings;
    }

    public function isTotalScore(): bool
    {
        return str_contains(strtoupper($this->name), 'TOTAL SCORE');
    }
}
