<?php

namespace App\Entity;

use App\Repository\LanguageStatRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: LanguageStatRepository::class)]
class LanguageStat
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 2)]
    private ?string $language = null;

    #[ORM\ManyToOne(inversedBy: 'languageStats')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Stat $stat = null;

    #[ORM\Column]
    private ?int $viewers = null;

    #[ORM\Column]
    private ?int $streamers = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLanguage(): ?string
    {
        return $this->language;
    }

    public function setLanguage(string $language): static
    {
        $this->language = $language;

        return $this;
    }

    public function getStat(): ?Stat
    {
        return $this->stat;
    }

    public function setStat(?Stat $stat): static
    {
        $this->stat = $stat;

        return $this;
    }

    public function getViewers(): ?int
    {
        return $this->viewers;
    }

    public function setViewers(int $viewers): static
    {
        $this->viewers = $viewers;

        return $this;
    }

    public function getStreamers(): ?int
    {
        return $this->streamers;
    }

    public function setStreamers(int $streamers): static
    {
        $this->streamers = $streamers;

        return $this;
    }

    public function calculateScore(): float
    {
        $competitionPenalty = exp(
            -0.5 * max(0, $this->getStreamers() - 5)
        );

        return $this->getStat()->getViewers() * $competitionPenalty;
    }

    public function getRatio(): float
    {
        return $this->getViewers() / $this->getStreamers();
    }
}
