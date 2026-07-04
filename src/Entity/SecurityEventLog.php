<?php

namespace App\Entity;

use App\Repository\SecurityEventLogRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: SecurityEventLogRepository::class)]
#[ORM\Table(name: 'security_event_log')]
#[ORM\Index(name: 'idx_event_type', columns: ['event_type'])]
#[ORM\Index(name: 'idx_ip_address', columns: ['ip_address'])]
#[ORM\Index(name: 'idx_created_at', columns: ['created_at'])]
class SecurityEventLog
{
    public const EVENT_LOGIN_FAILURE = 'login_failure';
    public const EVENT_LOGIN_SUCCESS = 'login_success';
    public const EVENT_LOGOUT = 'logout';
    public const EVENT_BLOCKED_IP = 'blocked_ip';
    public const EVENT_BLOCKED_USER = 'blocked_user';
    public const EVENT_UNBLOCKED_IP = 'unblocked_ip';
    public const EVENT_UNBLOCKED_USER = 'unblocked_user';
    public const EVENT_ADMIN_ACCESS_DENIED = 'admin_access_denied';
    public const EVENT_SUSPICIOUS_ACTIVITY = 'suspicious_activity';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank]
    private ?string $eventType = null;

    #[ORM\Column(length: 45, nullable: true)]
    private ?string $ipAddress = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $userAgent = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $email = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', nullable: true)]
    private ?User $user = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $details = null;

    // ✅ CHANGEMENT ICI : datetime_immutable au lieu de datetime
    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $createdAt = null;

    // ✅ CHANGEMENT ICI : datetime_immutable au lieu de datetime
    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $blockedUntil = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $metadata = null;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $isBlocked = false;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $alertSent = false;


    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->isBlocked = false;
        $this->alertSent = false;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEventType(): ?string
    {
        return $this->eventType;
    }

    public function setEventType(string $eventType): static
    {
        $this->eventType = $eventType;
        return $this;
    }

    public function getIpAddress(): ?string
    {
        return $this->ipAddress;
    }

    public function setIpAddress(?string $ipAddress): static
    {
        $this->ipAddress = $ipAddress;
        return $this;
    }

    public function getUserAgent(): ?string
    {
        return $this->userAgent;
    }

    public function setUserAgent(?string $userAgent): static
    {
        $this->userAgent = $userAgent;
        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): static
    {
        $this->email = $email;
        return $this;
    }

    // ✅ CHANGEMENT ICI : retourne DateTimeImmutable
    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    // ✅ CHANGEMENT ICI : accepte DateTimeImmutable
    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    // ✅ CHANGEMENT ICI : retourne DateTimeImmutable
    public function getBlockedUntil(): ?\DateTimeImmutable
    {
        return $this->blockedUntil;
    }

    // ✅ CHANGEMENT ICI : accepte DateTimeImmutable
    public function setBlockedUntil(?\DateTimeImmutable $blockedUntil): static
    {
        $this->blockedUntil = $blockedUntil;
        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;
        return $this;
    }

    public function getDetails(): ?string
    {
        return $this->details;
    }

    public function setDetails(?string $details): static
    {
        $this->details = $details;
        return $this;
    }

    public function getMetadata(): ?array
    {
        return $this->metadata;
    }

    public function setMetadata(?array $metadata): static
    {
        $this->metadata = $metadata;
        return $this;
    }

    public function isBlocked(): bool
    {
        return $this->isBlocked;
    }

    public function setIsBlocked(bool $isBlocked): static
    {
        $this->isBlocked = $isBlocked;
        return $this;
    }

    public function isAlertSent(): bool
    {
        return $this->alertSent;
    }

    public function setAlertSent(bool $alertSent): static
    {
        $this->alertSent = $alertSent;
        return $this;
    }

    public function isCurrentlyBlocked(): bool
    {
        if (!$this->isBlocked) {
            return false;
        }

        if ($this->blockedUntil === null) {
            return true;
        }

        return $this->blockedUntil > new \DateTimeImmutable();
    }


}
