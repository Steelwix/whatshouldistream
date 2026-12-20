<?php

namespace App\Entity;

use App\Repository\GameRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: GameRepository::class)]
#[ORM\Table(indexes: [new ORM\Index(name: 'IDX_GAME_TWITCH_ID', columns: ['twitch_id'])])]
class Game
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?int $twitchId = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(length: 1000)]
    private ?string $boxArtUrl = null;

    #[ORM\Column(nullable: true)]
    private ?string $igdbId = null;

    /**
     * @var Collection<int, Stat>
     */
    #[ORM\OneToMany(targetEntity: Stat::class, mappedBy: 'game')]
    private Collection $stats;

    public function __construct()
    {
        $this->stats = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTwitchId(): ?int
    {
        return $this->twitchId;
    }

    public function setTwitchId(int $twitchId): static
    {
        $this->twitchId = $twitchId;

        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getBoxArtUrl(): ?string
    {
        return $this->boxArtUrl;
    }

    public function setBoxArtUrl(string $boxArtUrl): static
    {
        $this->boxArtUrl = $boxArtUrl;

        return $this;
    }

    public function getIgdbId(): ?string
    {
        return $this->igdbId;
    }

    public function setIgdbId(?string $igdbId): static
    {
        $this->igdbId = $igdbId;

        return $this;
    }

    /**
     * @return Collection<int, Stat>
     */
    public function getStats(): Collection
    {
        return $this->stats;
    }

    public function addStat(Stat $stat): static
    {
        if (!$this->stats->contains($stat)) {
            $this->stats->add($stat);
            $stat->setGame($this);
        }

        return $this;
    }

    public function removeStat(Stat $stat): static
    {
        if ($this->stats->removeElement($stat)) {
            // set the owning side to null (unless already changed)
            if ($stat->getGame() === $this) {
                $stat->setGame(null);
            }
        }

        return $this;
    }
}
