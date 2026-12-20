<?php

    namespace App\Entity;

    use App\Repository\StatRepository;
    use Doctrine\Common\Collections\ArrayCollection;
    use Doctrine\Common\Collections\Collection;
    use Doctrine\ORM\Mapping as ORM;

    #[ORM\Entity(repositoryClass: StatRepository::class)]
    #[ORM\Table(indexes: [new ORM\Index(name: 'IDX_STAT_GAME_CREATED_ID', columns: ['game_id', 'created_at', 'id'])])]
    class Stat
    {
        #[ORM\Id]
        #[ORM\GeneratedValue]
        #[ORM\Column]
        private ?int $id = null;

        #[ORM\Column]
        private ?int $viewers = null;

        #[ORM\Column]
        private ?int $streamers = null;

        #[ORM\Column]
        private ?\DateTimeImmutable $createdAt = null;

        #[ORM\ManyToOne(inversedBy: 'stats')]
        #[ORM\JoinColumn(nullable: false)]
        private ?Game $game = null;

        /**
         * @var Collection<int, LanguageStat>
         */
        #[ORM\OneToMany(targetEntity: LanguageStat::class, mappedBy: 'stat', orphanRemoval: true)]
        private Collection $languageStats;

        public function __construct()
        {
            $this->languageStats = new ArrayCollection();
        }

        public function getId(): ?int
        {
            return $this->id;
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

        public function getCreatedAt(): ?\DateTimeImmutable
        {
            return $this->createdAt;
        }

        public function setCreatedAt(\DateTimeImmutable $createdAt): static
        {
            $this->createdAt = $createdAt;

            return $this;
        }

        public function getGame(): ?Game
        {
            return $this->game;
        }

        public function setGame(?Game $game): static
        {
            $this->game = $game;

            return $this;
        }

        /**
         * @return Collection<int, LanguageStat>
         */
        public function getLanguageStats(): Collection
        {
            return $this->languageStats;
        }

        public function addLanguageStat(LanguageStat $languageStat): static
        {
            if (!$this->languageStats->contains($languageStat)) {
                $this->languageStats->add($languageStat);
                $languageStat->setStat($this);
            }

            return $this;
        }

        public function removeLanguageStat(LanguageStat $languageStat): static
        {
            if ($this->languageStats->removeElement($languageStat)) {
                // set the owning side to null (unless already changed)
                if ($languageStat->getStat() === $this) {
                    $languageStat->setStat(null);
                }
            }

            return $this;
        }

        public function calculateScore(?int $languageStreamers = null): float
        {
            if ($languageStreamers === null) {
                $languageStreamers = $this->getStreamers();
            }
            $competitionPenalty = exp(-0.15 * $languageStreamers);

            if ($languageStreamers >= 5) {
                $competitionPenalty *= 0.2;
            }

            return $this->getViewers() * $competitionPenalty;
        }

        public function getRatio(): float
        {
            return $this->getViewers() / $this->getStreamers();
        }
    }
