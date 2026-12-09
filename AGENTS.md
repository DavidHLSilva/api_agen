# Guía del agente para la API de Agenda Cultural

## 1. Alcance

Este documento define las reglas obligatorias para los cambios realizados en
`api_agenda/`, una API REST para gestionar usuarios, categorías, colonias y
eventos culturales.

Si existe una contradicción entre este documento y una tarea puntual, se debe
detener y aclarar la decisión antes de implementar. No se debe asumir como
implementado lo que aquí se describe como requisito.

## 2. Estado actual del repositorio

- PHP `^8.3` y Laravel `^13.17`.
- La API de dominio está implementada para usuarios, categorías y eventos.
- La autenticación usa `php-open-source-saver/jwt-auth` con tokens JWT sin
  estado. Sanctum no debe agregarse ni reintroducirse sin una decisión explícita.
- La migración evolutiva adapta los campos iniciales `name`, `email` y
  `password` al esquema de negocio y una migración posterior retira la tabla de
  tokens de Sanctum.
- MySQL es el motor objetivo. Las pruebas se ejecutan con SQLite en memoria
  según `phpunit.xml`.
- Las respuestas de errores de `api/*` se configuran como JSON en
  `bootstrap/app.php`.

Toda migración debe respetar los datos existentes o incluir un plan de
conversión explícito. No se deben reemplazar migraciones ya ejecutadas para
forzar cambios de esquema.

## 3. Arquitectura y organización

Usar las convenciones nativas de Laravel y mantener una API sin renderizado de
vistas Blade:

- `routes/api.php`: definición de rutas REST.
- `app/Http/Controllers`: coordinación HTTP; los controladores deben permanecer
  delgados.
- `app/Http/Requests`: validación y autorización de entrada.
- `app/Http/Resources`: transformación consistente de respuestas.
- `app/Models`: modelos Eloquent, relaciones, casts y reglas de persistencia
  acotadas al dominio.
- `app/Policies`: autorización por recurso cuando una comparación de roles no
  sea suficiente.
- `database/migrations`: cambios versionados del esquema.
- `database/factories` y `database/seeders`: datos de prueba.
- `tests/Feature`: pruebas del contrato HTTP, autenticación, autorización y
  persistencia.
- `tests/Unit`: lógica de dominio aislada.

No agregar servicios, repositorios ni abstracciones adicionales cuando una
solución directa y clara de Laravel sea suficiente. Si una operación afecta
varias tablas o archivos, usar una transacción y definir el orden de
persistencia y limpieza de archivos.

## 4. Autenticación y RBAC

Todos los endpoints privados requieren un token válido en el encabezado
`Authorization: Bearer <token>`.

La autenticación JWT sin estado está configurada con
`php-open-source-saver/jwt-auth`. El guard se llama `api` y emite tokens Bearer.
El paquete se seleccionó porque declara soporte para PHP 8.3+ e Illuminate 13.
No se debe presentar otro mecanismo de token como JWT.

Hay dos roles almacenados en `users.tipo`:

| Rol | Permisos |
| --- | --- |
| `admin` | CRUD de usuarios y CRUD de categorías |
| `user` | CRUD de eventos |

Reglas adicionales:

- Validar permisos en middleware, policies o autorización de requests; nunca
  confiar solo en controles del frontend.
- Un usuario sin autenticar recibe `401`.
- Un usuario autenticado sin permiso recibe `403`.
- No se debe permitir que un usuario cree o edite su propio rol salvo que la
  política de negocio lo autorice expresamente.
- Las contraseñas siempre se almacenan con hash; nunca se devuelven en
  respuestas, logs o payloads.

## 5. Esquema de dominio obligatorio

Los nombres y tipos siguientes describen el resultado esperado. Los campos
estándar actuales pueden migrarse únicamente mediante cambios reversibles y
compatibles con la autenticación implementada.

### `users`

- `id`: entero auto incremental.
- `nombre`: varchar(250), requerido.
- `apellido`: varchar(250), requerido.
- `correo`: varchar(255), requerido y único.
- `contrasenia`: varchar(255), requerido; almacenar hash.
- `tipo`: enum `admin` o `user`, requerido.
- `created_at`: timestamp requerido.
- `id_usuario_creador`: FK nullable a `users.id`.
- `updated_at`: timestamp nullable.
- `id_usuario_editor`: FK nullable a `users.id`.
- `activo`: booleano, requerido, con valor predeterminado `true`.

La auto-referencia debe evitar eliminaciones en cascada que borren usuarios
administrativos o historial.

### `cat_categorias`

- `id`: entero auto incremental.
- `categoria`: varchar(250), requerido.
- `created_at`, `id_usuario_creador`, `updated_at`, `id_usuario_editor`.
- `activo`: booleano, requerido, con valor predeterminado `true`.

### `cat_colonias_cdmx`

- `id`: entero auto incremental.
- `cve_ent`: entero, requerido.
- `entidad`: varchar(255), requerido.
- `cve_alc`: entero, requerido.
- `alc`: varchar(255), requerido.
- `cve_col`: varchar(255), requerido.
- `colonia`: varchar(255), requerido.
- `clasif`: varchar(255), requerido.
- `activo`: booleano, requerido, con valor predeterminado `true`.

### `eventos`

- `id`: entero auto incremental.
- `titulo`: varchar(250), requerido.
- `subtitulo`: varchar(250), nullable.
- `descripcion`: text, requerido.
- `fecha_inicio`: datetime, requerido.
- `fecha_fin`: datetime, nullable.
- `recinto`: varchar(250), requerido.
- `id_colonia`: FK requerido a `cat_colonias_cdmx.id`.
- `costo`: decimal, requerido, con valor mínimo `0`.
- `img_url`: varchar(255), nullable; contiene una ruta relativa.
- `latitud` y `longitud`: nullable.
- `created_at`, `id_usuario_creador`, `updated_at`, `id_usuario_editor`.
- `activo`: booleano, requerido, con valor predeterminado `true`.

### `categorias_eventos`

Relación muchos a muchos entre `eventos` y `cat_categorias`:

- `id`: entero auto incremental.
- `id_evento`: FK requerido a `eventos.id`.
- `id_categoria`: FK requerido a `cat_categorias.id`.
- `created_at`: timestamp requerido.
- `updated_at`: timestamp nullable.

Debe existir una restricción única para la pareja `id_evento` e `id_categoria`.
Un evento puede tener varias categorías y una categoría puede pertenecer a
varios eventos. No implementar esta relación como una columna única o como
uno-a-muchos.

## 6. Reglas de negocio

### Auditoría

- Al crear `users`, `cat_categorias` o `eventos`, guardar el usuario autenticado
  en `id_usuario_creador`.
- Al actualizar esos recursos, guardar el usuario autenticado en
  `id_usuario_editor`.
- No aceptar `id_usuario_creador` ni `id_usuario_editor` desde el cliente.
- Operaciones de eliminación deben ser lógicas mediante `activo = false`, salvo
  que una tarea especifique explícitamente eliminación física.
- Los listados ordinarios deben excluir registros inactivos. Solo una consulta
  administrativa autorizada puede incluirlos.

### Eventos

- `fecha_fin`, cuando exista, debe ser igual o posterior a `fecha_inicio`.
- `id_colonia` debe referenciar una colonia activa.
- `costo` admite `0` para eventos gratuitos y usa un tipo decimal con precisión
  fija; no usar `float` o `double` para importes persistidos.
- Las categorías enviadas en una alta o edición deben existir y estar activas.
- La actualización de evento y sus categorías debe realizarse de forma atómica.
- Si un evento usa coordenadas, validar que latitud y longitud cumplan rangos
  geográficos y procesarlas como una pareja.

### Imágenes

- `img_url` es opcional.
- Aceptar solo `PNG`, `JPG`/`JPEG` y `WebP`.
- Convertir la imagen aceptada a `WebP` antes de almacenarla.
- No confiar en el nombre, extensión o tipo MIME informado por el cliente;
  validar el contenido real.
- Guardar únicamente la ruta relativa en base de datos.
- Al reemplazar o retirar una imagen, eliminar el archivo anterior después de
  confirmar que la nueva operación de persistencia fue exitosa.
- Si la operación de base de datos falla, eliminar archivos huérfanos creados
  durante esa solicitud.

## 7. Contrato REST

- Usar sustantivos en plural y las rutas bajo `/api`.
- GET devuelve `200`; POST devuelve `201`; actualización exitosa devuelve
  `200`; eliminación lógica exitosa puede devolver `204`.
- Las validaciones incorrectas devuelven `422`.
- Los recursos inexistentes devuelven `404`.
- Mantener respuestas JSON coherentes mediante API Resources.
- Serializar fechas en un formato consistente, preferentemente ISO 8601.
- Implementar paginación, filtros y ordenamiento en listados potencialmente
  grandes en lugar de cargar todas las filas.
- No exponer IDs de clave interna distintos de los que formen parte del
  contrato, estructura de base de datos, trazas o detalles de excepciones.
- Las claves primarias, roles, auditoría y borrado lógico no se modifican
  mediante asignación masiva.

## 8. Seguridad y calidad

- Usar Eloquent y bindings de parámetros; evitar SQL compuesto con entrada del
  cliente.
- Configurar secretos, credenciales y claves únicamente mediante `.env` o el
  sistema de configuración de Laravel. Nunca versionarlos.
- No registrar tokens, contraseñas, contenidos de archivos cargados ni cuerpos
  completos de solicitudes con información sensible.
- Configurar límites y validación para archivos y payloads antes de procesarlos.
- Aplicar rate limiting a autenticación y endpoints expuestos según el riesgo.
- Evitar dependencias nuevas si Laravel o una dependencia existente cubre el
  requisito. Documentar y justificar cualquier paquete de autenticación JWT.
- Mantener tipos, nombres y formato consistentes con Laravel Pint.

## 9. Plan de trabajo para cada cambio

1. **Inspeccionar** rutas, modelos, migraciones, configuración y pruebas
   relacionados; identificar diferencias entre el requisito y el estado actual.
2. **Diseñar** el cambio de esquema, autorización, validaciones y respuesta JSON
   antes de editar.
3. **Implementar** migraciones reversibles, modelos, requests, policies,
   resources y controladores en ese orden cuando sea aplicable.
4. **Probar** el camino exitoso, validaciones, permisos, datos inactivos y casos
   límite que afectan el cambio.
5. **Verificar** formato y suite afectada. Confirmar que no hay archivos, secretos
   o artefactos temporales añadidos accidentalmente.

## 10. Pruebas y validación

Cada endpoint debe cubrir como mínimo:

- `401` sin token válido.
- `403` para un rol sin permiso.
- `422` para entrada inválida.
- `404` para recursos inexistentes o inactivos cuando corresponda.
- Resultado persistido y respuesta JSON para la operación válida.
- Auditoría de creador/editor.
- Transacciones y relaciones muchos a muchos.
- Creación, reemplazo y eliminación de imágenes cuando el recurso las admita.

Usar `RefreshDatabase` en las pruebas que modifiquen la base de datos. No
depender de registros creados manualmente en `database.sqlite`.

Comandos principales:

```bash
composer test
vendor/bin/pint
php artisan route:list
php artisan test --filter=NombreDeLaPrueba
```

## 11. Definición de terminado

Un cambio está completo cuando:

- Cumple las reglas de negocio y la matriz RBAC.
- Tiene migraciones reversibles y factories/seeders actualizados si aplica.
- Evita asignación masiva de campos sensibles.
- Conserva consistencia entre rutas, requests, políticas, resources y modelos.
- Incluye pruebas enfocadas que fallarían sin el cambio.
- Pasa las pruebas afectadas y Laravel Pint.
- No altera funcionalidades no relacionadas.
