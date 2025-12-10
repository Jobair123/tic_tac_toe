<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\HasLifecycleCallbacks]
class Game
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    private ?string $player1 = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $player2 = null;

    #[ORM\Column(length: 9)]
    private string $board = '---------';

    #[ORM\Column(length: 50)]
    private ?string $turn = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $winner = null;

    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    private int $version = 0;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $updatedAt = null;

    // --- Getters and setters ---
    public function getId(): ?int { return $this->id; }

    public function getPlayer1(): ?string { return $this->player1; }
    public function setPlayer1(string $p): self { $this->player1 = $p; return $this; }

    public function getPlayer2(): ?string { return $this->player2; }
    public function setPlayer2(?string $p): self { $this->player2 = $p; return $this; }

    public function getBoard(): string { return $this->board; }
    public function setBoard(string $b): self { $this->board = $b; return $this; }

    public function getTurn(): ?string { return $this->turn; }
    public function setTurn(string $t): self { $this->turn = $t; return $this; }

    public function getWinner(): ?string { return $this->winner; }
    public function setWinner(?string $w): self { $this->winner = $w; return $this; }

    public function getVersion(): int { return $this->version; }
    public function setVersion(int $version): self { $this->version = $version; return $this; }

    public function getUpdatedAt(): ?\DateTimeInterface { return $this->updatedAt; }
    public function setUpdatedAt(?\DateTimeInterface $updatedAt): self { $this->updatedAt = $updatedAt; return $this; }

    #[ORM\PreUpdate]
    #[ORM\PrePersist]
    public function updateTimestamps(): void
    {
        $this->updatedAt = new \DateTime();
    }
}