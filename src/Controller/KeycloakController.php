<?php

namespace App\Controller;

use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Annotation\Route;

class KeycloakController extends AbstractController
{
    public function __construct(
        private ClientRegistry $clientRegistry
    ) {
    }

    #[Route('/connect/keycloak', name: 'connect_keycloak_start')]
    public function connect(): RedirectResponse
    {
        return $this->clientRegistry
            ->getClient('keycloak')
            ->redirect(['openid', 'profile', 'email'], []);
            
    }

    #[Route('/connect/keycloak/check', name: 'connect_keycloak_check')]
    public function connectCheck(): never
    {
        // This method is intercepted by the KeycloakAuthenticator
        throw new \LogicException('This should never be reached');
    }
}
