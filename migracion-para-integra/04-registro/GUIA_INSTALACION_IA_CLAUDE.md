# Guía de Instalación e Integración para IA (Claude) — Módulo **Almacén de Medicamentos**

> **DESTINATARIO:** Esta guía está diseñada para ser entregada directamente a **Claude** (u otra IA asistente) para integrar el módulo independiente **Almacén de Medicamentos** dentro de la instancia de **INTEGRA 2.0** de Ricardo.

---

## REGLAS OBLIGATORIAS E INQUEBRANTABLES (LEER ANTES DE TOCAR CUALQUIER ARCHIVO)

1. **NO CAMBIAR EL NOMBRE DEL MÓDULO:**
   - Nombre visible obligatorio: **`Almacén de Medicamentos`**
   - Slug/ruta obligatorio: **`almacen-medicamentos`** (`/almacen-medicamentos`)
   - ID de módulo recomendado: **`26`** (`mdl_id: 26`, o el siguiente libre si `26` ya estuviera ocupado en `modulos.json`, manteniendo intactos `mdl_nombre`, `mdl_ruta` y `mns_*`).
2. **PROHIBIDO ALTERAR FUNCIONALIDADES, PESTAÑAS, UI/UX O BASE DE DATOS:**
   - Debe conservar exactamente sus **7 pestañas/submódulos** y sus nombres:
     1. `Inventario` (`/almacen-medicamentos/inventario`)
     2. `Registrar Ingreso` (`/almacen-medicamentos/ingresos`)
     3. `Registrar Salida` (`/almacen-medicamentos/salidas`)
     4. `Reembolsos` (`/almacen-medicamentos/reembolsos`)
     5. `Kardex / Movimientos` (`/almacen-medicamentos/kardex`)
     6. `Reportes` (`/almacen-medicamentos/reportes`)
     7. `Cierre y Resumen Mensual` (`/almacen-medicamentos/cierre-mensual`)
   - No simplificar, eliminar ni reemplazar el componente `<app-alm-glass-select>`, la búsqueda remota de productos (100 prioritarios + búsqueda sobre los 4,497 ítems), los formularios, los cálculos FEFO/CPP ni la generación de PDF/Excel.
   - No modificar la paleta ni las reglas CSS de `gestion-almacen.scss` (ya están encapsuladas en `:host` y `:host-context(.ion-palette-dark)` para no afectar otros módulos).
3. **INDEPENDENCIA TOTAL RESPECTO A OTROS MÓDULOS:**
   - **Almacén de Medicamentos** es un módulo **100% autónomo**.
   - **PROHIBIDO** vincular sus tablas `alm_med_*`, servicios o pantallas con otros módulos de INTEGRA (farmacia, enfermería, facturación, etc.) ni crear dependencias cruzadas.
   - **PROHIBIDO** modificar archivos de otros módulos existentes en el repositorio de Ricardo.
   - Los **únicos** puntos de contacto permitidos con el cascarón de INTEGRA son:
     - Añadir los modelos `AlmMed*` al final de `backend/prisma/schema.prisma` (y sus relaciones inversas en `Usuario`, `Establecimiento` y `Medicamento` solo si esos modelos existen).
     - Registrar los 3 catálogos globales (`AlmMedPartida`, `AlmMedProducto`, `AlmMedProveedor`) en `backend/config/catalogos-globales-sede.json`.
     - Montar el router `/api/almacen-medicamentos` en `backend/src/app.js`.
     - Montar la ruta lazy `almacen-medicamentos` en `frontend/src/app/app-routing.module.ts`.
     - Registrar el módulo y sus 7 ítems de menú en `modulos.json` / `menus.json` (ubicándolo en la sección/grupo del menú de INTEGRA que Ricardo indique).
4. **CARGA SEGURA DE BASE DE DATOS (NO SOBRESCRIBIR TABLAS NÚCLEO DE RICARDO):**
   - **NUNCA** importar `integra_almacen_test_completo.sql` sobre una base de datos de INTEGRA que ya tenga usuarios, establecimientos u otros módulos. Ese archivo es solo respaldo de referencia.
   - Para cargar los datos reales en el INTEGRA de Ricardo, usar **exclusivamente** `05-base-de-datos/alm_med_datos_reales.sql` **después** de haber corrido `npx prisma migrate dev`.

---

## Estructura del Paquete Entregado

```text
├── 01-prisma/
│   ├── models-y-migracion.prisma       # 11 modelos Prisma (prefijo AlmMed / alm_med_*)
│   └── seed-almacen-medicamentos.js    # Seed mínimo alternativo si se parte sin dump SQL
├── 02-backend/
│   └── modules/almacen-medicamentos/   # Routes, controller, service, pdf.service, excel.service, tests
├── 03-frontend/
│   ├── core/models/almacen-medicamentos.model.ts
│   ├── core/services/almacen-medicamentos.service.ts
│   └── features/almacen-medicamentos/  # Módulo Angular, 7 páginas, glass-select, gestion-almacen.scss
├── 04-registro/
│   ├── GUIA_INSTALACION_IA_CLAUDE.md   # Este documento (reglas e instrucciones para Claude)
│   ├── INFORME_TECNICO.md              # Informe técnico completo del módulo
│   └── INSTRUCCIONES_MONTAJE.md        # Referencia rápida de bloques de código
├── 05-base-de-datos/
│   ├── alm_med_datos_reales.sql        # SOLO tablas alm_med_* con datos reales (USAR ESTE)
│   └── integra_almacen_test_completo.sql # Respaldo completo de referencia (NO pisar BD existente)
└── LEEME_RICARDO.txt
```

---

## Paso a Paso de Instalación para Claude

### Paso 1 — Verificar dependencias del entorno destino
1. Verifica que en el `backend/package.json` de INTEGRA estén instalados: `@prisma/client`, `express`, `pdfkit`, `exceljs` (si falta `pdfkit` o `exceljs`, instálalos con `npm install pdfkit exceljs`).
2. Verifica en `frontend/src/app/shared/components/data-table/data-table.component.ts` y `frontend/src/app/core/services/api.service.ts` que existan los métodos `get`, `post`, `put` y descarga de archivos (`blob`), usados por `almacen-medicamentos.service.ts`. Si `ApiService` usa otros nombres de método, adapta **únicamente** la llamada HTTP dentro de `almacen-medicamentos.service.ts` sin cambiar las firmas públicas ni los endpoints.

### Paso 2 — Copiar los archivos del módulo
Copia sin alterar su contenido interno:
- `01-prisma/seed-almacen-medicamentos.js` → `backend/prisma/seed-almacen-medicamentos.js`
- `02-backend/modules/almacen-medicamentos/` → `backend/src/modules/almacen-medicamentos/`
- `03-frontend/core/models/almacen-medicamentos.model.ts` → `frontend/src/app/core/models/almacen-medicamentos.model.ts`
- `03-frontend/core/services/almacen-medicamentos.service.ts` → `frontend/src/app/core/services/almacen-medicamentos.service.ts`
- `03-frontend/features/almacen-medicamentos/` → `frontend/src/app/features/almacen-medicamentos/`

### Paso 3 — Integrar modelos Prisma y ejecutar migración
1. Agrega el contenido de `01-prisma/models-y-migracion.prisma` al final de `backend/prisma/schema.prisma`.
2. Agrega las relaciones inversas en los modelos núcleo existentes de `schema.prisma`:
   - En `model Usuario`:
     ```prisma
     almMedIngresos         AlmMedIngreso[]
     almMedSalidas          AlmMedSalida[]
     almMedCierresMensuales AlmMedCierreMensual[]
     ```
   - En `model Establecimiento`:
     ```prisma
     almMedUnidadesDestino  AlmMedUnidadDestino[]
     almMedSolicitantes     AlmMedSolicitante[]
     almMedIngresos         AlmMedIngreso[]
     almMedLotes            AlmMedLote[]
     almMedSalidas          AlmMedSalida[]
     almMedDetalleSalidas   AlmMedDetalleSalida[]
     almMedCierresMensuales AlmMedCierreMensual[]
     almMedCierreDetalles   AlmMedCierreMensualDetalle[]
     ```
   - En `model Medicamento`:
     ```prisma
     almMedProductos        AlmMedProducto[]
     ```
   *(Nota: Si en el schema de Ricardo no existe `model Medicamento`, quita la relación `medicamentoCatalogo` de `AlmMedProducto` y deja `medicamentoCatalogoId Int?` como campo escalar opcional para mantener la independencia total).*
3. Ejecuta desde `backend/`:
   ```bash
   npx prisma migrate dev --name add_almacen_medicamentos
   npx prisma generate
   ```

### Paso 4 — Cargar los datos reales en PostgreSQL
Importa el archivo exclusivo de datos reales del módulo (`05-base-de-datos/alm_med_datos_reales.sql`) sobre la base de datos de INTEGRA (reemplaza `<USUARIO>`, `<HOST>`, `<PUERTO>`, `<BASE_DE_DATOS>`):

```bash
psql -h <HOST> -p <PUERTO> -U <USUARIO> -d <BASE_DE_DATOS> -f 05-base-de-datos/alm_med_datos_reales.sql
```

> **Importante sobre `sedeId` y `usuarioId`:** En los registros históricos importados (`alm_med_ingresos`, `alm_med_lotes`, `alm_med_salidas`, `alm_med_cierres_mensuales`), los campos `sede_id` y `usuario_id` pueden apuntar a IDs del entorno origen (`1`, `null`, etc.). Si la base de datos de Ricardo tiene restricciones FK activas y no coincide el `usuario_id` o `sede_id`, `alm_med_datos_reales.sql` incluye `SET session_replication_role = replica;` durante la carga y ajusta automáticamente todas las secuencias (`setval`). Si deseas vincular los registros históricos a una sede específica de Ricardo, actualiza opcionalmente `sede_id` en `alm_med_*` después de la carga al `id` de su `Establecimiento` correspondiente.

Verifica que los conteos en PostgreSQL coincidan:
- `alm_med_partidas`: **12**
- `alm_med_productos`: **4,497**
- `alm_med_proveedores`: **156**
- `alm_med_unidades_destino`: **31**
- `alm_med_lotes`: **322**

### Paso 5 — Configurar backend y frontend en INTEGRA
1. **`backend/config/catalogos-globales-sede.json`** (si existe en el proyecto de Ricardo): agrega dentro de `"modelos"`:
   ```json
   "AlmMedPartida": "Catálogo global de partidas presupuestarias del almacén de medicamentos",
   "AlmMedProducto": "Catálogo global LINAME/insumos del almacén de medicamentos",
   "AlmMedProveedor": "Catálogo global de proveedores del almacén de medicamentos"
   ```
2. **`backend/src/app.js`**: monta las rutas del módulo:
   ```javascript
   const almacenMedicamentosRoutes = require('./modules/almacen-medicamentos/almacen-medicamentos.routes');
   app.use('/api/almacen-medicamentos', almacenMedicamentosRoutes);
   ```
   *(Verifica que `ROLES_OPERACION` en `almacen-medicamentos.routes.js` incluya los roles que Ricardo autorice para operar almacén).*
3. **`frontend/src/app/app-routing.module.ts`**: registra la ruta lazy bajo el layout principal (`AppShellComponent`):
   ```typescript
   {
     path: 'almacen-medicamentos',
     loadChildren: () =>
       import('./features/almacen-medicamentos/almacen-medicamentos.module').then(
         (m) => m.AlmacenMedicamentosModule
       ),
   },
   ```
4. **`frontend/src/assets/data/modulos.json` y `menus.json`**:
   - Agrega el módulo con nombre **`"Almacén de Medicamentos"`**, ruta **`"/almacen-medicamentos"`**, en el grupo/ubicación del menú que **Ricardo decida**.
   - Agrega las **7 entradas de menú** exactamente como figuran en `04-registro/INSTRUCCIONES_MONTAJE.md` (`Inventario`, `Registrar Ingreso`, `Registrar Salida`, `Reembolsos`, `Kardex / Movimientos`, `Reportes`, `Cierre y Resumen Mensual`).

### Paso 6 — Verificación Obligatoria Post-Instalación
1. **Pruebas unitarias backend:**
   ```bash
   cd backend
   npx jest src/modules/almacen-medicamentos/almacen-medicamentos.service.test.js
   ```
   Debe pasar **7/7 tests**.
2. **Compilación frontend:**
   ```bash
   cd frontend
   npx ng build --configuration development
   ```
   Debe compilar con **0 errores**.
3. **Prueba funcional en navegador:**
   - Verificar que otros módulos de INTEGRA de Ricardo sigan funcionando sin cambios.
   - Abrir **Almacén de Medicamentos** y probar:
     - Carga de `Inventario` (`4,497` productos, filtros y semáforo).
     - `Registrar Ingreso` (desplegable de 156 proveedores, buscador de 100 productos prioritarios + búsqueda remota, campo automático `Importe total (Bs.)`, generación de PDF).
     - `Registrar Salida` (desplegable de 31 unidades de destino, `2. Selección de Lotes`, descuento FEFO y PDF).
     - `Reembolsos` (correlativo compartido con sufijo `-RMB`, fecha de factura y consolidación CPP).
     - `Kardex / Movimientos` (desplegables inteligentes de producto y proveedor/destino).
     - `Reportes` y `Cierre y Resumen Mensual` (PDFs y Excel).
