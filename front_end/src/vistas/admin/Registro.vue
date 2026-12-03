<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import { api } from '../../api.js'
import { avisar, confirmar } from '../../estado/avisos.js'
import { aCentavos, dinero } from '../../formato.js'
import Escaner from '../../componentes/Escaner.vue'
import Icono from '../../componentes/Icono.vue'

/**
 * Registrar con cámara, pensado para el celular:
 *   1. Escanear: el folio pegado en la pieza (o su código de barras de fábrica).
 *   2. Foto: con la misma cámara, sin cambiar de app (hasta 6).
 *   3. Datos: nombre, precio, existencias... y a escanear el siguiente.
 *
 * Escanear la etiqueta de un contenedor («C-001») lo deja como contenedor
 * activo: todo lo que se registre después queda guardado ahí.
 *
 * Con «Sugerir datos con IA» encendido en el paso 2 (apagado por omisión, en
 * cada producto), al pasar a los datos un asistente con IA (Kimi; requiere
 * KIMI_API_KEY en el servidor) analiza las fotos y llena nombre, descripción y
 * categoría. En el paso 3 también se puede pedir con su botón. Sólo llena lo que
 * la persona no ha tocado, y todo se puede corregir antes de guardar.
 *
 * Modo prueba: los productos se registran con folio TEST- (escaneando una
 * etiqueta TEST- o «Sin etiqueta»), no se venden en ningún canal y se borran
 * de verdad desde panel → Folios → Prueba. Se apaga al salir de la pantalla.
 */
const MAX_FOTOS = 6
const CLAVE_CONTENEDOR = 'mikha.registro.contenedor'
const CLAVE_CATEGORIA = 'mikha.registro.categoria'

const paso = ref('escanear') // escanear | foto | datos
const escaner = ref(null)
const campoNombre = ref(null)
const categorias = ref([])
const contenedor = ref(localStorage.getItem(CLAVE_CONTENEDOR) || '')
/** Lo que se está registrando: `{ sku }` (folio) o `{ codigoBarras }` (de fábrica). */
const objetivo = ref(null)
/** Fotos tomadas: `{ archivo, url }` (url local, para la vista previa). */
const fotos = ref([])
const guardando = ref(false)
const errores = ref({})
const registrados = ref([])
/** Modo prueba (TEST-). Sólo en memoria: al volver a entrar, apagado. */
const prueba = ref(false)

// Asistente con IA.
/** Interruptor del paso 2: analizar las fotos al pasar a los datos. Apagado en cada producto. */
const conIA = ref(false)
const analizando = ref(false)
const sugerencia = ref(null)
const errorAsistente = ref('')
/** Campos que la persona ya escribió en este producto: el asistente no los pisa. */
const tocados = reactive(new Set())
let analizadas = ''
let turno = 0

const form = reactive({ nombre: '', precio: '', stock: 1, categoriaId: localStorage.getItem(CLAVE_CATEGORIA) || '', descripcion: '', enLinea: true })

watch(contenedor, (c) => (c ? localStorage.setItem(CLAVE_CONTENEDOR, c) : localStorage.removeItem(CLAVE_CONTENEDOR)))
watch(
  () => form.categoriaId,
  (c) => localStorage.setItem(CLAVE_CATEGORIA, c),
)

const etiquetaObjetivo = computed(
  () => objetivo.value?.sku || objetivo.value?.codigoBarras || (prueba.value ? 'un folio TEST- nuevo' : 'un folio nuevo'),
)

onMounted(async () => {
  document.title = 'Registrar con cámara · Mikha Store'
  try {
    categorias.value = await api('/admin/categorias')
  } catch (e) {
    avisar(e.message, 'error')
  }
})

onBeforeUnmount(() => fotos.value.forEach((f) => URL.revokeObjectURL(f.url)))

/** Paso 1: qué se escaneó. */
async function alLeer(codigo) {
  const r = await api(`/admin/folios/consulta/${encodeURIComponent(codigo)}`)
  switch (r.tipo) {
    case 'contenedor':
      contenedor.value = r.ubicacion
      return { ok: true, texto: `Contenedor ${r.ubicacion}${r.contenido?.productos ? ` (ya tiene ${r.contenido.productos})` : ''}: lo que registres queda ahí.` }
    case 'producto':
      return { ok: false, texto: `${r.producto.sku} ya es «${r.producto.nombre}».`, detalle: r.producto.ubicacion || '' }
    case 'folio':
      if (r.prueba && !prueba.value) return { ok: false, texto: `${r.folio} es un folio de prueba: activa «Modo prueba».` }
      if (!r.prueba && prueba.value) return { ok: false, texto: `${r.folio} es un folio real: apaga «Modo prueba» para usarlo, o usa «Sin etiqueta».` }
      empezar({ sku: r.folio })
      return { ok: true, texto: `${r.folio} libre` }
    case 'anulado':
      return { ok: false, texto: `${r.folio} está anulado. Reactívalo en panel → Folios o usa otra etiqueta.` }
    case 'codigo':
      empezar({ codigoBarras: r.codigo })
      return { ok: true, texto: `Código ${r.codigo} nuevo` }
    default:
      return { ok: false, texto: 'Ese código no es un folio de la tienda.' }
  }
}

function empezar(nuevo) {
  objetivo.value = nuevo
  errores.value = {}
  paso.value = 'foto'
}

/** Paso 2. */
async function tomarFoto() {
  if (fotos.value.length >= MAX_FOTOS) return
  try {
    const blob = await escaner.value.capturar()
    const archivo = new File([blob], `foto-${Date.now()}.jpg`, { type: 'image/jpeg' })
    fotos.value = [...fotos.value, { archivo, url: URL.createObjectURL(blob) }]
  } catch (e) {
    avisar(e.message, 'error')
  }
}

function quitarFoto(i) {
  URL.revokeObjectURL(fotos.value[i].url)
  fotos.value = fotos.value.filter((_, j) => j !== i)
}

async function aDatos() {
  paso.value = 'datos'
  // Las mismas fotos no se vuelven a analizar (p. ej. al regresar por otra foto y no tomarla).
  const firma = fotos.value.map((f) => f.url).join()
  if (conIA.value && fotos.value.length && firma !== analizadas) analizar()
  await nextTick()
  campoNombre.value?.focus()
}

/** Manda hasta 3 fotos al asistente y llena lo que la persona no ha escrito. */
async function analizar() {
  const mio = ++turno
  analizadas = fotos.value.map((f) => f.url).join()
  analizando.value = true
  errorAsistente.value = ''
  try {
    const datos = new FormData()
    fotos.value.slice(0, 3).forEach((f) => datos.append('fotos[]', f.archivo))
    if (objetivo.value?.codigoBarras) datos.append('codigoBarras', objetivo.value.codigoBarras)
    const r = await api('/admin/asistente/producto', { metodo: 'POST', archivo: datos })
    if (mio !== turno) return // Ya se canceló o se pasó a otro producto.
    sugerencia.value = r
    if (r.nombre && !tocados.has('nombre')) form.nombre = r.nombre
    if (r.descripcion && !tocados.has('descripcion')) form.descripcion = r.descripcion
    if (r.categoriaId && !tocados.has('categoria')) form.categoriaId = String(r.categoriaId)
  } catch (e) {
    if (mio === turno) {
      errorAsistente.value = e.message
      analizadas = ''
    }
  } finally {
    if (mio === turno) analizando.value = false
  }
}

/** La categoría que propuso el asistente cuando ninguna de las existentes encaja. */
async function crearCategoria() {
  try {
    const c = await api('/admin/categorias', { metodo: 'POST', datos: { nombre: sugerencia.value.categoriaNueva } })
    categorias.value = [...categorias.value, c]
    form.categoriaId = String(c.id)
    tocados.add('categoria')
    sugerencia.value = { ...sugerencia.value, categoriaNueva: null, categoria: c.nombre, categoriaId: c.id }
    avisar(`Categoría «${c.nombre}» creada.`)
  } catch (e) {
    avisar(e.message, 'error')
  }
}

/** Vuelve a escanear y olvida lo que iba a registrar. */
async function cancelar() {
  if (fotos.value.length || form.nombre) {
    const ok = await confirmar({ titulo: `¿Dejar ${etiquetaObjetivo.value} sin registrar?`, texto: 'Se pierden las fotos y los datos capturados.', aceptar: 'Dejarlo', peligro: true })
    if (!ok) return
  }
  reiniciar()
}

function reiniciar() {
  turno++
  conIA.value = false
  analizando.value = false
  sugerencia.value = null
  errorAsistente.value = ''
  analizadas = ''
  tocados.clear()
  fotos.value.forEach((f) => URL.revokeObjectURL(f.url))
  fotos.value = []
  objetivo.value = null
  errores.value = {}
  Object.assign(form, { nombre: '', precio: '', stock: 1, descripcion: '' })
  paso.value = 'escanear'
}

/** Paso 3: guarda el producto y luego sube sus fotos, de una en una. */
async function guardar() {
  errores.value = {}
  const precio = aCentavos(form.precio)
  if (!form.nombre.trim()) errores.value.nombre = 'Escribe el nombre.'
  if (!Number.isFinite(precio) || precio < 0) errores.value.precio = 'Escribe el precio.'
  if (Object.keys(errores.value).length) return

  guardando.value = true
  try {
    let producto = await api('/admin/productos', {
      metodo: 'POST',
      datos: {
        nombre: form.nombre,
        sku: objetivo.value.sku || '',
        codigoBarras: objetivo.value.codigoBarras || '',
        precio,
        stock: Number(form.stock) || 0,
        categoriaId: form.categoriaId === '' ? null : Number(form.categoriaId),
        ubicacion: contenedor.value,
        descripcion: form.descripcion,
        enLinea: form.enLinea,
        activo: true,
        prueba: prueba.value,
      },
    })
    let fallaron = 0
    for (const f of fotos.value) {
      const datos = new FormData()
      datos.append('imagen', f.archivo)
      try {
        producto = await api(`/admin/productos/${producto.id}/imagen`, { metodo: 'POST', archivo: datos })
      } catch {
        fallaron++
      }
    }
    registrados.value = [producto, ...registrados.value]
    if (fallaron) avisar(`«${producto.nombre}» quedó registrado, pero ${fallaron === 1 ? 'una foto no se pudo subir' : `${fallaron} fotos no se pudieron subir`}. Agrégalas desde Productos.`, 'error')
    else avisar(`${producto.sku} · «${producto.nombre}» registrado.`)
    reiniciar()
  } catch (e) {
    errores.value = e.campos || {}
    avisar(e.message, 'error')
  } finally {
    guardando.value = false
  }
}
</script>

<template>
  <div class="registro">
    <header class="barra" :class="{ 'de-prueba': prueba }">
      <RouterLink :to="{ name: 'admin-productos' }" class="boton fantasma claro icono" aria-label="Volver al panel" title="Volver al panel"><Icono nombre="atras" /></RouterLink>
      <div class="crece">
        <span class="etiqueta">Inventario</span>
        <h1>Registrar con cámara</h1>
      </div>
      <span v-if="prueba" class="insignia aviso">PRUEBA</span>
      <span v-if="registrados.length" class="insignia num cuenta" :title="`${registrados.length} registrados en esta sesión`">{{ registrados.length }} <Icono nombre="check" :tam="14" /></span>
    </header>

    <main class="columna">
      <ol class="pasos" aria-label="Pasos">
        <li :class="{ actual: paso === 'escanear', hecho: paso !== 'escanear' }">1 · Folio</li>
        <li :class="{ actual: paso === 'foto', hecho: paso === 'datos' }">2 · Foto</li>
        <li :class="{ actual: paso === 'datos' }">3 · Datos</li>
      </ol>

      <!-- La cámara sigue abierta del folio a la foto. -->
      <template v-if="paso !== 'datos'">
        <div v-if="objetivo" class="fila entre objetivo">
          <span>Registrando <strong class="num">{{ etiquetaObjetivo }}</strong></span>
          <button class="boton fantasma claro chico" type="button" @click="cancelar">Cancelar</button>
        </div>

        <Escaner
          ref="escaner"
          :modo="paso === 'foto' ? 'foto' : 'codigo'"
          :al-leer="alLeer"
          ayuda="Escanea el folio pegado en el producto, o su código de barras"
        />

        <template v-if="paso === 'escanear'">
          <label class="contenedor">
            <Icono nombre="caja" :tam="18" />
            <span>Contenedor</span>
            <input v-model.trim="contenedor" class="entrada" placeholder="Ninguno" maxlength="30" autocapitalize="characters" aria-label="Contenedor activo" />
            <button v-if="contenedor" class="boton fantasma claro icono chico" type="button" aria-label="Quitar contenedor" @click="contenedor = ''"><Icono nombre="cerrar" :tam="16" /></button>
          </label>
          <p class="pista">Escanea la etiqueta de un contenedor para guardar ahí lo que registres.</p>

          <button class="boton fantasma claro ancho" type="button" @click="empezar({ sku: '' })">
            <Icono nombre="mas" :tam="18" /> Sin etiqueta: asignarle {{ prueba ? 'un folio TEST-' : 'el siguiente folio' }}
          </button>

          <label class="interruptor" :class="{ encendido: prueba, 'de-prueba': prueba }">
            <input v-model="prueba" type="checkbox" role="switch" />
            <span class="riel" aria-hidden="true"><span class="perilla" /></span>
            <span class="crece">
              <strong>Modo prueba</strong>
              <small>{{ prueba ? 'Folios TEST-: no se venden y se borran desde Folios → Prueba.' : 'Apagado: lo que registres es real (folios P-).' }}</small>
            </span>
          </label>

          <section v-if="registrados.length" class="recientes">
            <h2>En esta sesión</h2>
            <ul>
              <li v-for="p in registrados" :key="p.id" class="fila entre">
                <span class="crece"><strong class="num">{{ p.sku }}</strong> · {{ p.nombre }}</span>
                <span class="num">{{ dinero(p.precio) }}</span>
                <span v-if="p.ubicacion" class="insignia tinta num">{{ p.ubicacion }}</span>
              </li>
            </ul>
          </section>
        </template>

        <template v-else>
          <div class="fotos">
            <div v-for="(f, i) in fotos" :key="f.url" class="miniatura">
              <img :src="f.url" :alt="`Foto ${i + 1}`" />
              <button type="button" class="quitar" :aria-label="`Quitar foto ${i + 1}`" @click="quitarFoto(i)"><Icono nombre="cerrar" :tam="14" /></button>
            </div>
          </div>
          <div class="acciones-foto">
            <button v-if="!fotos.length" class="boton fantasma claro" type="button" @click="aDatos">Sin foto</button>
            <span v-else />
            <button class="obturador" type="button" :disabled="fotos.length >= MAX_FOTOS" aria-label="Tomar foto" @click="tomarFoto" />
            <button class="boton" type="button" :disabled="!fotos.length" @click="aDatos">Siguiente <Icono nombre="flecha" :tam="18" /></button>
          </div>
          <p class="pista">{{ fotos.length }}/{{ MAX_FOTOS }} fotos · la primera es la portada.</p>
          <label class="interruptor" :class="{ encendido: conIA }">
            <input v-model="conIA" type="checkbox" role="switch" />
            <span class="riel" aria-hidden="true"><span class="perilla" /></span>
            <span class="crece">
              <strong class="fila"><Icono nombre="destello" :tam="16" /> Sugerir datos con IA</strong>
              <small>{{ conIA ? 'Al continuar, la IA propone nombre, descripción y categoría.' : 'Apagado: capturas los datos tú.' }}</small>
            </span>
          </label>
        </template>
      </template>

      <form v-else class="datos" @submit.prevent="guardar">
        <div class="fila entre objetivo">
          <span>Registrando <strong class="num">{{ etiquetaObjetivo }}</strong></span>
          <button class="boton fantasma claro chico" type="button" @click="cancelar">Cancelar</button>
        </div>

        <div class="fotos">
          <div v-for="(f, i) in fotos" :key="f.url" class="miniatura">
            <img :src="f.url" :alt="`Foto ${i + 1}`" />
          </div>
          <button v-if="fotos.length < MAX_FOTOS" type="button" class="miniatura mas-fotos" @click="paso = 'foto'">
            <Icono nombre="foto" :tam="22" /><span>{{ fotos.length ? 'Más' : 'Foto' }}</span>
          </button>
        </div>

        <!-- Siempre a la vista con fotos: si el servidor no lo tiene configurado, el botón lo dice. -->
        <section v-if="fotos.length" class="asistente" aria-live="polite">
          <div v-if="analizando" class="fila"><span class="cargando" /> Analizando las fotos… mientras, escribe el precio.</div>
          <template v-else-if="errorAsistente">
            <p>{{ errorAsistente }}</p>
            <button class="boton fantasma claro chico" type="button" @click="analizar">Reintentar</button>
          </template>
          <template v-else-if="sugerencia">
            <div class="fila entre">
              <strong class="fila"><Icono nombre="destello" :tam="16" /> Sugerido por IA · revisa antes de guardar</strong>
              <button class="boton fantasma claro chico" type="button" @click="analizar">Volver a sugerir</button>
            </div>
            <div class="fila envuelve chips">
              <span v-if="sugerencia.color" class="insignia">Color: {{ sugerencia.color }}</span>
              <span v-if="sugerencia.material" class="insignia">Material: {{ sugerencia.material }}</span>
              <span v-if="sugerencia.confianza === 'baja'" class="insignia aviso">No está seguro de qué producto es</span>
              <button v-if="sugerencia.categoriaNueva" class="boton suave chico" type="button" @click="crearCategoria">
                <Icono nombre="mas" :tam="14" /> Crear categoría «{{ sugerencia.categoriaNueva }}»
              </button>
            </div>
          </template>
          <div v-else class="fila entre">
            <span>Nombre, descripción y categoría a partir de las fotos.</span>
            <button class="boton chico" type="button" @click="analizar"><Icono nombre="destello" :tam="16" /> Sugerir con IA</button>
          </div>
        </section>

        <div class="tarjeta-datos">
          <label class="campo" :class="{ error: errores.nombre }">
            <span>Nombre</span>
            <input ref="campoNombre" v-model="form.nombre" class="entrada" maxlength="160" enterkeyhint="next" :placeholder="analizando ? 'El asistente lo está escribiendo…' : ''" @input="tocados.add('nombre')" />
            <small v-if="errores.nombre" class="mensaje-error">{{ errores.nombre }}</small>
          </label>
          <div class="dos">
            <label class="campo" :class="{ error: errores.precio }">
              <span>Precio ($)</span>
              <input v-model="form.precio" class="entrada num" inputmode="decimal" placeholder="0.00" />
              <small v-if="errores.precio" class="mensaje-error">{{ errores.precio }}</small>
            </label>
            <label class="campo" :class="{ error: errores.stock }">
              <span>Existencias</span>
              <input v-model="form.stock" class="entrada num" type="number" inputmode="numeric" min="0" step="1" />
              <small v-if="errores.stock" class="mensaje-error">{{ errores.stock }}</small>
            </label>
          </div>
          <div class="dos">
            <label class="campo" :class="{ error: errores.categoriaId }">
              <span>Categoría</span>
              <select v-model="form.categoriaId" class="entrada" @change="tocados.add('categoria')">
                <option value="">Sin categoría</option>
                <option v-for="c in categorias" :key="c.id" :value="String(c.id)">{{ c.nombre }}</option>
              </select>
            </label>
            <label class="campo" :class="{ error: errores.ubicacion }">
              <span>Contenedor</span>
              <input v-model.trim="contenedor" class="entrada num" placeholder="Ninguno" maxlength="30" autocapitalize="characters" />
              <small v-if="errores.ubicacion" class="mensaje-error">{{ errores.ubicacion }}</small>
            </label>
          </div>
          <label class="campo">
            <span>Descripción <span class="tenue">— opcional</span></span>
            <textarea v-model="form.descripcion" class="entrada" rows="3" maxlength="5000" @input="tocados.add('descripcion')" />
          </label>
          <label class="casilla"><input v-model="form.enLinea" type="checkbox" /> Vender también en la tienda en línea</label>
          <p v-if="errores.sku || errores.codigoBarras" class="mensaje-error">{{ errores.sku || errores.codigoBarras }}</p>
        </div>

        <button class="boton grande ancho" type="submit" :disabled="guardando">
          {{ guardando ? 'Guardando…' : 'Guardar y escanear el siguiente' }}
        </button>
      </form>
    </main>
  </div>
</template>

<style scoped>
.registro {
  min-height: 100dvh;
  background: var(--tinta);
  color: var(--crema);
}

.barra {
  position: sticky;
  top: 0;
  z-index: 5;
  display: flex;
  align-items: center;
  gap: 10px;
  padding: max(10px, env(safe-area-inset-top)) 14px 10px;
  background: var(--tinta);
}

.barra h1 {
  margin: 0;
  font-size: 1.25rem;
}

.etiqueta {
  color: var(--cielo-300);
}

.claro {
  --b-texto: var(--crema);
  --b-hover: rgb(255 253 247 / 10%);
}

.cuenta {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  background: var(--exito-50);
  color: var(--exito);
}

.columna {
  display: flex;
  flex-direction: column;
  gap: 12px;
  width: min(560px, 100%);
  margin: 0 auto;
  padding: 4px 14px max(20px, env(safe-area-inset-bottom));
}

.pasos {
  display: flex;
  gap: 6px;
  margin: 0;
  padding: 0;
  list-style: none;
  font-size: 0.8rem;
  font-weight: 700;
}

.pasos li {
  flex: 1;
  padding: 6px 8px;
  border-radius: var(--pildora);
  background: rgb(255 255 255 / 8%);
  color: var(--tinta-40);
  text-align: center;
}

.pasos li.hecho {
  color: var(--cielo-200);
}

.pasos li.actual {
  background: var(--cielo);
  color: var(--tinta);
}

.objetivo {
  padding: 8px 8px 8px 14px;
  border-radius: var(--radio);
  background: rgb(255 255 255 / 10%);
}

.objetivo strong {
  font-size: 1.1rem;
}

.contenedor {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 6px 8px 6px 14px;
  border-radius: var(--radio);
  background: rgb(255 255 255 / 10%);
  font-weight: 700;
}

.contenedor input {
  flex: 1;
  min-width: 0;
  min-height: 40px;
  font-weight: 700;
  text-transform: uppercase;
}

.pista {
  margin: -4px 0 0;
  color: var(--tinta-40);
  font-size: 0.82rem;
  text-align: center;
}

.recientes h2 {
  margin: 8px 0 6px;
  font-size: 0.95rem;
  color: var(--cielo-200);
}

.recientes ul {
  margin: 0;
  padding: 0;
  list-style: none;
}

.recientes li {
  gap: 8px;
  padding: 8px 0;
  border-bottom: 1px solid rgb(255 255 255 / 10%);
  font-size: 0.9rem;
}

.fotos {
  display: flex;
  gap: 8px;
  min-height: 64px;
  overflow-x: auto;
}

.miniatura {
  position: relative;
  flex: none;
  width: 64px;
  height: 64px;
  overflow: hidden;
  border-radius: 12px;
  background: rgb(255 255 255 / 10%);
}

.miniatura img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.quitar {
  position: absolute;
  top: 2px;
  right: 2px;
  display: grid;
  place-items: center;
  width: 22px;
  height: 22px;
  padding: 0;
  border: 0;
  border-radius: 50%;
  background: rgb(0 0 0 / 60%);
  color: #fff;
  cursor: pointer;
}

.mas-fotos {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 2px;
  border: 2px dashed rgb(255 255 255 / 35%);
  color: var(--crema);
  font-size: 0.75rem;
  font-weight: 700;
  cursor: pointer;
}

.acciones-foto {
  display: grid;
  grid-template-columns: 1fr auto 1fr;
  align-items: center;
  gap: 12px;
}

.acciones-foto .boton:last-child {
  justify-self: end;
}

.acciones-foto .boton:first-child {
  justify-self: start;
}

/* El botón de la cámara: redondo y grande, para el pulgar. */
.obturador {
  width: 74px;
  height: 74px;
  border: 5px solid var(--crema);
  border-radius: 50%;
  background: var(--cielo);
  box-shadow: 0 0 0 4px rgb(255 255 255 / 15%);
  cursor: pointer;
  transition: transform 0.1s;
}

.obturador:active:not(:disabled) {
  transform: scale(0.92);
}

.obturador:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.datos {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.tarjeta-datos {
  display: flex;
  flex-direction: column;
  gap: 12px;
  padding: 16px;
  border-radius: var(--radio-lg);
  background: var(--papel);
  color: var(--tinta);
}

.dos {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
}

.interruptor {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 14px;
  border-radius: var(--radio);
  background: rgb(255 255 255 / 8%);
  cursor: pointer;
}

.barra.de-prueba {
  box-shadow: inset 0 -4px 0 var(--aviso-200);
}

.interruptor.de-prueba.encendido {
  background: rgb(252 211 77 / 18%);
}

.interruptor.de-prueba.encendido .riel {
  background: var(--aviso-200);
}

.interruptor.encendido {
  background: rgb(134 225 255 / 18%);
}

.interruptor input {
  position: absolute;
  opacity: 0;
  pointer-events: none;
}

.interruptor small {
  display: block;
  color: var(--tinta-40);
  font-size: 0.8rem;
}

.interruptor.encendido small {
  color: var(--cielo-200);
}

.riel {
  position: relative;
  flex: none;
  width: 48px;
  height: 28px;
  border-radius: var(--pildora);
  background: rgb(255 255 255 / 25%);
  transition: background 0.15s;
}

.perilla {
  position: absolute;
  top: 3px;
  left: 3px;
  width: 22px;
  height: 22px;
  border-radius: 50%;
  background: var(--crema);
  transition: transform 0.15s;
}

.encendido .riel {
  background: var(--cielo-300);
}

.encendido .perilla {
  transform: translateX(20px);
}

.interruptor input:focus-visible + .riel {
  outline: 3px solid var(--cielo-200);
  outline-offset: 2px;
}

.asistente {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 12px 14px;
  border-radius: var(--radio);
  background: rgb(134 225 255 / 14%);
  font-size: 0.88rem;
}

.asistente p {
  margin: 0;
}

.chips {
  gap: 6px;
}

.datos .grande {
  min-height: 58px;
}
</style>
