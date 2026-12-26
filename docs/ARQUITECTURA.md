# Arquitectura de FestiFondo

Cómo está construido el proyecto hoy y qué reglas se siguen al trabajar en él.
Las reglas obligatorias para crear módulos, migraciones y nombres están en [CLAUDE.md](../CLAUDE.md);
el funcionamiento de negocio (cuotas, mora, pagos, Amigo Secreto) está en el [README](../README.md).
Este documento resume la forma de trabajo y, sobre todo, el estado real del front-end.

---

## 1. Visión general

FestiFondo es una aplicación web para administrar un fondo de ahorro colaborativo:
miembros, campañas de recaudación, cuotas mensuales, multas por mora, pagos, gastos,
presupuestos, devoluciones, reportes y un juego de Amigo Secreto.

| Capa            | Tecnología                                                     |
|-----------------|----------------------------------------------------------------|
| Back-end        | Laravel 13, PHP 8.3+ (producción corre en 8.4)                  |
| Front-end       | Blade + CSS con variables (Tailwind CSS 4 instalado, uso parcial) |
| Bundler         | Vite 7                                                         |
| Base de datos   | PostgreSQL (local y producción)                                |
| Autoload        | `Src\` → `src/`                                                |
| Tests           | PHPUnit (Unit + Feature)                                       |

```
Navegador ──HTTP──▶ routes/web.php del módulo ──▶ Controller ──▶ Service ──▶ UseCase
                                                     │                          │
                                                     │                          ▼
                                                     │             RepositoryInterface (Domain)
                                                     │                          │
                                                     │                          ▼
                                                     │             EloquentRepository (Infrastructure) ──▶ PostgreSQL
                                                     ▼
                                    view('{Modulo}.vista') ──▶ resources/views/{Modulo}/vista.blade.php
```

---

## 2. Back-end: DDD por módulos

Cada módulo vive en `src/{Modulo}/` con tres capas:

| Capa             | Contiene                                                         | Regla clave                                   |
|------------------|------------------------------------------------------------------|-----------------------------------------------|
| `Domain`         | Entidades (POPO), excepciones, interfaces de repositorio          | Sin `use Illuminate\...`                      |
| `Application`    | DTOs, UseCases (uno por acción), Service (fachada)                | Un use case hace una sola cosa                |
| `Infrastructure` | Controllers, Requests, Policies, rutas, Providers, repos Eloquent | Solo aquí se toca Laravel/Eloquent            |

### Módulos actuales

| Módulo          | Prefijo de rutas                 | Qué hace                                                           |
|-----------------|----------------------------------|--------------------------------------------------------------------|
| `Auth`          | `/login`, `/logout`              | Inicio y cierre de sesión                                          |
| `Dashboard`     | `/`, `/dashboard`, `/transparencia/{uuid}` | Inicio con datos reales, dashboard privado y página pública de transparencia |
| `Members`       | `v1/financial/members`           | Alta, edición, activación y baja de miembros                       |
| `Campaigns`     | `v1/financial/campaigns`         | Campañas, inscripción de miembros, gastos, presupuestos, devoluciones |
| `FundRaising`   | `v1/financial/fund-raising`      | Proceso de cobros y multas (vista previa, guardado, revertir)      |
| `Transactions`  | `v1/financial/transactions`      | Registro y aplicación de pagos                                     |
| `FundTransfers` | `v1/financial/fund-transfers`    | Transferencias de fondos                                           |
| `Reports`       | `v1/reports`                     | Reporte de transacciones                                           |
| `Games`         | `v1/games/secret-santa`          | Amigo Secreto: sorteo, exclusiones, enlaces privados de revelación |
| `Shared`        | —                                | `BaseController` común                                             |

Cada módulo tiene su `{Modulo}ServiceProvider`, que carga sus rutas en `boot()` y registra los
bindings interface → implementación en `register()`. Todos están registrados en
[bootstrap/app.php](../bootstrap/app.php) dentro de `->withProviders([...])`.

### Rutas públicas vs privadas
- Públicas: `/`, `/login`, `/logout`, `/up`, `/run-seeds` (protegida por `SEED_TOKEN`),
  `/transparencia/{uuid}` y las páginas del Amigo Secreto para participantes (`/v1/games/secret-santa/r/{token}`).
- Todo lo demás lleva `->middleware(['web', 'auth'])`.

### Base de datos
- Toda tabla nueva lleva `id` → `oid` (IDENTITY) → `uuid` (pgcrypto) → `status` (boolean, default true) → resto.
- Son tres migraciones separadas por tabla (ver CLAUDE.md). Nunca se colapsan.
- Hoy hay 30 tablas y 98 migraciones.

### Tests
- `tests/Unit/` → entidades, DTOs y use cases (sin base de datos).
- `tests/Feature/` → flujos HTTP por módulo (Campaigns, FundRaising, Dashboard, Games).
- Antes de subir cambios: `php artisan test`.

---

## 3. Front-end: estado real

Esta sección describe cómo están hechas las vistas **hoy**. Es la base para el trabajo de
diseño responsive (ver [PLAN.md](PLAN.md)).

### 3.1 Organización de vistas

```
resources/views/
├── welcome.blade.php
├── {Modulo}/                     ← index, create, edit, show (mismo nombre que en src/)
├── components/
│   ├── layout/                   ← document, app (layouts) + app-header, app-nav, app-sidebar,
│   │                                header, sidebar, main, footer (piezas)
│   ├── ui/                       ← alert, avatar, badge, breadcrumb, button, card, dropdown,
│   │                                modal, pagination, spinner, table
│   ├── form/                     ← input, select, textarea, checkbox
│   └── dash/                     ← kpi, member-table, styles (Dashboard)
resources/css/
├── app.css                       ← ÚNICA entrada de Vite: importa todo lo de abajo + Tailwind 4
├── colors.css                    ← ÚNICO lugar donde se definen colores (tokens --color-*, sombras, radios)
├── base.css                      ← estilos globales de elementos (html, body, botones)
├── layout.css                    ← esqueleto: header, sidebar / menú móvil, contenido (con sus @media)
├── navigation.css                ← menú desplegable del header y enlaces de la sidebar
└── responsive.css                ← utilidades ff- genéricas que cambian con el ancho (fases 2–3)
resources/js/
└── app.js                        ← JS común: menú desplegable y menú lateral (atributos data-ff-*)
config/
└── navigation.php                ← ÚNICA definición del menú (secciones, enlaces, quién los ve)
src/Shared/Infrastructure/Navigation/
└── Menu.php                      ← lee config/navigation.php, filtra por sesión y marca el activo
```

### Navegación

| Ancho        | Header                                   | Sidebar                                                    |
|--------------|------------------------------------------|------------------------------------------------------------|
| < 640px      | ☰ · logo · Salir                          | Panel deslizable con el menú completo (Inicio + todas las secciones) |
| 640–1023px   | ☰ · logo · Dashboard · Salir              | Igual que arriba                                           |
| ≥ 1024px     | logo · menú desplegable · Dashboard · Salir | Columna fija de 240px con la sección de la página actual |

El menú se define **solo** en `config/navigation.php`. Para agregar un módulo al menú se agrega
ahí y aparece en el desplegable, en la sidebar y en el menú móvil. `'auth' => true` lo oculta a
invitados y `'sidebar' => false` lo saca de la sidebar de escritorio (caso de Reportes).

### 3.2 Cómo se arma una página

Ninguna vista escribe su propio `<!DOCTYPE>`, `<head>` ni `@vite`. Hay dos layouts reutilizables:

| Layout                 | Para qué                                     | Lo usan |
|------------------------|----------------------------------------------|---------|
| `<x-layout.app>`       | Páginas internas: header + sidebar + contenido + footer | 18 vistas |
| `<x-layout.document>`  | Páginas sin menú: login, registro, enlaces públicos      | 6 vistas  |

`<x-layout.app>` usa internamente `<x-layout.document>`, que es el único archivo que arma el
HTML, carga Vite y define `<meta>` comunes.

```blade
<x-layout.app>
    <x-slot:title>Miembros — FestiFondo</x-slot:title>
    <x-slot:head>
        <style> /* solo estilos propios de esta página, sin colores sueltos */ </style>
    </x-slot:head>

    ...contenido principal...

    <x-slot:after>
        {{-- modales, toasts, overlays y <script> de la página --}}
    </x-slot:after>
</x-layout.app>
```

```blade
<x-layout.document class="min-h-screen flex items-center justify-center">
    <x-slot:title>Iniciar sesión — FestiFondo</x-slot:title>
    ...
</x-layout.document>
```

Los atributos de `<x-layout.document>` (`class`, `style`) van al `<body>`. Para una página sin
menú que quiera header/footer apilados, usar `class="ff-app"`.

### 3.3 Estilos

| Aspecto                    | Situación actual                                                                 |
|----------------------------|----------------------------------------------------------------------------------|
| Colores                    | **Solo** en `colors.css`. Vistas, componentes y JS usan `var(--color-...)`; no hay `#hex` ni `rgba()` sueltos |
| Carga de estilos           | Todas las páginas cargan `app.css` a través de `<x-layout.document>`             |
| Tailwind                   | Disponible en todas las páginas (reset + utilidades). Hoy solo `Auth/login` y `Auth/register` usan clases utilitarias |
| Forma de aplicar estilos   | Mayormente **estilos en línea** (`style="..."`) y `<style>` por vista; lo que deba cambiar con el ancho se mueve a clases `ff-` |
| Clases propias             | Prefijo `ff-` para clases compartidas (`ff-app`, `ff-shell`, `ff-nav`, `ff-dropdown`, …); clases locales por página (`cards-row`, `toast`, …) |
| Interacción                | Común (menús): `resources/js/app.js` con atributos `data-ff-*`. Por página: `<script>` en el slot `after` (sin framework), `fetch` + JSON |

**Orden de prioridad del CSS** (de menor a mayor): reset de Tailwind → `base.css` →
`layout.css` / `responsive.css` → utilidades de Tailwind → `<style>` de cada vista → `style="..."`.
Por eso `base.css` y `layout.css` van dentro de `@layer`: cualquier estilo propio de una vista
les gana sin necesidad de `!important`.

**Colores nuevos:** se agregan a `colors.css` con un nombre que diga para qué sirven
(`--color-whatsapp`, `--color-backdrop`, …) y se usan con `var()`. En JavaScript también:
`el.style.background = 'var(--color-success)'`. En SVG, `setAttribute('stroke', …)` no acepta
`var()`; usar `el.style.stroke`.

### 3.4 Situación responsive

- Todas las vistas tienen `<meta name="viewport" content="width=device-width, initial-scale=1.0">` (lo pone `<x-layout.document>`).
- Hay `@media` solo en 5 lugares: `Campaigns/show`, `FundRaising/show`, `Games/secret-santa`,
  `components/dash/styles` y `Games/secret-santa-reveal` (este último solo para reducir animaciones).
- Los estilos en línea **no admiten media queries**: todo lo que deba cambiar según el ancho
  tiene que pasar a una clase en `responsive.css`.
- Resuelto en la Fase 1: header con ☰, sidebar deslizable y padding del contenido según el ancho.
- Puntos que todavía rompen en pantallas chicas (Fases 2 y 3):
  - 43 usos de `grid-template-columns` con columnas fijas que no se reacomodan.
  - 11 tablas; `x-ui.table` ya tiene `overflow-x: auto`, pero las tablas escritas a mano no siempre.
  - Modales con ancho fijo.
  - `Campaigns/show` es la vista más grande (~1.550 líneas) y la más usada.

---

## 4. Forma de trabajo

### Flujo de un cambio
1. Leer la regla aplicable en CLAUDE.md (módulo, migración, nombres).
2. Back-end: Domain → Application → Infrastructure, en ese orden.
3. Vista en `resources/views/{Modulo}/`.
4. Tests en `tests/Unit` y/o `tests/Feature`.
5. `php artisan test` y revisión en el navegador.
6. Commit con prefijo convencional (`feat:`, `fix:`, `refactor:`, `test:`, `chore:`), en inglés.
7. Anotar el cambio en [BITACORA.md](BITACORA.md).

### Front compilado
- `npm run build` genera `public/build/` (está en `.gitignore`).
- `node_modules` nunca se sube al servidor.

---

## 5. Despliegue

### Producción actual: alwaysdata (desde 2026-12-26)

| Elemento          | Configuración                                                            |
|-------------------|--------------------------------------------------------------------------|
| Plan              | Cloud público gratuito: 200 MB de disco, 3 GB de RAM                     |
| Sitio             | Tipo PHP, versión 8.4, raíz `~/festifondo/public/`                       |
| PHP por SSH       | 8.4, vía `PATH=/usr/alwaysdata/php/8.4.x/bin:$PATH` en `~/.bashrc`       |
| Base de datos     | PostgreSQL 16 en `postgresql-<cuenta>.alwaysdata.net`                    |
| Código            | `git clone` del repositorio en `~/festifondo`                            |
| Dependencias PHP  | `vendor` de producción (`--no-dev`) armado en local y subido como `vendor.tar.gz` |
| Front             | `public/build` compilado en local y subido por `scp`                     |
| Logs              | `LOG_CHANNEL=daily` → `storage/logs/`                                    |

**Restricción importante de disco:** `composer install` en el servidor supera los 200 MB
(caché de zips + descompresión temporal). Por eso `vendor` se arma en local:

```powershell
# En local, sobre una copia del proyecto sin vendor/node_modules
composer install --no-dev --optimize-autoloader --no-scripts
tar -czf vendor.tar.gz vendor            # ~4.4 MB comprimido, ~23 MB descomprimido
scp vendor.tar.gz <cuenta>@ssh-<cuenta>.alwaysdata.net:festifondo/
```

```bash
# En el servidor
cd ~/festifondo
rm -rf vendor && tar -xzf vendor.tar.gz && rm vendor.tar.gz
php artisan package:discover
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Actualización habitual (sin cambios de dependencias): `git pull` → `php artisan migrate --force`
→ cachés → volver a subir `public/build` si cambió el front.

### Anterior: Render (Docker)
`Dockerfile`, `start.sh` y `render.yaml` siguen en el repositorio, pero alwaysdata no los usa.
Render usaba PostgreSQL 18; los datos se migraron a alwaysdata el 2026-12-26 (ver bitácora).
