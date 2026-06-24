-- ─── Crear base de datos de testing ────────────────────────────────────────
CREATE DATABASE openpay_gateway_test;

-- ─── Extensiones ────────────────────────────────────────────────────────────
\c openpay_gateway;
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";
CREATE EXTENSION IF NOT EXISTS "pg_trgm";

\c openpay_gateway_test;
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";
CREATE EXTENSION IF NOT EXISTS "pg_trgm";
