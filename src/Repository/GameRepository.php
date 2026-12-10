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
            SELECT g.id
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
            ORDER BY current_stat.viewers * EXP(-0.5 * GREATEST(0, current_stat.streamers - 5)) DESC, g.id ASC
            LIMIT :limit OFFSET :offset
            SQL;
        } else {
            $sql = <<<'SQL'
            SELECT g.id
            FROM game g
            INNER JOIN stat current_stat ON current_stat.game_id = g.id
            INNER JOIN language_stat current_language_stat
                ON current_language_stat.stat_id = current_stat.id
               AND current_language_stat.language = :language
            WHERE NOT EXISTS (
                SELECT 1
                FROM stat newer_stat
                INNER JOIN language_stat newer_language_stat
                    ON newer_language_stat.stat_id = newer_stat.id
                   AND newer_language_stat.language = :newerLanguage
                WHERE newer_stat.game_id = current_stat.game_id
                  AND (
                    newer_stat.created_at > current_stat.created_at
                    OR (newer_stat.created_at = current_stat.created_at AND newer_stat.id > current_stat.id)
                  )
            )
            ORDER BY current_stat.viewers * EXP(-0.5 * GREATEST(0, current_language_stat.streamers - 5)) DESC, g.id ASC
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
            $params['newerLanguage'] = $language;
        }

        if ($favoritesOnly && $userId !== null) {
            $params['userId'] = $userId;
            $types['userId'] = ParameterType::INTEGER;
        }
        if ($search !== null && $search !== '') {
            $params['search'] = '%'.$search.'%';
            $types['search'] = ParameterType::STRING;
        }

        $ids = $this->getEntityManager()->getConnection()->fetchFirstColumn(
            $sql,
            $params,
            $types + ($language === null ? [] : [
                'language' => ParameterType::STRING,
                'newerLanguage' => ParameterType::STRING,
            ]),
        );

        if ($ids === []) {
            return [];
        }

        $games = $this->createQueryBuilder('g')
            ->select('DISTINCT g, stat, languageStat')
            ->leftJoin('g.stats', 'stat')
            ->leftJoin('stat.languageStats', 'languageStat')
            ->andWhere('g.id IN (:ids)')
            ->setParameter('ids', $ids)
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
