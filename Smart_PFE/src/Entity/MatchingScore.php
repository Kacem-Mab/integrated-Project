<?php

namespace App\Entity;

use App\Repository\MatchingScoreRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MatchingScoreRepository::class)]
#[ORM\Table(name: 'matching_scores')]
class MatchingScore
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(targetEntity: Candidature::class, inversedBy: 'matchingScore')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Candidature $candidature = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 5, scale: 2)]
    private ?string $score = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 5, scale: 2, nullable: true)]
    private ?string $skillsScore = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 5, scale: 2, nullable: true)]
    private ?string $descriptionScore = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 5, scale: 2, nullable: true)]
    private ?string $keywordsScore = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    /** @var array<string>|null */
    private ?array $matchedSkills = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    /** @var array<string>|null */
    private ?array $missingSkills = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $recommendations = null;

    #[ORM\Column(length: 20)]
    private ?string $matchLevel = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $calculatedAt = null;

    public function __construct()
    {
        $this->calculatedAt = new \DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCandidature(): ?Candidature
    {
        return $this->candidature;
    }

    public function setCandidature(Candidature $candidature): static
    {
        $this->candidature = $candidature;
        return $this;
    }

    public function getScore(): ?float
    {
        return $this->score !== null ? (float) $this->score : null;
    }

    public function setScore(float $score): static
    {
        $this->score = (string) $score;
        return $this;
    }

    public function getSkillsScore(): ?float
    {
        return $this->skillsScore !== null ? (float) $this->skillsScore : null;
    }

    public function setSkillsScore(?float $skillsScore): static
    {
        $this->skillsScore = $skillsScore !== null ? (string) $skillsScore : null;
        return $this;
    }

    public function getDescriptionScore(): ?float
    {
        return $this->descriptionScore !== null ? (float) $this->descriptionScore : null;
    }

    public function setDescriptionScore(?float $descriptionScore): static
    {
        $this->descriptionScore = $descriptionScore !== null ? (string) $descriptionScore : null;
        return $this;
    }

    public function getKeywordsScore(): ?float
    {
        return $this->keywordsScore !== null ? (float) $this->keywordsScore : null;
    }

    public function setKeywordsScore(?float $keywordsScore): static
    {
        $this->keywordsScore = $keywordsScore !== null ? (string) $keywordsScore : null;
        return $this;
    }

    /**
     * @return array<string>|null
     */
    public function getMatchedSkills(): ?array
    {
        return $this->matchedSkills;
    }

    /**
     * @param array<string>|null $matchedSkills
     */
    public function setMatchedSkills(?array $matchedSkills): static
    {
        $this->matchedSkills = $matchedSkills;
        return $this;
    }

    public function getMatchedSkillsCount(): int
    {
        return $this->matchedSkills ? count($this->matchedSkills) : 0;
    }

    /**
     * @return array<string>|null
     */
    public function getMissingSkills(): ?array
    {
        return $this->missingSkills;
    }

    /**
     * @param array<string>|null $missingSkills
     */
    public function setMissingSkills(?array $missingSkills): static
    {
        $this->missingSkills = $missingSkills;
        return $this;
    }

    public function getMissingSkillsCount(): int
    {
        return $this->missingSkills ? count($this->missingSkills) : 0;
    }

    public function getRecommendations(): ?string
    {
        return $this->recommendations;
    }

    public function setRecommendations(?string $recommendations): static
    {
        $this->recommendations = $recommendations;
        return $this;
    }

    public function getMatchLevel(): ?string
    {
        return $this->matchLevel;
    }

    public function setMatchLevel(string $matchLevel): static
    {
        $this->matchLevel = $matchLevel;
        return $this;
    }

    public function getMatchLevelLabel(): string
    {
        return match($this->matchLevel) {
            'excellent' => 'Excellent Match',
            'good' => 'Good Match',
            'fair' => 'Fair Match',
            'low' => 'Low Match',
            default => 'Unknown',
        };
    }

    public function getMatchLevelColor(): string
    {
        return match($this->matchLevel) {
            'excellent' => '#28a745', // green
            'good' => '#ffc107', // yellow
            'fair' => '#fd7e14', // orange
            'low' => '#dc3545', // red
            default => '#6c757d', // gray
        };
    }

    public function getMatchLevelIcon(): string
    {
        return match($this->matchLevel) {
            'excellent' => '🟢',
            'good' => '🟡',
            'fair' => '🟠',
            'low' => '🔴',
            default => '⚪',
        };
    }

    public function getCalculatedAt(): ?\DateTimeInterface
    {
        return $this->calculatedAt;
    }

    public function setCalculatedAt(\DateTimeInterface $calculatedAt): static
    {
        $this->calculatedAt = $calculatedAt;
        return $this;
    }
}
