# Referencia de la API

Base URL de producción:

```text
{{base_url}} = https://apiagen-production.up.railway.app/api
```

Para desarrollo local, puede sustituirse por
`http://127.0.0.1:8000/api`.

Ejemplo completo de autenticación:

```text
POST https://apiagen-production.up.railway.app/api/auth/login
```

Las rutas de este documento se muestran relativas a `{{base_url}}`.

Todas las solicitudes aceptan JSON mediante:

```http
Accept: application/json
```

Los endpoints privados requieren:

```http
Authorization: Bearer <access_token>
```

## Autenticación

| Método | Ruta | Acceso |
| --- | --- | --- |
| `POST` | `/auth/login` | Público |
| `GET` | `/auth/me` | Cualquier usuario activo |
| `POST` | `/auth/refresh` | Cualquier usuario activo |
| `POST` | `/auth/logout` | Cualquier usuario activo |

### Iniciar sesión

```http
POST /api/auth/login
Content-Type: application/json
```

```json
{
  "correo": "admin@example.com",
  "contrasenia": "password"
}
```

Respuesta `200`:

```json
{
  "access_token": "eyJ...",
  "token_type": "bearer",
  "expires_in": 3600,
  "user": {
    "id": 1,
    "nombre": "Usuario",
    "apellido": "Administrador",
    "correo": "admin@example.com",
    "tipo": "admin",
    "activo": true,
    "created_at": "2026-12-09T00:00:00+00:00",
    "updated_at": "2026-12-09T00:00:00+00:00",
    "id_usuario_creador": null,
    "id_usuario_editor": null
  }
}
```

El endpoint limita los intentos a seis por minuto.

### Renovar y cerrar sesión

- `POST /api/auth/refresh`: devuelve un nuevo token con el mismo formato y
  revoca el anterior.
- `POST /api/auth/logout`: revoca el token actual y responde `204`.

## Usuarios

Todos los endpoints de usuarios requieren rol `admin`.

| Método | Ruta | Respuesta exitosa |
| --- | --- | --- |
| `GET` | `/usuarios` | `200` |
| `POST` | `/usuarios` | `201` |
| `GET` | `/usuarios/{usuario}` | `200` |
| `PUT/PATCH` | `/usuarios/{usuario}` | `200` |
| `DELETE` | `/usuarios/{usuario}` | `204` |

### Listar usuarios

```http
GET /api/usuarios?search=ana&per_page=15&page=1
```

Parámetros:

| Parámetro | Tipo | Descripción |
| --- | --- | --- |
| `search` | texto | Busca por nombre, apellido o correo. |
| `per_page` | entero | De 1 a 100; valor predeterminado 15. |
| `page` | entero | Página solicitada. |

### Crear usuario

```json
{
  "nombre": "Ana",
  "apellido": "López",
  "correo": "ana@example.com",
  "contrasenia": "secret123",
  "tipo": "user"
}
```

Reglas:

- `nombre` y `apellido`: obligatorios, máximo 250 caracteres.
- `correo`: correo válido, único entre usuarios activos, máximo 255 caracteres. Si ya existe uno activo, la API
  responde `422` con «Ya existe un usuario con ese correo.».
- `contrasenia`: obligatoria, mínimo 8 caracteres; se guarda hasheada.
- `tipo`: `admin` o `user`.

### Actualizar usuario

Los campos son opcionales, pero si se envían deben cumplir las reglas de
creación:

```json
{
  "nombre": "Ana María",
  "tipo": "user"
}
```

No se permite enviar `activo`. La eliminación lógica se realiza mediante
`DELETE` y conserva el registro con `activo: false`.

## Categorías

Todos los endpoints de categorías requieren rol `admin`.

| Método | Ruta | Respuesta exitosa |
| --- | --- | --- |
| `GET` | `/categorias` | `200` |
| `POST` | `/categorias` | `201` |
| `GET` | `/categorias/{categoria}` | `200` |
| `PUT/PATCH` | `/categorias/{categoria}` | `200` |
| `DELETE` | `/categorias/{categoria}` | `204` |

### Listar categorías

```http
GET /api/categorias?search=música&per_page=15&page=1
```

La búsqueda aplica sobre el campo `categoria`. Los registros inactivos no se
incluyen.

### Crear o actualizar categoría

Crear:

```json
{
  "categoria": "Música"
}
```

Actualizar:

```json
{
  "categoria": "Música y danza"
}
```

`categoria` es obligatoria al crear, opcional al actualizar y acepta hasta 250
caracteres.

`categoria` debe ser única entre registros activos: si ya existe una categoría
activa con ese nombre, la API responde `422` con el mensaje «Ya existe una
categoría con ese nombre.». Al actualizar se ignora el propio registro.

## Eventos

Todos los endpoints de eventos requieren rol `user`.

| Método | Ruta | Respuesta exitosa |
| --- | --- | --- |
| `GET` | `/eventos` | `200` |
| `POST` | `/eventos` | `201` |
| `GET` | `/eventos/{evento}` | `200` |
| `PUT/PATCH` | `/eventos/{evento}` | `200` |
| `DELETE` | `/eventos/{evento}` | `204` |

### Listar eventos

```http
GET /api/eventos?search=festival&categoria=1&fecha_desde=2026-12-01&per_page=15&page=1
```

Parámetros:

| Parámetro | Tipo | Descripción |
| --- | --- | --- |
| `search` | texto | Busca por título, subtítulo, descripción o recinto. |
| `categoria` | entero | Identificador de una categoría activa. |
| `fecha_desde` | fecha | Incluye eventos cuya fecha de inicio sea igual o posterior. |
| `per_page` | entero | De 1 a 100; valor predeterminado 15. |
| `page` | entero | Página solicitada. |

### Crear evento sin imagen

```json
{
  "titulo": "Festival cultural",
  "subtitulo": "Edición de invierno",
  "descripcion": "Un festival cultural abierto al público.",
  "fecha_inicio": "2027-01-10 18:00:00",
  "fecha_fin": "2027-01-10 21:00:00",
  "recinto": "Foro central",
  "id_colonia": 1,
  "costo": "100.50",
  "latitud": 19.4326,
  "longitud": -99.1332,
  "categorias": [1]
}
```

Reglas:

- `titulo` debe ser único entre registros activos: si ya existe un evento activo con ese título, la API
  responde `422` con el mensaje «Ya existe un evento con ese título.». Al
  actualizar se ignora el propio evento.
- `fecha_fin` debe ser igual o posterior a `fecha_inicio`.
- `costo` acepta `0` y como máximo dos decimales.
- `id_colonia` debe existir y estar activa.
- `categorias` requiere al menos una categoría activa y sin identificadores
  repetidos.
- `latitud` debe estar entre `-90` y `90`.
- `longitud` debe estar entre `-180` y `180`.
- Latitud y longitud deben enviarse juntas.
- Al actualizar, `subtitulo`, `fecha_fin`, `latitud` y `longitud` pueden
  enviarse como `null` para retirar el valor anterior.

### Crear o actualizar con imagen

Use `multipart/form-data`. Los formatos permitidos son PNG, JPG/JPEG y WebP,
con un máximo de 5 MB. La API conserva el formato original.

Para arreglos en Postman, envíe las categorías como:

```text
categorias[0] = 1
categorias[1] = 2
```

Para retirar una imagen sin reemplazarla:

```http
PUT /api/eventos/{evento}
Content-Type: application/json
```

```json
{
  "remove_image": true
}
```

No se puede enviar `imagen` y `remove_image: true` en la misma solicitud.

### Catálogos para formularios

Las cuentas autenticadas pueden consultar catálogos activos de solo lectura:

| Método | Ruta | Respuesta exitosa |
| --- | --- | --- |
| `GET` | `/catalogos/categorias?search=música&per_page=100` | `200` |
| `GET` | `/catalogos/colonias?search=roma&per_page=30` | `200` |

Los resultados usan la estructura paginada habitual. Las rutas no permiten
crear, actualizar ni eliminar registros; esas operaciones permanecen sujetas
a los permisos específicos de cada perfil. `per_page` admite entre 1 y 100;
si se omite, categorías devuelve hasta 100 resultados y colonias 30.

## Respuestas paginadas

Laravel Resources entrega las colecciones con esta estructura:

```json
{
  "data": [],
  "links": {
    "first": "...",
    "last": "...",
    "prev": null,
    "next": "..."
  },
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 0
  }
}
```

## Errores

```json
{
  "message": "Descripción del error.",
  "errors": {
    "campo": ["Detalle de validación."]
  }
}
```

| Código | Significado |
| --- | --- |
| `401` | Token ausente, inválido, expirado o usuario inactivo. |
| `403` | Usuario autenticado sin el rol requerido. |
| `404` | Registro inexistente o inactivo. |
| `422` | Entrada que no cumple las reglas de validación. |
| `429` | Se excedió el límite de intentos de inicio de sesión. |

## Colección de Postman

La colección importable se encuentra en
`postman/API_Agenda_Cultural.postman_collection.json`.

Al importarla:

1. Ejecute **Autenticación > Login**.
2. El script de pruebas guarda `access_token` automáticamente.
3. Ejecute los endpoints según el rol del usuario autenticado.
4. Para eventos, cambie `login_email` y `login_password` por un usuario
   `user`, ejecute Login nuevamente y use los IDs existentes en
   `category_id`, `colonia_id` y `event_id`.
