<?php

declare(strict_types=1);

namespace App\Infrastructure\Openpay;

final class ErrorMapper
{
    /**
     * Mapa completo de errores documentados por Openpay México.
     * Fuente: https://documents.openpay.mx/docs/errors.html
     *
     * Estructura:
     * error_code => [
     *   'internal_category' => Categoría interna del sistema,
     *   'user_message'      => Mensaje claro para el usuario final,
     *   'retryable'         => ¿Se puede reintentar automáticamente?,
     *   'notify_support'    => ¿Se debe notificar a soporte?,
     * ]
     */
    private const ERROR_MAP = [

        // ─── Errores generales (category: request / internal) ──────────────

        1000 => [
            'internal_category' => 'platform_error',
            'user_message'      => 'Error interno del sistema. Por favor intenta más tarde.',
            'retryable'         => false,
            'notify_support'    => true,
        ],
        1001 => [
            'internal_category' => 'validation_error',
            'user_message'      => 'Los datos enviados son incorrectos. Verifica la información e intenta de nuevo.',
            'retryable'         => false,
            'notify_support'    => false,
        ],
        1002 => [
            'internal_category' => 'platform_error',
            'user_message'      => 'Error de autenticación del sistema. Contacta a soporte.',
            'retryable'         => false,
            'notify_support'    => true,
        ],
        1003 => [
            'internal_category' => 'validation_error',
            'user_message'      => 'Los datos de la operación no son válidos. Verifica e intenta de nuevo.',
            'retryable'         => false,
            'notify_support'    => false,
        ],
        1004 => [
            'internal_category' => 'platform_error',
            'user_message'      => 'Servicio temporalmente no disponible. Por favor intenta más tarde.',
            'retryable'         => true,
            'notify_support'    => true,
        ],
        1005 => [
            'internal_category' => 'validation_error',
            'user_message'      => 'El recurso solicitado no existe. Verifica los datos e intenta de nuevo.',
            'retryable'         => false,
            'notify_support'    => false,
        ],
        1006 => [
            'internal_category' => 'validation_error',
            'user_message'      => 'Esta orden ya fue procesada anteriormente.',
            'retryable'         => false,
            'notify_support'    => false,
        ],
        1007 => [
            'internal_category' => 'gateway_error',
            'user_message'      => 'La operación fue rechazada por el procesador. Intenta más tarde.',
            'retryable'         => true,
            'notify_support'    => false,
        ],
        1008 => [
            'internal_category' => 'validation_error',
            'user_message'      => 'Una de las cuentas requeridas está desactivada.',
            'retryable'         => false,
            'notify_support'    => true,
        ],
        1009 => [
            'internal_category' => 'validation_error',
            'user_message'      => 'La solicitud es demasiado grande.',
            'retryable'         => false,
            'notify_support'    => false,
        ],
        1010 => [
            'internal_category' => 'platform_error',
            'user_message'      => 'No tienes permisos para realizar esta operación.',
            'retryable'         => false,
            'notify_support'    => true,
        ],
        1011 => [
            'internal_category' => 'validation_error',
            'user_message'      => 'El recurso solicitado fue eliminado previamente.',
            'retryable'         => false,
            'notify_support'    => false,
        ],
        1012 => [
            'internal_category' => 'validation_error',
            'user_message'      => 'El monto de la transacción excede el límite permitido.',
            'retryable'         => false,
            'notify_support'    => false,
        ],
        1013 => [
            'internal_category' => 'validation_error',
            'user_message'      => 'La operación no está permitida para este recurso.',
            'retryable'         => false,
            'notify_support'    => false,
        ],
        1014 => [
            'internal_category' => 'platform_error',
            'user_message'      => 'La cuenta está inactiva. Contacta a soporte.',
            'retryable'         => false,
            'notify_support'    => true,
        ],
        1015 => [
            'internal_category' => 'platform_error',
            'user_message'      => 'No se obtuvo respuesta del servicio. Por favor intenta más tarde.',
            'retryable'         => true,
            'notify_support'    => true,
        ],
        1016 => [
            'internal_category' => 'validation_error',
            'user_message'      => 'El correo del comercio ya fue procesado.',
            'retryable'         => false,
            'notify_support'    => true,
        ],
        1017 => [
            'internal_category' => 'platform_error',
            'user_message'      => 'El gateway no está disponible. Por favor intenta más tarde.',
            'retryable'         => true,
            'notify_support'    => true,
        ],
        1018 => [
            'internal_category' => 'validation_error',
            'user_message'      => 'Se ha excedido el número de intentos permitidos.',
            'retryable'         => false,
            'notify_support'    => false,
        ],
        1020 => [
            'internal_category' => 'validation_error',
            'user_message'      => 'El número de decimales no es válido para esta moneda.',
            'retryable'         => false,
            'notify_support'    => false,
        ],
        1023 => [
            'internal_category' => 'platform_error',
            'user_message'      => 'Se han completado las transacciones de tu paquete. Contacta a soporte.',
            'retryable'         => false,
            'notify_support'    => true,
        ],
        1024 => [
            'internal_category' => 'validation_error',
            'user_message'      => 'El monto excede el límite permitido por TPV.',
            'retryable'         => false,
            'notify_support'    => false,
        ],
        1025 => [
            'internal_category' => 'platform_error',
            'user_message'      => 'Las transacciones CoDi de tu plan han sido bloqueadas.',
            'retryable'         => false,
            'notify_support'    => true,
        ],

        // ─── Errores de almacenamiento ─────────────────────────────────────

        2001 => [
            'internal_category' => 'validation_error',
            'user_message'      => 'La cuenta de banco ya está registrada.',
            'retryable'         => false,
            'notify_support'    => false,
        ],
        2003 => [
            'internal_category' => 'validation_error',
            'user_message'      => 'Ya existe un cliente con ese identificador.',
            'retryable'         => false,
            'notify_support'    => false,
        ],

        // ─── Errores de tarjetas ───────────────────────────────────────────

        2004 => [
            'internal_category' => 'card_rejection',
            'user_message'      => 'El número de tarjeta es inválido. Verifica e intenta de nuevo.',
            'retryable'         => false,
            'notify_support'    => false,
        ],
        2005 => [
            'internal_category' => 'card_rejection',
            'user_message'      => 'La tarjeta está vencida. Por favor usa una tarjeta vigente.',
            'retryable'         => false,
            'notify_support'    => false,
        ],
        2006 => [
            'internal_category' => 'card_rejection',
            'user_message'      => 'El código de seguridad (CVV2) es requerido.',
            'retryable'         => false,
            'notify_support'    => false,
        ],
        2007 => [
            'internal_category' => 'validation_error',
            'user_message'      => 'El número de tarjeta solo es válido en ambiente de pruebas.',
            'retryable'         => false,
            'notify_support'    => false,
        ],
        2008 => [
            'internal_category' => 'card_rejection',
            'user_message'      => 'La tarjeta no es válida para pago con puntos.',
            'retryable'         => false,
            'notify_support'    => false,
        ],
        2009 => [
            'internal_category' => 'card_rejection',
            'user_message'      => 'El código de seguridad (CVV2) de la tarjeta es inválido.',
            'retryable'         => false,
            'notify_support'    => false,
        ],
        2010 => [
            'internal_category' => 'card_rejection',
            'user_message'      => 'La autenticación 3D Secure falló. Por favor intenta de nuevo.',
            'retryable'         => false,
            'notify_support'    => false,
        ],
        2011 => [
            'internal_category' => 'card_rejection',
            'user_message'      => 'El tipo de tarjeta no es soportado. Por favor usa una tarjeta diferente.',
            'retryable'         => false,
            'notify_support'    => false,
        ],

        // ─── Errores de gateway / cargo rechazado ──────────────────────────

        3001 => [
            'internal_category' => 'card_rejection',
            'user_message'      => 'La tarjeta fue declinada por el banco. Contacta a tu banco.',
            'retryable'         => false,
            'notify_support'    => false,
        ],
        3002 => [
            'internal_category' => 'card_rejection',
            'user_message'      => 'La tarjeta está vencida. Por favor usa una tarjeta vigente.',
            'retryable'         => false,
            'notify_support'    => false,
        ],
        3003 => [
            'internal_category' => 'card_rejection',
            'user_message'      => 'La tarjeta no tiene fondos suficientes.',
            'retryable'         => false,
            'notify_support'    => false,
        ],
        3004 => [
            'internal_category' => 'card_fraud',
            'user_message'      => 'El pago no pudo procesarse. Contacta a tu banco.',
            'retryable'         => false,
            'notify_support'    => true,
        ],
        3005 => [
            'internal_category' => 'card_fraud',
            'user_message'      => 'El pago fue rechazado por el sistema antifraude. Contacta a tu banco.',
            'retryable'         => false,
            'notify_support'    => true,
        ],
        3006 => [
            'internal_category' => 'card_rejection',
            'user_message'      => 'La operación no está permitida para esta tarjeta.',
            'retryable'         => false,
            'notify_support'    => false,
        ],
        3009 => [
            'internal_category' => 'card_fraud',
            'user_message'      => 'La tarjeta fue reportada como perdida. Contacta a tu banco.',
            'retryable'         => false,
            'notify_support'    => true,
        ],
        3010 => [
            'internal_category' => 'card_rejection',
            'user_message'      => 'El banco ha restringido la tarjeta. Contacta a tu banco.',
            'retryable'         => false,
            'notify_support'    => false,
        ],
        3011 => [
            'internal_category' => 'card_rejection',
            'user_message'      => 'El banco ha solicitado retener la tarjeta. Contacta a tu banco.',
            'retryable'         => false,
            'notify_support'    => true,
        ],
        3012 => [
            'internal_category' => 'card_rejection',
            'user_message'      => 'Se requiere autorización adicional del banco para este pago.',
            'retryable'         => false,
            'notify_support'    => false,
        ],

        // ─── Errores de promociones / MSI ─────────────────────────────────

        3201 => [
            'internal_category' => 'promotion_error',
            'user_message'      => 'El comercio no está autorizado para procesar pagos a meses sin intereses.',
            'retryable'         => false,
            'notify_support'    => false,
        ],
        3203 => [
            'internal_category' => 'promotion_error',
            'user_message'      => 'Tu tarjeta no aplica para esta promoción.',
            'retryable'         => false,
            'notify_support'    => false,
        ],
        3204 => [
            'internal_category' => 'promotion_error',
            'user_message'      => 'El monto de la compra es menor al mínimo requerido para esta promoción.',
            'retryable'         => false,
            'notify_support'    => false,
        ],
        3205 => [
            'internal_category' => 'promotion_error',
            'user_message'      => 'Esta promoción no está permitida.',
            'retryable'         => false,
            'notify_support'    => false,
        ],

        // ─── Errores de cuentas ────────────────────────────────────────────

        4001 => [
            'internal_category' => 'platform_error',
            'user_message'      => 'Error interno procesando el pago. Contacta a soporte.',
            'retryable'         => false,
            'notify_support'    => true,
        ],
        4002 => [
            'internal_category' => 'platform_error',
            'user_message'      => 'Error interno procesando el pago. Contacta a soporte.',
            'retryable'         => false,
            'notify_support'    => true,
        ],

        // ─── Errores de webhooks ───────────────────────────────────────────

        6001 => [
            'internal_category' => 'webhook_error',
            'user_message'      => 'El webhook ya fue procesado.',
            'retryable'         => false,
            'notify_support'    => false,
        ],
        6002 => [
            'internal_category' => 'webhook_error',
            'user_message'      => 'No se pudo conectar con el servicio de webhook.',
            'retryable'         => true,
            'notify_support'    => true,
        ],
        6003 => [
            'internal_category' => 'webhook_error',
            'user_message'      => 'El servicio de webhook respondió con errores. Intenta más tarde.',
            'retryable'         => true,
            'notify_support'    => true,
        ],
    ];

    public function map(int $errorCode): array
    {
        return self::ERROR_MAP[$errorCode] ?? $this->defaultError($errorCode);
    }

    public function userMessage(int $errorCode): string
    {
        return $this->map($errorCode)['user_message'];
    }

    public function internalCategory(int $errorCode): string
    {
        return $this->map($errorCode)['internal_category'];
    }

    public function isRetryable(int $errorCode): bool
    {
        return $this->map($errorCode)['retryable'];
    }

    public function shouldNotifySupport(int $errorCode): bool
    {
        return $this->map($errorCode)['notify_support'];
    }

    private function defaultError(int $errorCode): array
    {
        return [
            'internal_category' => 'unknown_error',
            'user_message'      => 'Ocurrió un error procesando el pago. Por favor intenta más tarde.',
            'retryable'         => false,
            'notify_support'    => true,
        ];
    }
}