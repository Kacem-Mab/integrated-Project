<?php

namespace App\Entity;

use App\Enum\ProjectOfferStatus;
use App\Repository\ProjectOfferRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProjectOfferRepository::class)]
#[ORM\Table(name: 'project_offers')]
class ProjectOffer
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'offers')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Establishment $establishment = null;

    #[ORM\Column(length: 255)]
    private ?string $title = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $objectives = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $requiredSkills = null;

    #[ORM\Column(options: ['default' => 10])]
    private ?int $maxCandidates = 10;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $deadline = null;

    #[ORM\Column(length: 50, nullable: true, enumType: ProjectOfferStatus::class)]
    private ?ProjectOfferStatus $status = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?User $assignedSupervisor = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\OneToMany(
        mappedBy: 'offer',
        targetEntity: Candidature::class,
        cascade: ['remove'],
        orphanRemoval: true
    )]
    /** @var Collection<int, Candidature> */
    private Collection $candidatures;

    public function __construct()
    {
        $this->candidatures = new ArrayCollection();
        $this->createdAt = new \DateTime();
        $this->status = ProjectOfferStatus::OPEN;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEstablishment(): ?Establishment
    {
        return $this->establishment;
    }

    public function setEstablishment(?Establishment $establishment): static
    {
        $this->establishment = $establishment;

        return $this;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getObjectives(): ?string
    {
        return $this->objectives;
    }

    public function setObjectives(?string $objectives): static
    {
        $this->objectives = $objectives;

        return $this;
    }

    public function getRequiredSkills(): ?string
    {
        return $this->requiredSkills;
    }

    public function setRequiredSkills(?string $requiredSkills): static
    {
        $this->requiredSkills = $requiredSkills;

        return $this;
    }

    public function getMaxCandidates(): ?int
    {
        return $this->maxCandidates;
    }

    public function setMaxCandidates(int $maxCandidates): static
    {
        $this->maxCandidates = $maxCandidates;

        return $this;
    }

    public function getDeadline(): ?\DateTimeInterface
    {
        return $this->deadline;
    }

    public function setDeadline(?\DateTimeInterface $deadline): static
    {
        $this->deadline = $deadline;

        return $this;
    }

    public function getStatus(): ?ProjectOfferStatus
    {
        return $this->status;
    }

    public function setStatus(?ProjectOfferStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getAssignedSupervisor(): ?User
    {
        return $this->assignedSupervisor;
    }

    public function setAssignedSupervisor(?User $assignedSupervisor): static
    {
        $this->assignedSupervisor = $assignedSupervisor;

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

    /**
     * @return Collection<int, Candidature>
     */
    public function getCandidatures(): Collection
    {
        return $this->candidatures;
    }
}
