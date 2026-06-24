# openpay-gateway

Sistema de procesamiento y reconciliación de pagos con Openpay.

**Stack:** Symfony 6.4 LTS · PHP 8.2 · PostgreSQL 16 · Redis 7 · Docker

---

## Requisitos

- Docker Desktop instalado y corriendo
- Docker Compose v2+
- Puertos disponibles: 8080, 5432, 6379, 9090, 3001

---

## Levantar el proyecto

### 1. Clonar y entrar al proyecto

```bash
git clone https://github.com/Heriberto-Bazan/openpay-gateway.git
cd openpay-gateway
```

### 2. Configurar variables de entorno

```bash
cp .env.example .env
```

Editar `.env` y completar con tus credenciales de Openpay sandbox:

```
OPENPAY_MERCHANT_ID=tu_merchant_id
OPENPAY_PRIVATE_KEY=sk_...
OPENPAY_PUBLIC_KEY=pk_...
OPENPAY_WEBHOOK_SECRET=    # dejar vacío para sandbox
SLACK_WEBHOOK_URL=          # opcional
```

> Obtener credenciales en: https://sandbox-dashboard.openpay.mx

### 3. Levantar contenedores

```bash
docker compose -f docker-compose.yml up -d
```

### 4. Instalar dependencias PHP

```bash
docker compose -f docker-compose.yml exec app composer install
```

### 5. Ejecutar migraciones

```bash
docker compose -f docker-compose.yml exec app php bin/console doctrine:migrations:migrate --no-interaction
```

### 6. Verificar que funciona

```bash
curl http://localhost:8080/api/health
```

Respuesta esperada:

```json
{
    "status": "ok",
    "service": "openpay-gateway",
    "version": "1.0.0",
    "env": "dev"
}
```

---

## Servicios disponibles

| Servicio   | URL                    |
|------------|------------------------|
| API        | http://localhost:8080  |
| Grafana    | http://localhost:3001  |
| Prometheus | http://localhost:9090  |
| PostgreSQL | localhost:5432         |
| Redis      | localhost:6379         |

---

## Ejemplo de cargo

```bash
curl -X POST http://localhost:8080/api/charges \
  -H "Content-Type: application/json" \
  -d '{
    "order_id": "order-001",
    "amount": 100.00,
    "currency": "MXN",
    "description": "Cargo de prueba",
    "customer_email": "cliente@example.com",
    "card": {
      "card_number": "4111111111111111",
      "holder_name": "Juan Perez",
      "expiration_year": "26",
      "expiration_month": "12",
      "cvv2": "123"
    }
  }'
```

Respuesta exitosa:

```json
{
    "success": true,
    "transaction_id": "uuid-local",
    "openpay_transaction_id": "trXXXXXXXXXXXXXXXX",
    "status": "pending",
    "message": "Cargo creado exitosamente."
}
```

---

## Comandos útiles

```bash
# Ver logs de la app
docker compose -f docker-compose.yml logs -f app

# Ver logs del messenger worker
docker compose -f docker-compose.yml logs -f messenger

# Correr tests unitarios
docker compose -f docker-compose.yml exec app php vendor/bin/phpunit --testsuite=Unit

# Limpiar caché
docker compose -f docker-compose.yml exec app php bin/console cache:clear

# Ver rutas registradas
docker compose -f docker-compose.yml exec app php bin/console debug:router

# Ver servicios registrados
docker compose -f docker-compose.yml exec app php bin/console debug:container

# Apagar contenedores
docker compose -f docker-compose.yml down

# Apagar y eliminar volúmenes (borra la BD)
docker compose -f docker-compose.yml down -v
```

---

## Tarjetas de prueba Openpay Sandbox

### Tarjetas válidas (pago exitoso)

| Número de tarjeta   | Marca          | Banco emisor               |
|---------------------|----------------|----------------------------|
| `4111111111111111`  | Visa           | BANAMEX                    |
| `5555555555554444`  | MasterCard     | BANCO SANTANDER SERFIN     |
| `5105105105105100`  | MasterCard     | SCOTIABANK                 |
| `345678000000007`   | AmericanExpress| AMERICAN EXPRESS           |
| `341111111111111`   | AmericanExpress| AMERICAN EXPRESS           |

> Fecha de expiración: cualquier fecha mayor al mes actual (ej. 12/26)  
> CVV2: 3 dígitos para Visa/MC (ej. 123), 4 dígitos para AMEX

### Tarjetas para simular errores

| Número de tarjeta   | Error | Descripción                    |
|---------------------|-------|--------------------------------|
| `4222222222222220`  | 3001  | Tarjeta rechazada              |
| `4000000000000069`  | 3002  | Tarjeta expirada               |
| `4444444444444448`  | 3003  | Fondos insuficientes           |
| `4000000000000119`  | 3004  | Tarjeta robada                 |
| `4000000000000044`  | 3005  | Rechazada por antifraude       |
| `5454545454545454`  | 3005  | Rechazada por antifraude       |
| `340000000000009`   | 3001  | Tarjeta rechazada (AMEX)       |
| `373737373737374`   | 3002  | Tarjeta expirada (AMEX)        |
| `370000000000002`   | 3003  | Fondos insuficientes (AMEX)    |

---

## Webhooks con ngrok

Para recibir webhooks de Openpay en local:

```bash
# 1. Instalar ngrok: https://ngrok.com
# 2. Configurar authtoken
ngrok config add-authtoken TU_TOKEN

# 3. Abrir túnel (dejar corriendo)
ngrok http 8080

# 4. Copiar la URL pública (ej: https://abc123.ngrok-free.app)
# 5. En el dashboard de Openpay sandbox:
#    Administración → Webhooks → +Agregar
#    URL: https://abc123.ngrok-free.app/api/webhooks/openpay
#    Dejar OPENPAY_WEBHOOK_SECRET vacío en .env para sandbox
```

---

## Tests

```bash
# Todos los tests unitarios (26 tests)
docker compose -f docker-compose.yml exec app php vendor/bin/phpunit --testsuite=Unit --colors=always

# Un test específico
docker compose -f docker-compose.yml exec app php vendor/bin/phpunit tests/Unit/Domain/Transaction/Entity/TransactionTest.php
```

---

## Arquitectura

```
src/
├── Domain/              # PHP puro, sin dependencias
│   └── Transaction/     # Entidad, Value Objects, Eventos
├── Application/         # Casos de uso (Command/Handler)
│   ├── CreateCharge/
│   ├── ProcessWebhook/
│   └── Notification/
├── Infrastructure/      # Adaptadores externos
│   ├── Openpay/         # HTTP client + ErrorMapper
│   ├── Persistence/     # Doctrine DBAL
│   ├── Cache/           # Redis idempotencia
│   └── Notification/    # Log / Slack
└── Interfaces/          # HTTP Controllers, Console
    ├── Http/
    └── Console/
```