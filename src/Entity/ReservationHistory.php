<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: \App\Repository\ReservationHistoryRepository::class)]
#[ORM\Index(name: 'idx_reservation_history_owner', columns: ['owner_id'])]
#[ORM\Index(name: 'idx_reservation_history_occurred', columns: ['occurred_at'])]
class ReservationHistory
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private int $reservationId;

    #[ORM\Column(nullable: true)]
    private ?int $ownerId = null;

    #[ORM\Column(length: 255)]
    private string $ownerName;

    #[ORM\Column(nullable: true)]
    private ?int $actorId = null;

    #[ORM\Column(length: 255)]
    private string $actorName;

    #[ORM\Column(length: 20)]
    private string $action;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $beforeData = null;

    #[ORM\Column(type: Types::JSON)]
    private array $afterData = [];

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $occurredAt;

    public function __construct(
        int $reservationId,
        ?int $ownerId,
        string $ownerName,
        ?int $actorId,
        string $actorName,
        string $action,
        ?array $beforeData,
        array $afterData,
    ) {
        $this->reservationId = $reservationId;
        $this->ownerId = $ownerId;
        $this->ownerName = $ownerName;
        $this->actorId = $actorId;
        $this->actorName = $actorName;
        $this->action = $action;
        $this->beforeData = $beforeData;
        $this->afterData = $afterData;
        $this->occurredAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReservationId(): int
    {
        return $this->reservationId;
    }

    public function getOwnerId(): ?int
    {
        return $this->ownerId;
    }

    public function getOwnerName(): string
    {
        return $this->ownerName;
    }

    public function getActorName(): string
    {
        return $this->actorName;
    }

    public function getAction(): string
    {
        return $this->action;
    }

    public function getBeforeData(): ?array
    {
        return $this->beforeData;
    }

    public function getAfterData(): array
    {
        return $this->afterData;
    }

    public function getOccurredAt(): \DateTimeImmutable
    {
        return $this->occurredAt;
    }
}
