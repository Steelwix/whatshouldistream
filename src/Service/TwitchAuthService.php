<?php

    namespace App\Service;

    use Psr\Cache\InvalidArgumentException;
    use Symfony\Component\Cache\Adapter\FilesystemAdapter;
    use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
    use Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface;
    use Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface;
    use Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface;
    use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
    use Symfony\Contracts\HttpClient\HttpClientInterface;


    readonly class TwitchAuthService
    {
        public function __construct(
            private HttpClientInterface $client,
            private string $clientId,
            private string $clientSecret,
            private string $redirectUri,
        ) {
        }

        public function getClientId(): string
        {
            return $this->clientId;
        }

        public function getClientSecret(): string
        {
            return $this->clientSecret;
        }

        public function getRedirectUri(): string
        {
            return $this->redirectUri;
        }

        /**
         * @throws TransportExceptionInterface
         * @throws InvalidArgumentException
         * @throws ServerExceptionInterface
         * @throws RedirectionExceptionInterface
         * @throws DecodingExceptionInterface
         * @throws ClientExceptionInterface
         */
        public function getOauthToken(): string
        {
            $cache = new FilesystemAdapter();
            $cacheToken = $cache->getItem('twitch_oauth_token');

            if ($cacheToken->isHit()) {
                return $cacheToken->get();
            }

            $response = $this->client->request('POST', 'https://id.twitch.tv/oauth2/token', [
                'body' => [
                    'client_id'     => $this->clientId,
                    'client_secret' => $this->clientSecret,
                    'grant_type'    => 'client_credentials',
                ],
            ]);

            $tokenReturn = $response->toArray();

            $token = $tokenReturn['access_token'];

            $cacheToken->set($token);
            $cacheToken->expiresAfter($tokenReturn['expires_in'] - 60);

            $cache->save($cacheToken);
            return $token;
        }
    }
