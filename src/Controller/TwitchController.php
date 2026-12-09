<?php

    namespace App\Controller;

    use AllowDynamicProperties;
    use App\Service\DataService;
    use App\Service\TwitchApiService;
    use App\Service\TwitchAuthService;
    use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
    use Symfony\Component\Routing\Attribute\Route;

    #[AllowDynamicProperties]
    class TwitchController  extends AbstractController
    {
        public function __construct(
            private readonly TwitchApiService $twitchApiService,
            private readonly DataService $dataService
        ) {}

        #[Route('/twitch/build-stats', name: 'app_twitch_build_stats')]
        public function buildStats()
        {
            dd("go to command");
        }

    }
