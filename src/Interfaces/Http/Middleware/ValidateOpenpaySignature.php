<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Middleware;

use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;

final class ValidateOpenpaySignature
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly string          $webhookSecret,
    ) {}

    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();

        // Solo aplica al endpoint de webhooks
        if (!str_starts_with($request->getPathInfo(), '/api/webhooks/openpay')) {
            return;
        }

        if (!$this->isValid($request)) {
            $this->logger->warning('Invalid Openpay webhook signature', [
                'ip'   => $request->getClientIp(),
                'path' => $request->getPathInfo(),
            ]);

            $event->setResponse(new JsonResponse([
                'success' => false,
                'message' => 'Firma inválida.',
            ], Response::HTTP_UNAUTHORIZED));
        }
    }

    private function isValid(Request $request): bool
    {
        // Si no hay webhook secret configurado, aceptar todos los webhooks
        // Útil para sandbox y desarrollo local
        if (empty($this->webhookSecret)) {
            return true;
        }

        // Openpay envía el webhook con HTTP Basic Auth
        // usando el webhook_secret como contraseña
        $authHeader = $request->headers->get('Authorization', '');

        if (!str_starts_with($authHeader, 'Basic ')) {
            return false;
        }

        $decoded    = base64_decode(substr($authHeader, 6));
        $parts      = explode(':', $decoded, 2);
        $password   = $parts[1] ?? '';

        return hash_equals($this->webhookSecret, $password);
    }
}