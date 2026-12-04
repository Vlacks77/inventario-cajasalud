# Instrucciones de Montaje en INTEGRA 2.0 (`integra-csc-desarrollo`)

Guía paso a paso con los bloques exactos para integrar el módulo **`almacen-medicamentos`** (`mdl_id: 26`) dentro del monorepo `integra-csc-desarrollo`.

---

## Paso 1 — Copiar archivos del paquete

Copia las carpetas generadas a las siguientes rutas dentro de `integra-csc-desarrollo/`:

1. **Seed Prisma:**
   - `01-prisma/seed-almacen-medicamentos.js` → `backend/prisma/seed-almacen-medicamentos.js`
2. **Backend:**
   - `02-backend/modules/almacen-medicamentos/` → `backend/src/modules/almacen-medicamentos/`
3. **Frontend:**
   - `03-frontend/core/models/almacen-medicamentos.model.ts` → `frontend/src/app/core/models/almacen-medicamentos.model.ts`
   - `03-frontend/core/services/almacen-medicamentos.service.ts` → `frontend/src/app/core/services/almacen-medicamentos.service.ts`
   - `03-frontend/features/almacen-medicamentos/` → `frontend/src/app/features/almacen-medicamentos/`

---

## Paso 2 — Actualizar `backend/prisma/schema.prisma`

1. Pega el contenido de `01-prisma/models-y-migracion.prisma` al final de `backend/prisma/schema.prisma`.
2. Añade las relaciones inversas en los modelos núcleo existentes:

```prisma
// En model Usuario { ... }
  almMedIngresos         AlmMedIngreso[]
  almMedSalidas          AlmMedSalida[]
  almMedCierresMensuales AlmMedCierreMensual[]

// En model Establecimiento { ... }
  almMedUnidadesDestino  AlmMedUnidadDestino[]
  almMedSolicitantes     AlmMedSolicitante[]
  almMedIngresos         AlmMedIngreso[]
  almMedLotes            AlmMedLote[]
  almMedSalidas          AlmMedSalida[]
  almMedDetalleSalidas   AlmMedDetalleSalida[]
  almMedCierresMensuales AlmMedCierreMensual[]
  almMedCierreDetalles   AlmMedCierreMensualDetalle[]

// En model Medicamento { ... }
  almMedProductos        AlmMedProducto[]
```

3. Ejecuta la migración y el seed desde `integra-csc-desarrollo/backend`:

```bash
npx prisma migrate dev --name add_almacen_medicamentos
npx prisma generate
node prisma/seed-almacen-medicamentos.js
```

---

## Paso 3 — Registrar catálogos globales en `backend/config/catalogos-globales-sede.json`

Agrega estas 3 entradas dentro de `"modelos"` para que `sede-afiliacion.js` comparta los catálogos maestros entre sedes mientras aísla automáticamente todas las tablas operativas por `sedeId`:

```json
"AlmMedPartida": "Catálogo global de partidas presupuestarias del almacén de medicamentos",
"AlmMedProducto": "Catálogo global LINAME/insumos del almacén de medicamentos",
"AlmMedProveedor": "Catálogo global de proveedores del almacén de medicamentos"
```

---

## Paso 4 — Montar rutas en `backend/src/app.js`

1. En la sección de `require(...)` de módulos:

```javascript
const almacenMedicamentosRoutes = require('./modules/almacen-medicamentos/almacen-medicamentos.routes');
```

2. En la sección de montaje `app.use(...)` (después de `contextoSolicitud`, `auditoria` y `restringirEnfermeriaExclusiva`):

```javascript
app.use('/api/almacen-medicamentos', almacenMedicamentosRoutes);
```

3. Verifica las pruebas unitarias del servicio:

```bash
npx jest src/modules/almacen-medicamentos/almacen-medicamentos.service.test.js
```

---

## Paso 5 — Registrar lazy loading en `frontend/src/app/app-routing.module.ts`

Dentro de `children: [...]` bajo `AppShellComponent` (`canActivate: [AuthGuard]`, `canActivateChild: [ModuloGuard]`):

```typescript
{
  path: 'almacen-medicamentos',
  loadChildren: () =>
    import('./features/almacen-medicamentos/almacen-medicamentos.module').then(
      (m) => m.AlmacenMedicamentosModule
    ),
},
```

---

## Paso 6 — Registrar el módulo en `frontend/src/assets/data/modulos.json`

Agrega el siguiente objeto al arreglo `"modulos"` (usando el ID libre `mdl_id: 26`):

```json
{
  "mdl_id": 26,
  "mdl_nombre": "Almacén de Medicamentos",
  "mdl_descripcion": "Control de lotes FEFO, ingresos, salidas, reembolsos CPP, kardex y cierre mensual",
  "mdl_icono": "cube-outline",
  "mdl_ruta": "/almacen-medicamentos",
  "mdl_orden": 26,
  "mdl_color": "#0F766E",
  "mdl_roles": [1, 4, 13, 14, 15, 16],
  "mdl_grupo": "LOGISTICA",
  "mdl_activo": true
}
```

---

## Paso 7 — Registrar ítems de menú en `frontend/src/assets/data/menus.json`

Agrega las 7 entradas al arreglo `"menus"` (IDs `2601` al `2607`):

```json
{
  "mns_id": 2601,
  "mns_modulo_id": 26,
  "mns_nombre": "Inventario",
  "mns_icono": "cube-outline",
  "mns_ruta": "/almacen-medicamentos/inventario",
  "mns_padre_id": null,
  "mns_orden": 1,
  "mns_activo": true
},
{
  "mns_id": 2602,
  "mns_modulo_id": 26,
  "mns_nombre": "Registrar Ingreso",
  "mns_icono": "arrow-down-circle-outline",
  "mns_ruta": "/almacen-medicamentos/ingresos",
  "mns_padre_id": null,
  "mns_orden": 2,
  "mns_activo": true
},
{
  "mns_id": 2603,
  "mns_modulo_id": 26,
  "mns_nombre": "Registrar Salida",
  "mns_icono": "arrow-up-circle-outline",
  "mns_ruta": "/almacen-medicamentos/salidas",
  "mns_padre_id": null,
  "mns_orden": 3,
  "mns_activo": true
},
{
  "mns_id": 2604,
  "mns_modulo_id": 26,
  "mns_nombre": "Reembolsos",
  "mns_icono": "receipt-outline",
  "mns_ruta": "/almacen-medicamentos/reembolsos",
  "mns_padre_id": null,
  "mns_orden": 4,
  "mns_activo": true
},
{
  "mns_id": 2605,
  "mns_modulo_id": 26,
  "mns_nombre": "Kardex / Movimientos",
  "mns_icono": "swap-vertical-outline",
  "mns_ruta": "/almacen-medicamentos/kardex",
  "mns_padre_id": null,
  "mns_orden": 5,
  "mns_activo": true
},
{
  "mns_id": 2606,
  "mns_modulo_id": 26,
  "mns_nombre": "Reportes",
  "mns_icono": "document-text-outline",
  "mns_ruta": "/almacen-medicamentos/reportes",
  "mns_padre_id": null,
  "mns_orden": 6,
  "mns_activo": true
},
{
  "mns_id": 2607,
  "mns_modulo_id": 26,
  "mns_nombre": "Cierre y Resumen Mensual",
  "mns_icono": "lock-closed-outline",
  "mns_ruta": "/almacen-medicamentos/cierre-mensual",
  "mns_padre_id": null,
  "mns_orden": 7,
  "mns_activo": true
}
```
