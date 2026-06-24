<?php

declare(strict_types=1);

namespace App\Infrastructure\Openpay;

use App\Application\CreateCharge\OpenpayGatewayInterface;
use App\Domain\Transaction\Entity\Transaction;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class OpenpayHttpClient implements OpenpayGatewayInterface
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly ErrorMapper         $errorMapper,
        private readonly LoggerInterface     $logger,
        private readonly string              $merchantId,
        private readonly string              $privateKey,
        private readonly string              $baseUrl,
        private readonly bool                $sandbox,
    ) {}

    /**
     * Crea un cargo en Openpay.
     *
     * @throws OpenpayException
     */
    public function createCharge(Transaction $transaction, array $cardData): string
    {
        $clientIp = $cardData['client_ip'] ?? '127.0.0.1';

        // Paso 1: Crear token con los datos de la tarjeta
        $tokenUrl     = sprintf('%s/%s/tokens', $this->baseUrl, $this->merchantId);
        $tokenPayload = [
            'card_number'      => $cardData['card_number'],
            'holder_name'      => $cardData['holder_name'],
            'expiration_year'  => $cardData['expiration_year'],
            'expiration_month' => $cardData['expiration_month'],
            'cvv2'             => $cardData['cvv2'],
        ];

        $tokenResponse = $this->httpClient->request('POST', $tokenUrl, [
            'auth_basic' => [$this->privateKey, ''],
            'headers'    => ['X-Forwarded-For' => $clientIp],
            'json'       => $tokenPayload,
            'timeout'    => 30,
        ]);

        $tokenBody = $tokenResponse->toArray(false);

        if ($tokenResponse->getStatusCode() !== 201) {
            throw OpenpayException::fromOpenpayError($tokenBody, $this->errorMapper);
        }

        $tokenId = $tokenBody['id'];

        // Paso 2: Crear cargo con el token
        $url     = sprintf('%s/%s/charges', $this->baseUrl, $this->merchantId);
        $payload = [
            'method'            => 'card',
            'source_id'         => $tokenId,
            'amount'            => $transaction->money()->toOpenpayAmount(),
            'currency'          => $transaction->money()->currency(),
            'description'       => $transaction->description(),
            'order_id'          => $transaction->orderId()->value(),
            'device_session_id' => md5($transaction->orderId()->value()),
            'customer'          => [
                'name'  => explode('@', $transaction->customerEmail())[0],
                'email' => $transaction->customerEmail(),
            ],
        ];

        $this->logger->info('Calling Openpay createCharge', [
            'order_id' => $transaction->orderId()->value(),
            'amount'   => $transaction->money()->toOpenpayAmount(),
            'currency' => $transaction->money()->currency(),
            'sandbox'  => $this->sandbox,
        ]);

        try {
            $start    = microtime(true);
            $response = $this->httpClient->request('POST', $url, [
                'auth_basic' => [$this->privateKey, ''],
                'headers'    => [
                    'X-Forwarded-For' => $clientIp,
                ],
                'json'       => $payload,
                'timeout'    => 30,
            ]);

            $statusCode = $response->getStatusCode();
            $body       = $response->toArray(false);
            $elapsedMs  = round((microtime(true) - $start) * 1000);

            if ($statusCode >= 400) {
                $this->logger->error('Openpay createCharge failed', [
                    'order_id'    => $transaction->orderId()->value(),
                    'status'      => $statusCode,
                    'error_code'  => $body['error_code'] ?? null,
                    'description' => $body['description'] ?? null,
                    'elapsed_ms'  => $elapsedMs,
                ]);

                throw OpenpayException::fromOpenpayError($body, $this->errorMapper);
            }

            $this->logger->info('Openpay createCharge success', [
                'order_id'               => $transaction->orderId()->value(),
                'openpay_transaction_id' => $body['id'],
                'status'                 => $body['status'],
                'elapsed_ms'             => $elapsedMs,
            ]);

            return $body['id'];

        } catch (OpenpayException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->logger->error('Openpay connection error on createCharge', [
                'order_id' => $transaction->orderId()->value(),
                'error'    => $e->getMessage(),
            ]);

            throw OpenpayException::connectionError($e->getMessage(), $e);
        }
    }

    /**
     * Consulta el estatus real de una transacción en Openpay.
     * Usado por el job de reconciliación.
     *
     * @throws OpenpayException
     */
    public function getChargeStatus(string $openpayTransactionId): array
    {
        $url = sprintf('%s/%s/charges/%s', $this->baseUrl, $this->merchantId, $openpayTransactionId);

        $this->logger->info('Calling Openpay getChargeStatus', [
            'openpay_transaction_id' => $openpayTransactionId,
        ]);

        try {
            $start      = microtime(true);
            $response   = $this->httpClient->request('GET', $url, [
                'auth_basic' => [$this->privateKey, ''],
                'timeout'    => 15,
            ]);

            $statusCode = $response->getStatusCode();
            $body       = $response->toArray(false);
            $elapsedMs  = round((microtime(true) - $start) * 1000);

            if ($statusCode >= 400) {
                $this->logger->error('Openpay getChargeStatus failed', [
                    'openpay_transaction_id' => $openpayTransactionId,
                    'status'                 => $statusCode,
                    'error_code'             => $body['error_code'] ?? null,
                    'elapsed_ms'             => $elapsedMs,
                ]);

                throw OpenpayException::fromOpenpayError($body, $this->errorMapper);
            }

            $this->logger->info('Openpay getChargeStatus success', [
                'openpay_transaction_id' => $openpayTransactionId,
                'status'                 => $body['status'],
                'elapsed_ms'             => $elapsedMs,
            ]);

            return [
                'status'        => $body['status'],
                'error_code'    => $body['error_code'] ?? null,
                'error_message' => $body['error_message'] ?? null,
            ];

        } catch (OpenpayException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->logger->error('Openpay connection error on getChargeStatus', [
                'openpay_transaction_id' => $openpayTransactionId,
                'error'                  => $e->getMessage(),
            ]);

            throw OpenpayException::connectionError($e->getMessage(), $e);
        }
    }
}