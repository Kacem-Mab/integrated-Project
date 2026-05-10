<?php

namespace App\Entity;

use App\Enum\ProjectStatus;
use App\Enum\ProjectType;
use App\Repository\ProjectRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ProjectRepository::class)]
#[ORM\Table(name: 'projects')]
#[ORM\Index(name: 'idx_project_status', columns: ['status'])]
#[ORM\Index(name: 'idx_project_created_at', columns: ['created_at'])]
#[ORM\HasLifecycleCallbacks]
class Project
{
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $aiSuggestions = null;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Project title is required')]
    #[Assert\Length(
        min: 3,
        max: 255,
        minMessage: 'Title must be at least 3 characters',
        maxMessage: 'Title cannot exceed 255 characters'
    )]
    private ?string $title = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(
        max: 2000,
        maxMessage: 'Description cannot exceed 2000 characters'
    )]
    private ?string $description = null;

    #[ORM\Column(length: 255, nullable: true, enumType: ProjectType::class)]
    #[Assert\NotNull(message: 'Project type is required')]
    private ?ProjectType $projectType = null;

    #[ORM\Column(length: 10, unique: true, nullable: true)]
    #[Assert\Length(
        min: 6,
        max: 10,
        minMessage: 'Join code must be at least {{ limit }} characters',
        maxMessage: 'Join code cannot exceed {{ limit }} characters'
    )]
    private ?string $joinCode = null;

    #[ORM\Column(length: 50, nullable: true, enumType: ProjectStatus::class)]
    private ?ProjectStatus $status = null;

    #[ORM\ManyToOne(inversedBy: 'ownedProjects')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?User $owner = null;

    #[ORM\ManyToOne(inversedBy: 'supervisedProjects')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?User $supervisor = null;

    #[ORM\ManyToOne(inversedBy: 'projects')]
    private ?Establishment $establishment = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $updatedAt = null;

    #[ORM\OneToMany(mappedBy: 'project', targetEntity: ProjectMember::class, cascade: ['persist', 'remove'], orphanRemoval: true, fetch: 'EXTRA_LAZY')]
    private Collection $members;

    #[ORM\OneToMany(mappedBy: 'project', targetEntity: Document::class, cascade: ['persist', 'remove'], orphanRemoval: true, fetch: 'EXTRA_LAZY')]
    private Collection $documents;

    #[ORM\OneToMany(mappedBy: 'project', targetEntity: Sprint::class, cascade: ['persist', 'remove'], orphanRemoval: true, fetch: 'EXTRA_LAZY')]
    private Collection $sprints;

    #[ORM\OneToMany(mappedBy: 'project', targetEntity: Task::class, cascade: ['persist', 'remove'], orphanRemoval: true, fetch: 'EXTRA_LAZY')]
    private Collection $tasks;

    #[ORM\OneToMany(mappedBy: 'project', targetEntity: Meeting::class, cascade: ['persist', 'remove'], orphanRemoval: true, fetch: 'EXTRA_LAZY')]
    private Collection $meetings;

    public function __construct()
    {
        $this->members = new ArrayCollection();
        $this->documents = new ArrayCollection();
        $this->sprints = new ArrayCollection();
        $this->tasks = new ArrayCollection();
        $this->meetings = new ArrayCollection();
        $this->createdAt = new \DateTime();
        $this->updatedAt = new \DateTime();
        $this->status = ProjectStatus::CREATED;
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

    public function getProjectType(): ?ProjectType
    {
        return $this->projectType;
    }

    public function setProjectType(?ProjectType $projectType): static
    {
        $this->projectType = $projectType;

        return $this;
    }

    public function getJoinCode(): ?string
    {
        return $this->joinCode;
    }

    public function setJoinCode(?string $joinCode): static
    {
        $this->joinCode = $joinCode;

        return $this;
    }

    public function getStatus(): ?ProjectStatus
    {
        return $this->status;
    }

    public function setStatus(?ProjectStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getOwner(): ?User
    {
        return $this->owner;
    }

    public function setOwner(?User $owner): static
    {
        $this->owner = $owner;

        return $this;
    }

    public function getSupervisor(): ?User
    {
        return $this->supervisor;
    }

    public function setSupervisor(?User $supervisor): static
    {
        $this->supervisor = $supervisor;

        return $this;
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

    // Collections getters
    public function getMembers(): Collection
    {
        return $this->members;
    }

    /**
     * @return Collection<int, Document>
     */
    public function getDocuments(): Collection
    {
        return $this->documents;
    }

    /**
     * @return Collection<int, Meeting>
     */
    public function getMeetings(): Collection
    {
        return $this->meetings;
    }

    /**
     * @return Collection<int, Sprint>
     */
    public function getSprints(): Collection
    {
        return $this->sprints;
    }

    /**
     * @return Collection<int, Task>
     */
    public function getTasks(): Collection
    {
        return $this->tasks;
    }

    /**
     * Calculate project completion percentage based on tasks
     */
    public function getCompletionPercentage(): int
    {
        $totalTasks = $this->tasks->count();
        
        if ($totalTasks === 0) {
            return 0;
        }

        $completedTasks = $this->tasks->filter(function(Task $task) {
            return $task->getStatus() === \App\Enum\TaskStatus::DONE;
        })->count();

        return (int) round(($completedTasks / $totalTasks) * 100);
    }

    /**
     * Get the active sprint for this project
     */
    public function getActiveSprint(): ?Sprint
    {
        foreach ($this->sprints as $sprint) {
            if ($sprint->getStatus() === \App\Enum\SprintStatus::ACTIVE) {
                return $sprint;
            }
        }
        return null;
    }

    public function getAiSuggestions(): ?string
    {
        return $this->aiSuggestions;
    }

    public function setAiSuggestions(?string $aiSuggestions): static
    {
        $this->aiSuggestions = $aiSuggestions;

        return $this;
    }

    /**
     * Get the next scheduled meeting for this project
     */
    public function getNextMeeting(): ?Meeting
    {
        $now = new \DateTime();
        $upcomingMeetings = $this->meetings->filter(function(Meeting $meeting) use ($now) {
            return $meeting->getScheduledDate() > $now;
        });

        if ($upcomingMeetings->isEmpty()) {
            return null;
        }

        $meetingsArray = $upcomingMeetings->toArray();
        usort($meetingsArray, function(Meeting $a, Meeting $b) {
            return $a->getScheduledDate() <=> $b->getScheduledDate();
        });

        return $meetingsArray[0];
    }
}
