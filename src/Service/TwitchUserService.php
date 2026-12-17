<?php

    namespace App\Service;

    use App\Entity\Users;
    use App\Repository\UsersRepository;
    use Doctrine\ORM\EntityManagerInterface;

    class TwitchUserService
    {

        public function __construct(private readonly EntityManagerInterface $em, private readonly UsersRepository $usersRepository){
        }

        public function findOrCreateUser(array $twitchUser): Users
        {
            $user = $this->usersRepository->findOneBy([
                'twitchId' => $twitchUser['id'],
            ]);

            if (!$user) {
                $user = new Users();
                $user->setTwitchId($twitchUser['id']);
            }

            $user->setDisplayName($twitchUser['display_name']);
            $user->setUsername($twitchUser['login']);
            $user->setRoles(["ROLE_USER"]);
            $user->setPassword("");
            $user->setEmail("");
            $user->setAvatarUrl($twitchUser['profile_image_url']);

            $this->em->persist($user);

            return $user;
        }
    }
