# Flujo de usuarios

Este diagrama resume el recorrido de autenticación y las operaciones disponibles
para cada rol de la Agenda Cultural.

## Flujo general

```mermaid
flowchart TD
    A[Persona usuaria] --> B[Ingresar correo y contraseña]
    B --> C[POST /api/auth/login]
    C --> D{Credenciales válidas y cuenta activa}
    D -- No --> E[401 - No se inicia sesión]
    E --> B
    D -- Sí --> F[API entrega access_token y tipo de usuario]
    F --> G{Tipo de usuario}

    G -- admin --> H[Panel administrador]
    H --> H1[Gestionar usuarios]
    H --> H2[Gestionar categorías]

    G -- user --> U[Panel usuario]
    U --> U1[Gestionar eventos]

    H1 --> K[CRUD /api/usuarios]
    H2 --> L[CRUD /api/categorias]
    U1 --> M[CRUD /api/eventos]
    H1 --> N[Consultar catálogos de solo lectura]
    U1 --> N
    N --> N1[GET /api/catalogos/categorias]
    N --> N2[GET /api/catalogos/colonias]

    K --> V[Validar token, cuenta activa y rol]
    L --> V
    M --> V
    N1 --> V
    N2 --> V

    V --> W{Solicitud autorizada}
    W -- No: token inválido o ausente --> X[401]
    W -- No: rol sin permiso --> Y[403]
    W -- Sí: datos inválidos --> Z[422]
    W -- Sí: operación válida --> AA[Respuesta 2xx]

    AA --> AB{Sesión vigente}
    AB -- Sí --> H
    AB -- Sí --> U
    AB -- Renovar --> AC[POST /api/auth/refresh]
    AC --> F
    AB -- Cerrar sesión --> AD[POST /api/auth/logout]
    AD --> A
```

## Operaciones por rol

```mermaid
flowchart LR
    AUTH[Usuario autenticado y activo] --> ADMIN{admin}
    AUTH --> USER{user}
    AUTH --> BOTH[Catálogos públicos para cuentas autenticadas]

    ADMIN --> UA[Usuarios]
    UA --> UA1[Listar y buscar]
    UA --> UA2[Crear]
    UA --> UA3[Editar]
    UA --> UA4[Desactivar]

    ADMIN --> CA[Categorías]
    CA --> CA1[Listar y buscar]
    CA --> CA2[Crear]
    CA --> CA3[Editar]
    CA --> CA4[Desactivar]

    USER --> EV[Eventos]
    EV --> EV1[Listar, buscar y filtrar]
    EV --> EV2[Crear con imagen y ubicación]
    EV --> EV3[Editar]
    EV --> EV4[Desactivar]

    BOTH --> CAT[Categorías activas]
    BOTH --> COL[Colonias activas]
```

## Reglas importantes

- Un administrador no puede usar los endpoints de eventos.
- Un usuario estándar no puede crear, modificar o eliminar usuarios y
  categorías.
- `401` indica una sesión ausente, inválida o vencida.
- `403` indica que la cuenta está autenticada, pero su rol no tiene permiso.
- `422` representa errores de validación, como duplicados o campos inválidos.
- Las eliminaciones de usuarios, categorías y eventos son lógicas: conservan el
  registro con `activo: false`.
- Los catálogos de categorías y colonias son de solo lectura para ambos roles.
