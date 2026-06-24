<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controller;

use App\Application\ProcessWebhook\ProcessWebhookMessage;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api', name: 'api_')]
class WebhookController extends AbstractController
{
    public function __construct(
        private readonly MessageBusInterface $messageBus,
        private readonly LoggerInterface     $logger,
    ) {}

    #[Route('/webhooks/openpay', name: 'webhooks_openpay', methods: ['POST'])]
    public function handle(Request $request): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);

        if (!$payload) {
            $this->logger->warning('Webhook received with invalid JSON payload', [
                'ip'   => $request->getClientIp(),
                'body' => $request->getContent(),
            ]);

            return $this->json([
                'success' => false,
                'message' => 'Payload inválido.',
            ], Response::HTTP_BAD_REQUEST);
        }

        $eventId   = $payload['id'] ?? uniqid('evt_', true);
        $eventType = $payload['type'] ?? 'unknown';

        $this->logger->info('Webhook received from Openpay', [
            'event_id'   => $eventId,
            'event_type' => $eventType,
            'ip'         => $request->getClientIp(),
        ]);

        // Despachar a la cola para procesamiento asíncrono.
        // Respondemos 200 inmediatamente para que Openpay no reintente.
        $this->messageBus->dispatch(new ProcessWebhookMessage(
            eventId:    $eventId,
            eventType:  $eventType,
            payload:    $payload,
            receivedAt: (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
        ));

        $this->logger->info('Webhook dispatched to queue', [
            'event_id'   => $eventId,
            'event_type' => $eventType,
        ]);

        // Openpay espera un 200 para confirmar recepción
        return $this->json([
            'success' => true,
            'message' => 'Webhook recibido.',
        ], Response::HTTP_OK);
    }
}