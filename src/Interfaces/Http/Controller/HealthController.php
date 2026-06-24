<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api', name: 'api_')]
class HealthController extends AbstractController
{
    #[Route('/health', name: 'health', methods: ['GET'])]
    public function health(): JsonResponse
    {
        return $this->json([
            'status'  => 'ok',
            'service' => 'openpay-gateway',
            'version' => '1.0.0',
            'env'     => $this->getParameter('kernel.environment'),
        ]);
    }
}