<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

class AuthController extends AbstractController
{
    #[Route('/api/login', name: 'api_login_check', methods: ['POST'])]
    public function login(): JsonResponse
    {
        // Vtip je v tom, že tenhle kód se reálně NIKDY nespustí.
        // LexikJWTAuthenticationBundle ten POST request odchytí o zlomek 
        // sekundy dřív, zkontroluje heslo a rovnou vrátí token.
        // Ale Symfony Routing je díky tomuhle kontroleru spokojenej, že routa reálně existuje.
        return new JsonResponse(['message' => 'Tohle by se nemělo vypsat'], 401);
    }
}
