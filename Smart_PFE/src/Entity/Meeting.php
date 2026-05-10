<?php

namespace App\Entity;

use App\Enum\MeetingStatus;
use App\Enum\MeetingType;
use App\Repository\MeetingRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: MeetingRepository::class)]
#[ORM\Table(name: 'meetings')]
class Meeting
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'meetings')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Please select a project')]
    private ?Project $project = null;

    #[ORM\Column(length: 50, nullable: true, enumType: MeetingType::class)]
    #[Assert\NotNull(message: 'Please select a meeting type')]
    private ?MeetingType $meetingType = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Assert\NotNull(message: 'Please select a date and time')]
    #[Assert\GreaterThan('today', message: 'The meeting date must be in the future')]
    private ?\DateTimeInterface $scheduledDate = null;

    #[ORM\Column(nullable: true)]
    #[Assert\NotNull(message: 'Please enter the duration')]
    #[Assert\Positive(message: 'Duration must be positive')]
    #[Assert\Range(
        min: 15,
        max: 480,
        notInRangeMessage: 'Duration must be between {{ min }} and {{ max }} minutes'
    )]
    private ?int $duration = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\NotBlank(message: 'Please enter a location')]
    #[Assert\Length(
        min: 3,
        max: 255,
        minMessage: 'Location must be at least {{ limit }} characters',
        maxMessage: 'Location cannot be longer than {{ limit }} characters'
    )]
    private ?string $location = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(
        max: 2000,
        maxMessage: 'Agenda cannot be longer than {{ limit }} characters'
    )]
    private ?string $agenda = null;

    #[ORM\Column(length: 50, nullable: true, enumType: MeetingStatus::class)]
    private ?MeetingStatus $status = null;

    #[ORM\Column(options: ['default' => 0])]
    private ?int $rescheduleCount = 0;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\OneToMany(mappedBy: 'meeting', targetEntity: MeetingReport::class)]
    private Collection $reports;

    #[ORM\ManyToMany(targetEntity: User::class)]
    #[ORM\JoinTable(name: 'meeting_participants')]
    #[ORM\JoinColumn(name: 'meeting_id', referencedColumnName: 'id')]
    #[ORM\InverseJoinColumn(name: 'user_id', referencedColumnName: 'id')]
    private Collection $participants;

    public function __construct()
    {
        $this->reports = new ArrayCollection();
        $this->participants = new ArrayCollection();
        $this->createdAt = new \DateTime();
        $this->status = MeetingStatus::PENDING;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProject(): ?Project
    {
        return $this->project;
    }

    public function setProject(?Project $project): static
    {
        $this->project = $project;

        return $this;
    }

    public function getMeetingType(): ?MeetingType
    {
        return $this->meetingType;
    }

    public function setMeetingType(?MeetingType $meetingType): static
    {
        $this->meetingType = $meetingType;

        return $this;
    }

    public function getScheduledDate(): ?\DateTimeInterface
    {
        return $this->scheduledDate;
    }

    public function setScheduledDate(\DateTimeInterface $scheduledDate): static
    {
        $this->scheduledDate = $scheduledDate;

        return $this;
    }

    public function getDuration(): ?int
    {
        return $this->duration;
    }

    public function setDuration(?int $duration): static
    {
        $this->duration = $duration;

        return $this;
    }

    public function getLocation(): ?string
    {
        return $this->location;
    }

    public function setLocation(?string $location): static
    {
        $this->location = $location;

        return $this;
    }

    public function getAgenda(): ?string
    {
        return $this->agenda;
    }

    public function setAgenda(?string $agenda): static
    {
        $this->agenda = $agenda;

        return $this;
    }

    public function getStatus(): ?MeetingStatus
    {
        return $this->status;
    }

    public function setStatus(?MeetingStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getRescheduleCount(): ?int
    {
        return $this->rescheduleCount;
    }

    public function setRescheduleCount(int $rescheduleCount): static
    {
        $this->rescheduleCount = $rescheduleCount;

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
     * @return Collection<int, MeetingReport>
     */
    public function getReports(): Collection
    {
        return $this->reports;
    }

    /**
     * @return Collection<int, User>
     */
    public function getParticipants(): Collection
    {
        return $this->participants;
    }

    public function addParticipant(User $participant): static
    {
        if (!$this->participants->contains($participant)) {
            $this->participants->add($participant);
        }

        return $this;
    }

    public function removeParticipant(User $participant): static
    {
        $this->participants->removeElement($participant);

        return $this;
    }

    public function getMeetingLink(): ?string
    {
        return $this->meetingLink;
    }

    public function setMeetingLink(?string $meetingLink): static
    {
        $this->meetingLink = $meetingLink;

        return $this;
    }

    /**
     * Vérifie si la réunion est en ligne
     */
    public function isOnline(): bool
    {
        return $this->meetingType === MeetingType::ONLINE;
    }

    /**
     * Vérifie si la réunion a un lien de visioconférence
     */
    public function hasOnlineLink(): bool
    {
        return $this->meetingLink !== null && $this->meetingLink !== '';
    }
}
