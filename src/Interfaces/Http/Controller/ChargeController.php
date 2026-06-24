<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controller;

use App\Application\CreateCharge\CreateChargeCommand;
use App\Application\CreateCharge\CreateChargeHandler;
use App\Infrastructure\Openpay\OpenpayException;
use App\Interfaces\Http\Request\CreateChargeRequest;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api', name: 'api_')]
class ChargeController extends AbstractController
{
    public function __construct(
        private readonly CreateChargeHandler $handler,
        private readonly ValidatorInterface  $validator,
        private readonly LoggerInterface     $logger,
    ) {}

    #[Route('/charges', name: 'charges_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        // 1. Parsear el body JSON
        $data = json_decode($request->getContent(), true);

        if (!$data) {
            return $this->json([
                'success' => false,
                'message' => 'El cuerpo de la solicitud no es un JSON válido.',
            ], Response::HTTP_BAD_REQUEST);
        }

        // 2. Construir y validar el request
        $chargeRequest = CreateChargeRequest::fromArray($data);
        $violations    = $this->validator->validate($chargeRequest);

        if (count($violations) > 0) {
            $errors = [];
            foreach ($violations as $violation) {
                $errors[] = $violation->getMessage();
            }

            return $this->json([
                'success' => false,
                'message' => 'Los datos de la solicitud son inválidos.',
                'errors'  => $errors,
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        // 3. Construir el command y ejecutar el handler
        $command = new CreateChargeCommand(
            orderId:            $chargeRequest->orderId,
            amount:             $chargeRequest->amount,
            currency:           $chargeRequest->currency,
            description:        $chargeRequest->description,
            customerEmail:      $chargeRequest->customerEmail,
            cardNumber:         $chargeRequest->cardNumber,
            cardHolderName:     $chargeRequest->cardHolderName,
            cardExpirationYear: $chargeRequest->cardExpirationYear,
            cardExpirationMonth:$chargeRequest->cardExpirationMonth,
            cardCvv2:           $chargeRequest->cardCvv2,
            clientIp:           $request->getClientIp() ?? '127.0.0.1',
        );

        try {
            $result = $this->handler->handle($command);

            if (!$result->success) {
                $httpStatus = match($result->errorCode ? (int) $result->errorCode : 0) {
                    3001, 3002, 3003, 3004, 3005, 3006, 3009, 3010, 3011, 3012 => Response::HTTP_PAYMENT_REQUIRED,
                    1001, 1003, 2004, 2005, 2006, 2007, 2009, 2010, 2011       => Response::HTTP_UNPROCESSABLE_ENTITY,
                    default => Response::HTTP_BAD_GATEWAY,
                };

                return $this->json([
                    'success'           => false,
                    'message'           => $result->userMessage,
                    'error_code'        => $result->errorCode,
                    'internal_category' => 'card_rejection',
                    'retryable'         => false,
                ], $httpStatus);
            }

            return $this->json([
                'success'                => true,
                'transaction_id'         => $result->transactionId,
                'openpay_transaction_id' => $result->openpayTransactionId,
                'status'                 => $result->status,
                'message'                => 'Cargo creado exitosamente.',
            ], Response::HTTP_CREATED);

        } catch (OpenpayException $e) {
            $this->logger->warning('Charge rejected by Openpay', [
                'order_id'          => $chargeRequest->orderId,
                'error_code'        => $e->openpayErrorCode(),
                'internal_category' => $e->internalCategory(),
                'retryable'         => $e->isRetryable(),
            ]);

            $httpStatus = match($e->internalCategory()) {
                'validation_error'  => Response::HTTP_UNPROCESSABLE_ENTITY,
                'card_rejection',
                'card_fraud'        => Response::HTTP_PAYMENT_REQUIRED,
                'promotion_error'   => Response::HTTP_UNPROCESSABLE_ENTITY,
                default             => Response::HTTP_BAD_GATEWAY,
            };

            return $this->json([
                'success'           => false,
                'message'           => $e->userMessage(),
                'error_code'        => $e->openpayErrorCode(),
                'internal_category' => $e->internalCategory(),
                'retryable'         => $e->isRetryable(),
            ], $httpStatus);

        } catch (\Throwable $e) {
            $this->logger->error('Unexpected error creating charge', [
                'order_id' => $chargeRequest->orderId,
                'error'    => $e->getMessage(),
            ]);

            return $this->json([
                'success' => false,
                'message' => 'Error interno del servidor. Por favor intenta más tarde.',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/charges/{transactionId}', name: 'charges_show', methods: ['GET'])]
    public function show(string $transactionId): JsonResponse
    {
        // Endpoint simple para consultar el estatus de una transacción local
        return $this->json([
            'transaction_id' => $transactionId,
            'message'        => 'Use GET /api/charges/{id} to check transaction status.',
        ]);
    }
}