# Bitácora — FestiFondo

Registro cronológico de lo que se hizo en el proyecto, del más reciente al más antiguo.
El plan y los pendientes están en [PLAN.md](PLAN.md).

**Cómo anotar:** una entrada por día de trabajo, con fecha `AAAA-MM-DD`, qué se hizo, por qué
(si no es obvio), decisiones tomadas y problemas encontrados. Nunca escribir contraseñas, tokens
ni datos personales.

---

## 2027-01-01 — Responsive, Fase 4: verificación en navegador (360–1280px)

**Qué se verificó**
- Recorrido completo en navegador sobre servidor local (`127.0.0.1:8000`) en los 5 anchos del plan: `360x800`, `390x844`, `768x1024`, `1024x800` y `1280x800`.
- **19 rutas comprobadas** (3 públicas como invitado: `/`, `/login`, `/v1/games/secret-santa`; y 16 autenticadas/dinámicas: `/`, `/transparencia/{uuid}`, `/dashboard`, campañas `index/create/show/edit`, miembros `index/create/show/edit`, `/v1/financial/fund-raising`, `/v1/financial/fund-transfers`, `/v1/reports`, `/v1/reports/transactions`, `/v1/games/secret-santa`): **0 px de desborde horizontal** en todas las rutas y en los 5 anchos.
- **Pruebas interactivas en `360x800`:** apertura/cierre del menú lateral móvil (`☰`) y modal `+ New Member` (hoja inferior a ancho completo con scroll interno y cierre limpio).
- **Consola:** 0 errores de JavaScript.
- **Tests:** 165/165 pasan; `public/build` compilado con `npm run build`.

**Pendiente (requiere acción manual):** probar en celular real y subir `public/build` a alwaysdata.

## 2027-01-01 — Responsive, Fase 3: adaptación de todas las vistas

**Qué se hizo**
- **Prioridad 1 (públicas / entrada):**
  - `Games/secret-santa-reveal` y `Dashboard/transparency`: paddings y tipografía adaptados en `< 480px`.
  - `Dashboard/home` y `welcome`: grillas de KPI y tarjetas de características migradas a `ff-grid-cards`, tabla de últimos pagos envuelta en `ff-table-wrap`, botones táctiles (`min-height: 40–44px`) y hero compacto en móvil.
  - `Auth/login`: padding `p-6 sm:p-8`, campos táctiles (`min-height: 44px`, `1rem` en móvil) y scroll seguro en pantallas cortas.
- **Prioridad 2 (Campañas):**
  - `Campaigns/index`, `create`, `edit`: cabeceras con `ff-page-head`, estadísticas en `ff-grid-cards`, formularios en `ff-form-grid` (1 col móvil → 2 col `md`), tabla en `ff-table-wrap`, modales tipo hoja inferior con scroll interno y toasts adaptados a ancho móvil.
- **Prioridad 3 (Miembros, Cobros y Amigo Secreto):**
  - `Members/index`, `show`, `create`, `edit`: cabeceras con `ff-page-head`, estadísticas en `ff-grid-cards--3`, filtros apilados en móvil, detalle en 1 columna bajo `lg` (y `.detail-row` en 1 col bajo `sm`), formularios en `ff-form-grid`.
  - `FundRaising/index`, `show`, `create`, `edit`: cabeceras con `ff-page-head`, estadísticas en `ff-grid-cards--3`, filtros flexibles, tablas en `ff-table-wrap`, modales tipo hoja inferior en móvil y formularios en `ff-form-grid`.
  - `Games/secret-santa`: `.grid-2` seguro con `minmax(min(340px, 100%), 1fr)`, selectores y botones táctiles a ancho completo en `< 640px`.
- **Prioridad 4 (Reportes, Dashboard y resto):**
  - `Reports/index` y `Reports/transactions`: tarjetas en `ff-grid-cards--3` / `ff-grid-cards`, barra de filtros apilada con controles táctiles en móvil y tabla con scroll horizontal interno vía `x-ui.table`.
  - `Dashboard/index`: gráfica mensual y tabla de estado de cuenta con `ff-table-wrap` y leyendas de donas flexibles (`min-width: 0`).
  - `FundTransfers/index` y `Auth/register`: tipografía escalable y controles táctiles en móvil.

**Verificación**
- `npm run build` compiló sin errores (`public/build`).
- Tests: 165/165 pasan (`Unit`: 92/92, `Feature`: 73/73).

## 2027-01-01 — Responsive, Fase 2: componentes compartidos

**Qué se hizo**
- **`resources/css/responsive.css`:** se implementaron las clases reutilizables mobile-first con prefijo `ff-` (usando únicamente tokens de `colors.css`):
  - **2.1 Grillas (`ff-grid-cards`, `ff-grid-cards--2`, `ff-grid-cards--3`):** 1 → 2 (`sm`) → 4 (`lg`) columnas con `min-width: 0` en sus hijos; `components/dash/kpi` acepta atributos/clases adicionales y protege el texto contra desborde.
  - **2.2 Formularios (`ff-form-grid`, `ff-form-full`, `ff-field`, `ff-control`, `ff-check`):** 1 columna en celular y 2 desde `md`; campos con alto mínimo táctil (42px) y fuente `1rem` en móvil para evitar zoom automático en iOS, restaurando el estilo original desde `md`. Se actualizaron `form/input`, `form/select`, `form/textarea` y `form/checkbox`.
  - **2.3 Tablas (`ff-table-wrap`, `ff-table-wrap--bordered`, `ff-table`):** contenedor con `overflow-x: auto` y scroll táctil aplicado a `ui/table` y listo para envolver tablas manuales en Fase 3.
  - **2.4 Modales (`ff-modal-*`):** en `< 640px` se comportan como hoja inferior a ancho completo (`max-height: 92dvh`) con scroll interno; desde `sm` quedan centrados con el ancho por tamaño (`sm|md|lg|xl`). Se actualizó `ui/modal` (con `@once` para `openModal`/`closeModal` y atributos ARIA) y se agregó cierre con tecla `Escape` en `resources/js/app.js`.
  - **2.5 Botones (`ff-btn`, variantes/tamaños, `ff-btn-group`):** alto mínimo táctil (40–44px) en celular y grupos con `flex-wrap: wrap`; actualizado `ui/button` sin `onmouseover`/`onmouseout` en línea.
  - **2.6 Cabecera de página (`ff-page-head`, `ff-page-head-main`, `ff-page-head-actions`):** columna en celular y fila con `justify-content: space-between` desde `sm`.
  - **2.7 Paginación y Breadcrumb (`ff-pagination*`, `ff-breadcrumb*`):** `ui/pagination` apila resumen y enlaces táctiles en móvil con `flex-wrap`; `ui/breadcrumb` permite salto de línea y `overflow-wrap: anywhere` para nombres largos.

**Verificación**
- `npm run build` compiló sin errores (`public/build`).
- Tests: 165/165 pasan (`Unit`: 92/92, `Feature`: 73/73).

## 2026-12-26 — Vista de campaña responsive (adelantada de la Fase 3)

Pedido: que en `Campaigns/show` se pueda **pagar cómodo desde el celular** y **ver el historial**.

**Qué se hizo**
- **Miembros:** tarjetas en celular (grilla de 2–3 en tablet) y tabla compacta desde 1200px.
  Buscador sin tildes ("cedeno" encuentra "Cedeño"), filtros Todos / Con deuda / Al día, y los
  que deben primero, de mayor a menor deuda. Botón "💵 Pagar" grande; "Devolver" y "Quitar" pasan
  a un menú "⋯".
- **Pago:** hoja inferior en celular. El monto se escribe con teclado numérico (acepta coma o
  punto) o se elige con montos rápidos (Todo, 1 cuota, Solo la mora, $5, $10, $20). Antes de
  confirmar muestra cómo se reparte (primero mora, después cuotas) y cuánto queda debiendo; el
  botón dice el monto ("Registrar $2.50").
- **Historial:** lista en vez de tabla, con el reparto mora/cuotas de cada pago (el repositorio
  ahora devuelve `applied_to_penalties` / `applied_to_fees`) y un botón "Pagar" dentro.
- **Quitado / simplificado:** indicadores repetidos (Recaudado, En caja y Devuelto aparecían 2–3
  veces); quedan 4 arriba (Recaudado con meta, **Por cobrar** —nuevo—, En caja, Miembros), y
  Apartado/Libre y Gastado/Devuelto en sus secciones. Los 3 botones de WhatsApp pasaron a un menú
  "Compartir". En celular la ruta de navegación se reemplaza por "← Campañas".
- Todo en español. Los nombres y notas se escapan antes de insertarse en el HTML (antes una nota
  con `<` podía romper el historial). Todos los modales: hoja inferior en celular, se cierran
  tocando afuera o con Esc.
- **Layout general:** la sidebar de escritorio ya no se encoge y el contenido tiene `min-width: 0`
  en todos los tamaños. Con eso, a 1024 y 1280px **ninguna página tiene scroll horizontal** (antes
  Dashboard, Campañas, Recaudación y Reportes medían entre 1050 y 1485px); las tablas anchas hacen
  scroll dentro de su recuadro.

**Verificación**
- `campaigns-show` sin scroll horizontal en 360, 768, 1024 y 1280px.
- 20 comprobaciones automáticas en 390px, incluido un pago real de punta a punta (monto con coma,
  monto rápido, reparto, deuda actualizada, historial, devolución, menús dentro de la pantalla).
- Tests 165/165.

## 2026-12-26 — Responsive, Fase 1: estructura móvil

**Qué se hizo**
- **Menú en un solo lugar:** `config/navigation.php` define las secciones y enlaces;
  `Src\Shared\Infrastructure\Navigation\Menu` filtra las secciones privadas para invitados y
  marca los enlaces activos. Antes el menú estaba copiado en `app-nav` y en `app-sidebar`.
- **Header:** botón ☰ bajo 1024px. El menú desplegable se oculta bajo 1024px, el logo se achica
  y "Dashboard" se oculta bajo 640px, porque está en el menú lateral.
- **Sidebar:** bajo 1024px es un panel deslizable (máx. 280px) con fondo oscuro. Muestra el menú
  completo (Inicio + todas las secciones) y se cierra con ✕, tocando el fondo, con Esc, al
  elegir un enlace o al agrandar la ventana. Mientras está abierto bloquea el scroll de la página.
  En escritorio sigue igual: columna de 240px con la sección activa.
- **Contenido:** padding según el ancho y `min-width: 0`, para que las tablas anchas hagan
  scroll dentro de su recuadro y no estiren la página.
- Los estilos en línea del header, la sidebar y el main pasaron a clases (`layout.css` y el nuevo
  `navigation.css`). El JS del menú pasó de un `<script>` en el componente a `resources/js/app.js`,
  con atributos `data-ff-*` en vez de `onclick`.

**Verificación**
- Escritorio idéntico a la Fase 0 (19 páginas + 8 estados interactivos, píxel por píxel).
- 768px: ninguna página con scroll horizontal. 360px: 14/19 páginas sin scroll horizontal; las
  otras 5 se desbordan por contenido de la página (Fases 2 y 3).
- 15 comprobaciones automáticas del menú móvil en 390px: todas OK.
- Tests 165/165.

## 2026-12-26 — Responsive, Fase 0: paleta única y layouts reutilizables

**Qué se hizo**
- **CSS en un solo lugar:** `app.css` es la única entrada de Vite e importa `colors.css`
  (tokens), `base.css` (elementos globales), `layout.css` (`.ff-app`, `.ff-shell`) y
  `responsive.css` (vacío, para las fases siguientes). `base.css` y `layout.css` van en `@layer`
  para que los estilos de cada vista les ganen sin `!important`.
- **Layouts reutilizables:** `<x-layout.document>` (HTML, metas, Vite) y `<x-layout.app>`
  (header + sidebar + main + footer, con slots `title`, `head` y `after`). Las 24 vistas se
  convirtieron: 18 usan `app` y 6 usan `document`. Ninguna vista arma ya su propio
  `<!DOCTYPE>`, `<head>` ni `@vite`.
- **Paleta única:** se borró el bloque `:root` duplicado de 16 vistas (era idéntico a
  `colors.css`). Los 43 colores sueltos (`#fff`, `#25D366`, `rgba(...)`) pasaron a tokens;
  se agregaron `--color-text-on-color`, `--color-error-light`, `--color-whatsapp`,
  `--color-backdrop`, `--color-overlay-strong`, `--color-row-hover`, `--color-focus-ring` y
  `--color-accent-bg`. Hoy no queda ningún `#hex`, `rgba()` ni color con nombre en las vistas.
- En el sorteo del Amigo Secreto, `path.setAttribute('stroke', …)` pasó a `path.style.stroke`
  porque los atributos SVG no aceptan `var()`.
- Se borraron 854 líneas y se agregaron 168 en las vistas.

**Verificación**
- Base de datos PostgreSQL desechable en local (puerto 5434) con los seeders del proyecto, y
  capturas automáticas con Edge headless de 19 páginas más 8 estados interactivos (modales,
  menú, revelación), antes y después.
- Las páginas que ya usaban Vite quedaron idénticas píxel por píxel. Las que no lo usaban ahora
  tienen el reset de Tailwind (interlineado 1.5 y tipografía uniforme en botones y campos).
- Pasar los colores a tokens no cambió ningún píxel.
- Tests: 165/165 antes y después (Unit con SQLite; Feature contra la base desechable).

**Decisión:** se unificó en el reset de Tailwind en vez de mantener los estilos por defecto del
navegador, para que todas las páginas se vean igual que Inicio y Dashboard y para tener una base
coherente para el trabajo responsive.

**Hallazgos (no se tocaron):**
- Las vistas `Auth/index`, `FundRaising/create`, `FundRaising/edit` y `FundRaising/show` no las usa
  ninguna ruta.
- `TransactionController` devuelve vistas `Transactions.*` que no existen.
- En local, el `.env` apunta a PostgreSQL en el puerto 5432 (servicio 17 detenido); el servicio
  que corre es el 18 en el puerto 5433.

## 2026-12-26 — Documentación y plan responsive

- Se crean `docs/ARQUITECTURA.md`, `docs/PLAN.md` y `docs/BITACORA.md`.
- Revisión del front para planificar el diseño responsive. Hallazgos:
  - Cada vista es un HTML completo; no hay layout padre.
  - Unos 780 estilos en línea; 16 vistas redeclaran la paleta `:root` en vez de usar `colors.css`.
  - Solo 7 de 24 vistas cargan Vite (y por lo tanto Tailwind).
  - Sidebar fija de 240px y header sin menú móvil.
  - Solo 5 vistas tienen `@media`.
- **Decisión:** el trabajo responsive se hace con clases `ff-` en un `responsive.css` y puntos de
  quiebre de Tailwind (640/768/1024/1280); se empieza por las páginas públicas.
- Sin cambios de código en esta entrada.

## 2026-12-26 — Migración de Render a alwaysdata

**Motivo:** en el plan gratuito de Render el servicio se duerme cuando nadie lo usa y la base
gratuita vence; alwaysdata mantiene el sitio activo y da acceso SSH.

**Pasos realizados**
1. Sitio PHP creado en alwaysdata con raíz `~/festifondo/public/`.
2. Base PostgreSQL 16 creada en alwaysdata.
3. Código traído con `git clone` por SSH.
4. PHP del SSH cambiado de 8.2 a 8.4 mediante `PATH` en `~/.bashrc` (Laravel 13 exige 8.3+).
5. `vendor` de producción armado en local (`--no-dev`, 77 paquetes, ~23 MB) y subido como
   `vendor.tar.gz` de 4.4 MB.
6. `APP_KEY` generada y `.env` de producción configurado (`LOG_CHANNEL=daily`, `QUEUE_CONNECTION=sync`).
7. Migraciones ejecutadas (98).
8. Datos copiados de Render a alwaysdata.

**Problemas y soluciones**
| Problema | Causa | Solución |
|---|---|---|
| Al subir el proyecto completo, el panel rechazaba la carga | Se incluían `node_modules` y `vendor` (>100 MB en miles de archivos) | Subir solo el código por git; nunca subir `node_modules` |
| `composer install` → "Root composer.json requires php ^8.3" | El SSH usaba PHP 8.2 | `PATH` a PHP 8.4 en `~/.bashrc` y `php $(which composer)` |
| `composer install` → "Disk quota exceeded" | Caché de zips + descompresión temporal superan los 200 MB del plan; además, carpetas viejas (`www1`) ocupaban espacio | Borrar carpetas viejas y la caché; armar `vendor` en local y subirlo comprimido |
| `migrate` intentaba conectar a `127.0.0.1` | Líneas `DB_*` comentadas en el `.env` copiado de `.env.example` | Descomentar y completar `DB_*` |
| `pg_dump` no podía leer la base de Render | Render usa PostgreSQL 18; los clientes disponibles eran 16 y 17 | Esquema por migraciones de Laravel + copia de datos tabla por tabla con `psql \copy` en CSV |

**Migración de datos**
- Se compararon antes las 98 migraciones y las columnas de las 30 tablas: idénticas.
- Se copiaron 16 tablas con datos en una sola transacción (1 usuario, 12 miembros, 144 cuotas,
  1.449 multas, 97 transacciones, 88 detalles, 29 registros de auditoría, campañas, gastos,
  presupuestos, devoluciones y Amigo Secreto).
- Se reajustaron las secuencias de `id` y `oid` al máximo copiado.
- Verificación: cantidad de filas y hash del contenido de las 23 tablas de datos → todas coinciden.
- No se copiaron `cache` ni `sessions` (los usuarios deben iniciar sesión de nuevo).
- Render no se modificó.

**Pendiente:** subir `public/build`, confirmar PHP 8.4 en el sitio, rotar contraseñas de las
bases, revocar el token de GitHub del remoto y dar de baja Render.

## 2026-12-17 — Devoluciones, presupuestos y resumen de caja
- Devoluciones a miembros, tarjeta "Devuelto" y meta de campaña opcional.
- Las devoluciones pasan a modelarse como **salidas de caja** en lugar de pagos negativos.
- Corrección: scripts de la página de campaña rotos por el historial de devoluciones.
- Presupuestos de campaña para reservar dinero para compras planificadas.
- Botón de WhatsApp "Resumen de caja".

## 2026-12-13 — Gastos de campaña
- Sección de gastos para registrar en qué se usa el dinero recaudado.
- Tests del Amigo Secreto: URLs de demo con IDs numéricos en lugar de nombres.

## 2026-12-01 — Texto de WhatsApp con mora
- El texto para compartir muestra la deuda de cuotas y el desglose de multas.
- Se separa en dos botones: "con mora" y "sin mora"; el segundo excluye las multas de todos los totales.

## 2026-11-24 — Amigo Secreto
- El nombre revelado se oculta 5 segundos después de mostrarse.

## 2026-11-21 — Inicio con datos reales y proceso de cobros reversible
- Inicio y dashboard con datos reales; las secciones privadas se ocultan a invitados. Se reescribe el README.
- Proceso de cobros y multas con vista previa, guardado atómico y opción de revertir.
- Botón "Copiar texto" para compartir la transparencia de la campaña por WhatsApp.

## 2026-11-15 — Multas retroactivas y Amigo Secreto
- La cuota mensual se genera solo al llegar la fecha de vencimiento.
- El proceso toma la campaña de cada miembro (corrige ejecuciones con varias campañas).
- Multas: una por día desde la cuota impaga más antigua (o el día siguiente a la última multa)
  hasta hoy, para no saltar días si el proceso no corre diario.
- Cada pago guarda el total pagado antes y después; nuevas columnas en el reporte.
- Tests unitarios y de integración del proceso de cobros.
- Juego de Amigo Secreto con enlaces privados de revelación e historial de sorteos.

## 2026-06-19 — Inicio del proyecto y primer despliegue
- Commit inicial: plataforma de ahorro colaborativo FestiFondo con arquitectura DDD.
- Configuración de despliegue en Railway (luego Render con Docker): ajustes de Vite, arranque
  con `start.sh`, migraciones en runtime, healthcheck y confianza en proxies para HTTPS.
- Endpoint `/run-seeds` protegido con `SEED_TOKEN` para cargar datos iniciales.
