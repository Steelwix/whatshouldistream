<?php

    namespace App\Security;

    use Symfony\Component\HttpFoundation\RedirectResponse;
    use Symfony\Component\HttpFoundation\Request;
    use Symfony\Component\HttpFoundation\Response;
    use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
    use Symfony\Component\Security\Core\Exception\AuthenticationException;
    use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
    use Symfony\Component\Security\Http\Authenticator\Passport\Passport;

    class TwitchAuthenticator extends AbstractAuthenticator
    {
        public function supports(Request $request): ?bool
        {
            return false;
        }

        public function authenticate(Request $request): Passport
        {
            throw new \LogicException('This authenticator is not used directly.');
        }

        public function onAuthenticationSuccess(
            Request $request,
            TokenInterface $token,
            string $firewallName
        ): ?Response {
            return new RedirectResponse('/');
        }

        public function onAuthenticationFailure(
            Request $request,
            AuthenticationException $exception
        ): ?Response {
            return new Response('Authentication failed.', Response::HTTP_UNAUTHORIZED);
        }
    }
