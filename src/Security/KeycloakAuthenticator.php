<?php

namespace App\Security;

use App\Entity\User;
use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use KnpU\OAuth2ClientBundle\Security\Authenticator\OAuth2Authenticator;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

class KeycloakAuthenticator extends OAuth2Authenticator implements AuthenticationEntryPointInterface
{
    public function __construct(
        private ClientRegistry $clientRegistry,
        private RouterInterface $router
    ) {
    }

    public function supports(Request $request): ?bool
    {
        return $request->attributes->get('_route') === 'connect_keycloak_check';
    }

    public function authenticate(Request $request): Passport
    {
        $client = $this->clientRegistry->getClient('keycloak');
        
        // Force l'utilisation du nom du conteneur pour les appels depuis le conteneur PHP
        $provider = $client->getOAuth2Provider();
        $reflection = new \ReflectionClass($provider);
        
        // Modifier authServerUrl
        if ($reflection->hasProperty('authServerUrl')) {
            $property = $reflection->getProperty('authServerUrl');
            $property->setAccessible(true);
            $property->setValue($provider, 'http://keycloak:8080');
        }
        
        // Modifier aussi urlResourceOwnerDetails directement
        if ($reflection->hasProperty('urlResourceOwnerDetails')) {
            $property = $reflection->getProperty('urlResourceOwnerDetails');
            $property->setAccessible(true);
            $property->setValue($provider, 'http://keycloak:8080/realms/symfony-demo/protocol/openid-connect/userinfo');
        }
        
        $accessToken = $this->fetchAccessToken($client);
        
        // Debug: vérifier le contenu du token
        file_put_contents('/var/www/debug_token.log', 
            "Token: " . $accessToken->getToken() . "\n" .
            "Expires: " . ($accessToken->getExpires() ? date('Y-m-d H:i:s', $accessToken->getExpires()) : 'N/A') . "\n" .
            "Values: " . print_r($accessToken->getValues(), true) . "\n",
            FILE_APPEND
        );

        return new SelfValidatingPassport(
            new UserBadge($accessToken->getToken(), function() use ($accessToken, $client) {
                // Forcer à nouveau avant fetchUserFromToken
                $provider = $client->getOAuth2Provider();
                $reflection = new \ReflectionClass($provider);
                if ($reflection->hasProperty('authServerUrl')) {
                    $property = $reflection->getProperty('authServerUrl');
                    $property->setAccessible(true);
                    $property->setValue($provider, 'http://keycloak:8080');
                }
                if ($reflection->hasProperty('urlResourceOwnerDetails')) {
                    $property = $reflection->getProperty('urlResourceOwnerDetails');
                    $property->setAccessible(true);
                    $property->setValue($provider, 'http://keycloak:8080/realms/symfony-demo/protocol/openid-connect/userinfo');
                }
                
                $keycloakUser = $client->fetchUserFromToken($accessToken);

                // Extract user information
                $userId = $keycloakUser->getId();
                $username = $keycloakUser->toArray()['preferred_username'] ?? $keycloakUser->getEmail();
                $email = $keycloakUser->getEmail();
                
                // Extract roles from Keycloak token
                $roles = [];
                $resourceAccess = $keycloakUser->toArray()['resource_access'] ?? [];
                $realmAccess = $keycloakUser->toArray()['realm_access'] ?? [];
                
                if (isset($realmAccess['roles'])) {
                    foreach ($realmAccess['roles'] as $role) {
                        $roles[] = 'ROLE_' . strtoupper($role);
                    }
                }

                return new User(
                    $userId,
                    $username,
                    $email,
                    $roles,
                    $keycloakUser->toArray()
                );
            })
        );
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        $targetUrl = $this->router->generate('app_home');
        return new RedirectResponse($targetUrl);
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        $message = strtr($exception->getMessageKey(), $exception->getMessageData());
        return new Response($message, Response::HTTP_FORBIDDEN);
    }

    public function start(Request $request, AuthenticationException $authException = null): Response
    {
        return new RedirectResponse(
            $this->router->generate('connect_keycloak_start'),
            Response::HTTP_TEMPORARY_REDIRECT
        );
    }
}
