<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue'
// Sólo la dirección del .wasm: el archivo se descarga hasta que hace falta.
import urlWasm from 'zxing-wasm/reader/zxing_reader.wasm?url'
import Icono from './Icono.vue'

/**
 * Lector de códigos con la cámara del celular: QR (las etiquetas de la
 * tienda) y los códigos de barras de fábrica (EAN, UPC, Code 128...).
 *
 * Cada código leído se pasa a `alLeer(codigo)`, que responde
 * `{ ok, texto, detalle? }`: el lector pita, vibra y muestra ese mensaje.
 *
 * Un código que sigue frente a la cámara no se vuelve a leer: para sumar otra
 * pieza igual se retira y se vuelve a acercar. Así no se cuenta doble por
 * dejar el producto quieto.
 *
 * Con `modo="foto"` deja de leer códigos, el visor se vuelve cuadrado (como
 * las fotos del catálogo) y `capturar()` devuelve justo lo que se ve.
 */
const props = defineProps({
  alLeer: { type: Function, default: null },
  ayuda: { type: String, default: 'Apunta al código QR o de barras' },
  modo: { type: String, default: 'codigo' }, // codigo | foto
})

const FORMATOS = ['qr_code', 'ean_13', 'ean_8', 'upc_a', 'upc_e', 'code_128', 'code_39']
/** Tiempo sin ver un código para darlo por retirado. */
const AUSENCIA_MS = 1200
/** Pausa mínima entre dos lecturas distintas. */
const PAUSA_MS = 600

const video = ref(null)
const estado = ref('iniciando') // iniciando | listo | error
const error = ref('')
const resultado = ref(null) // { ok, texto, detalle }
const destello = ref('') // '' | 'ok' | 'mal' | 'foto'
const hayLinterna = ref(false)
const linterna = ref(false)

let flujo = null
let detector = null
let temporizador = null
let activo = true
let ocupado = false
let ultimaLectura = 0
const vistos = new Map()
let audio = null
let quitarDestello = null

/** El nativo del navegador si lo hay (Chrome en Android); si no, el de WebAssembly. */
async function crearDetector() {
  if ('BarcodeDetector' in window) {
    try {
      const soportados = await window.BarcodeDetector.getSupportedFormats()
      const formatos = FORMATOS.filter((f) => soportados.includes(f))
      if (formatos.includes('qr_code')) return new window.BarcodeDetector({ formats: formatos })
    } catch {
      // Sigue con el de WebAssembly.
    }
  }
  const { BarcodeDetector, prepareZXingModule } = await import('barcode-detector/ponyfill')
  // El .wasm sale de nuestro propio servidor, no de un CDN.
  await prepareZXingModule({
    overrides: { locateFile: (ruta, prefijo) => (ruta.endsWith('.wasm') ? urlWasm : prefijo + ruta) },
    fireImmediately: true,
  })
  return new BarcodeDetector({ formats: FORMATOS })
}

function mensajeDeError(e) {
  if (!window.isSecureContext) return 'La cámara sólo funciona en una página segura (https).'
  switch (e?.name) {
    case 'NotAllowedError':
    case 'SecurityError':
      return 'No hay permiso para usar la cámara. Actívalo en los permisos del sitio (el candado junto a la dirección) y vuelve a abrir el escáner.'
    case 'NotFoundError':
    case 'OverconstrainedError':
      return 'Este dispositivo no tiene cámara disponible.'
    case 'NotReadableError':
    case 'AbortError':
      return 'La cámara está ocupada por otra app. Ciérrala e intenta de nuevo.'
    default:
      return 'No se pudo abrir la cámara.'
  }
}

async function iniciar() {
  estado.value = 'iniciando'
  error.value = ''
  if (!navigator.mediaDevices?.getUserMedia) {
    estado.value = 'error'
    error.value = mensajeDeError()
    return
  }
  try {
    // La cámara y el lector se preparan a la vez.
    const [f, d] = await Promise.all([
      navigator.mediaDevices.getUserMedia({
        audio: false,
        // 1080p: alcanza para fotos del catálogo (se guardan a 1200 px como máximo).
        video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 } },
      }),
      crearDetector().catch(() => null),
    ])
    flujo = f
    if (!activo) return detener()
    if (!d) {
      estado.value = 'error'
      error.value = 'No se pudo cargar el lector de códigos. Revisa tu conexión e intenta de nuevo.'
      return detener()
    }
    detector = d
    video.value.srcObject = flujo
    await video.value.play()
    const pista = flujo.getVideoTracks()[0]
    hayLinterna.value = Boolean(pista?.getCapabilities?.().torch)
    estado.value = 'listo'
    ciclo()
  } catch (e) {
    estado.value = 'error'
    error.value = mensajeDeError(e)
    detener()
  }
}

function detener() {
  clearTimeout(temporizador)
  flujo?.getTracks().forEach((t) => t.stop())
  flujo = null
}

async function ciclo() {
  if (!activo || !flujo) return
  if (!ocupado && props.modo === 'codigo' && props.alLeer && video.value?.readyState >= 2) {
    try {
      const codigos = await detector.detect(video.value)
      await revisar(codigos.map((c) => c.rawValue.trim()).filter(Boolean))
    } catch {
      // Un cuadro que no se pudo leer: sigue con el siguiente.
    }
  }
  temporizador = setTimeout(ciclo, 100)
}

async function revisar(codigos) {
  const ahora = performance.now()
  for (const codigo of codigos) {
    const antes = vistos.get(codigo)
    if (antes !== undefined && ahora - antes < AUSENCIA_MS) {
      vistos.set(codigo, ahora) // Sigue frente a la cámara: ya se contó.
      continue
    }
    if (ahora - ultimaLectura < PAUSA_MS) continue
    vistos.set(codigo, ahora)
    ultimaLectura = ahora
    await leer(codigo)
    return
  }
}

async function leer(codigo) {
  ocupado = true
  let r
  try {
    r = (await props.alLeer(codigo)) || { ok: true, texto: codigo }
  } catch (e) {
    r = { ok: false, texto: e.message || 'No se pudo procesar el código.' }
  }
  ocupado = false
  if (!activo) return
  resultado.value = r
  avisar(r.ok)
}

/** Pitido, vibración y un destello del marco: se nota sin mirar la pantalla. */
function avisar(ok) {
  destello.value = ok ? 'ok' : 'mal'
  clearTimeout(quitarDestello)
  quitarDestello = setTimeout(() => (destello.value = ''), 450)
  navigator.vibrate?.(ok ? 60 : [80, 60, 80])
  if (!audio) return
  try {
    audio.resume?.()
    const osc = audio.createOscillator()
    const vol = audio.createGain()
    osc.type = ok ? 'sine' : 'square'
    osc.frequency.value = ok ? 1760 : 220
    vol.gain.setValueAtTime(0.12, audio.currentTime)
    vol.gain.exponentialRampToValueAtTime(0.001, audio.currentTime + (ok ? 0.12 : 0.3))
    osc.connect(vol).connect(audio.destination)
    osc.start()
    osc.stop(audio.currentTime + (ok ? 0.12 : 0.3))
  } catch {
    // Sin sonido: queda la vibración y el destello.
  }
}

/** La foto cuadrada del centro, como se ve en el visor. JPEG de hasta 1200 px. */
async function capturar() {
  const v = video.value
  if (estado.value !== 'listo' || !v?.videoWidth) throw new Error('La cámara todavía no está lista.')
  const lado = Math.min(v.videoWidth, v.videoHeight)
  const salida = Math.min(lado, 1200)
  const lienzo = document.createElement('canvas')
  lienzo.width = lienzo.height = salida
  lienzo.getContext('2d').drawImage(v, (v.videoWidth - lado) / 2, (v.videoHeight - lado) / 2, lado, lado, 0, 0, salida, salida)
  const foto = await new Promise((listo) => lienzo.toBlob(listo, 'image/jpeg', 0.9))
  if (!foto) throw new Error('No se pudo tomar la foto.')
  destello.value = 'foto'
  clearTimeout(quitarDestello)
  quitarDestello = setTimeout(() => (destello.value = ''), 250)
  navigator.vibrate?.(30)
  return foto
}

defineExpose({ capturar })

async function alternarLinterna() {
  const pista = flujo?.getVideoTracks()[0]
  if (!pista) return
  try {
    await pista.applyConstraints({ advanced: [{ torch: !linterna.value }] })
    linterna.value = !linterna.value
  } catch {
    hayLinterna.value = false
  }
}

onMounted(() => {
  // El audio se prepara ya, mientras dura el toque que abrió la cámara:
  // iOS no deja sonar un audio que no nació de un toque.
  try {
    audio = new (window.AudioContext || window.webkitAudioContext)()
  } catch {
    audio = null
  }
  iniciar()
})

onBeforeUnmount(() => {
  activo = false
  detener()
  clearTimeout(quitarDestello)
  audio?.close?.()
})
</script>

<template>
  <div class="escaner">
    <div class="visor" :class="[destello, { cuadrado: modo === 'foto' }]">
      <video ref="video" muted playsinline autoplay />
      <div v-if="estado === 'listo' && modo === 'codigo'" class="mira" aria-hidden="true" />
      <div v-if="estado === 'iniciando'" class="capa"><span class="cargando" /> Abriendo la cámara…</div>
      <div v-else-if="estado === 'error'" class="capa error" role="alert">
        <Icono nombre="foto" :tam="32" />
        <p>{{ error }}</p>
        <button class="boton chico" type="button" @click="iniciar">Reintentar</button>
      </div>
      <button
        v-if="hayLinterna"
        class="boton icono linterna"
        :class="{ encendida: linterna }"
        type="button"
        :aria-label="linterna ? 'Apagar linterna' : 'Encender linterna'"
        :aria-pressed="linterna"
        @click="alternarLinterna"
      >
        <Icono nombre="linterna" />
      </button>
    </div>
    <p v-if="modo === 'codigo'" class="resultado" :class="{ mal: resultado && !resultado.ok, ok: resultado?.ok }" aria-live="polite">
      <template v-if="resultado">
        <strong>{{ resultado.texto }}</strong>
        <span v-if="resultado.detalle" class="num">{{ resultado.detalle }}</span>
      </template>
      <span v-else>{{ ayuda }}</span>
    </p>
  </div>
</template>

<style scoped>
.escaner {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.visor {
  position: relative;
  align-self: center;
  overflow: hidden;
  aspect-ratio: 4 / 3;
  /* El ancho manda: así la proporción se respeta aunque falte alto. */
  width: min(100%, calc(46dvh * 4 / 3));
  border: 4px solid transparent;
  border-radius: var(--radio-lg);
  background: #000;
  transition: border-color 0.12s;
}

.visor.cuadrado {
  aspect-ratio: 1;
  width: min(100%, 52dvh);
}

/* El «clic» de la foto. */
.visor.foto::after {
  content: '';
  position: absolute;
  inset: 0;
  background: #fff;
  opacity: 0.7;
  pointer-events: none;
}

.visor.ok {
  border-color: var(--exito);
}

.visor.mal {
  border-color: var(--peligro);
}

video {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

/* El recuadro donde poner el código. */
.mira {
  position: absolute;
  inset: 50% auto auto 50%;
  width: min(62%, 260px);
  aspect-ratio: 1;
  translate: -50% -50%;
  border-radius: 18px;
  box-shadow: 0 0 0 100vmax rgb(0 0 0 / 28%);
  outline: 3px solid rgb(255 255 255 / 85%);
  pointer-events: none;
}

.capa {
  position: absolute;
  inset: 0;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 10px;
  padding: 20px;
  color: #fff;
  text-align: center;
}

.capa p {
  margin: 0;
  max-width: 34ch;
  line-height: 1.4;
}

.linterna {
  position: absolute;
  right: 10px;
  bottom: 10px;
  background: rgb(0 0 0 / 45%);
  color: #fff;
}

.linterna.encendida {
  background: var(--aviso-200);
  color: var(--tinta);
}

.resultado {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 10px;
  min-height: 48px;
  margin: 0;
  padding: 12px 16px;
  border-radius: var(--radio);
  background: rgb(255 255 255 / 10%);
  color: inherit;
  line-height: 1.3;
}

.resultado.ok {
  background: var(--exito-50);
  color: var(--exito);
}

.resultado.mal {
  background: var(--peligro-50);
  color: var(--peligro);
}

.resultado strong {
  min-width: 0;
  overflow-wrap: anywhere;
}
</style>
