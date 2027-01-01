# Plan de trabajo — FestiFondo

Estado del proyecto y próximos pasos. El detalle de cada cambio hecho va en [BITACORA.md](BITACORA.md);
la descripción técnica, en [ARQUITECTURA.md](ARQUITECTURA.md).

Leyenda: ✅ hecho · 🔄 en curso · ⏳ pendiente

---

## 1. Lo que ya está

| Área                         | Estado | Notas                                                                 |
|------------------------------|:------:|-----------------------------------------------------------------------|
| Base DDD y 10 módulos        | ✅ | Auth, Dashboard, Members, Campaigns, FundRaising, Transactions, FundTransfers, Reports, Games, Shared |
| Login y rutas protegidas     | ✅ | Invitados solo ven Inicio, Transparencia y Amigo Secreto              |
| Miembros                     | ✅ | Alta, edición, activación, baja                                       |
| Campañas                     | ✅ | Inscripción, gastos, presupuestos, devoluciones, meta opcional        |
| Cobros y multas              | ✅ | Proceso con vista previa, guardado atómico y revertir; multas diarias retroactivas |
| Pagos                        | ✅ | Aplicación de pagos con total pagado antes/después                    |
| Reportes                     | ✅ | Reporte de transacciones                                              |
| Inicio y Dashboard           | ✅ | Datos reales; página pública de transparencia                         |
| Compartir por WhatsApp       | ✅ | Transparencia, con/sin mora, "Resumen de caja"                        |
| Amigo Secreto                | ✅ | Sorteo, exclusiones, enlaces privados, historial                      |
| Tests                        | ✅ | Unit + Feature para Campaigns, FundRaising, Dashboard y Games         |
| Despliegue en alwaysdata     | ✅ | Migrado desde Render el 2026-12-26, datos verificados tabla por tabla |

### Pendientes del despliegue
| Tarea                                                         | Estado |
|---------------------------------------------------------------|:------:|
| Subir `public/build` al servidor y revisar el sitio en vivo   | ⏳ |
| Confirmar que el sitio usa PHP 8.4 (Web → Sites)              | ⏳ |
| Cambiar las contraseñas de PostgreSQL (Render y alwaysdata)   | ⏳ |
| Revocar el token de GitHub guardado en el remoto `origin`     | ⏳ |
| Apagar/eliminar el servicio y la base en Render tras unos días | ⏳ |

---

## 2. Lo nuevo: diseño responsive 🔄 (Fases 0, 1, 2 y 3 terminadas; sigue la Fase 4)

### Objetivo
Que todas las páginas se usen cómodamente en celular (desde 360px de ancho), tablet y escritorio,
**sin cambiar el comportamiento ni el back-end**.

### Criterios de aceptación
- Sin scroll horizontal de la página en 360px, 390px, 768px, 1024px y 1280px.
  (Una tabla puede desplazarse horizontalmente dentro de su propio contenedor.)
- En pantallas menores a 1024px la barra lateral se oculta y se abre con un botón ☰.
- Botones y enlaces táctiles de al menos 40–44px de alto.
- Formularios a una columna en celular.
- Tarjetas de KPI y grillas se reacomodan solas (4 → 2 → 1 columnas).
- Modales a ancho completo en celular, con scroll interno.
- Textos legibles sin zoom (mínimo 14px para contenido).
- `php artisan test` sigue pasando.
- Escritorio (≥1280px) se ve igual que hoy.

### Puntos de quiebre
Se usan los de Tailwind para no inventar otros:

| Nombre | Ancho mínimo | Uso                               |
|--------|-------------:|-----------------------------------|
| base   |        0px   | celular (diseño por defecto)      |
| `sm`   |      640px   | celular grande                    |
| `md`   |      768px   | tablet                            |
| `lg`   |     1024px   | escritorio chico — aparece la sidebar |
| `xl`   |     1280px   | escritorio                        |

### Decisión técnica
Los estilos en línea no admiten `@media`. Lo que deba cambiar según el ancho se mueve a
**clases CSS con prefijo `ff-`** en un archivo nuevo `resources/css/responsive.css`, importado
desde `app.css`. Los estilos en línea que no cambian con el ancho se pueden quedar como están:
no se reescribe todo, solo lo necesario.

Para eso, todas las vistas deben cargar `app.css` y dejar de redeclarar la paleta; ambas cosas
quedaron resueltas en la Fase 0 con `<x-layout.document>` / `<x-layout.app>`.

---

### Fase 0 — Preparación (base común) ✅ 2026-12-26
| # | Tarea                                                                                  | Archivos                         | Estado |
|---|----------------------------------------------------------------------------------------|----------------------------------|:------:|
| 0.1 | Crear `responsive.css` (y `base.css`, `layout.css`) e importarlos en `app.css`        | `resources/css/`                 | ✅ |
| 0.2 | Cargar Vite en todas las vistas → ahora lo hace solo `<x-layout.document>`             | `components/layout/document`     | ✅ |
| 0.3 | Quitar el `:root {...}` duplicado de las 16 vistas (queda solo `colors.css`)            | 16 vistas                        | ✅ |
| 0.4 | Comparar capturas antes/después (1280px) y correr los tests                             | —                                | ✅ |
| 0.5 | Layouts reutilizables `<x-layout.app>` (18 vistas) y `<x-layout.document>` (6 vistas)   | `components/layout/`             | ✅ |
| 0.6 | Pasar los 43 colores sueltos (`#fff`, `#25D366`, `rgba(...)`) a tokens de `colors.css` | vistas y componentes `ui/`, `layout/`, `dash/` | ✅ |

**Resultado de 0.4:**
- Las 7 páginas que ya usaban Vite (Inicio, Dashboard, Login, Transparencia, Transferencias,
  Amigo Secreto público) quedaron **idénticas píxel por píxel**.
- Las 17 páginas que no cargaban Tailwind ahora reciben su reset: interlineado 1.5 (antes el
  del navegador) y botones/campos con la misma tipografía Instrument Sans (antes la fuente por
  defecto del navegador). Son entre 2% y 6% más altas y quedan iguales en estilo a Inicio y Dashboard.
- Modales, menú desplegable y página de revelación verificados sin errores de JavaScript.
- Tests: 165 de 165 pasan, antes y después.
- Pasar los colores a tokens (0.6) no cambió ningún píxel.

### Fase 1 — Estructura (header, sidebar, contenido) ✅ 2026-12-26
| # | Tarea                                                                                       | Archivos                     | Estado |
|---|---------------------------------------------------------------------------------------------|------------------------------|:------:|
| 1.0 | Menú definido en un solo lugar: `config/navigation.php` + `Src\Shared\Infrastructure\Navigation\Menu` (antes copiado en `app-nav` y `app-sidebar`) | `config/`, `src/Shared/` | ✅ |
| 1.1 | Botón ☰ en el header, visible solo bajo `lg`                                              | `layout/header`              | ✅ |
| 1.2 | Sidebar como panel deslizable bajo `lg`, con fondo oscuro; cierra con ✕, tocando afuera, con Esc o al elegir un enlace; bloquea el scroll de fondo | `layout/sidebar`, `layout/app-sidebar`, `layout/app`, `resources/js/app.js` | ✅ |
| 1.3 | Menú desplegable superior oculto bajo `lg`; el panel lateral muestra el menú completo (Inicio + todas las secciones) | `layout/app-nav`, `layout/app-sidebar` | ✅ |
| 1.4 | Botones de sesión compactos: bajo 640px se oculta "Dashboard" (está en el menú, Reportes)  | `layout/app-header`          | ✅ |
| 1.5 | `main`: padding 1.25rem/1rem en celular, 1.5rem en `md`, 2rem/1.5rem en `lg`; `min-width: 0` para que las tablas anchas hagan scroll dentro | `layout/main` | ✅ |
| 1.6 | Estilos en línea del header, sidebar y main pasados a clases (`layout.css`, `navigation.css`); JS del menú movido a `app.js` con atributos `data-ff-*` | `resources/css/`, `resources/js/` | ✅ |

**Resultado:**
- Escritorio (1280px): las 19 páginas y los 8 estados interactivos quedaron **idénticos** a la Fase 0.
- Tablet (768px): **ninguna** página tiene scroll horizontal (antes 7 lo tenían).
- Celular (360px): 14 de 19 páginas entran sin scroll horizontal (antes ninguna página interna:
  todas medían 768px o más). Las 5 que faltan se desbordan por **contenido** (tarjetas, grillas
  de 2 columnas fijas, breadcrumb con nombres largos), que corresponde a las Fases 2 y 3:
  `campaigns-index`, `campaigns-show`, `campaigns-edit`, `fund-raising-index`, `members-show`.
- Menú móvil: 15 comprobaciones automáticas (abrir, cerrar de 4 formas, enlace activo, invitados
  sin secciones privadas, bloqueo de scroll, paso a escritorio) sin errores de JavaScript.
- Tests: 165/165.

**Pendiente detectado para la Fase 3:** en escritorio la sidebar se encogía en páginas con
contenido muy ancho. ✅ Corregido el 2026-12-26 junto con la vista de campaña: la sidebar ya no se
encoge y ninguna página tiene scroll horizontal a 1024/1280px.

### Fase 2 — Componentes compartidos ✅ 2027-01-01
| # | Tarea                                                                         | Archivos                       | Estado |
|---|-------------------------------------------------------------------------------|--------------------------------|:------:|
| 2.1 | Clase `ff-grid-cards`: 1 → 2 → 4 columnas para KPI y tarjetas               | `responsive.css`, `dash/kpi`, `dash/styles` | ✅ |
| 2.2 | Clase `ff-form-grid`: 1 columna en celular, 2 desde `md`                     | `responsive.css`, `form/*`     | ✅ |
| 2.3 | Tablas: contenedor `ff-table-wrap` con `overflow-x:auto` para las tablas hechas a mano | `responsive.css`, `ui/table` | ✅ |
| 2.4 | Modal: ancho completo y alto máximo con scroll en celular                    | `responsive.css`, `ui/modal`, `resources/js/app.js` | ✅ |
| 2.5 | Botones: alto mínimo táctil; grupos de botones que bajan a varias filas      | `responsive.css`, `ui/button`  | ✅ |
| 2.6 | Cabecera de página (título + acciones): pasa a columna en celular            | `responsive.css`               | ✅ |
| 2.7 | `ui/pagination` y `ui/breadcrumb` sin desbordarse                            | `responsive.css`, `ui/pagination`, `ui/breadcrumb` | ✅ |

### Fase 3 — Páginas (por prioridad de uso en celular) ✅ 2027-01-01
| Prioridad | Vista                                      | Motivo                                               | Estado |
|:---------:|--------------------------------------------|------------------------------------------------------|:------:|
| 1 | `Games/secret-santa-reveal`                        | Pública; los participantes la abren desde WhatsApp   | ✅ 2027-01-01 |
| 1 | `Dashboard/transparency`                           | Pública; se comparte por WhatsApp                    | ✅ 2027-01-01 |
| 1 | `Dashboard/home`, `welcome`                        | Primera página que ve todo el mundo                  | ✅ 2027-01-01 |
| 1 | `Auth/login`                                       | Puerta de entrada                                    | ✅ 2027-01-01 |
| 2 | `Campaigns/show`                                   | La más usada y la más grande (~1.550 líneas): tarjetas, tablas de miembros, gastos, presupuestos, devoluciones, modales | ✅ 2026-12-26 (adelantada; ver bitácora) |
| 2 | `Campaigns/index`, `create`, `edit`                | Gestión diaria                                       | ✅ 2027-01-01 |
| 3 | `Members/index`, `show`, `create`, `edit`          | Gestión de miembros                                  | ✅ 2027-01-01 |
| 3 | `FundRaising/index`, `show`, `create`, `edit`      | Proceso de cobros (tabla de vista previa ancha)      | ✅ 2027-01-01 |
| 3 | `Games/secret-santa`                               | Panel del sorteo                                     | ✅ 2027-01-01 |
| 4 | `Reports/index`, `Reports/transactions`            | Tabla con muchas columnas: scroll interno + filtros apilados | ✅ 2027-01-01 |
| 4 | `Dashboard/index`                                  | Dashboard privado                                    | ✅ 2027-01-01 |
| 4 | `FundTransfers/index`, `Auth/register`             | Uso bajo                                             | ✅ 2027-01-01 |

Para cada vista:
1. Reemplazar `grid-template-columns` fijos por clases `ff-`.
2. Envolver tablas en `ff-table-wrap`.
3. Apilar filtros y botones de acción en celular.
4. Revisar modales y toasts.
5. Probar en 360 / 768 / 1280.

### Fase 4 — Verificación y despliegue
| # | Tarea                                                                        | Estado |
|---|------------------------------------------------------------------------------|:------:|
| 4.1 | Recorrer todas las páginas en DevTools (360, 390, 768, 1024, 1280)         | ✅ 2027-01-01 |
| 4.2 | Probar en un celular real (Android/iPhone) las páginas públicas            | ⏳ |
| 4.3 | `php artisan test`                                                         | ✅ 2027-01-01 (165/165) |
| 4.4 | `npm run build` y subir `public/build` a alwaysdata                        | 🔄 (`public/build` compilado; falta subir al servidor) |
| 4.5 | Registrar el cierre en la bitácora                                          | ✅ 2027-01-01 |

### Orden de commits sugerido
Un commit por fase, o por vista grande, para poder revertir sin perder lo demás:
1. `refactor: load Vite on every view and drop duplicated palette`
2. `feat: add responsive layout shell with mobile sidebar`
3. `feat: add responsive utility classes for grids, forms, tables and modals`
4. `feat: make public pages responsive` (reveal, transparencia, home, login)
5. `feat: make campaign pages responsive`
6. … una por módulo

### Riesgos
| Riesgo                                                           | Mitigación                                                |
|------------------------------------------------------------------|-----------------------------------------------------------|
| Quitar el `:root` duplicado cambia algún color si difiere de `colors.css` | Comparar los valores antes de borrar (paso 0.4)       |
| Cargar Tailwind en vistas que no lo tenían altera estilos base (preflight) | Revisar cada vista en escritorio tras 0.2           |
| JavaScript en línea que depende de ids/estructura del sidebar o header | No renombrar ids; probar los botones de cada página |
| `Campaigns/show` es muy grande y fácil de romper                 | Hacerla en un commit propio y probar todas sus secciones |

### Fuera de alcance (por ahora)
- Rediseño visual o cambio de paleta.
- Convertir las vistas a un framework JS.
- Modo claro.
- Cambios de back-end o base de datos.
