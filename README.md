# 📦 Shipping Tracker API

API REST para gestión y tracking de envíos, construida con Laravel 12.

## 🛠️ Requisitos

- PHP 8.2 o superior
- Composer
- SQLite (viene incluido con PHP)

## Instalación paso a paso

### 1. Clonar el repositorio
```bash
git clone https://github.com/reneiroc/tracking.git
cd tracking
```

### 2. Instalar dependencias
```bash
composer install
```

### 3. Configurar el entorno
```bash
cp .env.example .env
php artisan key:generate
```

### 4. Crear la base de datos SQLite
```bash
touch database/database.sqlite
```

### 5. Ejecutar migraciones
```bash
php artisan migrate
```

### 6. Levantar el servidor
```bash
php artisan serve
```

La API estará disponible en: `http://localhost:8000/api`

---

## ⚙️ Variables de entorno

Copia `.env.example` a `.env` y configura:

| Variable                 | Descripción                                              | Ejemplo                          |
|--------------------------|----------------------------------------------------------|----------------------------------|
| `DB_CONNECTION`          | Driver de base de datos                                  | `sqlite`                         |
| `QUEUE_CONNECTION`       | Driver de colas para Jobs asíncronos                     | `database`                       |
| `WEBHOOK_URL`            | URL externa que recibe notificaciones de cambio de estado| `https://webhook.site/xxx`       |
| `CARRIER_WEBHOOK_SECRET` | Secreto compartido para validar firma HMAC del carrier   | `mi-secreto-super-seguro`        |

### `.env.example`
```env
APP_NAME="Shipping Tracker"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost

DB_CONNECTION=sqlite

QUEUE_CONNECTION=database

WEBHOOK_URL=https://webhook.site/tu-url-aqui
CARRIER_WEBHOOK_SECRET=mi-secreto-super-seguro
```

---

## ▶️ Levantar el Queue Worker

Para que los Jobs (webhooks salientes) se ejecuten en segundo plano, necesitas correr el worker en una terminal separada:
```bash
php artisan queue:work
```

> Sin el worker corriendo, los Jobs quedarán en cola pero no se ejecutarán.

---

## Correr los tests
```bash
php artisan test
```

---

## Endpoints de la API

### Crear envío
```
POST /api/packets
```
**Body:**
```json
{
    "tracking_code": "TRK-001",
    "recipient_name": "Juan Pérez",
    "recipient_email": "juan@example.com",
    "destination_address": "Calle Falsa 123, Buenos Aires",
    "weight_grams": 500
}
```

---

### Listar envíos
```
GET /api/packets
GET /api/packets?status=in_transit
```

---

### Ver detalle de un envío
```
GET /api/packets/{id}
```

---

### Cambiar estado
```
PUT /api/packets/{id}/status
```
**Body:**
```json
{
    "status": "in_transit"
}
```

**Transiciones válidas:**
```
created → in_transit
in_transit → delivered
in_transit → failed
```

---

### Webhook entrante (desde conductor externo)
```
POST /api/webhooks/carrier
```
**Body:**
```json
{
    "tracking_code": "TRK-001",
    "status": "delivered",
    "timestamp": "2024-03-10T15:30:00Z",
    "signature": "sha256=xxxx"
}
```

La firma se genera así:
```php
$payload = json_encode($bodyWithoutSignature);
$signature = 'sha256=' . hash_hmac('sha256', $payload, CARRIER_WEBHOOK_SECRET);
```

---

## NOTA: Para postman usar en el header del request, Accept: application/json y Content-Type: application/json para poder recibir jsons y no nos redirija al home de la app y asi poder ver el error en caso de que exista.

## 🏗️ Decisiones de diseño

### Arquitectura

El proyecto sigue una arquitectura en capas clara:
```
Request → FormRequest (validación) → Controller → Service (lógica) → Model → DB
                                          ↓
                                    API Resource (respuesta JSON)
```

- **Controller**: Solo coordina. Recibe, delega y responde. Sin lógica de negocio.
- **Service Layer** (`PacketService`): Toda la lógica de negocio vive aquí. Las reglas de transición de estados, la invalidación del caché y el disparo de Jobs se hacen en el Service.
- **FormRequest**: Validaciones aisladas. El Controller recibe datos ya validados.
- **API Resource**: Campos explicitos del JSON de respuesta. Protege contra exponer campos internos.

### Caché

- **Estrategia**: Cache-aside con invalidación al cambiar un estado
- **TTL**: 5 minutos.
- **Invalidación**: Se limpia al crear un packet o al cambiar su estado.
- **Claves**: Una por combinación de filtro (`packets_list_all`, `packets_list_in_transit`, etc.).

### Cola de Jobs

- **Driver**: `database` 
- **Reintentos**: 2 intentos (`$tries = 2`).
- **Fallo definitivo**: Se loguea en `storage/logs/laravel.log`.

### Seguridad del Webhook entrante

- Validación HMAC con `hash_equals()` (comparación en tiempo constante para evitar timing attacks).
- El payload se firma sin el campo `signature` para evitar circularidad.