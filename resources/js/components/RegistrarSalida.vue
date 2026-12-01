<template>
  <div class="salida-container">
  <form class="salida-card" @submit.prevent="procesarSalida" novalidate>
    <div v-if="mensajeExito" class="alert alert-success rounded-3 salida-alert p-3 shadow-sm">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2">
          <span class="fs-4">✅</span>
          <div>
            <strong>¡Salida registrada exitosamente!</strong>
            <div class="small">
              Nota de Salida N.º <strong>{{ salidaRegistrada?.numero_salida ?? numeroSalida - 1 }}</strong> guardada en el sistema.
            </div>
          </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
          <button
            v-if="salidaRegistrada?.id"
            type="button"
            class="btn btn-sm btn-success fw-bold d-inline-flex align-items-center gap-1 shadow-sm"
            :disabled="descargandoPdf"
            @click="descargarPdfSalida()"
          >
            <span v-if="descargandoPdf" class="spinner-border spinner-border-sm" role="status"></span>
            <span v-else>📄</span>
            <span>Descargar Comprobante PDF</span>
          </button>
          <button
            type="button"
            class="btn btn-sm btn-outline-success"
            @click="continuarNuevaSalida"
          >
            ➕ Nueva Salida / Continuar
          </button>
          <button type="button" class="btn-close ms-1" @click="mensajeExito = ''"></button>
        </div>
      </div>
    </div>
    <div v-if="error" class="alert alert-danger rounded-3 salida-alert">
      {{ error }} <button type="button" class="btn-close" @click="error = ''"></button>
    </div>

    <div class="salida-hero">
      <div><h2>Nota de salida del almacén</h2><p>Registro y control de salidas de medicamentos del almacén.</p></div>
      <div class="salida-note"><span>N.º DE NOTA DE SALIDA</span><strong>{{ numeroSalida ?? 'Consultando…' }}</strong></div>
    </div>

    <div class="salida-body">
      <section class="salida-section">
        <div class="section-heading"><div><span class="section-kicker">REGISTRO DE SALIDA</span><h3>Datos de la nota</h3></div></div>
        <div class="section-content">
          <div class="row g-3">
            <div class="col-lg-3 col-md-6"><label>Fecha de salida</label><input v-model="form.fecha_salida" type="date" class="form-control" required></div>
            <div class="col-lg-3 col-md-6"><label>N.º de salida</label><input :value="numeroSalida ?? 'Cargando...'" type="text" class="form-control fw-bold" readonly><small class="field-help">Correlativo automático.</small></div>
            <div class="col-lg-6"><label>Almacén de origen</label><input v-model.trim="form.almacen_origen" type="text" class="form-control" maxlength="150"></div>

            <div class="col-lg-6">
              <label>Destino / establecimiento</label>
              <div class="unidad-solicitante-selector">
                <label class="unidad-field-label">Seleccionar unidad solicitante</label>
                <div class="unidad-busqueda-wrapper">
                  <input
                    v-model="busquedaUnidadSolicitante"
                    @focus="mostrarSugerenciasUnidad = true"
                    type="text"
                    class="form-control"
                    placeholder="Escriba el nombre de la unidad..."
                    autocomplete="off"
                    aria-label="Buscar unidad solicitante"
                  >
                  <button
                    v-if="busquedaUnidadSolicitante"
                    type="button"
                    class="unidad-busqueda-limpiar"
                    @click="limpiarBusquedaUnidad"
                    title="Limpiar búsqueda"
                    aria-label="Limpiar búsqueda"
                  >×</button>
                </div>

                <div
                  v-if="mostrarSugerenciasUnidad"
                  class="unidad-sugerencias"
                >
                  <div class="unidad-sugerencias-title">
                    {{ busquedaUnidadSolicitante ? 'Sugerencias encontradas' : 'Unidades solicitantes oficiales' }}
                  </div>
                  <button
                    v-for="unidad in unidadesSolicitantesFiltradas"
                    :key="unidad"
                    type="button"
                    class="unidad-sugerencia"
                    @mousedown.prevent="seleccionarUnidadSolicitante(unidad)"
                  >
                    {{ unidad }}
                  </button>
                  <div v-if="unidadesSolicitantesFiltradas.length === 0" class="unidad-sin-resultados">
                    No se encontraron unidades que coincidan con la búsqueda.
                  </div>
                </div>

                <div v-if="form.destino_establecimiento" class="unidad-seleccionada">
                  <span>Destino seleccionado:</span>
                  <strong>{{ form.destino_establecimiento }}</strong>
                </div>

                <small class="field-help">
                  Escriba para buscar y seleccione una unidad de la lista de sugerencias.
                </small>
              </div>
            </div>
            <div class="col-lg-6"><label>N.º de pedido / documento</label><input v-model.trim="form.numero_pedido" type="text" class="form-control" maxlength="100" placeholder="Número del documento físico"></div>

            <div class="col-lg-6">
              <label>Responsable que solicita *</label>
              <select
                v-model="form.solicitado_por"
                class="form-select"
                required
              >
                <option value="">-- Seleccionar solicitante --</option>
                <option
                  v-for="s in solicitantes"
                  :key="s.id"
                  :value="s.nombre"
                >
                  {{ s.nombre }}{{ s.cargo ? ' (' + s.cargo + ')' : '' }}
                </option>
              </select>

              <button
                type="button"
                class="btn btn-outline-primary btn-sm mt-2"
                @click="alternarFormularioSolicitante"
              >
                {{ mostrarFormularioSolicitante ? 'Cancelar nuevo solicitante' : '+ Añadir solicitante' }}
              </button>

              <div v-if="mostrarFormularioSolicitante" class="nuevo-solicitante-box mt-2">
                <div class="small fw-semibold text-primary mb-2">Nuevo solicitante</div>
                <input
                  v-model.trim="nuevoSolicitante.nombre"
                  class="form-control form-control-sm mb-2"
                  placeholder="Nombre y apellido *"
                  maxlength="255"
                  @keydown.enter.prevent="guardarSolicitante"
                >
                <input
                  v-model.trim="nuevoSolicitante.cargo"
                  class="form-control form-control-sm mb-2"
                  placeholder="Cargo / Especialidad (opcional)"
                  maxlength="255"
                  @keydown.enter.prevent="guardarSolicitante"
                >
                <div v-if="errorSolicitante" class="alert alert-danger py-2 px-3 small mb-2">{{ errorSolicitante }}</div>
                <button
                  type="button"
                  class="btn btn-primary btn-sm w-100"
                  :disabled="guardandoSolicitante || !nuevoSolicitante.nombre"
                  @click="guardarSolicitante"
                >
                  {{ guardandoSolicitante ? 'Guardando…' : 'Guardar solicitante' }}
                </button>
              </div>
            </div>
            <div class="col-12"><label>Observaciones</label><textarea v-model.trim="form.observaciones" class="form-control" rows="2" placeholder="Observaciones adicionales"></textarea></div>
          </div>
        </div>
      </section>

      <section class="salida-section">
        <div class="section-heading"><div><span class="section-kicker">DETALLE</span><h3>Agregar productos</h3></div><span class="count-badge">{{ detalles.length }} {{ detalles.length === 1 ? 'medicamento' : 'medicamentos' }}</span></div>
        <div class="section-content">
          <div class="row g-3 align-items-start">
            <div class="col-lg-5 position-relative">
              <label>Buscar producto *</label>
              <div class="input-group">
                <span class="input-group-text search-icon">⌕</span>
                <input
                  ref="buscadorMedicamento"
                  v-model="textoBusqueda"
                  type="text"
                  class="form-control"
                  placeholder="Código LINAME o nombre del producto..."
                  autocomplete="off"
                  @input="buscarMedicamentos"
                  @keydown.down.prevent="moverSeleccionResultado(1)"
                  @keydown.up.prevent="moverSeleccionResultado(-1)"
                  @keydown.enter.prevent="confirmarBusquedaMedicamentoEnter"
                  @keydown.escape="mostrarResultados = false"
                >
              </div>
              <div v-if="mostrarResultados" class="product-results">
                <button
                  v-for="(medicamento, idx) in resultadosMedicamentos"
                  :key="medicamento.id"
                  type="button"
                  :class="{ 'active-result': idx === indiceResultadoActivo }"
                  @mouseenter="indiceResultadoActivo = idx"
                  @click="seleccionarMedicamento(medicamento)"
                >
                  <strong>{{ medicamento.nombre }}</strong><small>{{ medicamento.codigo }}<span v-if="medicamento.concentracion"> · {{ medicamento.concentracion }}</span><span v-if="medicamento.forma_farmaceutica"> · {{ medicamento.forma_farmaceutica }}</span></small>
                </button>
                <div v-if="resultadosMedicamentos.length === 0 && !buscandoMedicamentos" class="result-empty">No se encontraron productos.</div>
                <div v-if="buscandoMedicamentos" class="result-empty">Buscando productos...</div>
              </div>
              <div v-if="medicamentoSeleccionado" class="selected-product"><div><strong>{{ medicamentoSeleccionado.nombre }}</strong><small>{{ medicamentoSeleccionado.codigo }}<span v-if="medicamentoSeleccionado.concentracion"> · {{ medicamentoSeleccionado.concentracion }}</span></small></div><button type="button" @click="limpiarSeleccionMedicamento">×</button></div>
            </div>
            <div class="col-lg-4">
              <label>Lote *</label>
              <select
                v-model="loteSeleccionadoId"
                class="form-select"
                :disabled="!medicamentoSeleccionado || cargandoLotes"
                @keydown.enter.prevent="confirmarDetalleEnter"
              >
                <option value="" disabled>{{ !medicamentoSeleccionado ? 'Seleccione primero un medicamento' : cargandoLotes ? 'Cargando lotes...' : 'Seleccione un lote...' }}</option>
                <option v-for="lote in lotesDisponibles" :key="lote.id" :value="lote.id">{{ lote.codigo_lote }} — Stock: {{ lote.cantidad_actual }} — Vence: {{ formatearFecha(lote.fecha_vencimiento) }}</option>
              </select>
              <div v-if="loteSeleccionado" class="lot-info">Stock: <strong>{{ loteSeleccionado.cantidad_actual }}</strong> · Vence: {{ formatearFecha(loteSeleccionado.fecha_vencimiento) }}</div>
            </div>
            <div class="col-lg-3">
              <label>Cantidad *</label>
              <input
                ref="inputCantidad"
                v-model.number="cantidadDetalle"
                type="number"
                min="1"
                :max="loteSeleccionado?.cantidad_actual || undefined"
                class="form-control fw-bold"
                :disabled="!loteSeleccionado"
                @keydown.enter.prevent="confirmarDetalleEnter"
              >
              <div class="add-actions-under-qty mt-2 d-grid gap-2">
                <button
                  type="button"
                  class="btn btn-csc-orange fw-bold w-100"
                  :disabled="!puedeAgregarDetalle || procesando"
                  @click="agregarDetalle"
                >
                  {{ indiceEditando !== null ? 'Actualizar producto' : '+ Agregar producto' }}
                </button>
                <button
                  v-if="indiceEditando !== null"
                  type="button"
                  class="btn btn-outline-csc btn-sm w-100"
                  @click="cancelarEdicion"
                >
                  Cancelar edición
                </button>
              </div>
              <div
                v-if="loteSeleccionado && cantidadDetalle > loteSeleccionado.cantidad_actual"
                class="text-danger small fw-bold mt-1"
              >
                La cantidad supera el stock disponible.
              </div>
            </div>
          </div>
        </div>
      </section>

      <section class="salida-section">
        <div class="section-heading"><div><span class="section-kicker">PRODUCTOS</span><h3>Detalle de la salida</h3></div><span class="count-badge">{{ totalUnidades }} unidades</span></div>
        <div v-if="detalles.length" class="table-responsive">
          <table class="salida-table"><thead><tr><th>#</th><th>Medicamento</th><th>Lote</th><th>Vencimiento</th><th class="text-center">Cantidad</th><th class="text-center">Acciones</th></tr></thead>
          <tbody><tr v-for="(detalle, index) in detalles" :key="detalle.lote_id">
            <td>{{ index + 1 }}</td><td><strong>{{ detalle.nombre }}</strong><small>{{ detalle.codigo }}<span v-if="detalle.concentracion"> · {{ detalle.concentracion }}</span></small></td><td>{{ detalle.codigo_lote }}</td><td>{{ formatearFecha(detalle.fecha_vencimiento) }}</td><td class="text-center fw-bold">{{ detalle.cantidad }}</td>
            <td class="text-center"><button type="button" class="action-blue" @click="editarDetalle(index)">Editar</button><button type="button" class="action-orange" @click="eliminarDetalle(index)">Eliminar</button></td>
          </tr></tbody>
          <tfoot><tr><td colspan="4" class="text-end fw-bold">Total de unidades:</td><td class="text-center fw-bold">{{ totalUnidades }}</td><td></td></tr></tfoot></table>
        </div>
        <div v-else class="empty-details"><strong>Todavía no hay productos agregados.</strong><span>Busque un producto arriba y agréguelo al detalle.</span></div>
      </section>

      <div class="salida-footer-actions"><span v-if="detalles.length === 0">Agregue al menos un medicamento para guardar la salida.</span><button type="submit" class="btn btn-csc-orange px-5 shadow fw-bold" :disabled="procesando || !puedeGuardar"><span v-if="procesando" class="spinner-border spinner-border-sm me-2"></span>{{ procesando ? 'Guardando salida...' : 'Guardar salida' }}</button></div>
    </div>
  </form>

  <!-- MODAL CONFIRMACIÓN POST-REGISTRO -->
  <div v-if="mostrarModalExito" class="salida-modal-backdrop" @click.self="continuarNuevaSalida">
    <div class="salida-modal-dialog">
      <div class="salida-modal-content">
        <div class="salida-modal-header bg-success text-white">
          <h5 class="m-0 fw-bold">✅ Salida Registrada con Éxito</h5>
          <button type="button" class="btn-close btn-close-white" @click="continuarNuevaSalida"></button>
        </div>
        <div class="salida-modal-body p-4 text-center">
          <div class="salida-success-badge mb-3">
            <span class="fs-1">📄</span>
          </div>
          <h4 class="fw-bold mb-1">Nota de Salida N.º {{ salidaRegistrada?.numero_salida }}</h4>
          <p class="text-muted small mb-3">
            La transacción ha sido guardada y el stock se ha descontado correctamente del inventario.
          </p>
          <div class="bg-light p-3 rounded-3 text-start small border mb-4">
            <div class="d-flex justify-content-between py-1 border-bottom">
              <span class="text-muted">Fecha:</span>
              <strong>{{ salidaRegistrada?.fecha_salida }}</strong>
            </div>
            <div class="d-flex justify-content-between py-1 border-bottom">
              <span class="text-muted">Destino:</span>
              <strong>{{ salidaRegistrada?.establecimiento?.nombre || salidaRegistrada?.destino_establecimiento || '—' }}</strong>
            </div>
            <div class="d-flex justify-content-between py-1">
              <span class="text-muted">Solicitado por:</span>
              <strong>{{ salidaRegistrada?.solicitado_por || '—' }}</strong>
            </div>
          </div>
          <div class="d-flex flex-column gap-2">
            <button
              type="button"
              class="btn btn-success btn-lg fw-bold d-flex align-items-center justify-content-center gap-2 shadow-sm"
              :disabled="descargandoPdf"
              @click="descargarPdfSalida()"
            >
              <span v-if="descargandoPdf" class="spinner-border spinner-border-sm"></span>
              <span v-else>📥</span>
              <span>Descargar Comprobante PDF</span>
            </button>
            <button
              type="button"
              class="btn btn-outline-secondary"
              @click="continuarNuevaSalida"
            >
              ➕ Nueva Salida / Continuar
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
  </div>
</template>

<script setup>
import { unidadesSolicitantes } from '../data/unidadesSolicitantes';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import axios from 'axios'


/*
|--------------------------------------------------------------------------
| ESTADO DE LA CABECERA
|--------------------------------------------------------------------------
*/

const form = ref({
  fecha_salida: obtenerFechaLocal(),
  almacen_origen: 'REGIONAL LA PAZ',
  establecimiento_id: '',
  numero_pedido: '',
  solicitado_por: '',
  entregado_a: '',
  observaciones: ''
})

const numeroSalida = ref(null)
const cargandoNumeroSalida = ref(false)


/*
|--------------------------------------------------------------------------
| ESTABLECIMIENTOS
|--------------------------------------------------------------------------
*/

const establecimientos = ref([])
const cargandoEstablecimientos = ref(false)


/*
|--------------------------------------------------------------------------
| BUSCADOR DE MEDICAMENTOS
|--------------------------------------------------------------------------
*/

const textoBusqueda = ref('')
const resultadosMedicamentos = ref([])
const medicamentoSeleccionado = ref(null)

const buscandoMedicamentos = ref(false)
const mostrarResultados = ref(false)
const indiceResultadoActivo = ref(0)

const buscadorMedicamento = ref(null)
const inputCantidad = ref(null)

let temporizadorBusqueda = null


/*
|--------------------------------------------------------------------------
| LOTES
|--------------------------------------------------------------------------
*/

const lotesDisponibles = ref([])
const loteSeleccionadoId = ref('')
const cargandoLotes = ref(false)


/*
|--------------------------------------------------------------------------
| DETALLE
|--------------------------------------------------------------------------
*/

const cantidadDetalle = ref(1)
const detalles = ref([])

// null = estamos agregando
// número = estamos editando ese detalle
const indiceEditando = ref(null)


/*
|--------------------------------------------------------------------------
| ESTADO GENERAL
|--------------------------------------------------------------------------
*/

const procesando = ref(false)
const mensajeExito = ref('')
const error = ref('')
const salidaRegistrada = ref(null)
const mostrarModalExito = ref(false)
const descargandoPdf = ref(false)

const descargarPdfSalida = async (salidaId = null) => {
  const id = salidaId || salidaRegistrada.value?.id
  if (!id) return

  descargandoPdf.value = true
  try {
    const r = await axios.get(`api/reportes/salidas/${id}/pdf`, { responseType: 'blob' })
    const blob = new Blob([r.data], { type: 'application/pdf' })
    const url = window.URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = `nota-salida-${salidaRegistrada.value?.numero_salida || id}.pdf`
    document.body.appendChild(a)
    a.click()
    a.remove()
    setTimeout(() => window.URL.revokeObjectURL(url), 2000)
  } catch (err) {
    console.error('Error al descargar comprobante PDF:', err)
    const token = localStorage.getItem('token') || ''
    window.open(`api/reportes/salidas/${id}/pdf${token ? '?token=' + encodeURIComponent(token) : ''}`, '_blank')
  } finally {
    descargandoPdf.value = false
  }
}

const continuarNuevaSalida = () => {
  mostrarModalExito.value = false
  salidaRegistrada.value = null
  mensajeExito.value = ''
}


/*
|--------------------------------------------------------------------------
| RESPONSABLES / SOLICITANTES
|--------------------------------------------------------------------------
*/

const solicitantes = ref([])
const mostrarFormularioSolicitante = ref(false)
const guardandoSolicitante = ref(false)
const errorSolicitante = ref('')
const nuevoSolicitante = ref({ nombre: '', cargo: '' })

const normalizarTexto = (valor = '') =>
  String(valor)
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
    .trim()

const cargarSolicitantes = async () => {
  try {
    const { data } = await axios.get('api/solicitantes')
    solicitantes.value = Array.isArray(data) ? data : []
  } catch (e) {
    console.error('Error cargando solicitantes:', e)
  }
}

const alternarFormularioSolicitante = () => {
  mostrarFormularioSolicitante.value = !mostrarFormularioSolicitante.value
  errorSolicitante.value = ''
  if (!mostrarFormularioSolicitante.value) {
    nuevoSolicitante.value = { nombre: '', cargo: '' }
  }
}

const guardarSolicitante = async () => {
  if (!nuevoSolicitante.value.nombre?.trim()) return
  guardandoSolicitante.value = true
  errorSolicitante.value = ''

  try {
    const { data } = await axios.post('api/solicitantes', nuevoSolicitante.value)
    const solicitanteGuardado = data.solicitante || data

    const existe = solicitantes.value.some(s => s.id === solicitanteGuardado.id || normalizarTexto(s.nombre) === normalizarTexto(solicitanteGuardado.nombre))
    if (!existe) {
      solicitantes.value.push(solicitanteGuardado)
      solicitantes.value.sort((a, b) => a.nombre.localeCompare(b.nombre, 'es', { sensitivity: 'base' }))
    }

    form.value.solicitado_por = solicitanteGuardado.nombre
    mostrarFormularioSolicitante.value = false
    nuevoSolicitante.value = { nombre: '', cargo: '' }
  } catch (error) {
    console.error('Error guardando solicitante:', error)
    errorSolicitante.value = error.response?.data?.message || 'Error al guardar el solicitante.'
  } finally {
    guardandoSolicitante.value = false
  }
}

const clickFueraSolicitante = (evento) => {
  const wrap = evento.target?.closest?.('.solicitante-search-wrap')
  if (!wrap) {
    cerrarSolicitantes()
  }
}


/*
|--------------------------------------------------------------------------
| COMPUTED
|--------------------------------------------------------------------------
*/

const loteSeleccionado = computed(() => {
  if (!loteSeleccionadoId.value) {
    return null
  }

  return lotesDisponibles.value.find(
    lote => String(lote.id) === String(loteSeleccionadoId.value)
  ) || null
})


const puedeAgregarDetalle = computed(() => {
  return (
    medicamentoSeleccionado.value &&
    loteSeleccionado.value &&
    Number.isInteger(Number(cantidadDetalle.value)) &&
    Number(cantidadDetalle.value) >= 1 &&
    Number(cantidadDetalle.value) <= Number(loteSeleccionado.value.cantidad_actual)
  )
})


const puedeGuardar = computed(() => {
  return Boolean(
    form.value.fecha_salida &&
    form.value.almacen_origen?.trim() &&
    form.value.destino_establecimiento?.trim() &&
    form.value.solicitado_por?.trim() &&
    detalles.value.length > 0 &&
    detalles.value.every(detalle => Number(detalle.lote_id) > 0 && Number(detalle.cantidad) >= 1)
  )
})


const totalUnidades = computed(() => {
  return detalles.value.reduce(
    (total, detalle) => total + Number(detalle.cantidad),
    0
  )
})


/*
|--------------------------------------------------------------------------
| FECHA LOCAL
|--------------------------------------------------------------------------
*/

function obtenerFechaLocal() {
  const fecha = new Date()

  const año = fecha.getFullYear()
  const mes = String(fecha.getMonth() + 1).padStart(2, '0')
  const dia = String(fecha.getDate()).padStart(2, '0')

  return `${año}-${mes}-${dia}`
}


/*
|--------------------------------------------------------------------------
| FORMATO DE FECHA
|--------------------------------------------------------------------------
*/

function formatearFecha(fecha) {
  if (!fecha) {
    return '-'
  }

  // La API devuelve normalmente YYYY-MM-DD
  const partes = String(fecha).slice(0, 10).split('-')

  if (partes.length !== 3) {
    return fecha
  }

  return `${partes[2]}/${partes[1]}/${partes[0]}`
}


/*
|--------------------------------------------------------------------------
| SIGUIENTE NÚMERO DE SALIDA
|--------------------------------------------------------------------------
*/

const cargarSiguienteNumeroSalida = async () => {
  cargandoNumeroSalida.value = true

  try {
    const fecha = form.value?.fecha_salida || ''
    const respuesta = await axios.get('api/salidas/siguiente-numero', {
      params: fecha ? { fecha } : {}
    })
    numeroSalida.value = respuesta.data?.numero_salida ?? null
  } catch (e) {
    console.error(e)
    numeroSalida.value = null
  } finally {
    cargandoNumeroSalida.value = false
  }
}

watch(() => form.value?.fecha_salida, () => {
  cargarSiguienteNumeroSalida()
})


/*
|--------------------------------------------------------------------------
| CARGAR ESTABLECIMIENTOS
|--------------------------------------------------------------------------
*/

const cargarEstablecimientos = async () => {
  cargandoEstablecimientos.value = true

  try {
    const respuesta = await axios.get('api/establecimientos')

    establecimientos.value = respuesta.data
  } catch (e) {
    console.error(e)

    error.value =
      e.response?.data?.message ||
      'No se pudieron cargar los establecimientos.'
  } finally {
    cargandoEstablecimientos.value = false
  }
}


/*
|--------------------------------------------------------------------------
| BUSCAR MEDICAMENTOS
|--------------------------------------------------------------------------
*/

const buscarMedicamentos = () => {
  mostrarResultados.value = true

  clearTimeout(temporizadorBusqueda)

  const termino = textoBusqueda.value.trim()

  // No hacemos consultas para búsquedas demasiado cortas.
  if (termino.length < 2) {
    resultadosMedicamentos.value = []
    return
  }

  temporizadorBusqueda = setTimeout(async () => {

    buscandoMedicamentos.value = true
    error.value = ''

    try {
      const respuesta = await axios.get('api/medicamentos', {
        params: {
          buscar: termino
        }
      })

      resultadosMedicamentos.value = respuesta.data
      indiceResultadoActivo.value = 0

    } catch (e) {
      console.error(e)

      resultadosMedicamentos.value = []

      error.value =
        e.response?.data?.message ||
        'No se pudieron buscar los medicamentos.'
    } finally {
      buscandoMedicamentos.value = false
    }

  }, 250)
}

const moverSeleccionResultado = (direccion) => {
  if (!mostrarResultados.value || resultadosMedicamentos.value.length === 0) return
  const total = resultadosMedicamentos.value.length
  indiceResultadoActivo.value = (indiceResultadoActivo.value + direccion + total) % total
}

const confirmarBusquedaMedicamentoEnter = async () => {
  if (mostrarResultados.value && resultadosMedicamentos.value.length > 0) {
    const idx = indiceResultadoActivo.value >= 0 && indiceResultadoActivo.value < resultadosMedicamentos.value.length
      ? indiceResultadoActivo.value
      : 0
    await seleccionarMedicamento(resultadosMedicamentos.value[idx])
    return
  }

  // Si el usuario escribió rápido y presionó Enter antes del debounce
  const termino = textoBusqueda.value.trim()
  if (termino.length >= 2 && !medicamentoSeleccionado.value) {
    clearTimeout(temporizadorBusqueda)
    buscandoMedicamentos.value = true
    try {
      const respuesta = await axios.get('api/medicamentos', { params: { buscar: termino } })
      resultadosMedicamentos.value = respuesta.data
      indiceResultadoActivo.value = 0
      if (resultadosMedicamentos.value.length > 0) {
        await seleccionarMedicamento(resultadosMedicamentos.value[0])
      } else {
        mostrarResultados.value = true
      }
    } catch (e) {
      console.error(e)
    } finally {
      buscandoMedicamentos.value = false
    }
    return
  }

  // Si ya hay un medicamento seleccionado, Enter confirma agregar el detalle
  if (puedeAgregarDetalle.value && !procesando.value) {
    agregarDetalle()
  }
}

const confirmarDetalleEnter = () => {
  if (puedeAgregarDetalle.value && !procesando.value) {
    agregarDetalle()
  }
}


/*
|--------------------------------------------------------------------------
| SELECCIONAR MEDICAMENTO
|--------------------------------------------------------------------------
*/

const seleccionarMedicamento = async (medicamento) => {

  medicamentoSeleccionado.value = medicamento

  textoBusqueda.value = ''
  resultadosMedicamentos.value = []
  mostrarResultados.value = false
  indiceResultadoActivo.value = 0

  loteSeleccionadoId.value = ''
  lotesDisponibles.value = []

  cantidadDetalle.value = 1

  await cargarLotes(medicamento.id)

  await nextTick()
  if (loteSeleccionadoId.value) {
    inputCantidad.value?.focus()
    inputCantidad.value?.select?.()
  }
}


/*
|--------------------------------------------------------------------------
| CARGAR LOTES DEL MEDICAMENTO
|--------------------------------------------------------------------------
*/

const cargarLotes = async (medicamentoId) => {

  if (!medicamentoId) {
    return
  }

  cargandoLotes.value = true
  error.value = ''

  try {

    const respuesta = await axios.get(
      `api/medicamentos/${medicamentoId}/lotes`
    )

    lotesDisponibles.value = respuesta.data

    /*
     * La API ya entrega los lotes ordenados por vencimiento.
     * Por eso el primero es la sugerencia FEFO.
     */
    if (lotesDisponibles.value.length > 0) {
      loteSeleccionadoId.value = lotesDisponibles.value[0].id
    } else {
      error.value =
        'El medicamento seleccionado no tiene lotes con stock disponible.'
    }

  } catch (e) {
    console.error(e)

    lotesDisponibles.value = []
    loteSeleccionadoId.value = ''

    error.value =
      e.response?.data?.message ||
      'No se pudieron cargar los lotes del medicamento.'
  } finally {
    cargandoLotes.value = false
  }
}


/*
|--------------------------------------------------------------------------
| LIMPIAR SELECCIÓN DE MEDICAMENTO
|--------------------------------------------------------------------------
*/

const limpiarSeleccionMedicamento = () => {

  medicamentoSeleccionado.value = null

  textoBusqueda.value = ''
  resultadosMedicamentos.value = []

  lotesDisponibles.value = []
  loteSeleccionadoId.value = ''

  cantidadDetalle.value = 1

  indiceEditando.value = null
}


/*
|--------------------------------------------------------------------------
| AGREGAR / ACTUALIZAR DETALLE
|--------------------------------------------------------------------------
*/

const agregarDetalle = () => {

  if (!puedeAgregarDetalle.value) {
    error.value = 'Complete correctamente medicamento, lote y cantidad.'
    return
  }

  const medicamento = medicamentoSeleccionado.value
  const lote = loteSeleccionado.value
  const cantidad = Number(cantidadDetalle.value)

  /*
   * Si estamos editando un detalle existente...
   */
  if (indiceEditando.value !== null) {

    const indiceActual = indiceEditando.value

    /*
     * Comprobamos si el lote elegido ya existe en otro detalle.
     */
    const indiceDuplicado = detalles.value.findIndex(
      (detalle, index) =>
        index !== indiceActual &&
        String(detalle.lote_id) === String(lote.id)
    )

    if (indiceDuplicado !== -1) {

      const deseaSumar = window.confirm(
        'Este lote ya está incluido en la salida. ¿Desea sumar la cantidad al detalle existente?'
      )

      if (!deseaSumar) {
        return
      }

      const cantidadTotal =
        Number(detalles.value[indiceDuplicado].cantidad) + cantidad

      if (cantidadTotal > Number(lote.cantidad_actual)) {
        error.value =
          `La cantidad total supera el stock disponible del lote. ` +
          `Disponible: ${lote.cantidad_actual}.`

        return
      }

      detalles.value[indiceDuplicado].cantidad = cantidadTotal

      detalles.value.splice(indiceActual, 1)

      cancelarEdicion()

      return
    }

    /*
     * No hay duplicado: actualizamos directamente.
     */
    detalles.value[indiceActual] = crearDetalle(
      medicamento,
      lote,
      cantidad
    )

    cancelarEdicion()

    return
  }


  /*
   * Si estamos agregando un detalle nuevo,
   * primero verificamos si el lote ya está incluido.
   */
  const indiceDuplicado = detalles.value.findIndex(
    detalle =>
      String(detalle.lote_id) === String(lote.id)
  )

  if (indiceDuplicado !== -1) {

    const deseaSumar = window.confirm(
      'Este lote ya está incluido en la salida. ¿Desea sumar la nueva cantidad?'
    )

    if (!deseaSumar) {
      return
    }

    const cantidadTotal =
      Number(detalles.value[indiceDuplicado].cantidad) + cantidad

    if (cantidadTotal > Number(lote.cantidad_actual)) {
      error.value =
        `La cantidad total supera el stock disponible del lote. ` +
        `Disponible: ${lote.cantidad_actual}.`

      return
    }

    detalles.value[indiceDuplicado].cantidad = cantidadTotal

    limpiarLineaCaptura()

    return
  }


  /*
   * Agregar nuevo detalle.
   */
  detalles.value.push(
    crearDetalle(
      medicamento,
      lote,
      cantidad
    )
  )

  limpiarLineaCaptura()
}


/*
|--------------------------------------------------------------------------
| CREAR OBJETO DE DETALLE
|--------------------------------------------------------------------------
*/

function crearDetalle(medicamento, lote, cantidad) {

  return {
    lote_id: lote.id,
    cantidad: Number(cantidad),

    medicamento_id: medicamento.id,
    codigo: medicamento.codigo,
    nombre: medicamento.nombre,
    concentracion: medicamento.concentracion || '',
    forma_farmaceutica: medicamento.forma_farmaceutica || '',
    unidad_presentacion: medicamento.unidad_presentacion || '',

    codigo_lote: lote.codigo_lote,
    fecha_vencimiento: lote.fecha_vencimiento,
    stock_disponible: Number(lote.cantidad_actual)
  }
}


/*
|--------------------------------------------------------------------------
| LIMPIAR LÍNEA DE CAPTURA
|--------------------------------------------------------------------------
*/

const limpiarLineaCaptura = async () => {

  medicamentoSeleccionado.value = null

  textoBusqueda.value = ''

  resultadosMedicamentos.value = []

  lotesDisponibles.value = []
  loteSeleccionadoId.value = ''

  cantidadDetalle.value = 1

  indiceEditando.value = null

  await nextTick()

  buscadorMedicamento.value?.focus()
}


/*
|--------------------------------------------------------------------------
| EDITAR DETALLE
|--------------------------------------------------------------------------
*/

const editarDetalle = async (index) => {

  const detalle = detalles.value[index]

  if (!detalle) {
    return
  }

  indiceEditando.value = index

  medicamentoSeleccionado.value = {
    id: detalle.medicamento_id,
    codigo: detalle.codigo,
    nombre: detalle.nombre,
    concentracion: detalle.concentracion,
    forma_farmaceutica: detalle.forma_farmaceutica,
    unidad_presentacion: detalle.unidad_presentacion
  }

  textoBusqueda.value = ''

  await cargarLotes(detalle.medicamento_id)

  /*
   * Después de cargar los lotes seleccionamos el lote
   * específico que tenía el detalle.
   */
  const loteExiste = lotesDisponibles.value.some(
    lote => String(lote.id) === String(detalle.lote_id)
  )

  if (loteExiste) {
    loteSeleccionadoId.value = detalle.lote_id
  }

  cantidadDetalle.value = detalle.cantidad

  await nextTick()

  window.scrollTo({
    top: 0,
    behavior: 'smooth'
  })
}


/*
|--------------------------------------------------------------------------
| CANCELAR EDICIÓN
|--------------------------------------------------------------------------
*/

const cancelarEdicion = () => {

  indiceEditando.value = null

  limpiarLineaCaptura()
}


/*
|--------------------------------------------------------------------------
| ELIMINAR DETALLE
|--------------------------------------------------------------------------
*/

const eliminarDetalle = (index) => {

  const detalle = detalles.value[index]

  if (!detalle) {
    return
  }

  const confirmar = window.confirm(
    `¿Desea eliminar "${detalle.nombre}" del detalle de la salida?`
  )

  if (!confirmar) {
    return
  }

  detalles.value.splice(index, 1)

  if (indiceEditando.value === index) {
    cancelarEdicion()
  }
}


/*
|--------------------------------------------------------------------------
| PROCESAR SALIDA
|--------------------------------------------------------------------------
*/

const procesarSalida = async () => {

  error.value = ''
  mensajeExito.value = ''

  if (!puedeGuardar.value) {

    error.value =
      'Complete la fecha, almacén de origen, destino, responsable y agregue al menos un producto.'

    return
  }

  procesando.value = true

  try {

    /*
     * Enviamos únicamente la estructura que espera
     * SalidaController → SalidaService.
     */
    const payload = {
      fecha_salida: form.value.fecha_salida,
      almacen_origen: form.value.almacen_origen.trim(),
      establecimiento_id: form.value.establecimiento_id ? Number(form.value.establecimiento_id) : null,
      destino_establecimiento: form.value.destino_establecimiento.trim(),
      numero_pedido: form.value.numero_pedido.trim() || null,
      solicitado_por: form.value.solicitado_por.trim(),
      entregado_a: null,
      observaciones: form.value.observaciones.trim() || null,

      detalle: detalles.value.map(detalle => ({
        lote_id: Number(detalle.lote_id),
        cantidad: Number(detalle.cantidad)
      }))
    }

    const respuesta = await axios.post(
      'api/salidas',
      payload
    )

    salidaRegistrada.value = respuesta.data?.salida || null
    mostrarModalExito.value = true

    mensajeExito.value =
      respuesta.data?.message ||
      'Salida registrada correctamente.'

    /*
     * Limpiamos todo después de una respuesta exitosa.
     */
    form.value = {
      fecha_salida: obtenerFechaLocal(),
      almacen_origen: 'REGIONAL LA PAZ',
      establecimiento_id: '',
      numero_pedido: '',
      solicitado_por: '',
      entregado_a: null,
      observaciones: ''
    }

    numeroSalida.value = Number(respuesta.data?.salida?.numero_salida || 0) + 1

    detalles.value = []

    await limpiarLineaCaptura()

  } catch (e) {

    console.error(e)

    /*
     * Laravel puede devolver errores de validación
     * en response.data.errors.
     */
    if (e.response?.status === 422) {

      const errores = e.response.data.errors

      if (errores) {

        const mensajes = Object.values(errores)
          .flat()
          .join(' ')

        error.value =
          mensajes ||
          e.response.data.message ||
          'Revise los datos de la salida.'

      } else {

        error.value =
          e.response.data.message ||
          'Revise los datos de la salida.'
      }

    } else {

      error.value =
        e.response?.data?.message ||
        'No se pudo registrar la salida.'
    }

  } finally {

    procesando.value = false
  }
}


/*
|--------------------------------------------------------------------------
| INICIO
|--------------------------------------------------------------------------
*/

onMounted(async () => {

  await Promise.all([
    cargarEstablecimientos(),
    cargarSiguienteNumeroSalida(),
    cargarSolicitantes()
  ])

  await nextTick()

  buscadorMedicamento.value?.focus()
})

onMounted(() => {
  document.addEventListener('click', cerrarSugerenciasUnidad);
});

onBeforeUnmount(() => {
  document.removeEventListener('click', cerrarSugerenciasUnidad);
});

const busquedaUnidadSolicitante = ref('');
const mostrarSugerenciasUnidad = ref(false);

const normalizarTextoUnidad = (valor = '') =>
  String(valor)
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, ' ')
    .trim();

const unidadesSolicitantesFiltradas = computed(() => {
  const termino = normalizarTextoUnidad(busquedaUnidadSolicitante.value);

  if (!termino) {
    return unidadesSolicitantes;
  }

  const palabras = termino.split(/\s+/).filter(Boolean);

  return unidadesSolicitantes.filter((unidad) => {
    const texto = normalizarTextoUnidad(unidad);
    return palabras.every((palabra) => texto.includes(palabra));
  });
});

const buscarIdEstablecimiento = (nombreUnidad) => {
  const buscado = normalizarTextoUnidad(nombreUnidad);

  const encontrado = establecimientos.value.find((establecimiento) => {
    return normalizarTextoUnidad(establecimiento.nombre) === buscado;
  });

  return encontrado?.id ?? '';
};

const seleccionarUnidadSolicitante = (unidad) => {
  if (!unidad) {
    form.value.destino_establecimiento = '';
    form.value.establecimiento_id = '';
    return;
  }

  form.value.destino_establecimiento = unidad;
  form.value.establecimiento_id = buscarIdEstablecimiento(unidad);
  busquedaUnidadSolicitante.value = unidad;
  mostrarSugerenciasUnidad.value = false;
  error.value = '';
};

const limpiarBusquedaUnidad = () => {
  busquedaUnidadSolicitante.value = '';
  mostrarSugerenciasUnidad.value = true;
};

const cerrarSugerenciasUnidad = (evento) => {
  const selector = evento.target?.closest?.('.unidad-solicitante-selector');
  if (!selector) {
    mostrarSugerenciasUnidad.value = false;
  }
};
</script>
<style scoped>
.unidad-solicitante-selector {
    position: relative;
}
.unidad-busqueda-wrapper {
    position: relative;
}
.unidad-busqueda-limpiar {
    position: absolute;
    right: 8px;
    top: 50%;
    transform: translateY(-50%);
    border: 0;
    background: transparent;
    color: #6c757d;
    font-size: 20px;
    line-height: 1;
    cursor: pointer;
    padding: 0 4px;
}
.unidad-busqueda-limpiar:hover {
    color: #0b3d62;
}
.unidad-solicitante-selector select {
    min-height: 42px;
}


.unidad-field-label{
  display:block;
  color:#0b3d62;
  font-size:.72rem;
  font-weight:800;
  margin:0 0 5px;
}
.unidad-sugerencias{
  position:absolute;
  z-index:1060;
  left:0;
  right:0;
  margin-top:4px;
  background:#fff;
  border:1px solid #d6e0e8;
  border-radius:9px;
  box-shadow:0 12px 25px rgba(20,48,70,.16);
  max-height:270px;
  overflow-y:auto;
}
.unidad-sugerencias-title{
  padding:9px 11px;
  background:#f5f8fb;
  border-bottom:1px solid #e1e7ed;
  color:#0b3d62;
  font-size:.7rem;
  font-weight:800;
  position:sticky;
  top:0;
  z-index:1;
}
.unidad-sugerencia{
  display:block;
  width:100%;
  border:0;
  border-bottom:1px solid #edf1f4;
  background:#fff;
  text-align:left;
  padding:9px 11px;
  color:#173c5a;
  font-size:.78rem;
  font-weight:600;
}
.unidad-sugerencia:hover{
  background:#eef5fa;
  color:#0b3d62;
}
.unidad-sin-resultados{
  padding:12px;
  text-align:center;
  color:#71808f;
  font-size:.75rem;
}
.unidad-seleccionada{
  margin-top:7px;
  padding:7px 9px;
  border:1px solid #cfe3f0;
  border-left:4px solid #e85d04;
  border-radius:7px;
  background:#f7fafc;
  color:#71808f;
  font-size:.7rem;
}
.unidad-seleccionada strong{
  display:block;
  color:#0b3d62;
  font-size:.76rem;
  margin-top:2px;
}
.salida-card{background:#fff;border:1px solid #e1e7ed;border-radius:14px;overflow:hidden;box-shadow:0 5px 20px rgba(20,48,70,.07)}
.salida-alert{margin:18px 22px 0}.salida-hero{background:#0b3d62;color:#fff;border-bottom:4px solid #e85d04;min-height:88px;padding:18px 22px;display:flex;align-items:center;justify-content:space-between;gap:20px}.salida-hero h2{font-size:1.45rem;margin:0 0 4px;font-weight:700}.salida-hero p{margin:0;color:rgba(255,255,255,.85);font-size:.88rem}
.salida-note{min-width:170px;border:1px solid rgba(255,255,255,.65);text-align:center;background:#fff;color:#0b3d62;border-radius:8px;overflow:hidden}.salida-note span{display:block;background:#0b3d62;color:#fff;font-size:.68rem;font-weight:800;padding:5px}.salida-note strong{display:block;color:#e85d04;font-size:1.15rem;padding:6px}
.salida-body{padding:22px}.salida-section{border:1px solid #dbe4eb;border-radius:11px;background:#fff;margin-bottom:20px;overflow:visible}.section-heading{min-height:66px;padding:12px 18px;border-left:4px solid #e85d04;background:#f7fafc;display:flex;align-items:center;justify-content:space-between;gap:12px;border-bottom:1px solid #e1e7ed}.section-kicker{display:block;color:#e85d04;font-size:.68rem;font-weight:800;letter-spacing:.04em}.section-heading h3{margin:2px 0 0;color:#0b3d62;font-size:1.05rem}.section-content{padding:18px}.salida-section label{display:block;color:#173c5a;font-size:.78rem;font-weight:800;margin-bottom:5px}.field-help{display:block;color:#71808f;font-size:.7rem;margin-top:4px}.count-badge{background:#0b3d62;color:#fff;border-radius:999px;padding:6px 10px;font-size:.7rem;font-weight:800}
.nuevo-solicitante-box{padding:10px;background:#f7fafc;border:1px solid #d9e4eb;border-radius:8px}
.search-icon{background:#f1f5f8;color:#0b3d62;border-color:#ced9e2;font-weight:900}.product-results{position:absolute;z-index:1050;left:12px;right:12px;top:calc(100% + 4px);background:#fff;border:1px solid #d6e0e8;border-radius:9px;box-shadow:0 12px 25px rgba(20,48,70,.16);overflow:hidden;max-height:280px;overflow-y:auto}.product-results button{display:block;width:100%;border:0;border-bottom:1px solid #edf1f4;background:#fff;text-align:left;padding:9px 11px;color:#173c5a}.product-results button:hover,.product-results button.active-result{background:#eef5fa;outline:none}.product-results strong,.selected-product strong{display:block}.product-results small,.selected-product small{display:block;color:#71808f;margin-top:2px}.result-empty{padding:12px;text-align:center;color:#71808f}.selected-product{margin-top:8px;padding:9px 11px;border:1px solid #dbe4eb;border-left:4px solid #e85d04;border-radius:8px;background:#f8fafc;display:flex;justify-content:space-between;align-items:center}.selected-product button{border:0;background:#fff;color:#b42318;font-size:1.1rem}.lot-info{margin-top:7px;color:#137a45;background:#edf8f1;border:1px solid #cce8d8;border-radius:7px;padding:6px 8px;font-size:.72rem}.add-actions{display:flex;align-items:center;gap:9px;margin-top:15px}.btn-outline-csc{border:1px solid #0b3d62;background:#fff;color:#0b3d62;border-radius:7px;padding:8px 13px}
.salida-table{width:100%;border-collapse:collapse}.salida-table th{background:#0b3d62;color:#fff;padding:10px 9px;font-size:.76rem;text-align:left}.salida-table td{padding:10px 9px;border-bottom:1px solid #e3e9ee;color:#26394b}.salida-table td small{display:block;color:#71808f;margin-top:2px;font-size:.72rem}.salida-table tfoot td{background:#f5f8fb;border-bottom:0}.action-blue,.action-orange{border-radius:6px;padding:5px 9px;font-size:.72rem;font-weight:700;margin:0 3px}.action-blue{border:1px solid #0b3d62;background:#fff;color:#0b3d62}.action-orange{border:0;background:#e85d04;color:#fff}.empty-details{padding:28px;text-align:center;color:#71808f;background:#f8fafc}.empty-details strong,.empty-details span{display:block}.empty-details strong{color:#0b3d62;margin-bottom:3px}.salida-modal-backdrop{position:fixed;inset:0;background:rgba(15,23,42,.65);backdrop-filter:blur(3px);display:flex;align-items:center;justify-content:center;z-index:1060;padding:1rem}
.salida-modal-dialog{max-width:480px;width:100%}
.salida-modal-content{background:#fff;border-radius:14px;overflow:hidden;box-shadow:0 20px 40px rgba(0,0,0,.22)}
.salida-modal-header{padding:1rem 1.25rem;display:flex;align-items:center;justify-content:space-between}
.salida-success-badge{width:68px;height:68px;background:#e8f5e9;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto}
@media(max-width:800px){.salida-hero{align-items:flex-start;flex-direction:column}.salida-note{width:100%}.salida-body{padding:14px}.add-actions,.salida-footer-actions{align-items:stretch;flex-direction:column}.salida-footer-actions .btn{width:100%}}
</style>
