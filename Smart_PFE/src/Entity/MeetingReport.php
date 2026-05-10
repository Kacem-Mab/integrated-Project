<?php

namespace App\Entity;

use App\Enum\MeetingReportStatus;
use App\Repository\MeetingReportRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: MeetingReportRepository::class)]
#[ORM\Table(name: 'meeting_reports')]
#[ORM\Index(name: 'idx_meeting_report_meeting', columns: ['meeting_id'])]
#[ORM\Index(name: 'idx_meeting_report_status', columns: ['status'])]
#[ORM\Index(name: 'idx_meeting_report_created_by', columns: ['created_by_id'])]
#[ORM\Index(name: 'idx_meeting_report_created_at', columns: ['created_at'])]
#[ORM\HasLifecycleCallbacks]
class MeetingReport
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'reports')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Meeting is required')]
    private ?Meeting $meeting = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\NotBlank(message: 'Please enter the discussion points')]
    #[Assert\Length(
        min: 10,
        max: 5000,
        minMessage: 'Discussion points must be at least {{ limit }} characters',
        maxMessage: 'Discussion points cannot be longer than {{ limit }} characters'
    )]
    private ?string $discussionPoints = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\NotBlank(message: 'Please enter the decisions made')]
    #[Assert\Length(
        min: 10,
        max: 5000,
        minMessage: 'Decisions must be at least {{ limit }} characters',
        maxMessage: 'Decisions cannot be longer than {{ limit }} characters'
    )]
    private ?string $decisions = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\NotBlank(message: 'Please enter the action items')]
    #[Assert\Length(
        min: 10,
        max: 5000,
        minMessage: 'Action items must be at least {{ limit }} characters',
        maxMessage: 'Action items cannot be longer than {{ limit }} characters'
    )]
    private ?string $actionItems = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(
        max: 5000,
        maxMessage: 'Next steps cannot be longer than {{ limit }} characters'
    )]
    private ?string $nextSteps = null;

    /**
     * 🤖 Texte brut du meeting utilisé pour générer le report avec l'IA
     */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $rawMeetingText = null;

    #[ORM\Column(length: 50, nullable: true, enumType: MeetingReportStatus::class)]
    #[Assert\NotNull(message: 'Please select a status')]
    private ?MeetingReportStatus $status = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?User $createdBy = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $updatedAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTime();
        $this->updatedAt = new \DateTime();
        $this->status = MeetingReportStatus::DRAFT;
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

    public function getMeeting(): ?Meeting
    {
        return $this->meeting;
    }

    public function setMeeting(?Meeting $meeting): static
    {
        $this->meeting = $meeting;

        return $this;
    }

    public function getDiscussionPoints(): ?string
    {
        return $this->discussionPoints;
    }

    public function setDiscussionPoints(?string $discussionPoints): static
    {
        $this->discussionPoints = $discussionPoints;

        return $this;
    }

    public function getDecisions(): ?string
    {
        return $this->decisions;
    }

    public function setDecisions(?string $decisions): static
    {
        $this->decisions = $decisions;

        return $this;
    }

    public function getActionItems(): ?string
    {
        return $this->actionItems;
    }

    public function setActionItems(?string $actionItems): static
    {
        $this->actionItems = $actionItems;

        return $this;
    }

    public function getNextSteps(): ?string
    {
        return $this->nextSteps;
    }

    public function setNextSteps(?string $nextSteps): static
    {
        $this->nextSteps = $nextSteps;

        return $this;
    }

    public function getStatus(): ?MeetingReportStatus
    {
        return $this->status;
    }

    public function setStatus(?MeetingReportStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(?User $createdBy): static
    {
        $this->createdBy = $createdBy;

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

    public function getRawMeetingText(): ?string
    {
        return $this->rawMeetingText;
    }

    public function setRawMeetingText(?string $rawMeetingText): static
    {
        $this->rawMeetingText = $rawMeetingText;

        return $this;
    }
}
