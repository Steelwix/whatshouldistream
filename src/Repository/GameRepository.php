<?php

namespace App\Repository;

use App\Entity\Game;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\ParameterType;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Game>
 */
class GameRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Game::class);
    }

    public function findByTwitchIds(array $twitchIds): array
    {
        return $this->createQueryBuilder('g')
            ->where('g.twitchId IN (:twitchIds)')
            ->setParameter('twitchIds', $twitchIds)
            ->getQuery()
            ->getResult();
    }

    /** @return Game[] */
    public function searchByName(string $query, int $limit = 20): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }

        return $this->createQueryBuilder('g')
            ->andWhere('LOWER(g.name) LIKE :query')
            ->setParameter('query', '%'.mb_strtolower($query).'%')
            ->orderBy('g.name', 'ASC')
            ->addOrderBy('g.id', 'ASC')
            ->setMaxResults(max(1, min($limit, 50)))
            ->getQuery()
            ->getResult();
    }

    public function findLatestGameByViewerCount(): ?Game
    {
        $sql = <<<'SQL'
            SELECT g.id
            FROM game g
            INNER JOIN stat latest_stat ON latest_stat.game_id = g.id
            WHERE NOT EXISTS (
                SELECT 1
                FROM stat newer_stat
                WHERE newer_stat.game_id = latest_stat.game_id
                  AND (
                    newer_stat.created_at > latest_stat.created_at
                    OR (newer_stat.created_at = latest_stat.created_at AND newer_stat.id > latest_stat.id)
                  )
            )
              AND g.id = (
                    SELECT MIN(duplicate_game.id)
                    FROM game duplicate_game
                    WHERE duplicate_game.twitch_id = g.twitch_id
                      AND EXISTS (SELECT 1 FROM stat duplicate_stat WHERE duplicate_stat.game_id = duplicate_game.id)
              )
            ORDER BY latest_stat.viewers DESC, g.id ASC
            LIMIT 1
            SQL;

        $id = $this->getEntityManager()->getConnection()->fetchOne($sql);
        if ($id === false) {
            return null;
        }

        return $this->createQueryBuilder('g')
            ->select('DISTINCT g, stat, languageStat')
            ->leftJoin('g.stats', 'stat')
            ->leftJoin('stat.languageStats', 'languageStat')
            ->andWhere('g.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * @return Game[]
     */
    public function findPageOrderedByLatestScore(
        int $offset,
        int $limit,
        ?string $language = null,
        ?int $userId = null,
        bool $favoritesOnly = false,
        ?string $search = null,
    ): array
    {
        if ($language === null) {
            $sql = <<<'SQL'
            SELECT g.id AS game_id, current_stat.id AS stat_id
            FROM game g
            INNER JOIN stat current_stat ON current_stat.game_id = g.id
            WHERE NOT EXISTS (
                SELECT 1
                FROM stat newer_stat
                WHERE newer_stat.game_id = current_stat.game_id
                  AND (
                    newer_stat.created_at > current_stat.created_at
                    OR (newer_stat.created_at = current_stat.created_at AND newer_stat.id > current_stat.id)
                  )
            )
              AND g.id = (
                    SELECT MIN(duplicate_game.id)
                    FROM game duplicate_game
                    WHERE duplicate_game.twitch_id = g.twitch_id
                      AND EXISTS (SELECT 1 FROM stat duplicate_stat WHERE duplicate_stat.game_id = duplicate_game.id)
              )
            ORDER BY current_stat.viewers * EXP(-0.15 * current_stat.streamers) * CASE WHEN current_stat.streamers >= 5 THEN 0.2 ELSE 1 END DESC, g.id ASC
            LIMIT :limit OFFSET :offset
            SQL;
        } else {
            $sql = <<<'SQL'
            SELECT g.id AS game_id, current_stat.id AS stat_id
            FROM game g
            INNER JOIN stat current_stat ON current_stat.game_id = g.id
            LEFT JOIN language_stat current_language_stat
                ON current_language_stat.stat_id = current_stat.id
               AND UPPER(current_language_stat.language) = :language
               AND current_language_stat.id = (
                    SELECT MAX(duplicate_language_stat.id)
                    FROM language_stat duplicate_language_stat
                    WHERE duplicate_language_stat.stat_id = current_stat.id
                      AND UPPER(duplicate_language_stat.language) = UPPER(current_language_stat.language)
               )
            WHERE NOT EXISTS (
                SELECT 1
                FROM stat newer_stat
                WHERE newer_stat.game_id = current_stat.game_id
                  AND (
                    newer_stat.created_at > current_stat.created_at
                    OR (newer_stat.created_at = current_stat.created_at AND newer_stat.id > current_stat.id)
                  )
            )
              AND g.id = (
                    SELECT MIN(duplicate_game.id)
                    FROM game duplicate_game
                    WHERE duplicate_game.twitch_id = g.twitch_id
                      AND EXISTS (SELECT 1 FROM stat duplicate_stat WHERE duplicate_stat.game_id = duplicate_game.id)
              )
            ORDER BY current_stat.viewers * EXP(-0.15 * COALESCE(current_language_stat.streamers, 0)) * CASE WHEN COALESCE(current_language_stat.streamers, 0) >= 5 THEN 0.2 ELSE 1 END DESC, g.id ASC
            LIMIT :limit OFFSET :offset
            SQL;
        }

        $filters = [];
        if ($favoritesOnly && $userId !== null) {
            $filters[] = 'EXISTS (SELECT 1 FROM user_favorite_game favorite WHERE favorite.game_id = g.id AND favorite.user_id = :userId)';
        }
        if ($search !== null && $search !== '') {
            $filters[] = 'g.name LIKE :search';
        }
        if ($filters !== []) {
            $sql = str_replace(
                'ORDER BY current_stat',
                'AND '.implode("\n            AND ", $filters)."\n            ORDER BY current_stat",
                $sql,
            );
        }

        $params = ['limit' => $limit, 'offset' => $offset];
        $types = ['limit' => ParameterType::INTEGER, 'offset' => ParameterType::INTEGER];

        if ($language !== null) {
            $params['language'] = $language;
        }

        if ($favoritesOnly && $userId !== null) {
            $params['userId'] = $userId;
            $types['userId'] = ParameterType::INTEGER;
        }
        if ($search !== null && $search !== '') {
            $params['search'] = '%'.$search.'%';
            $types['search'] = ParameterType::STRING;
        }

        $rows = $this->getEntityManager()->getConnection()->fetchAllAssociative(
            $sql,
            $params,
            $types + ($language === null ? [] : [
                'language' => ParameterType::STRING,
            ]),
        );

        if ($rows === []) {
            return [];
        }

        $ids = array_column($rows, 'game_id');
        $statIds = array_column($rows, 'stat_id');

        $games = $this->createQueryBuilder('g')
            ->select('DISTINCT g, stat, languageStat')
            ->innerJoin('g.stats', 'stat', 'WITH', 'stat.id IN (:statIds)')
            ->leftJoin('stat.languageStats', 'languageStat')
            ->andWhere('g.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->setParameter('statIds', $statIds)
            ->getQuery()
            ->getResult();

        $gamesById = [];
        foreach ($games as $game) {
            $gamesById[$game->getId()] = $game;
        }

        return array_values(array_map(
            static fn (int|string $id): Game => $gamesById[(int) $id],
            $ids,
        ));
    }
}
