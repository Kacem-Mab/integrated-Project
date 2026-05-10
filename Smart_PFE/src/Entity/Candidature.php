<?php

namespace App\Entity;

use App\Enum\CandidatureStatus;
use App\Repository\CandidatureRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CandidatureRepository::class)]
#[ORM\Table(name: 'candidatures')]
#[ORM\Index(name: 'idx_candidature_status', columns: ['status'])]
#[ORM\Index(name: 'idx_candidature_created_at', columns: ['created_at'])]
#[ORM\Index(name: 'idx_candidature_status_created', columns: ['status', 'created_at'])]
#[ORM\HasLifecycleCallbacks]
class Candidature
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'candidatures')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?ProjectOffer $offer = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $student = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $motivationLetter = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $cvPath = null;

    #[ORM\Column(length: 50, nullable: true, enumType: CandidatureStatus::class)]
    private ?CandidatureStatus $status = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $feedback = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $updatedAt = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $portfolioUrl = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $interviewDate = null;

    #[ORM\OneToOne(mappedBy: 'candidature', targetEntity: MatchingScore::class, cascade: ['persist', 'remove'])]
    private ?MatchingScore $matchingScore = null;

    #[ORM\OneToMany(mappedBy: 'candidature', targetEntity: CandidatureNote::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    /** @var Collection<int, CandidatureNote> */
    private Collection $notes;

    public function __construct()
    {
        $this->createdAt = new \DateTime();
        $this->updatedAt = new \DateTime();
        $this->status = CandidatureStatus::PENDING;
        $this->notes = new ArrayCollection();
    }

    #[ORM\PreUpdate]
    public function setUpdatedAtValue(): void
    {
        $this->updatedAt = new \DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOffer(): ?ProjectOffer
    {
        return $this->offer;
    }

    public function setOffer(?ProjectOffer $offer): static
    {
        $this->offer = $offer;

        return $this;
    }

    public function getStudent(): ?User
    {
        return $this->student;
    }

    public function setStudent(?User $student): static
    {
        $this->student = $student;

        return $this;
    }

    public function getMotivationLetter(): ?string
    {
        return $this->motivationLetter;
    }

    public function setMotivationLetter(?string $motivationLetter): static
    {
        $this->motivationLetter = $motivationLetter;

        return $this;
    }

    public function getCvPath(): ?string
    {
        return $this->cvPath;
    }

    public function setCvPath(?string $cvPath): static
    {
        $this->cvPath = $cvPath;

        return $this;
    }

    public function getStatus(): ?CandidatureStatus
    {
        return $this->status;
    }

    public function setStatus(?CandidatureStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getFeedback(): ?string
    {
        return $this->feedback;
    }

    public function setFeedback(?string $feedback): static
    {
        $this->feedback = $feedback;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeInterface $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeInterface $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function getPortfolioUrl(): ?string
    {
        return $this->portfolioUrl;
    }

    public function setPortfolioUrl(?string $portfolioUrl): static
    {
        $this->portfolioUrl = $portfolioUrl;

        return $this;
    }

    public function getInterviewDate(): ?\DateTimeInterface
    {
        return $this->interviewDate;
    }

    public function setInterviewDate(?\DateTimeInterface $interviewDate): static
    {
        $this->interviewDate = $interviewDate;

        return $this;
    }

    public function getMatchingScore(): ?MatchingScore
    {
        return $this->matchingScore;
    }

    public function setMatchingScore(?MatchingScore $matchingScore): static
    {
        // Set the owning side of the relation if necessary
        if ($matchingScore !== null && $matchingScore->getCandidature() !== $this) {
            $matchingScore->setCandidature($this);
        }

        $this->matchingScore = $matchingScore;

        return $this;
    }

    /**
     * @return Collection<int, CandidatureNote>
     */
    public function getNotes(): Collection
    {
        return $this->notes;
    }

    public function addNote(CandidatureNote $note): static
    {
        if (!$this->notes->contains($note)) {
            $this->notes->add($note);
            $note->setCandidature($this);
        }

        return $this;
    }

    public function removeNote(CandidatureNote $note): static
    {
        if ($this->notes->removeElement($note)) {
            // set the owning side to null (unless already changed)
            if ($note->getCandidature() === $this) {
                $note->setCandidature(null);
            }
        }

        return $this;
    }
}
