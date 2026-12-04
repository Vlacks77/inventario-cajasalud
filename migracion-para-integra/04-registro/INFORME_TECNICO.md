# Informe Técnico — Módulo Independiente **Almacén de Medicamentos** (`almacen-medicamentos`)

**Fecha:** 2026-12-04  
**Versión del Módulo:** 2.0 (Migración completa desde stack Laravel/PHP a INTEGRA 2.0: Node.js + Express + Prisma + PostgreSQL + Angular/Ionic)  
**Identificador de Módulo:** `mdl_id: 26` / Ruta base: `/almacen-medicamentos` / API base: `/api/almacen-medicamentos`

---

## 1. Resumen Ejecutivo

El módulo **Almacén de Medicamentos** implementa la gestión integral de inventario farmacéutico institucional con control de lotes bajo criterio **FEFO** (*First-Expired, First-Out*), notas de ingreso con correlativo anual, notas de salida con descuento atómico de stock, reembolsos mensuales con valoración por **Costo Promedio Ponderado (CPP)**, Kardex cronológico unificado, exportación de reportes oficiales en **PDF** y **Excel**, y **Cierre y Resumen Mensual** (Tablas A — Cuenta 121 y B — Físico-Valorado).

El módulo fue diseñado bajo principio de **aislamiento estricto**:
- Tablas propias en PostgreSQL con prefijo exclusivo `alm_med_*` (11 modelos Prisma).
- Módulo Angular lazy-loaded (`standalone: false`) con hoja de estilos encapsulada (`gestion-almacen.scss` bajo `:host` y `:host-context(.ion-palette-dark)`), sin colisiones visuales ni funcionales con otros módulos de INTEGRA.

---

## 2. Arquitectura Técnica

### 2.1 Backend (`02-backend/modules/almacen-medicamentos/`)
- **Stack:** Node.js + Express + Prisma ORM + PostgreSQL 18 + `pdfkit` + `exceljs`.
- **Archivos del módulo:**
  - `almacen-medicamentos.routes.js`: Definición de endpoints REST protegidos con `authJwt` y `requireRole(...ROLES_OPERACION)`.
  - `almacen-medicamentos.controller.js`: Validación de parámetros HTTP y serialización de respuestas/streams PDF y Excel.
  - `almacen-medicamentos.service.js`: Lógica transaccional (`prisma.$transaction`), validaciones FEFO, cálculo CPP a 6 decimales, candado de periodo cerrado, correlativos y consultas optimizadas.
  - `almacen-medicamentos.pdf.service.js`: Generación de reportes PDF oficiales (`pdfkit`) con formato institucional equivalente al sistema legado Laravel/PHP (Notas de Ingreso, Notas de Salida, Inventario, Kardex y Cierre Mensual).
  - `almacen-medicamentos.excel.service.js`: Generación de libros `.xlsx` (`exceljs`).
  - `almacen-medicamentos.service.test.js`: Suite Jest de pruebas unitarias (`7` casos verificados).

### 2.2 Frontend (`03-frontend/`)
- **Stack:** Angular + Ionic (`standalone: false`), carga perezosa (`AlmacenMedicamentosModule`).
- **Servicios y Modelos:**
  - `core/models/almacen-medicamentos.model.ts`
  - `core/services/almacen-medicamentos.service.ts`
- **Componentes y Páginas (`features/almacen-medicamentos/`):**
  - `components/glass-select/`: Selector inteligente reutilizable (`<app-alm-glass-select>`) con efecto glass, límite de **10 filas visibles** con scroll vertical, búsqueda local instantánea y soporte de **búsqueda remota con debounce (220 ms)** (`[busquedaRemota]="true"`).
  - **7 Páginas operativas:**
    1. `pages/inventario/` (`Inventario`)
    2. `pages/ingresos/` (`Registrar Ingreso`)
    3. `pages/salidas/` (`Registrar Salida`)
    4. `pages/reembolsos/` (`Reembolsos`)
    5. `pages/kardex/` (`Kardex / Movimientos`)
    6. `pages/reportes/` (`Reportes`)
    7. `pages/cierre-mensual/` (`Cierre y Resumen Mensual`)

---

## 3. Modelo de Datos e Inventario Real Migrado

Las 11 tablas en PostgreSQL (`01-prisma/models-y-migracion.prisma`) y los conteos reales verificados en `integra_almacen_test` son:

| Tabla PostgreSQL | Modelo Prisma | Descripción | Registros Reales |
|---|---|---|---:|
| `alm_med_partidas` | `AlmMedPartida` | Partidas presupuestarias (Grupo 200/300/etc.) | 12 |
| `alm_med_productos` | `AlmMedProducto` | Catálogo maestro LINAME e insumos (codificación limpia UTF-8) | 4,497 |
| `alm_med_proveedores` | `AlmMedProveedor` | Proveedores oficiales migrados del sistema legado | 156 |
| `alm_med_unidades_destino` | `AlmMedUnidadDestino` | Unidades y centros médicos de destino | 31 |
| `alm_med_solicitantes` | `AlmMedSolicitante` | Registro de solicitantes por unidad | — |
| `alm_med_ingresos` | `AlmMedIngreso` | Cabeceras de notas de ingreso y apertura/reembolso | 3 |
| `alm_med_lotes` | `AlmMedLote` | Lotes físicos y virtuales (`es_reembolso`) con trazabilidad | 322 |
| `alm_med_salidas` | `AlmMedSalida` | Cabeceras de notas de salida y egresos automáticos CPP | 2 |
| `alm_med_detalle_salidas` | `AlmMedDetalleSalida` | Detalle por lote despachado | 2 |
| `alm_med_cierres_mensuales` | `AlmMedCierreMensual` | Cabeceras de cierres mensuales congelados | 1 |
| `alm_med_cierre_detalles` | `AlmMedCierreMensualDetalle` | Detalle valorado por producto en cada cierre | — |

---

## 4. Reglas de Negocio y Optimizaciones Implementadas

1. **Numeración correlativa compartida de Ingresos y Reembolsos (`-RMB`):**
   - `calcularSiguienteNumeroNota(anio)` calcula el correlativo anual compartido entre notas de ingreso regulares y notas de ingreso por reembolso (excluyendo notas de `apertura`).
   - Las notas de ingreso regulares reciben `N.º {correlativo}` y los reembolsos reciben `N.º {correlativo}-RMB` (ejemplo: `N.º 7777`, `N.º 7778-RMB`, `N.º 7779`).
2. **Despacho FEFO y Control de Edición:**
   - Los lotes disponibles (`esReembolso: false`, `cantidadActual > 0`) se ordenan por fecha de vencimiento ascendente.
   - `crearSalida` valida y descuenta stock dentro de una transacción atómica (`ApiError 409` si el lote no tiene saldo suficiente).
   - `actualizarIngreso` bloquea la edición de notas tipo `apertura` o `reembolso` y de periodos mensuales ya cerrados.
3. **Reembolsos Mensuales en 2 Pasos (CPP):**
   - **Paso A:** Registra los lotes virtuales (`esReembolso: true`, `cantidadActual: 0`) con fecha de factura por paciente sin afectar el stock físico regular.
   - **Paso B:** Consolida cantidades e importes por producto, calcula el **Costo Promedio Ponderado (CPP)** a **6 decimales** y genera automáticamente la salida consolidada `EGRESO_REEMBOLSO`.
4. **Rendimiento en Catálogo de 4,497 Productos:**
   - `GET /api/almacen-medicamentos/productos` acepta `limite` (por defecto `100`, máximo `500`) y `buscar`.
   - Sin término de búsqueda, prioriza los productos con lotes/stock activo y completa alfabéticamente hasta `100` ítems; al escribir en `<app-alm-glass-select>`, dispara búsqueda remota sobre los `4,497` registros.
   - Aplicado en **Registrar Ingreso**, **Registrar Salida**, **Reembolsos** y **Kardex / Movimientos**.
5. **Sistema de Diseño UI/UX y Alineación:**
   - Paleta cálida institucional (Modo Claro Hueso/Crema/Café y Modo Oscuro Espresso/Chocolate) encapsulada en `gestion-almacen.scss`.
   - Cálculo en vivo de `Importe total (Bs.)` en **Registrar Ingreso** (`Cantidad × Precio unitario`, solo lectura a 2 decimales).
   - Especificidad CSS corregida en `.tabla-gestion` (`thead th.num` / `thead th.centro`) para alinear exactamente encabezados y celdas.

---

## 5. Catálogo de Endpoints REST (`/api/almacen-medicamentos`)

- **Inventario y Kardex:** `GET /inventario`, `GET /kardex`
- **Catálogos:** `GET /unidades-destino`, `GET /productos`, `GET /productos/:id/lotes`, `GET /proveedores`, `POST /proveedores`, `GET /solicitantes`, `POST /solicitantes`
- **Ingresos:** `GET /ingresos/siguiente-numero`, `GET /ingresos/:id`, `POST /ingresos`, `PUT /ingresos/:id`, `GET /ingresos/:id/pdf`
- **Salidas:** `GET /salidas/siguiente-numero`, `GET /salidas/:id`, `POST /salidas`, `PUT /salidas/:id`
- **Reembolsos:** `POST /reembolsos`, `GET /reembolsos/:ingresoId`
- **Reportes:** `GET /reportes/ingresos`, `GET /reportes/ingresos/:id/pdf`, `GET /reportes/ingresos/:id/excel`, `GET /reportes/salidas`, `GET /reportes/salidas/:id/pdf`, `GET /reportes/salidas/:id/excel`, `GET /reportes/inventario/pdf`, `GET /reportes/inventario/excel`, `GET /reportes/kardex/pdf`
- **Cierre y Resumen Mensual:** `GET /resumen-mensual`, `GET /resumen-mensual/excel`, `POST /resumen-mensual/cerrar`, `GET /cierres-mensuales`, `GET /cierres-mensuales/preview`, `GET /cierres-mensuales/productos/:id/preview`, `POST /cierres-mensuales`, `GET /cierres-mensuales/:id`, `GET /cierres-mensuales/:id/pdf`, `GET /cierres-mensuales/:id/excel`

---

## 6. Estado de Verificación

- **Pruebas unitarias Jest (`almacen-medicamentos.service.test.js`):** `7/7` aprobadas (correlativos 2026, sufijo `-RMB`, bloqueos de edición/cierre, validación de stock FEFO, consolidación CPP a 6 decimales y conversión de montos en letras).
- **Compilación Angular (`ng build --configuration development`):** Exitosa sin errores.
- **Verificación E2E en navegador (`http://localhost:4212`):** Validados los flujos de Inventario, Ingresos (con `Importe total` y 156 proveedores), Salidas (`2. Selección de Lotes` con 31 unidades), Reembolsos (`N.º 7778-RMB`), Kardex (desplegables inteligentes de productos y proveedor/destino), Reportes PDF y Cierre Mensual en Modo Día y Modo Noche.
