<?php
// Model/Participation.php

class Participation
{
    private ?int $id = null;
    private int $user_id;
    private int $evenement_id;
    private ?string $date_participation = null; // 'YYYY-MM-DD HH:MM:SS'

    public function __construct(array $data = [])
    {
        if ($data) $this->fromArray($data);
    }

    public function fromArray(array $data): void
    {
        if (isset($data['id']))                 $this->id = (int)$data['id'];
        if (isset($data['user_id']))            $this->user_id = (int)$data['user_id'];
        if (isset($data['evenement_id']))       $this->evenement_id = (int)$data['evenement_id'];
        if (isset($data['date_participation'])) $this->date_participation = $data['date_participation'];
    }

    public function toArray(): array
    {
        return [
            'id'                 => $this->id,
            'user_id'            => $this->user_id,
            'evenement_id'       => $this->evenement_id,
            'date_participation' => $this->date_participation,
        ];
    }

    // Getters / Setters
    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }

    public function getUserId(): int { return $this->user_id; }
    public function setUserId(int $uid): void { $this->user_id = $uid; }

    public function getEvenementId(): int { return $this->evenement_id; }
    public function setEvenementId(int $eid): void { $this->evenement_id = $eid; }

    public function getDateParticipation(): ?string { return $this->date_participation; }
    public function setDateParticipation(?string $dt): void { $this->date_participation = $dt; }
}
