<?php

    namespace App\Controller;

    use AllowDynamicProperties;
    use App\Security\TwitchAuthenticator;
    use App\Service\TwitchApiService;
    use App\Service\TwitchAuthService;
    use App\Service\TwitchUserService;
    use Doctrine\ORM\EntityManagerInterface;
    use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
    use Symfony\Component\HttpFoundation\Request;
    use Symfony\Component\HttpFoundation\Response;
    use Symfony\Component\Routing\Attribute\Route;
    use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
    use Symfony\Component\Security\Http\Authentication\UserAuthenticatorInterface;
    #[AllowDynamicProperties]
    class TwitchController  extends AbstractController
    {
        public function __construct(
            private readonly TwitchAuthService $twitchAuthService,
            private readonly UrlGeneratorInterface $urlGenerator,
            private readonly TwitchApiService $twitchApiService,
            private readonly TwitchUserService $twitchUserService,
            private readonly UserAuthenticatorInterface $authenticator,
            private readonly TwitchAuthenticator $twitchAuthenticator,
            private readonly EntityManagerInterface $em
        ) {}

        #[Route('/twitch/build-stats', name: 'app_twitch_build_stats')]
        public function buildStats()
        {
            dd("go to command");
        }

        #[Route('/twitch/login', name: 'app_twitch_login')]
        public function twitchLogin(Request $request)
        {
            $state = bin2hex(random_bytes(32));

            $request->getSession()->set('twitch_oauth_state', $state);

            $params = [
                'client_id' => $this->twitchAuthService->getClientId(),
                'redirect_uri' => $this->urlGenerator->generate(
                    'app_twitch_callback',
                    [],
                    UrlGeneratorInterface::ABSOLUTE_URL
                ),
                'response_type' => 'code',
                'scope' => '',
//                'state' => '',
            ];

            return $this->redirect(
                'https://id.twitch.tv/oauth2/authorize?' . http_build_query($params)
            );
        }

        #[Route('/twitch/callback', name: 'app_twitch_callback')]
        public function twitchCallback(Request $request): Response
        {
            $code = $request->query->get('code');
            $error = $request->query->get('error');

            if ($error) {
                throw new \RuntimeException('Twitch authentication failed: ' . $error);
            }

            if (!$code) {
                throw new \RuntimeException('Missing OAuth code.');
            }

            $token = $this->twitchApiService->getTwitchUserToken($code);
            $twitchUser = $this->twitchApiService->getTwitchUserData($token);
            $user = $this->twitchUserService->findOrCreateUser($twitchUser);
            $this->em->flush();

            return $this->authenticator->authenticateUser(
                $user,
                $this->twitchAuthenticator,
                $request
            );
        }

    }
