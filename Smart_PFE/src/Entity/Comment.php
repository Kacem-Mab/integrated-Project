<?php

namespace App\Entity;

use App\Enum\CommentableType;
use App\Repository\CommentRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CommentRepository::class)]
#[ORM\Table(name: 'comments')]
class Comment
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(name: 'author_id')]
    private ?int $authorId = null;

    // Polymorphic relation (project / sprint / task) - stored as string in DB
    #[ORM\Column(name: 'commentable_type', length: 50, nullable: true)]
    private ?string $commentableTypeValue = null;

    #[ORM\Column(name: 'commentable_id')]
    private ?int $commentableId = null;

    // Contenu principal
    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'Comment content is required')]
    #[Assert\Length(
        min: 3,
        max: 2000,
        minMessage: 'Comment must be at least 3 characters',
        maxMessage: 'Comment cannot exceed 2000 characters'
    )]
    private ?string $content = null;

    // Date de création
    #[ORM\Column(name: 'created_at', type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $createdAt = null;

    // ========== NOUVEAUX CHAMPS ==========

    // Titre du commentaire
    #[ORM\Column(length: 150, nullable: true)]
    #[Assert\NotBlank(message: 'Subject is required')]
    #[Assert\Length(
        min: 3,
        max: 150,
        minMessage: 'Subject must be at least 3 characters',
        maxMessage: 'Subject cannot exceed 150 characters'
    )]
    private ?string $subject = null;

    // Type de feedback
    #[ORM\Column(name: 'comment_type', length: 50, nullable: true)]
    #[Assert\NotBlank(message: 'Comment type is required')]
    private ?string $commentType = null;

    // Concerne quoi
    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\NotBlank(message: 'Target is required')]
    private ?string $target = null;

    // Niveau d'importance
    #[ORM\Column(length: 50, nullable: true)]
    private ?string $importance = 'medium';

    // Lien, fichier, référence
    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $reference = null;

    // Réponses (thread) - parent comment
    #[ORM\Column(name: 'parent_id', nullable: true)]
    private ?int $parentId = null;

    // Sentiment analysis result (positive, neutral, negative)
    #[ORM\Column(length: 20, nullable: true)]
    private ?string $sentiment = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $urlVerification = null;

    // Relations virtuelles (non mappées directement en DB)
    private ?User $author = null;
    private ?self $parent = null;
    
    // Utiliser un tableau au lieu d'une Collection pour éviter les problèmes d'initialisation
    /** @var array<int, self> */
    private array $replies = [];

    public function __construct()
    {
        $this->createdAt = new \DateTime();
        $this->replies = [];
        $this->importance = 'medium';
    }

    // ========== GETTERS AND SETTERS ==========

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAuthorId(): ?int
    {
        return $this->authorId;
    }

    public function setAuthorId(?int $authorId): static
    {
        $this->authorId = $authorId;
        return $this;
    }

    // CommentableType - Support both Enum and string
    public function getCommentableType(): ?CommentableType
    {
        if ($this->commentableTypeValue === null) {
            return null;
        }
        return CommentableType::tryFrom($this->commentableTypeValue);
    }

    public function setCommentableType(?CommentableType $commentableType): static
    {
        $this->commentableTypeValue = $commentableType?->value;
        return $this;
    }

    // Direct string access for DB operations
    public function getCommentableTypeValue(): ?string
    {
        return $this->commentableTypeValue;
    }

    public function setCommentableTypeValue(?string $value): static
    {
        $this->commentableTypeValue = $value;
        return $this;
    }

    public function getCommentableId(): ?int
    {
        return $this->commentableId;
    }

    public function setCommentableId(int $commentableId): static
    {
        $this->commentableId = $commentableId;
        return $this;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function setContent(string $content): static
    {
        $this->content = $content;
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

    // ========== NOUVEAUX GETTERS/SETTERS ==========

    public function getSubject(): ?string
    {
        return $this->subject;
    }

    public function setSubject(?string $subject): static
    {
        $this->subject = $subject;
        return $this;
    }

    public function getCommentType(): ?string
    {
        return $this->commentType;
    }

    public function setCommentType(?string $commentType): static
    {
        $this->commentType = $commentType;
        return $this;
    }

    public function getTarget(): ?string
    {
        return $this->target;
    }

    public function setTarget(?string $target): static
    {
        $this->target = $target;
        return $this;
    }

    public function getImportance(): ?string
    {
        return $this->importance;
    }

    public function setImportance(?string $importance): static
    {
        $this->importance = $importance;
        return $this;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function setReference(?string $reference): static
    {
        $this->reference = $reference;
        return $this;
    }

    public function getParentId(): ?int
    {
        return $this->parentId;
    }

    public function setParentId(?int $parentId): static
    {
        $this->parentId = $parentId;
        return $this;
    }

    public function getSentiment(): ?string
    {
        return $this->sentiment;
    }

    public function setSentiment(?string $sentiment): static
    {
        $this->sentiment = $sentiment;
        return $this;
    }

    public function getUrlVerification(): ?string
    {
        return $this->urlVerification;
    }

    public function setUrlVerification(?string $urlVerification): static
    {
        $this->urlVerification = $urlVerification;

        return $this;
    }

    // ========== RELATIONS VIRTUELLES ==========

    public function getAuthor(): ?User
    {
        return $this->author;
    }

    public function setAuthor(?User $author): static
    {
        $this->author = $author;
        if ($author) {
            $this->authorId = $author->getId();
        }
        return $this;
    }

    public function getParent(): ?self
    {
        return $this->parent;
    }

    public function setParent(?self $parent): static
    {
        $this->parent = $parent;
        if ($parent) {
            $this->parentId = $parent->getId();
        }
        return $this;
    }

    /**
     * @return array<int, self>
     */
    public function getReplies(): array
    {
        return $this->replies;
    }

    public function addReply(self $reply): static
    {
        if (!in_array($reply, $this->replies, true)) {
            $this->replies[] = $reply;
            $reply->setParent($this);
        }
        return $this;
    }

    public function removeReply(self $reply): static
    {
        $key = array_search($reply, $this->replies, true);
        if ($key !== false) {
            unset($this->replies[$key]);
            if ($reply->getParent() === $this) {
                $reply->setParent(null);
            }
        }
        return $this;
    }
}
