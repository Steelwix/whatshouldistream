<?php

    namespace App\Service;

    use App\Entity\Game;
    use Psr\Cache\InvalidArgumentException;
    use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
    use Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface;
    use Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface;
    use Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface;
    use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
    use Symfony\Contracts\HttpClient\HttpClientInterface;

    class TwitchApiService
    {

        const GET_GAMES = "https://api.twitch.tv/helix/games/top?first=100";
        const GET_STREAMS = "https://api.twitch.tv/helix/streams";

        public function __construct(
            private HttpClientInterface $client,
            private readonly TwitchAuthService $twitchAuthService

        ) {
        }

        /**
         * @throws TransportExceptionInterface
         * @throws ServerExceptionInterface
         * @throws InvalidArgumentException
         * @throws RedirectionExceptionInterface
         * @throws DecodingExceptionInterface
         * @throws ClientExceptionInterface
         */
        public function getGames(?int $limit = null): array
        {
            $games = [];
            $cursor = null;

            $options = [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->twitchAuthService->getOauthToken(),
                    'Client-Id'     => $this->twitchAuthService->getClientId(),
                ],
            ];

            do {
                $query = ['first' => $limit === null ? 100 : min(100, $limit - count($games))];

                if ($cursor !== null) {
                    $query['after'] = $cursor;
                }

                $options['query'] = $query;

                $response = $this->client->request('GET', self::GET_GAMES, $options);

                $page = $response->toArray();

                $games = array_merge($games, $page['data']);
                $cursor = $page['pagination']['cursor'] ?? null;

                if ($limit !== null && count($games) >= $limit) {
                    return array_slice($games, 0, $limit);
                }
            } while ($cursor !== null);

            return $games;
        }

        public function getStreams(array $params = []): array
        {
            $streamers = [];
            $cursor = null;
            $options = [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->twitchAuthService->getOauthToken(),
                    'Client-Id' => $this->twitchAuthService->getClientId(),
                ],
                'query' => [
                    'first' => 100,
                ],
            ];

            if (isset($params['game']) && $params['game'] instanceof Game) {
                $options['query']['game_id'] = $params['game']->getTwitchId();
            }

            if (isset($params['language'])) {
                $options['query']['language'] = strtolower($params['language']);
            }
            do {

                if ($cursor !== null) {
                    $options['query']['after'] = $cursor;
                }


                $response = $this->client->request('GET', self::GET_STREAMS, $options);
                $page = $response->toArray();
                $streamers = array_merge($streamers, $page['data']);

                $cursor = $page['pagination']['cursor'] ?? null;

            } while ($cursor !== null);

            return $streamers;
        }
    }
