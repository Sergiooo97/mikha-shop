<script setup>
import { computed, reactive, ref } from 'vue'
import { api } from '../../api.js'
import { avisar, confirmar } from '../../estado/avisos.js'
import { aCentavos, aPesos } from '../../formato.js'
import FotoProducto from '../../componentes/FotoProducto.vue'
import Icono from '../../componentes/Icono.vue'

const props = defineProps({
  producto: { type: Object, default: null },
  categorias: { type: Array, required: true },
  // Las cajas ya usadas, para sugerirlas y no escribir «C-1» en uno y «C-001» en otro.
  ubicaciones: { type: Array, default: () => [] },
})
const emit = defineEmits(['guardado', 'borrado', 'cerrar', 'etiquetas'])

const p = props.producto
const form = reactive({
  nombre: p?.nombre || '',
  sku: p?.sku || '',
  codigoBarras: p?.codigoBarras || '',
  ubicacion: p?.ubicacion || '',
  descripcion: p?.descripcion || '',
  precio: p ? aPesos(p.precio) : '',
  precioAnterior: p?.precioAnterior ? aPesos(p.precioAnterior) : '',
  stock: p?.stock ?? 0,
  stockMinimo: p?.stockMinimo ?? 3,
  categoriaId: p?.categoria?.id ?? '',
  activo: p?.activo ?? true,
  enLinea: p?.enLinea ?? true,
  destacado: p?.destacado ?? false,
  envioGratis: p?.envioGratis ?? false,
})

const actual = ref(p)
const errores = ref({})
const guardando = ref(false)
const subiendo = ref(false)
const entradaFoto = ref(null)

const color = () => props.categorias.find((c) => c.id === Number(form.categoriaId))?.color || 'coral'

async function guardar() {
  errores.value = {}
  const precio = aCentavos(form.precio)
  const anterior = form.precioAnterior === '' ? null : aCentavos(form.precioAnterior)
  if (!Number.isFinite(precio) || precio < 0) errores.value.precio = 'Escribe el precio.'
  if (anterior !== null && !Number.isFinite(anterior)) errores.value.precioAnterior = 'No es un importe válido.'
  if (Object.keys(errores.value).length) return

  guardando.value = true
  try {
    const datos = {
      ...form,
      precio,
      precioAnterior: anterior,
      stock: Number(form.stock),
      stockMinimo: Number(form.stockMinimo),
      categoriaId: form.categoriaId === '' ? null : Number(form.categoriaId),
    }
    const guardado = actual.value
      ? await api(`/admin/productos/${actual.value.id}`, { metodo: 'PUT', datos })
      : await api('/admin/productos', { metodo: 'POST', datos })
    const nuevo = !actual.value
    actual.value = guardado
    form.sku = guardado.sku
    form.ubicacion = guardado.ubicacion || ''
    emit('guardado', guardado)
    avisar(nuevo ? 'Producto creado. Ya puedes agregarle una foto.' : 'Cambios guardados.')
  } catch (e) {
    errores.value = e.campos || {}
    avisar(e.message, 'error')
  } finally {
    guardando.value = false
  }
}

// Galería: las direcciones llegan como /api/imagenes/<nombre>; las acciones usan el nombre.
const MAX_FOTOS = 6
const nombreDe = (url) => url.split('/').pop()
const fotos = computed(() => actual.value?.imagenes ?? (actual.value?.imagen ? [actual.value.imagen] : []))
const quedan = computed(() => MAX_FOTOS - fotos.value.length)
const progreso = ref('')

// Se pueden elegir varias; se suben de una en una (juntas pasarían el límite del hosting).
async function subirFotos(evento) {
  const archivos = [...(evento.target.files || [])]
  evento.target.value = ''
  if (!archivos.length || !actual.value) return
  if (archivos.length > quedan.value) avisar(`Sólo caben ${quedan.value} fotos más: se suben las primeras.`, 'error')
  const lote = archivos.slice(0, quedan.value)
  subiendo.value = true
  try {
    for (const [i, archivo] of lote.entries()) {
      progreso.value = lote.length > 1 ? `Subiendo ${i + 1} de ${lote.length}…` : 'Subiendo…'
      const datos = new FormData()
      datos.append('imagen', archivo)
      actual.value = await api(`/admin/productos/${actual.value.id}/imagen`, { metodo: 'POST', archivo: datos })
      emit('guardado', actual.value)
    }
    avisar(lote.length > 1 ? `${lote.length} fotos agregadas.` : 'Foto agregada.')
  } catch (e) {
    avisar(e.message, 'error')
  } finally {
    subiendo.value = false
    progreso.value = ''
  }
}

async function quitarFoto(url) {
  const ok = await confirmar({ titulo: '¿Quitar esta foto?', texto: 'Se borra del producto y no se puede recuperar.', aceptar: 'Quitar foto', peligro: true })
  if (!ok) return
  try {
    actual.value = await api(`/admin/productos/${actual.value.id}/imagen/${nombreDe(url)}`, { metodo: 'DELETE' })
    emit('guardado', actual.value)
  } catch (e) {
    avisar(e.message, 'error')
  }
}

async function ordenar(nuevo) {
  try {
    actual.value = await api(`/admin/productos/${actual.value.id}/imagenes`, { metodo: 'PUT', datos: { orden: nuevo.map(nombreDe) } })
    emit('guardado', actual.value)
  } catch (e) {
    avisar(e.message, 'error')
  }
}

function hacerPortada(i) {
  const lista = [...fotos.value]
  const [elegida] = lista.splice(i, 1)
  ordenar([elegida, ...lista])
}

function mover(i, paso) {
  const lista = [...fotos.value]
  ;[lista[i], lista[i + paso]] = [lista[i + paso], lista[i]]
  ordenar(lista)
}

async function borrar() {
  const ok = await confirmar({
    titulo: `¿Borrar «${actual.value.nombre}»?`,
    texto: actual.value.prueba
      ? 'Es un producto de prueba: se borra con sus fotos y su folio.'
      : 'Sólo se puede si no aparece en ninguna venta o pedido (si no, desmarca «Activo»). Su folio queda en blanco para volver a registrarlo con la misma etiqueta.',
    aceptar: 'Borrar producto',
    peligro: true,
  })
  if (!ok) return
  try {
    await api(`/admin/productos/${actual.value.id}`, { metodo: 'DELETE' })
    emit('borrado', actual.value.id)
    avisar('Producto borrado.')
  } catch (e) {
    avisar(e.message, 'error')
  }
}
</script>

<template>
  <div class="velo" @click.self="emit('cerrar')" @keydown.esc="emit('cerrar')">
    <form class="dialogo ancho" role="dialog" aria-modal="true" :aria-label="actual ? 'Editar producto' : 'Nuevo producto'" novalidate @submit.prevent="guardar">
      <button class="boton fantasma icono cerrar" type="button" aria-label="Cerrar" @click="emit('cerrar')"><Icono nombre="cerrar" /></button>
      <span class="etiqueta">{{ actual ? 'Editar' : 'Nuevo' }}</span>
      <h2 class="raya">{{ actual ? actual.nombre : 'Nuevo producto' }}</h2>
      <p v-if="actual?.prueba" class="insignia aviso aviso-prueba">Producto de prueba ({{ actual.sku }}): no se vende en ningún canal. Se borra desde Folios → Prueba.</p>

      <div class="disposicion">
        <div class="lado-foto">
          <div class="galeria-fotos">
            <figure v-for="(f, i) in fotos" :key="f" class="miniatura" :class="{ portada: i === 0 }">
              <img :src="f" :alt="`Foto ${i + 1} de ${form.nombre}`" />
              <span v-if="i === 0" class="marca-portada">Portada</span>
              <div class="acciones-foto">
                <button v-if="i > 0" type="button" title="Hacer portada" aria-label="Hacer portada" @click="hacerPortada(i)">
                  <Icono nombre="destello" :tam="14" />
                </button>
                <button v-if="i > 0" type="button" title="Mover antes" aria-label="Mover antes" @click="mover(i, -1)"><Icono nombre="atras" :tam="14" /></button>
                <button v-if="i < fotos.length - 1" type="button" title="Mover después" aria-label="Mover después" @click="mover(i, 1)">
                  <Icono nombre="flecha" :tam="14" />
                </button>
                <button type="button" class="quitar" title="Quitar foto" aria-label="Quitar foto" @click="quitarFoto(f)"><Icono nombre="cerrar" :tam="14" /></button>
              </div>
            </figure>
            <button v-if="actual && quedan > 0" type="button" class="agregar-foto" :disabled="subiendo" @click="entradaFoto.click()">
              <span v-if="subiendo" class="cargando" />
              <Icono v-else nombre="foto" :tam="22" />
              <span>{{ subiendo ? progreso : fotos.length ? 'Agregar' : 'Subir fotos' }}</span>
              <small class="num">{{ fotos.length }}/{{ MAX_FOTOS }}</small>
            </button>
            <FotoProducto v-if="!actual" class="miniatura" :imagen="null" :nombre="form.nombre || '?'" :color="color()" />
          </div>
          <input ref="entradaFoto" type="file" accept="image/jpeg,image/png,image/webp" multiple class="solo-lector" @change="subirFotos" />
          <p v-if="!actual" class="ayuda">Guarda el producto para poder subirle fotos (hasta {{ MAX_FOTOS }}).</p>
          <p v-else class="ayuda">Hasta {{ MAX_FOTOS }} fotos; la primera es la portada.</p>
        </div>

        <div class="rejilla-form">
          <label class="campo completo" :class="{ error: errores.nombre }">
            <span>Nombre</span>
            <input v-model="form.nombre" class="entrada" maxlength="160" required />
            <small v-if="errores.nombre" class="mensaje-error">{{ errores.nombre }}</small>
          </label>
          <label class="campo" :class="{ error: errores.precio }">
            <span>Precio de venta ($)</span>
            <input v-model="form.precio" class="entrada num" inputmode="decimal" placeholder="0.00" />
            <small v-if="errores.precio" class="mensaje-error">{{ errores.precio }}</small>
          </label>
          <label class="campo" :class="{ error: errores.precioAnterior }">
            <span>Precio anterior ($) <span class="tenue">— oferta</span></span>
            <input v-model="form.precioAnterior" class="entrada num" inputmode="decimal" placeholder="Opcional" />
            <small v-if="errores.precioAnterior" class="mensaje-error">{{ errores.precioAnterior }}</small>
          </label>
          <label class="campo" :class="{ error: errores.stock }">
            <span>Existencias</span>
            <input v-model="form.stock" class="entrada num" type="number" min="0" step="1" />
            <small v-if="errores.stock" class="mensaje-error">{{ errores.stock }}</small>
          </label>
          <label class="campo" :class="{ error: errores.stockMinimo }">
            <span>Avisar al bajar de</span>
            <input v-model="form.stockMinimo" class="entrada num" type="number" min="0" step="1" />
          </label>
          <label class="campo" :class="{ error: errores.sku }">
            <span>SKU <span class="tenue">— folio</span></span>
            <input v-model="form.sku" class="entrada num" maxlength="40" placeholder="Vacío: el siguiente (P-00001…)" autocapitalize="characters" />
            <small v-if="errores.sku" class="mensaje-error">{{ errores.sku }}</small>
            <small v-else class="ayuda">Lo que lleva su etiqueta QR. Bórralo y guarda para darle un folio nuevo.</small>
          </label>
          <label class="campo">
            <span>Código de barras</span>
            <input v-model="form.codigoBarras" class="entrada" maxlength="40" placeholder="Escanéalo aquí" />
          </label>
          <label class="campo" :class="{ error: errores.ubicacion }">
            <span>Ubicación <span class="tenue">— caja</span></span>
            <input v-model="form.ubicacion" class="entrada" list="ubicaciones-usadas" maxlength="30" placeholder="C-001" autocapitalize="characters" />
            <datalist id="ubicaciones-usadas">
              <option v-for="u in ubicaciones" :key="u" :value="u" />
            </datalist>
            <small v-if="errores.ubicacion" class="mensaje-error">{{ errores.ubicacion }}</small>
            <small v-else class="ayuda">Dónde está guardado. Sólo lo ve el personal.</small>
          </label>
          <label class="campo completo" :class="{ error: errores.categoriaId }">
            <span>Categoría</span>
            <select v-model="form.categoriaId" class="entrada">
              <option value="">Sin categoría</option>
              <option v-for="c in categorias" :key="c.id" :value="c.id">{{ c.nombre }}</option>
            </select>
          </label>
          <label class="campo completo">
            <span>Descripción</span>
            <textarea v-model="form.descripcion" class="entrada" maxlength="5000" />
          </label>
          <div class="completo fila envuelve casillas">
            <label class="casilla"><input v-model="form.activo" type="checkbox" /> Activo (se vende)</label>
            <label class="casilla"><input v-model="form.enLinea" type="checkbox" /> Visible en la tienda en línea</label>
            <label class="casilla"><input v-model="form.destacado" type="checkbox" /> Destacado en portada</label>
            <label class="casilla"><input v-model="form.envioGratis" type="checkbox" /> Envío gratis (promoción)</label>
          </div>
        </div>
      </div>

      <div class="fila entre pie">
        <div v-if="actual" class="fila">
          <button class="boton fantasma" type="button" style="color: var(--peligro)" @click="borrar"><Icono nombre="basura" :tam="18" /> Borrar</button>
          <button class="boton fantasma" type="button" title="Imprimir su etiqueta QR" @click="emit('etiquetas', actual)"><Icono nombre="qr" :tam="18" /> Etiqueta</button>
        </div>
        <span v-else />
        <div class="fila">
          <button class="boton suave" type="button" @click="emit('cerrar')">Cerrar</button>
          <button class="boton" type="submit" :disabled="guardando">{{ guardando ? 'Guardando…' : 'Guardar' }}</button>
        </div>
      </div>
    </form>
  </div>
</template>

<style scoped>
.aviso-prueba {
  margin: -12px 0 18px;
  white-space: normal;
}

h2 {
  margin: 6px 0 24px;
  padding-right: 40px;
}

.disposicion {
  display: grid;
  grid-template-columns: 220px 1fr;
  gap: 24px;
}

.lado-foto {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.galeria-fotos {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 8px;
}

.miniatura {
  position: relative;
  margin: 0;
  aspect-ratio: 1;
  overflow: hidden;
  border: 2px solid var(--borde);
  border-radius: var(--radio);
  background: var(--lavanda-50);
}

.miniatura img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.miniatura.portada {
  grid-column: span 2;
  border-color: var(--violeta-300);
}

.marca-portada {
  position: absolute;
  top: 6px;
  left: 6px;
  padding: 2px 8px;
  border-radius: var(--pildora);
  background: var(--violeta-fuerte);
  color: #fff;
  font-size: 0.7rem;
  font-weight: 700;
}

/* Siempre visibles (en el celular no hay «pasar el ratón»). */
.acciones-foto {
  position: absolute;
  right: 4px;
  bottom: 4px;
  display: flex;
  gap: 4px;
}

.acciones-foto button {
  display: grid;
  place-items: center;
  width: 28px;
  height: 28px;
  padding: 0;
  border: 0;
  border-radius: 50%;
  background: rgb(255 255 255 / 92%);
  color: var(--tinta);
  box-shadow: 0 1px 4px rgb(62 43 109 / 25%);
  cursor: pointer;
}

.acciones-foto button:hover {
  background: #fff;
  color: var(--violeta-fuerte);
}

.acciones-foto .quitar:hover {
  color: var(--peligro);
}

.agregar-foto {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 4px;
  aspect-ratio: 1;
  padding: 6px;
  border: 2px dashed var(--violeta-300);
  border-radius: var(--radio);
  background: var(--violeta-50);
  color: var(--violeta-fuerte);
  font-weight: 700;
  font-size: 0.8rem;
  text-align: center;
  cursor: pointer;
}

.agregar-foto:hover:not(:disabled) {
  background: var(--violeta-100);
}

.agregar-foto:disabled {
  cursor: progress;
}

.agregar-foto small {
  font-weight: 600;
  color: var(--texto-tenue);
}

/* Sin fotos todavía, el botón ocupa el lugar de la portada. */
.galeria-fotos > .agregar-foto:first-child {
  grid-column: span 2;
}

.casillas {
  gap: 18px;
}

.pie {
  margin-top: 24px;
  padding-top: 18px;
  border-top: 1px solid var(--borde);
}

@media (max-width: 640px) {
  .velo {
    place-items: end stretch;
    padding: 0;
  }

  .dialogo {
    width: 100%;
    max-height: 100dvh;
    padding: 22px 18px 0;
    border-radius: var(--radio-xl) var(--radio-xl) 0 0;
  }

  h2 {
    margin-bottom: 18px;
    font-size: 1.5rem;
  }

  .disposicion {
    grid-template-columns: 1fr;
    gap: 18px;
  }

  /* Tres por fila: la galería no se come la pantalla. */
  .galeria-fotos {
    grid-template-columns: repeat(3, 1fr);
  }

  .miniatura.portada,
  .galeria-fotos > .agregar-foto:first-child {
    grid-column: auto;
  }

  .acciones-foto {
    right: 3px;
    bottom: 3px;
    gap: 3px;
  }

  .acciones-foto button {
    width: 25px;
    height: 25px;
  }

  .casillas {
    flex-direction: column;
    align-items: flex-start;
    gap: 12px;
  }

  /* Guardar siempre a la vista, aunque el formulario sea largo. */
  .pie {
    position: sticky;
    bottom: 0;
    margin: 20px -18px 0;
    padding: 12px 18px calc(12px + env(safe-area-inset-bottom));
    background: var(--papel);
    box-shadow: 0 -8px 16px -12px rgb(62 43 109 / 30%);
  }
}
</style>
