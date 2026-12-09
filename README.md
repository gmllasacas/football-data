# Football Data Platform

![PHP](https://img.shields.io/badge/PHP-8.5-777BB4?style=flat&logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?style=flat&logo=laravel&logoColor=white)
![Passport](https://img.shields.io/badge/Passport-OAuth2-FF2D20?style=flat&logo=laravel&logoColor=white)
![SQLite](https://img.shields.io/badge/SQLite-Eloquent-003B57?style=flat&logo=sqlite&logoColor=white)
![Redis](https://img.shields.io/badge/Redis-Cache%20%26%20Queue-DC382D?style=flat&logo=redis&logoColor=white)
![Vue.js](https://img.shields.io/badge/Vue.js-3-4FC08D?style=flat&logo=vuedotjs&logoColor=white)
![TypeScript](https://img.shields.io/badge/TypeScript-Strict-3178C6?style=flat&logo=typescript&logoColor=white)
![Vuetify](https://img.shields.io/badge/Vuetify-UI-1867C0?style=flat&logo=vuetify&logoColor=white)
![Pinia](https://img.shields.io/badge/Pinia-State-FFD859?style=flat&logo=pinia&logoColor=black)
![CASL](https://img.shields.io/badge/CASL-ACL-1E88E5?style=flat)
![Pest](https://img.shields.io/badge/Pest-Testing-F28D1A?style=flat)
![Vitest](https://img.shields.io/badge/Vitest-Unit-6E9F18?style=flat&logo=vitest&logoColor=white)
![Playwright](https://img.shields.io/badge/Playwright-E2E-2EAD33?style=flat&logo=playwright&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?style=flat&logo=docker&logoColor=white)
![GitHub Actions](https://img.shields.io/badge/GitHub%20Actions-CI-2088FF?style=flat&logo=githubactions&logoColor=white)

Plataforma interna para consultar competiciones, equipos y jugadores de fútbol desde `football-data.org` conservando copia local en base de datos, con autenticación OAuth2 mediante Laravel Passport, control de acceso basado en roles y permisos (ACL + CASL) y manejo resiliente del límite de 10 peticiones por minuto.

---

## 1. Stack Tecnológico

- **Backend (`backend/`):** PHP 8.5, Laravel 13, Laravel Passport (`v13`), Eloquent ORM con SQLite, Redis (`predis/predis` para caché, rate limiting y colas), Pest (`Unit`, `Feature`, `Acceptance`) y Laravel Pint.
- **Frontend (`frontend/`):** Vue 3 (Composition API + `<script setup lang="ts">`), TypeScript, Vuetify, Vue Router, Pinia, Axios, CASL (`@casl/ability`, `@casl/vue`), ESLint, Vitest y Playwright.
- **Infraestructura y CI:** Docker (`compose.yml` con Nginx, PHP-FPM 8.5, Queue Worker, Redis y Frontend) y GitHub Actions (`.github/workflows/ci.yml`).
- **Documentación (`docs/`):** Diagramas de arquitectura, secuencia UML de importación/colas y modelo entidad-relación en formato `.svg` y fuente editable Mermaid `.mmd`.

---

## 2. Cómo Ejecutar el Proyecto

### Opción A: Con Docker (un solo comando)

Requisitos: Docker Desktop / Docker Engine con `docker compose`.

1. *(Opcional)* Si deseas consultar la API real de `football-data.org` en lugar del modo `mock` por defecto, crea un `.env` en la raíz a partir de `.env.example` y coloca tu token:
   ```bash
   cp .env.example .env
   # Edita .env:
   # FOOTBALL_DATA_MODE=live
   # FOOTBALL_DATA_TOKEN=tu_token_aqui
   ```
2. Levanta todo el stack (Redis, PHP-FPM 8.5, migraciones/seeders/Passport automáticos, Queue Worker, Nginx API y SPA Frontend):
   ```bash
   docker compose up --build
   ```
3. Accede a la aplicación:
   - **Frontend SPA:** `http://localhost:5173`
   - **Backend API:** `http://localhost:8000`

### Opción B: Ejecución local directa (sin Docker)

Requisitos: **PHP 8.5** (con `pdo_sqlite`, `sqlite3`, `openssl`, `mbstring`, `zip`), **Composer 2**, **Node.js 24+** y un servidor **Redis** activo en `127.0.0.1:6379`.

#### 1) Backend (`backend/`)
```bash
cd backend
composer install
cp .env.example .env
```
En Windows PowerShell usa `Copy-Item .env.example .env` y crea el archivo SQLite si no existe:
```bash
touch database/database.sqlite   # PowerShell: New-Item -ItemType File database/database.sqlite -Force
php artisan key:generate
php artisan passport:keys
php artisan migrate --seed
php artisan app:ensure-passport-client
```
Para usar tu token real de `football-data.org`, edita `backend/.env`:
```env
FOOTBALL_DATA_MODE=live
FOOTBALL_DATA_TOKEN=tu_token_aqui
```
Inicia la API y el worker de colas en dos terminales:
```bash
php artisan serve --port=8000
php artisan queue:work redis --tries=5
```

#### 2) Frontend (`frontend/`)
```bash
cd frontend
npm install
cp .env.example .env
npm run dev -- --port 5173
```
Abre `http://localhost:5173` en tu navegador.

---

## 3. Usuarios de Prueba

Los seeders (`PermissionSeeder`, `RoleSeeder`, `UserSeeder`) crean de forma idempotente dos roles de sistema y dos usuarios iniciales:

| Rol | Correo | Contraseña | Alcance |
| --- | --- | --- | --- |
| Administrador (`admin`) | `admin@football.local` | `Admin123!` | Acceso total: consulta, importación/refresco de ligas y gestión de usuarios, roles y permisos |
| Solo consulta (`viewer`) | `viewer@football.local` | `Viewer123!` | Solo lectura (`read`) sobre competiciones, equipos y jugadores ya guardados; recibe `403` si intenta importar o administrar ACL |

---

## 4. Contrato del API y Seguridad

Todas las rutas se exponen **sin prefijo `/api`** (`apiPrefix: ''` en `backend/bootstrap/app.php`), protegidas por `auth:api` (Laravel Passport) y `active.user` salvo `POST /auth/login`.

- **Autenticación:** `POST /auth/login`, `POST /auth/logout` (revoca el token actual y su refresh token en Passport), `GET /auth/me` (devuelve perfil, rol y arreglo `abilities` en formato CASL). Si un usuario está desactivado (`is_active = false`), el login y cualquier petición posterior se rechazan con `403 USER_INACTIVE` y al desactivarlo se revocan sus tokens activos.
- **Endpoints obligatorios de negocio:**
  - `GET /competitions` - Lista competiciones (caché TTL en Redis, filtros `search`, `type`, `area`, `imported_only`, `?refresh=true`).
  - `GET /competitions/{competition_id}` - `{competition_id}` usa el código de liga (`PL`, `PD`, `CL`, etc.). Importa y persiste equipos y jugadores en relación N:M sin duplicados.
  - `GET /team` - Listado paginado de equipos guardados (`search`, `competition_code`, ordenamiento).
  - `GET /team/{team_id}` - Detalle del equipo, competiciones y plantilla (`position`, `shirt_number`).
  - `GET /players` - Listado paginado de jugadores guardados (`search`, `team_id`, `competition_code`, `position`, `nationality`).
  - `GET /competitions/{competition_id}/import-status` - Estado del job de importación en cola (`queued`, `processing`, `completed`, `failed`).
- **Administración ACL:** CRUD sobre `/users` (incluye `PATCH /users/{id}/status` y `PATCH /users/{id}/role`), `/roles` (incluye `PUT /roles/{id}/permissions`) y `GET /permissions`.
- **Formato uniforme de error JSON:** todas las excepciones responden `{ "success": false, "error": { "code", "message", "details", "meta" } }` con los códigos HTTP correspondientes (`401`, `403`, `404`, `422`, `429` con `Retry-After`, `502`/`503`).

---

## 5. Decisiones de Arquitectura

Se eligió **Arquitectura Hexagonal (Ports & Adapters)** combinada con **DDD táctico**, **CQRS ligero** (`Application/Commands` y `Application/Queries`) y **Arquitectura Orientada a Eventos (EDA)**.

| Enfoque evaluado | Ventajas | Desventajas | Decisión |
| --- | --- | --- | --- |
| Capas simples de Laravel (Controller -> Service -> Model) | Rápida de arrancar en proyectos CRUD triviales | Acopla el dominio a Eloquent y al cliente HTTP de `football-data.org`; dificulta probar el rate limiter y alternar mocks sin tocar lógica de negocio | Descartada |
| Clean Architecture estricta (4 anillos + mappers completos por capa) | Desacoplamiento total del framework | Mayor boilerplate de DTOs y mapeos para un dominio acotado (~7 entidades) | Descartada por sobredimensión |
| **Arquitectura Hexagonal + CQRS ligero + EDA** | Aísla `football-data.org` (`FootballDataGatewayInterface`) y Redis (`RateLimiterInterface`) detrás de puertos, separa lecturas de comandos mutadores, y desacopla efectos secundarios mediante eventos (`UserDeactivated`, `CompetitionImported`, `CompetitionImportQueued`) manteniendo controladores delgados, Form Requests y Resources | Requiere disciplina en contratos e inyección en `HexagonalServiceProvider` | **Elegida** |

---

## 6. Manejo del Límite de 10 Peticiones por Minuto (`football-data.org`)

El plan gratuito de `football-data.org` permite 10 peticiones por minuto. Para garantizar disponibilidad, consistencia y resiliencia:

1. **Independencia de datos locales:** Una vez importada una liga mediante `GET /competitions/{code}`, todas las consultas posteriores a `GET /competitions/{code}` (sin `?refresh=true`), `GET /team`, `GET /team/{id}` y `GET /players` se resuelven directamente contra SQLite sin consumir cuota externa.
2. **Caché con TTL en Redis:** `GET /competitions` guarda la sincronización del catálogo en Redis (`FOOTBALL_DATA_COMPETITIONS_TTL=1800` segundos) y persiste metadatos base en SQLite.
3. **Persistencia N:M idempotente:** Los equipos participan en múltiples competiciones (`competition_team`) y los jugadores en múltiples equipos (`team_player`, por ejemplo club y selección), usando `updateOrCreate` y `syncWithoutDetaching` dentro de una transacción para evitar duplicados al re-importar una liga.
4. **Rate Limiter atómico en Redis + Cola (`ImportCompetitionJob`):** `RedisFootballDataRateLimiter` controla atómicamente el cupo de 10 peticiones por ventana de 60 segundos:
   - Si **hay cupo**, importa la liga y responde `200 OK`.
   - Si **se agotó el cupo**:
     - Registra el trabajo en `import_jobs` (`status = queued`) y despacha `ImportCompetitionJob` en la cola Redis con retraso `retry_after` (el worker lo reintenta automáticamente al liberarse la ventana).
     - Si ya existe copia local (caso `?refresh=true`), devuelve `200 OK` con `meta.source = "database_fallback"` y `meta.refresh_queued = true`.
     - Si no existe copia local, devuelve `429 Too Many Requests` con header `Retry-After` y `error.meta.queued = true`; el frontend realiza polling sobre `/competitions/{code}/import-status` y notifica al completarse.
   - Si `football-data.org` falla (`5xx` o timeout), responde `200 database_fallback` si hay copia local, o `502`/`503` si no la hay.

---

## 7. Diagramas de Arquitectura y Modelo de Datos

### Arquitectura General
Muestra la comunicación entre la SPA Vue 3 (Pinia + Vuetify + CASL), la API Laravel 13 sin `/api`, la autenticación con Passport, el almacenamiento local en SQLite, Redis (caché, rate limiter de 10 req/min y cola) y la integración desacoplada con `football-data.org`.
Fuente editable: [docs/architecture.mmd](./docs/architecture.mmd)

![Diagrama de Arquitectura](./docs/architecture.svg)

### Flujo de Importación, Rate Limit y Colas (Secuencia UML)
Detalla el flujo completo de `GET /competitions/{competition_id}`: consulta local sin consumo de cuota, validación de permiso `import:Competition` (`403` para `viewer`), adquisición de cupo en Redis (`10 req/min`), persistencia N:M sin duplicados, encolado de `ImportCompetitionJob` con respuesta `429` + `Retry-After` al agotarse el cupo y fallback ante fallos externos.
Fuente editable: [docs/import-flow.mmd](./docs/import-flow.mmd)

![Diagrama de Secuencia de Importación](./docs/import-flow.svg)

### Modelo de Datos (ER)
Describe las tablas ACL (`roles`, `permissions`, `permission_role`, `users` con rol simple y `oauth_access_tokens` de Passport) junto al modelo futbolístico N:M (`competitions`, `competition_team`, `teams`, `team_player`, `players`) y la tabla de trazabilidad `import_jobs`.
Fuente editable: [docs/data-model.mmd](./docs/data-model.mmd)

![Modelo de Datos](./docs/data-model.svg)

---

## 8. Pruebas Automáticas y Calidad

### Backend (`backend/`)
Las pruebas fuerzan `FOOTBALL_DATA_MODE=mock` en `phpunit.xml` para ejecutarse de forma determinista sin consumir tu cuota real:
```bash
cd backend
./vendor/bin/pint --test
./vendor/bin/pest
```
Incluye suites `tests/Unit`, `tests/Feature` y `tests/Acceptance`.

### Frontend (`frontend/`)
```bash
cd frontend
npm run lint
npm run type-check
npm run test:unit
npm run build
npm run test:e2e
```

---

## 9. Resumen de Cumplimiento (Obligatorios y Opcionales)

### Requisitos Obligatorios

| ID | Requisito | Estado | Implementación |
| --- | --- | --- | --- |
| B1 | Autenticación con Laravel Passport (login, token, logout, rutas protegidas, contraseñas con hash) | ✓ | `AuthController`, `PassportTokenService`, `EnsureUserIsActive` y `routes/api.php` |
| B2 | Usuarios, roles y permisos (ACL) evaluados en servidor, formato CASL y seeders (`admin`, `viewer`) | ✓ | `User/Role/PermissionController`, `CaslAbilityMapper`, `CheckAbility` y `database/seeders/` |
| B3 | Los 5 endpoints exactos (`/competitions`, `/competitions/{competition_id}`, `/team`, `/team/{team_id}`, `/players`) | ✓ | `apiPrefix: ''` en `bootstrap/app.php` y `routes/api.php` |
| B4 | Datos locales con Eloquent sin SQL manual, jugador con nombre/posición/dorsal y sin duplicados | ✓ | Migraciones, modelos Eloquent y pivote N:M `team_player` (`ImportCompetitionHandler`) |
| B5 | Consumo de `football-data.org`, límite de 10 req/min, independencia local y token en `.env` | ✓ | `Mock/HttpFootballDataGateway`, `RedisFootballDataRateLimiter` y caché/fallback en `Application/Queries/` |
| B6 | Respuestas JSON uniformes ante errores (`401`, `403`, `404`, `422`, `429`, `502`/`503`) | ✓ | Handler global en `bootstrap/app.php`, `ApiResponse` y `Domain/Exceptions/` |
| B7 | Controladores delgados, lógica en clases dedicadas, Form Requests, Resources y cliente externo aislado | ✓ | `Http/` (`Requests`, `Resources`), `Application/` y `Infrastructure/External/FootballData/` |
| F1 | SPA con Vue 3 + Vue Router, responsive en móvil y escritorio | ✓ | `frontend/src/router/`, `MainLayout.vue` y Vuetify |
| F2 | Login contra API y mensajes claros ante sesión vencida o falta de permiso | ✓ | `LoginView.vue`, `ForbiddenView.vue` e interceptores en `src/services/http.ts` |
| F3 | Pantallas de ligas, importación, listado y detalle de equipos y jugadores | ✓ | Vistas `Competitions*`, `Teams*` y `PlayersView` en `frontend/src/views/` |
| F4 | Pantallas de gestión de usuarios, roles y permisos según permisos del usuario | ✓ | `UsersAdminView.vue` y `RolesAdminView.vue` protegidas con CASL |
| F5 | Estados de carga, listas vacías, errores claros (`429`/fallo externo), búsqueda, filtros y paginación | ✓ | `frontend/src/components/common/` (`AppDataTable`, `ErrorAlert`, `EmptyState`) |
| D1 | Diagrama(s) de arquitectura en `docs/` (imagen + editable) | ✓ | `docs/architecture.svg` + `.mmd`, `import-flow.*` y `data-model.*` |
| D2 | `README.md` ejecutable, decisiones, manejo del límite, diagramas, supuestos y pendientes | ✓ | `README.md` en la raíz del repositorio |

### Requisitos Opcionales

| ID | Requisito | Estado | Implementación |
| --- | --- | --- | --- |
| O1 | DDD (Domain-Driven Design) | ✓ | `backend/app/Domain/` (`Ports/`, `Exceptions/`, `Events/`) |
| O2 | Arquitectura Hexagonal o Clean Architecture | ✓ | Ports & Adapters en `Domain/` + `Infrastructure/` (`HexagonalServiceProvider`) |
| O3 | CQRS | ✓ | `Application/Commands/` y `Application/Queries/` |
| O4 | Arquitectura orientada a eventos (EDA) | ✓ | Eventos en `Domain/Events/` y listeners en `Application/Listeners/` |
| O5 | Decisión de arquitectura argumentada en `README.md` | ✓ | Sección `5. Decisiones de Arquitectura` |
| O6 | SOLID y Clean Code | ✓ | Puertos segregados, DI en constructor y helpers compartidos (`PermissionChecker`, `ApiResponse`) |
| O7 | Pruebas unitarias | ✓ | `backend/tests/Unit/` (Pest) y `frontend/tests/unit/` (Vitest) |
| O8 | Pruebas de integración | ✓ | `backend/tests/Feature/` (Pest con SQLite y Passport) |
| O9 | Pruebas de aceptación | ✓ | `backend/tests/Acceptance/` y `frontend/e2e/` (Playwright) |
| O10 | TDD | ✓ | Pruebas escritas antes del código en `backend/tests/` y `frontend/tests/unit/` |
| O11 | Pipelines de CI | ✓ | `.github/workflows/ci.yml` (`backend`, `frontend`, `e2e`) |
| O12 | Vuetify | ✓ | `frontend/src/plugins/vuetify.ts` |
| O13 | Pinia | ✓ | Stores tipados en `frontend/src/stores/` |
| O14 | Composition API y TypeScript | ✓ | `<script setup lang="ts">`, `tsconfig.app.json` y `src/types/api.ts` |
| O15 | Componentes reutilizables | ✓ | `frontend/src/components/common/` |
| O16 | ACL con CASL | ✓ | `@casl/ability` + `@casl/vue` en `defineAbility.ts`, router y vistas |
| O17 | Docker (`compose.yml`) | ✓ | `compose.yml`, `backend/Dockerfile`, `frontend/Dockerfile` y configs Nginx |
| O18 | Colas con Jobs, Listeners y Events | ✓ | `ImportCompetitionJob`, tabla `import_jobs`, `LogFootballDomainEvents` y `queue:work redis` |
| O19 | Modelo de datos y diagramas UML | ✓ | `docs/data-model.*` (ER) y `docs/import-flow.*` (secuencia UML) |

---

## 10. Supuestos

### Supuestos tomados
1. **Motor de base de datos:** Se eligió **SQLite** con Eloquent ORM (sin SQL manual) por simplicidad de despliegue y portabilidad local/Docker.
2. **Identificador `{competition_id}`:** Se utiliza el **código alfanumérico oficial** de `football-data.org` (`PL`, `PD`, `CL`, etc.), normalizado a mayúsculas en el servidor.
3. **Relación Equipo–Jugador:** Modelada como **N:M** (`team_player`) para soportar jugadores presentes tanto en club como en selección nacional sin duplicar registros en `players`.
4. **Control de acceso:** Cada usuario tiene un **rol simple** (`role_id`) cuyos permisos granulares se evalúan en el backend y se entregan al frontend en formato **CASL**; el rol `viewer` es estrictamente de solo lectura sobre datos locales y no puede disparar peticiones externas.
5. **Modo de desarrollo sin token:** `FOOTBALL_DATA_MODE=mock` por defecto para desarrollar y evaluar sin exponer credenciales; cambiar a `live` con `FOOTBALL_DATA_TOKEN` en `.env` activa el cliente real v4.