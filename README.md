# API Agenda Cultural

API REST para administrar usuarios, categorías y eventos culturales. Está
construida con PHP 8.3+, Laravel 13, Eloquent y autenticación JWT.

## Funcionalidades

- Autenticación JWT: inicio, renovación y cierre de sesión.
- Roles `admin` y `user` con autorización por endpoint.
- CRUD de usuarios y categorías para administradores.
- CRUD de eventos para usuarios.
- Relación muchos a muchos entre eventos y categorías.
- Auditoría de creación/edición, borrado lógico y paginación.
- Carga opcional de imágenes con validación y conversión a WebP.

Las reglas detalladas de arquitectura y negocio están descritas en
[AGENTS.md](./AGENTS.md).

## Requisitos

- PHP 8.3 o superior.
- Composer.
- Extensiones PHP `gd`, `pdo`, y `pdo_sqlite` o `pdo_mysql`.
- SQLite para desarrollo rápido o MySQL como motor de despliegue.

## Instalación local

Desde la carpeta `api_agenda`:

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
```

### Base de datos SQLite

La configuración de ejemplo ya selecciona SQLite:

```env
DB_CONNECTION=sqlite
```

Cree el archivo si todavía no existe y ejecute migraciones y datos iniciales:

```bash
touch database/database.sqlite
php artisan migrate
php artisan db:seed
php artisan storage:link
```

### Base de datos MySQL

Si se utilizará MySQL, cree una base de datos y reemplace las variables en
`.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=api_agenda
DB_USERNAME=root
DB_PASSWORD=
```

Después ejecute:

```bash
php artisan migrate
php artisan db:seed
php artisan storage:link
```

## Ejecutar la API

```bash
php artisan serve
```

La API queda disponible en:

```text
http://127.0.0.1:8000/api
```

El seeder crea un administrador local:

```text
Correo:       admin@example.com
Contraseña:   password
```

Estas credenciales son únicamente para desarrollo. No deben conservarse en un
entorno de producción.

## Primer acceso

### Obtener un token

```http
POST /api/auth/login
Accept: application/json
Content-Type: application/json
```

```json
{
  "correo": "admin@example.com",
  "contrasenia": "password"
}
```

Respuesta:

```json
{
  "access_token": "<token>",
  "token_type": "bearer",
  "expires_in": 3600,
  "user": {
    "tipo": "admin"
  }
}
```

En Postman, use `Authorization > Bearer Token` y pegue `access_token` en las
siguientes solicitudes.

### Consultar el usuario autenticado

```http
GET /api/auth/me
Authorization: Bearer <token>
Accept: application/json
```

## Endpoints principales

La referencia completa de rutas, cuerpos, validaciones y respuestas está en
[docs/API.md](./docs/API.md). También puede importar directamente la colección
Postman desde `postman/API_Agenda_Cultural.postman_collection.json`.

| Método | Endpoint | Rol | Descripción |
| --- | --- | --- | --- |
| `POST` | `/api/auth/login` | Público | Obtener token JWT |
| `GET` | `/api/auth/me` | Autenticado | Consultar perfil |
| `POST` | `/api/auth/refresh` | Autenticado | Renovar token |
| `POST` | `/api/auth/logout` | Autenticado | Invalidar token |
| CRUD | `/api/usuarios` | `admin` | Administrar usuarios |
| CRUD | `/api/categorias` | `admin` | Administrar categorías |
| CRUD | `/api/eventos` | `user` | Administrar eventos |

Los listados usan paginación. Las respuestas de error se entregan en JSON:

- `401`: token ausente o inválido.
- `403`: rol sin permiso.
- `404`: recurso inexistente o inactivo.
- `422`: datos de entrada inválidos.

## Ejemplo: crear una categoría

```http
POST /api/categorias
Authorization: Bearer <token-admin>
Accept: application/json
Content-Type: application/json
```

```json
{
  "categoria": "Música"
}
```

## Imágenes de eventos

Para crear o actualizar eventos con imagen, use `multipart/form-data` y envíe:

- `imagen`: archivo PNG, JPG/JPEG o WebP de hasta 5 MB.
- `categorias`: identificadores de categorías activas.
- Los demás campos de texto de `eventos`.

La imagen se almacena en `storage/app/public/eventos` y se expone mediante
`public/storage` después de ejecutar `php artisan storage:link`.

## Pruebas y formato

```bash
composer test
vendor/bin/pint
php artisan route:list --path=api
```

Las pruebas utilizan SQLite en memoria y no requieren modificar la base de
datos local.
