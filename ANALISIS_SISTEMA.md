# Análisis Exhaustivo del Sistema de Ventas e Inventario

## 📋 Resumen Ejecutivo

**Sistema de Ventas e Inventario** es una aplicación web empresarial desarrollada con arquitectura **API-First** que implementa un sistema completo de gestión comercial con control de inventario, ventas, compras, clientes, proveedores y un robusto sistema de seguridad basado en roles (RBAC).

### Stack Tecnológico
- **Backend**: Laravel 12 (PHP 8.2+) con PostgreSQL 16+
- **Frontend**: Vue 3 (SPA) con Bootstrap 5
- **Autenticación**: Laravel Sanctum (API Tokens)
- **Reportes**: DomPDF para generación de PDFs
- **Build Tools**: Vite 7

---

## 🏗️ Arquitectura del Sistema

### Patrón Arquitectónico
El sistema implementa una **arquitectura API-First** con separación completa entre backend y frontend:

```
┌─────────────────────────────────────────────────────────────┐
│                    FRONTEND (Vue 3 SPA)                     │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐  ┌──────────┐   │
│  │Dashboard │  │Productos │  │  Ventas  │  │ Clientes │   │
│  └──────────┘  └──────────┘  └──────────┘  └──────────┘   │
│         │              │              │              │      │
│         └──────────────┴──────────────┴──────────────┘      │
│                         │                                   │
│                    Axios HTTP Client                        │
└─────────────────────────┼───────────────────────────────────┘
                          │
                    API RESTful (/api/v1/*)
                          │
┌─────────────────────────┼───────────────────────────────────┐
│                    BACKEND (Laravel 12)                     │
│  ┌──────────────────────┴────────────────────────────┐     │
│  │         Middleware (auth:sanctum, CORS)           │     │
│  └──────────────────────┬────────────────────────────┘     │
│  ┌──────────────────────┴────────────────────────────┐     │
│  │              Controllers (API)                    │     │
│  │  ┌──────┐ ┌──────┐ ┌──────┐ ┌──────┐ ┌──────┐   │     │
│  │  │Ventas│ │Compra│ │Produc│ │Client│ │Repor │   │     │
│  │  └──────┘ └──────┘ └──────┘ └──────┘ └──────┘   │     │
│  └──────────────────────┬────────────────────────────┘     │
│  ┌──────────────────────┴────────────────────────────┐     │
│  │              Services & Business Logic            │     │
│  │              (AuditLogger, etc.)                  │     │
│  └──────────────────────┬────────────────────────────┘     │
│  ┌──────────────────────┴────────────────────────────┐     │
│  │         Models (Eloquent ORM) + Relations         │     │
│  └──────────────────────┬────────────────────────────┘     │
│                         │                                   │
└─────────────────────────┼───────────────────────────────────┘
                          │
                   ┌──────┴──────┐
                   │  PostgreSQL │
                   └─────────────┘
```

---

## 📊 Modelo de Datos

### Diagrama Entidad-Relación

```mermaid
erDiagram
    USERS ||--o{ ROL_USUARIO : tiene
    ROL_USUARIO }o--|| ROLES : pertenece
    ROLES ||--o{ ROL_PERMISO : tiene
    ROL_PERMISO }o--|| PERMISOS : contiene
    
    PERSONAS ||--o| CLIENTES : extiende
    PERSONAS ||--o| PROVEEDORES : extiende
    
    CATEGORIAS ||--o{ PRODUCTOS : clasifica
    
    CLIENTES ||--o{ VENTAS : realiza
    VENTAS ||--o{ DETALLE_VENTAS : contiene
    DETALLE_VENTAS }o--|| PRODUCTOS : incluye
    
    PROVEEDORES ||--o{ COMPRAS : provee
    COMPRAS ||--o{ DETALLE_COMPRAS : contiene
    DETALLE_COMPRAS }o--|| PRODUCTOS : incluye
    
    USERS {
        bigint id PK
        string name
        string email UK
        string password
        boolean estado
        timestamp created_at
    }
    
    PERSONAS {
        bigint id PK
        string tipo_documento
        string numero_documento UK
        string nombres
        string apellidos
        string telefono
        string email
        text direccion
    }
    
    CLIENTES {
        bigint id PK
        bigint persona_id FK
        string codigo UK
        string tipo_cliente
        decimal limite_credito
        decimal credito_usado
        int dias_credito
        decimal descuento_general
        date fecha_registro
        date ultima_compra
        decimal total_compras
        boolean estado
    }
    
    PROVEEDORES {
        bigint id PK
        bigint persona_id FK
        string codigo UK
        string tipo_proveedor
        decimal limite_credito
        decimal credito_usado
        int dias_credito
        date fecha_registro
        date ultima_compra
        decimal total_compras
        boolean estado
    }
    
    PRODUCTOS {
        bigint id PK
        string codigo UK
        string nombre
        text descripcion
        bigint categoria_id FK
        decimal precio_compra
        decimal precio_venta
        int stock
        int stock_minimo
        string unidad_medida
        string imagen
        boolean estado
    }
    
    VENTAS {
        bigint id PK
        bigint cliente_id FK
        string codigo UK
        enum tipo_venta
        enum tipo_comprobante
        string numero_comprobante
        date fecha_venta
        date fecha_vencimiento
        decimal subtotal
        decimal porcentaje_impuesto
        decimal impuesto
        decimal porcentaje_descuento
        decimal descuento
        decimal total
        enum estado
        text observaciones
    }
    
    COMPRAS {
        bigint id PK
        bigint proveedor_id FK
        string codigo UK
        enum tipo_compra
        enum tipo_comprobante
        string numero_comprobante
        date fecha_compra
        date fecha_vencimiento
        decimal subtotal
        decimal porcentaje_impuesto
        decimal impuesto
        decimal porcentaje_descuento
        decimal descuento
        decimal total
        enum estado
        text observaciones
    }
```

### Tablas Principales

#### 1. **productos**
Almacena el catálogo de productos con control de inventario.

**Campos clave:**
- `codigo` (UK): Código único generado automáticamente (PROD000001)
- `stock`: Cantidad disponible en inventario
- `stock_minimo`: Umbral para alertas de stock bajo
- `precio_compra` / `precio_venta`: Gestión de márgenes
- `categoria_id` (FK): Clasificación del producto

**Atributos computados:**
- `margen_utilidad`: Porcentaje de ganancia calculado
- `tiene_stock_bajo`: Booleano para alertas

#### 2. **ventas**
Tabla maestra de transacciones de venta.

**Campos clave:**
- `codigo` (UK): VENT000001 (generado con lock transaccional)
- `tipo_venta`: Enum('Contado', 'Credito')
- `estado`: Enum('Pendiente', 'Completada', 'Anulada')
- `fecha_vencimiento`: Para ventas a crédito

**Relaciones:**
- `cliente_id` → clientes (restrict)
- `detalles` → detalle_ventas (hasMany)

#### 3. **compras**
Tabla maestra de órdenes de compra a proveedores.

**Estructura similar a ventas:**
- `codigo` (UK): COMP000001
- `tipo_compra`: Enum('Contado', 'Credito')
- `estado`: Enum('Pendiente', 'Completada', 'Anulada')

**Relaciones:**
- `proveedor_id` → proveedores (restrict)
- `detalles` → detalle_compras (hasMany)

#### 4. **clientes** / **proveedores**
Gestión de terceros con sistema de crédito.

**Campos de gestión de crédito:**
- `limite_credito`: Monto máximo autorizado
- `credito_usado`: Crédito actualmente en uso
- `dias_credito`: Plazo de pago en días

**Atributos computados:**
- `credito_disponible`: limite_credito - credito_usado
- `porcentaje_credito_usado`: Para análisis de riesgo

#### 5. **roles** y **permisos** (RBAC)
Sistema de control de acceso basado en roles.

**Tablas pivot:**
- `rol_permiso`: Permisos asignados a cada rol
- `rol_usuario`: Roles asignados a cada usuario

---

## 🔐 Sistema de Seguridad (RBAC)

### Arquitectura de Autenticación

```
┌──────────────────────────────────────────────────────┐
│                  Login Component                     │
│  POST /api/v1/auth/login                            │
│  { email, password }                                │
└────────────────────┬─────────────────────────────────┘
                     │
                     ▼
┌──────────────────────────────────────────────────────┐
│              AuthController::login                   │
│  1. Valida credenciales                             │
│  2. Genera token Sanctum                            │
│  3. Retorna: { token, user, roles }                 │
└────────────────────┬─────────────────────────────────┘
                     │
                     ▼
┌──────────────────────────────────────────────────────┐
│         Frontend almacena en localStorage            │
│  - auth_token                                        │
│  - user_data                                         │
└────────────────────┬─────────────────────────────────┘
                     │
                     ▼
┌──────────────────────────────────────────────────────┐
│    Todas las peticiones incluyen header:            │
│    Authorization: Bearer {token}                     │
└──────────────────────────────────────────────────────┘
```

### Middleware de Protección

Todas las rutas API (excepto login) están protegidas por:
```php
Route::middleware('auth:sanctum')->group(function () {
    // Rutas protegidas
});
```

### Modelo de Permisos

**User.php** implementa métodos de verificación:
- `tienePermiso(string $codigo)`: Verifica permiso específico
- `tieneRol(string $codigo)`: Verifica rol
- `esAdmin()`: Verifica si es administrador

**Ejemplo de uso:**
```php
if ($user->tienePermiso('ventas.crear')) {
    // Permitir crear venta
}
```

---

## 🔄 Flujos de Negocio Principales

### Flujo 1: Creación de Venta

```mermaid
sequenceDiagram
    participant U as Usuario
    participant F as Frontend (Vue)
    participant API as VentaController
    participant M as Modelo Venta
    participant DB as PostgreSQL

    U->>F: Clic "Nueva Venta"
    F->>API: GET /api/v1/ventas/generar-codigo
    API->>M: Venta::generarCodigo()
    M->>DB: SELECT MAX(id) FOR UPDATE
    DB-->>M: Último ID
    M-->>API: VENT000123
    API-->>F: { codigo: "VENT000123" }
    
    F->>API: GET /api/v1/ventas/clientes
    API-->>F: Lista de clientes activos
    
    F->>API: GET /api/v1/ventas/productos
    API-->>F: Lista de productos con stock
    
    U->>F: Completa formulario + productos
    F->>API: POST /api/v1/ventas<br/>{cliente_id, productos[], totales}
    
    API->>API: Validar con StoreVentaRequest
    API->>DB: BEGIN TRANSACTION
    API->>DB: INSERT INTO ventas
    API->>DB: INSERT INTO detalle_ventas (múltiples)
    API->>M: calcularTotales()
    M->>DB: UPDATE ventas SET totales
    API->>DB: COMMIT
    
    API-->>F: { venta: {...}, message: "Venta creada" }
    F-->>U: Mensaje de éxito + Redirección
```

**Evidencia de código:**

[VentaController.php:store](file:///c:/Users/Abraham/OneDrive/Universidad/Maestria/Modulo%2011/sistema-ventas/app/Http/Controllers/Api/VentaController.php#L63-L109)
```php
public function store(StoreVentaRequest $request)
{
    return DB::transaction(function () use ($request) {
        // Crear venta
        $venta = Venta::create($request->validated());
        
        // Crear detalles
        foreach ($request->detalles as $detalle) {
            $venta->detalles()->create($detalle);
        }
        
        // Calcular totales
        $venta->calcularTotales();
        
        AuditLogger::insercion("Venta creada: {$venta->codigo}");
        
        return response()->json([
            'venta' => new VentaResource($venta),
            'message' => 'Venta creada exitosamente'
        ], 201);
    });
}
```

### Flujo 2: Completar Venta (Confirmación)

```mermaid
sequenceDiagram
    participant U as Usuario
    participant F as Frontend
    participant API as VentaController
    participant M as Venta Model
    participant P as Producto Model
    participant C as Cliente Model
    participant DB as PostgreSQL

    U->>F: Clic "Completar Venta"
    F->>API: PATCH /api/v1/ventas/{id}/completar
    
    API->>DB: BEGIN TRANSACTION
    API->>M: venta->completar()
    
    M->>M: Validar estado == 'Pendiente'
    
    loop Por cada detalle
        M->>P: Validar stock suficiente
        alt Stock insuficiente
            P-->>M: Exception
            M-->>API: Error
            API->>DB: ROLLBACK
            API-->>F: Error 400
        end
        M->>P: producto->stock -= cantidad
        P->>DB: UPDATE productos
    end
    
    alt Venta a crédito
        M->>C: cliente->usarCredito(total)
        C->>C: Validar límite de crédito
        C->>DB: UPDATE clientes SET credito_usado
    end
    
    M->>C: cliente->actualizarUltimaCompra()
    M->>C: cliente->incrementarTotalCompras()
    
    M->>DB: UPDATE ventas SET estado='Completada'
    API->>DB: COMMIT
    
    API-->>F: { venta: {...}, message: "Venta completada" }
    F-->>U: Notificación de éxito
```

**Evidencia de código:**

[Venta.php:completar](file:///c:/Users/Abraham/OneDrive/Universidad/Maestria/Modulo%2011/sistema-ventas/app/Models/Venta.php#L225-L265)
```php
public function completar(): bool
{
    if ($this->estado !== self::ESTADO_PENDIENTE) {
        throw new \Exception('Solo las ventas pendientes pueden completarse');
    }

    return DB::transaction(function () {
        // Reducir stock de productos
        foreach ($this->detalles as $detalle) {
            $producto = $detalle->producto;
            
            if ($producto->stock < $detalle->cantidad) {
                throw new \Exception(
                    "Stock insuficiente para '{$producto->nombre}'. ".
                    "Disponible: {$producto->stock}, Solicitado: {$detalle->cantidad}"
                );
            }
            
            $producto->stock -= $detalle->cantidad;
            $producto->save();
        }

        // Si es a crédito, usar crédito del cliente
        if ($this->es_credito) {
            $this->cliente->usarCredito($this->total);
        }

        // Actualizar datos del cliente
        if (method_exists($this->cliente, 'actualizarUltimaCompra')) {
            $this->cliente->actualizarUltimaCompra($this->fecha_venta);
        }
        if (method_exists($this->cliente, 'incrementarTotalCompras')) {
            $this->cliente->incrementarTotalCompras($this->total);
        }

        $this->estado = self::ESTADO_COMPLETADA;
        return $this->save();
    });
}
```

### Flujo 3: Anular Venta (Reversión)

**Lógica de reversión:**
1. Si la venta estaba **Completada**: Devuelve stock y libera crédito
2. Si estaba **Pendiente**: Solo cambia estado
3. Marca como **Anulada** (no se elimina físicamente)

**Evidencia:**

[Venta.php:anular](file:///c:/Users/Abraham/OneDrive/Universidad/Maestria/Modulo%2011/sistema-ventas/app/Models/Venta.php#L272-L297)
```php
public function anular(): bool
{
    if ($this->estado === self::ESTADO_ANULADA) {
        throw new \Exception('La venta ya está anulada');
    }

    return DB::transaction(function () {
        if ($this->estado === self::ESTADO_COMPLETADA) {
            // Devolver stock de productos
            foreach ($this->detalles as $detalle) {
                $producto = $detalle->producto;
                $producto->stock += $detalle->cantidad;
                $producto->save();
            }

            // Si era a crédito, liberar crédito del cliente
            if ($this->es_credito) {
                $this->cliente->liberarCredito($this->total);
            }
        }

        $this->estado = self::ESTADO_ANULADA;
        return $this->save();
    });
}
```

### Flujo 4: Gestión de Crédito de Clientes

**Métodos de negocio en Cliente.php:**

[Cliente.php:usarCredito](file:///c:/Users/Abraham/OneDrive/Universidad/Maestria/Modulo%2011/sistema-ventas/app/Models/Cliente.php#L323-L336)
```php
public function usarCredito(float $monto): bool
{
    // Validar que no exceda el límite
    if (($this->credito_usado + $monto) > $this->limite_credito) {
        throw new \Exception(
            "El monto ({$monto}) excede el crédito disponible ({$this->credito_disponible})"
        );
    }

    // Incrementar crédito usado
    $this->credito_usado += $monto;
    return $this->save();
}
```

[Cliente.php:liberarCredito](file:///c:/Users/Abraham/OneDrive/Universidad/Maestria/Modulo%2011/sistema-ventas/app/Models/Cliente.php#L347-L353)
```php
public function liberarCredito(float $monto): bool
{
    // Decrementar crédito usado, asegurando que no sea negativo
    $this->credito_usado = max(0, $this->credito_usado - $monto);
    return $this->save();
}
```

**Atributos computados:**
```php
public function getCreditoDisponibleAttribute(): float
{
    return max(0, $this->limite_credito - $this->credito_usado);
}

public function getPorcentajeCreditoUsadoAttribute(): float
{
    if ($this->limite_credito == 0) return 0;
    return round(($this->credito_usado / $this->limite_credito) * 100, 2);
}
```

---

## 🎨 Frontend (Vue 3 SPA)

### Arquitectura de Componentes

El frontend está organizado en una **Single Page Application (SPA)** con navegación por módulos:

```
App.vue (Componente raíz)
├── Login.vue (Autenticación)
└── Layout autenticado
    ├── Navbar (Usuario, logout)
    ├── Sidebar (Menú de navegación)
    ├── Main Content (Módulos dinámicos)
    │   ├── DashboardPro.vue
    │   ├── ProductoList.vue
    │   ├── CategoriaList.vue
    │   ├── ClienteList.vue
    │   ├── ProveedorList.vue
    │   ├── CompraList.vue
    │   ├── VentaList.vue
    │   ├── ReporteList.vue
    │   ├── UsuarioList.vue
    │   ├── RolList.vue
    │   └── PermisoList.vue
    └── Footer
```

### Sistema de Navegación

[App.vue:cambiarModulo](file:///c:/Users/Abraham/OneDrive/Universidad/Maestria/Modulo%2011/sistema-ventas/resources/js/App.vue#L422-L427)
```javascript
const cambiarModulo = (modulo) => {
    moduloActivo.value = modulo;
    if (isMobile.value) {
        sidebarMobileShow.value = false;
    }
};
```

**Módulos disponibles:**
- Dashboard
- Inventario: Productos, Categorías
- Contactos: Clientes, Proveedores
- Transacciones: Compras, Ventas
- Reportes
- Configuración: Usuarios, Roles, Permisos

### Gestión de Autenticación

[App.vue:handleLoginSuccess](file:///c:/Users/Abraham/OneDrive/Universidad/Maestria/Modulo%2011/sistema-ventas/resources/js/App.vue#L477-L485)
```javascript
const handleLoginSuccess = (user) => {
    const token = localStorage.getItem('auth_token');
    if (token) {
        usuario.value = user;
        configurarHeaders(token);
        usuarioAutenticado.value = true;
        moduloActivo.value = 'dashboard';
    }
};
```

**Configuración de headers para Axios y jQuery:**
```javascript
const configurarHeaders = (token) => {
    // Axios
    axios.defaults.headers.common['Authorization'] = `Bearer ${token}`;
    
    // jQuery (para DataTables)
    $.ajaxSetup({
        beforeSend: function(xhr, settings) {
            if (!/^http/.test(settings.url) || settings.url.includes(window.location.hostname)) {
                xhr.setRequestHeader("Authorization", `Bearer ${token}`);
            }
        }
    });
};
```

### Interceptor de Errores 401

[App.vue:axios.interceptors](file:///c:/Users/Abraham/OneDrive/Universidad/Maestria/Modulo%2011/sistema-ventas/resources/js/App.vue#L527-L538)
```javascript
axios.interceptors.response.use(
    (response) => response,
    (error) => {
        if (error.response && error.response.status === 401) {
            if (usuarioAutenticado.value) {
                logoutInvoluntario();
            }
        }
        return Promise.reject(error);
    }
);
```

---

## 📡 API RESTful

### Estructura de Rutas

Todas las rutas API están bajo el prefijo `/api/v1/`:

[routes/api.php](file:///c:/Users/Abraham/OneDrive/Universidad/Maestria/Modulo%2011/sistema-ventas/routes/api.php)

#### Autenticación (Público)
```
POST   /api/v1/auth/login
```

#### Autenticación (Protegido)
```
POST   /api/v1/auth/logout
GET    /api/v1/auth/user
```

#### Productos
```
GET    /api/v1/productos                    # Listar
POST   /api/v1/productos                    # Crear
GET    /api/v1/productos/{id}               # Ver
PUT    /api/v1/productos/{id}               # Actualizar
DELETE /api/v1/productos/{id}               # Eliminar
GET    /api/v1/productos/generar-codigo     # Generar código
PATCH  /api/v1/productos/{id}/toggle-estado # Activar/Desactivar
```

#### Ventas
```
GET    /api/v1/ventas                    # Listar con filtros
POST   /api/v1/ventas                    # Crear
GET    /api/v1/ventas/{id}               # Ver detalle
PUT    /api/v1/ventas/{id}               # Actualizar (solo pendientes)
DELETE /api/v1/ventas/{id}               # Eliminar (solo pendientes)
GET    /api/v1/ventas/generar-codigo     # Generar código
GET    /api/v1/ventas/clientes           # Clientes activos
GET    /api/v1/ventas/productos          # Productos con stock
PATCH  /api/v1/ventas/{id}/completar     # Completar venta
PATCH  /api/v1/ventas/{id}/anular        # Anular venta
```

#### Compras (Estructura similar a Ventas)
```
GET    /api/v1/compras
POST   /api/v1/compras
GET    /api/v1/compras/{id}
PUT    /api/v1/compras/{id}
DELETE /api/v1/compras/{id}
GET    /api/v1/compras/generar-codigo
GET    /api/v1/compras/proveedores
GET    /api/v1/compras/productos
PATCH  /api/v1/compras/{id}/completar
PATCH  /api/v1/compras/{id}/anular
```

#### Reportes
```
GET    /api/v1/reportes/dashboard         # Datos del dashboard
GET    /api/v1/reportes/filtros           # Filtros disponibles
GET    /api/v1/reportes/ventas/pdf        # PDF de ventas
GET    /api/v1/reportes/compras/pdf       # PDF de compras
GET    /api/v1/reportes/inventario/pdf    # PDF de inventario
GET    /api/v1/reportes/clientes/pdf      # PDF de clientes
GET    /api/v1/reportes/proveedores/pdf   # PDF de proveedores
GET    /api/v1/reportes/finanzas/pdf      # PDF financiero
```

#### Roles y Permisos
```
GET    /api/v1/roles
POST   /api/v1/roles
GET    /api/v1/roles/permisos             # Listar permisos
PATCH  /api/v1/roles/{id}/permisos        # Asignar permisos
PATCH  /api/v1/roles/{id}/toggle-estado

GET    /api/v1/permisos
GET    /api/v1/permisos/modulos           # Módulos del sistema
GET    /api/v1/permisos/agrupados         # Permisos agrupados

GET    /api/v1/usuarios
PATCH  /api/v1/usuarios/{id}/roles        # Asignar roles
```

### Formato de Respuestas

**Éxito (200/201):**
```json
{
  "data": { ... },
  "message": "Operación exitosa"
}
```

**Error de validación (422):**
```json
{
  "message": "Los datos proporcionados no son válidos",
  "errors": {
    "campo": ["Mensaje de error"]
  }
}
```

**Error de negocio (400):**
```json
{
  "message": "Stock insuficiente para el producto 'X'"
}
```

**No autenticado (401):**
```json
{
  "message": "Unauthenticated."
}
```

---

## 🛠️ Servicios y Utilidades

### AuditLogger Service

Servicio centralizado para registro de auditoría de operaciones.

[AuditLogger.php](file:///c:/Users/Abraham/OneDrive/Universidad/Maestria/Modulo%2011/sistema-ventas/app/Services/AuditLogger.php)

**Métodos disponibles:**
```php
AuditLogger::consulta($descripcion);
AuditLogger::insercion($descripcion, $datos);
AuditLogger::actualizacion($descripcion, $cambios);
AuditLogger::eliminacion($descripcion, $id);
AuditLogger::error($descripcion, $exception);
AuditLogger::login($descripcion);
```

**Formato de log:**
```
[2026-01-11 17:39:59]
TIPO: INSERCIÓN
NIVEL: success
DESCRIPCIÓN: Venta creada: VENT000123
USUARIO: Juan Pérez (juan@example.com)
IP ORIGEN: 192.168.1.100
UBICACIÓN: http://localhost:8000/api/v1/ventas
--------------------------------------------------
```

**Uso en controladores:**
```php
AuditLogger::insercion("Producto creado: {$producto->codigo}", $producto->toArray());
```

---

## 📦 Seeders y Datos Iniciales

### PermisosSeeder

[PermisosSeeder.php](file:///c:/Users/Abraham/OneDrive/Universidad/Maestria/Modulo%2011/sistema-ventas/database/seeders/PermisosSeeder.php)

Crea la estructura completa de permisos y roles del sistema:

**Roles creados:**
- Administrador (ROL0001): Acceso total
- Vendedor (ROL0002): Ventas y clientes
- Almacenero (ROL0003): Inventario y compras

**Módulos de permisos:**
- Dashboard
- Productos
- Categorías
- Clientes
- Proveedores
- Compras
- Ventas
- Reportes
- Usuarios
- Roles
- Permisos

**Permisos por módulo:**
- `.ver`: Visualizar
- `.crear`: Crear nuevo
- `.editar`: Modificar
- `.eliminar`: Eliminar
- `.exportar`: Generar reportes

### CategoriaSeeder

Crea categorías iniciales de productos:
- Electrónica
- Alimentos
- Ropa
- Hogar
- Otros

---

## 🎯 Funcionalidades Principales

### 1. Gestión de Inventario

**Productos:**
- CRUD completo con validaciones
- Generación automática de códigos (PROD000001)
- Control de stock con alertas de stock bajo
- Cálculo automático de margen de utilidad
- Soporte para imágenes de productos
- Categorización

**Categorías:**
- Clasificación de productos
- Activación/desactivación

### 2. Gestión de Contactos

**Clientes:**
- Datos personales (Persona) + datos comerciales
- Sistema de crédito con límites configurables
- Tipos: Regular, VIP, Corporativo, Mayorista
- Descuentos generales por cliente
- Historial de compras
- Generación automática de códigos (CLI000001)

**Proveedores:**
- Estructura similar a clientes
- Gestión de crédito para compras
- Historial de compras realizadas
- Generación automática de códigos (PROV000001)

### 3. Transacciones

**Ventas:**
- Punto de venta (POS) con selección de productos
- Ventas al contado o a crédito
- Cálculo automático de totales, impuestos y descuentos
- Estados: Pendiente → Completada / Anulada
- Validación de stock antes de completar
- Actualización automática de inventario
- Gestión de crédito del cliente
- Comprobantes: Factura, Boleta, Nota, Otro

**Compras:**
- Registro de compras a proveedores
- Compras al contado o a crédito
- Actualización automática de stock al completar
- Gestión de crédito del proveedor
- Estructura similar a ventas

### 4. Reportes

**Dashboard:**
- Resumen de ventas del período
- Productos con stock bajo
- Ventas pendientes
- Clientes con crédito vencido
- Gráficos de tendencias

**Reportes PDF:**
- Ventas por período
- Compras por período
- Inventario actual
- Listado de clientes
- Listado de proveedores
- Reporte financiero

### 5. Seguridad y Usuarios

**RBAC (Role-Based Access Control):**
- Gestión de roles con permisos granulares
- Asignación de múltiples roles por usuario
- Verificación de permisos en backend y frontend
- Usuarios activos/inactivos

**Auditoría:**
- Registro de todas las operaciones críticas
- Trazabilidad de cambios
- Información de usuario, IP y timestamp

---

## 🔍 Características Técnicas Destacadas

### 1. Generación de Códigos Únicos

Todos los modelos principales implementan generación automática de códigos con **lock transaccional** para evitar duplicados en concurrencia:

```php
public static function generarCodigo(): string
{
    return DB::transaction(function () {
        $ultimo = self::lockForUpdate()->orderBy('id', 'desc')->first();
        $numero = $ultimo ? (int) substr($ultimo->codigo, strlen(self::CODIGO_PREFIJO)) + 1 : 1;
        return self::CODIGO_PREFIJO . str_pad($numero, 6, '0', STR_PAD_LEFT);
    });
}
```

### 2. Query Scopes

Los modelos implementan scopes reutilizables:

```php
// Productos
Producto::activos()->stockBajo()->get();

// Ventas
Venta::completadas()->entreFechas('2026-01-01', '2026-01-31')->get();

// Clientes
Cliente::activos()->vip()->conCredito()->get();
```

### 3. Atributos Computados (Accessors)

```php
// En Producto
protected $appends = ['margen_utilidad', 'tiene_stock_bajo'];

// En Cliente
protected $appends = ['credito_disponible', 'tiene_credito_disponible', 'porcentaje_credito_usado'];

// En Venta
protected $appends = ['cantidad_items', 'es_credito', 'puede_editarse'];
```

### 4. Validaciones con Form Requests

Cada operación de creación/actualización tiene su Request dedicado:

```php
StoreVentaRequest
UpdateVentaRequest
StoreProductoRequest
UpdateProductoRequest
StoreClienteRequest
UpdateClienteRequest
// etc.
```

### 5. API Resources

Transformación consistente de modelos a JSON:

```php
VentaResource
ProductoResource
ClienteResource
ProveedorResource
// etc.
```

### 6. Transacciones de Base de Datos

Todas las operaciones críticas usan transacciones:

```php
return DB::transaction(function () use ($request) {
    // Operaciones atómicas
    $venta = Venta::create($request->validated());
    foreach ($request->detalles as $detalle) {
        $venta->detalles()->create($detalle);
    }
    $venta->calcularTotales();
    return $venta;
});
```

### 7. Soft Deletes (Eliminación Lógica)

Algunos modelos usan soft deletes para mantener historial:

```php
use SoftDeletes;
protected $dates = ['deleted_at'];
```

### 8. Relaciones Eloquent

**Relaciones implementadas:**
- `belongsTo`: Producto → Categoria, Venta → Cliente
- `hasMany`: Venta → DetalleVenta, Cliente → Ventas
- `belongsToMany`: User → Roles, Rol → Permisos

---

## 📈 Casos de Uso Reales

### Caso 1: Venta al Contado

**Escenario:** Cliente compra 5 productos al contado.

**Flujo:**
1. Usuario crea nueva venta
2. Selecciona cliente
3. Agrega productos al carrito
4. Sistema calcula subtotal, impuestos, total
5. Usuario completa la venta
6. Sistema:
   - Reduce stock de cada producto
   - Marca venta como Completada
   - Actualiza última compra del cliente
   - Incrementa total de compras del cliente

**Evidencia:** Ver [Flujo 1](#flujo-1-creación-de-venta) y [Flujo 2](#flujo-2-completar-venta-confirmación)

### Caso 2: Venta a Crédito

**Escenario:** Cliente VIP compra a crédito por $1,000.

**Precondiciones:**
- Cliente tiene `limite_credito = $5,000`
- Cliente tiene `credito_usado = $2,000`
- Cliente tiene `dias_credito = 30`

**Flujo:**
1. Usuario crea venta con `tipo_venta = 'Credito'`
2. Sistema calcula `fecha_vencimiento = fecha_venta + 30 días`
3. Al completar:
   - Valida: `credito_disponible ($3,000) >= total ($1,000)` ✓
   - Actualiza: `credito_usado = $3,000`
   - Reduce stock
   - Marca como Completada

**Evidencia:** [Cliente.php:usarCredito](file:///c:/Users/Abraham/OneDrive/Universidad/Maestria/Modulo%2011/sistema-ventas/app/Models/Cliente.php#L323-L336)

### Caso 3: Anulación de Venta Completada

**Escenario:** Se anula una venta ya completada.

**Flujo:**
1. Usuario solicita anular venta VENT000123
2. Sistema detecta que está Completada
3. Ejecuta reversión:
   - Devuelve stock a cada producto
   - Si era a crédito: libera crédito del cliente
   - Marca como Anulada
4. La venta queda registrada pero no afecta reportes

**Evidencia:** [Venta.php:anular](file:///c:/Users/Abraham/OneDrive/Universidad/Maestria/Modulo%2011/sistema-ventas/app/Models/Venta.php#L272-L297)

### Caso 4: Compra a Proveedor

**Escenario:** Se registra compra de 100 unidades de producto X.

**Flujo:**
1. Usuario crea compra
2. Selecciona proveedor
3. Agrega productos y cantidades
4. Al completar:
   - Incrementa stock de cada producto
   - Si es a crédito: usa crédito del proveedor
   - Actualiza historial del proveedor

**Evidencia:** [Compra.php:completar](file:///c:/Users/Abraham/OneDrive/Universidad/Maestria/Modulo%2011/sistema-ventas/app/Models/Compra.php#L322-L350)

### Caso 5: Alerta de Stock Bajo

**Escenario:** Producto alcanza stock mínimo.

**Implementación:**
```php
// Scope en Producto
public function scopeStockBajo($query)
{
    return $query->whereColumn('stock', '<=', 'stock_minimo');
}

// Accessor
public function getTieneStockBajoAttribute(): bool
{
    return $this->stock <= $this->stock_minimo;
}

// Uso en Dashboard
$productosStockBajo = Producto::stockBajo()->get();
```

---

## 🚀 Instalación y Configuración

### Requisitos
- PHP >= 8.2
- Composer
- Node.js >= 18 & NPM
- PostgreSQL >= 16

### Pasos de Instalación

```bash
# 1. Clonar repositorio
git clone https://github.com/tu-usuario/sistema-ventas.git
cd sistema-ventas

# 2. Instalar dependencias PHP
composer install

# 3. Instalar dependencias JavaScript
npm install

# 4. Configurar entorno
cp .env.example .env
php artisan key:generate

# 5. Configurar base de datos en .env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=sistema_ventas
DB_USERNAME=postgres
DB_PASSWORD=tu_password

# 6. Ejecutar migraciones y seeders
php artisan migrate --seed

# 7. Crear enlace simbólico para imágenes
php artisan storage:link

# 8. Compilar assets
npm run build
# O para desarrollo:
npm run dev

# 9. Iniciar servidor
php artisan serve
```

### Acceso Inicial

Después de ejecutar los seeders, puedes acceder con:

**Usuario Administrador:**
- Email: `admin@sistema.com`
- Password: `password`

---

## 📊 Métricas del Proyecto

### Estadísticas de Código

**Backend (Laravel):**
- Modelos: 12 archivos
- Controladores: 11 controladores API
- Migraciones: 25 archivos
- Seeders: 3 archivos
- Services: 2 servicios

**Frontend (Vue):**
- Componentes: 12 módulos principales
- Componente raíz: App.vue (556 líneas)

**Base de Datos:**
- Tablas principales: 15
- Relaciones: 20+ foreign keys
- Índices: 50+ índices optimizados

### Líneas de Código (Aproximado)

| Componente | Archivos | Líneas |
|------------|----------|--------|
| Modelos | 12 | ~5,000 |
| Controladores | 11 | ~4,000 |
| Migraciones | 25 | ~2,500 |
| Frontend Vue | 12 | ~8,000 |
| **Total** | **60+** | **~20,000** |

---

## 🎓 Conclusiones

### Fortalezas del Sistema

1. **Arquitectura Sólida**: Separación clara entre backend y frontend con API RESTful
2. **Seguridad Robusta**: RBAC completo con Laravel Sanctum
3. **Integridad de Datos**: Uso extensivo de transacciones y validaciones
4. **Trazabilidad**: Sistema de auditoría completo
5. **Escalabilidad**: Estructura modular y uso de mejores prácticas
6. **Mantenibilidad**: Código bien documentado y organizado
7. **UX Moderna**: SPA con Vue 3 y diseño responsivo

### Funcionalidades Clave

- ✅ Control completo de inventario con alertas
- ✅ Gestión de ventas con múltiples tipos de pago
- ✅ Sistema de crédito para clientes y proveedores
- ✅ Punto de venta (POS) funcional
- ✅ Reportes en PDF
- ✅ Dashboard con métricas en tiempo real
- ✅ RBAC con permisos granulares
- ✅ Auditoría de operaciones
- ✅ Responsive design

### Casos de Uso Cubiertos

El sistema cubre completamente los siguientes escenarios de negocio:

1. **Gestión de Inventario**: Productos, categorías, stock, alertas
2. **Ventas**: Contado, crédito, múltiples productos, descuentos, impuestos
3. **Compras**: Reabastecimiento de stock, gestión de proveedores
4. **Finanzas**: Control de crédito, cuentas por cobrar/pagar
5. **Reportes**: Análisis de ventas, inventario, clientes
6. **Administración**: Usuarios, roles, permisos, auditoría

---

## 📚 Referencias de Código

### Modelos Principales
- [Producto.php](file:///c:/Users/Abraham/OneDrive/Universidad/Maestria/Modulo%2011/sistema-ventas/app/Models/Producto.php)
- [Venta.php](file:///c:/Users/Abraham/OneDrive/Universidad/Maestria/Modulo%2011/sistema-ventas/app/Models/Venta.php)
- [Compra.php](file:///c:/Users/Abraham/OneDrive/Universidad/Maestria/Modulo%2011/sistema-ventas/app/Models/Compra.php)
- [Cliente.php](file:///c:/Users/Abraham/OneDrive/Universidad/Maestria/Modulo%2011/sistema-ventas/app/Models/Cliente.php)
- [Proveedor.php](file:///c:/Users/Abraham/OneDrive/Universidad/Maestria/Modulo%2011/sistema-ventas/app/Models/Proveedor.php)
- [User.php](file:///c:/Users/Abraham/OneDrive/Universidad/Maestria/Modulo%2011/sistema-ventas/app/Models/User.php)
- [Rol.php](file:///c:/Users/Abraham/OneDrive/Universidad/Maestria/Modulo%2011/sistema-ventas/app/Models/Rol.php)

### Controladores API
- [VentaController.php](file:///c:/Users/Abraham/OneDrive/Universidad/Maestria/Modulo%2011/sistema-ventas/app/Http/Controllers/Api/VentaController.php)
- [ProductoController.php](file:///c:/Users/Abraham/OneDrive/Universidad/Maestria/Modulo%2011/sistema-ventas/app/Http/Controllers/Api/ProductoController.php)
- [ClienteController.php](file:///c:/Users/Abraham/OneDrive/Universidad/Maestria/Modulo%2011/sistema-ventas/app/Http/Controllers/Api/ClienteController.php)

### Frontend
- [App.vue](file:///c:/Users/Abraham/OneDrive/Universidad/Maestria/Modulo%2011/sistema-ventas/resources/js/App.vue)

### Configuración
- [routes/api.php](file:///c:/Users/Abraham/OneDrive/Universidad/Maestria/Modulo%2011/sistema-ventas/routes/api.php)
- [composer.json](file:///c:/Users/Abraham/OneDrive/Universidad/Maestria/Modulo%2011/sistema-ventas/composer.json)
- [package.json](file:///c:/Users/Abraham/OneDrive/Universidad/Maestria/Modulo%2011/sistema-ventas/package.json)

---

**Documento generado el:** 2026-01-11  
**Versión del sistema:** 1.0  
**Framework:** Laravel 12 + Vue 3  
**Base de datos:** PostgreSQL 16
