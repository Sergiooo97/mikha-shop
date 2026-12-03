<script setup>
import { computed, onMounted, ref } from 'vue'
import { api } from '../../api.js'
import { avisar } from '../../estado/avisos.js'
import { fecha } from '../../formato.js'
import HojaEtiquetas, { TAMANOS } from '../../componentes/HojaEtiquetas.vue'
import Icono from '../../componentes/Icono.vue'

/**
 * Hojas de folios en blanco: se apartan N folios seguidos, se imprimen sólo
 * con QR y folio, se pegan a los productos y después se registran escaneando
 * (Registrar con cámara). Una hoja anterior se puede reimprimir.
 * Con `tipo="contenedor"`, lo mismo para las cajas: C-001, C-002...
 */
const props = defineProps({
  prueba: { type: Boolean, default: false },
  tipo: { type: String, default: 'producto' }, // producto | contenedor
})
const emit = defineEmits(['cerrar'])

// Lo que cabe en una hoja carta: 4 × 8 medianas, 5 × 10 chicas, 2 × 4 grandes.
const POR_HOJA = { mediana: 32, chica: 50, grande: 8 }

const contenedor = props.tipo === 'contenedor'
const tamano = ref(contenedor ? 'grande' : 'mediana')
const cantidad = ref(contenedor ? 10 : POR_HOJA.mediana)
const espacioPrecio = ref(!contenedor)
const titulo = contenedor ? 'Contenedores en blanco' : props.prueba ? 'Folios de prueba en blanco' : 'Folios en blanco'
const lotes = ref([])
const elegido = ref(null)
const cargando = ref(true)
const apartando = ref(false)

onMounted(async () => {
  try {
    lotes.value = await api(`/admin/folios/lotes?tipo=${props.tipo}&prueba=${props.prueba ? 1 : 0}`)
  } catch (e) {
    avisar(e.message, 'error')
  }
  cargando.value = false
})

function alCambiarTamano() {
  cantidad.value = POR_HOJA[tamano.value]
}

async function apartar() {
  apartando.value = true
  try {
    const lote = await api('/admin/folios/lotes', { metodo: 'POST', datos: { cantidad: Number(cantidad.value), prueba: props.prueba, tipo: props.tipo } })
    lotes.value = [lote, ...lotes.value]
    elegido.value = lote
    avisar(`${contenedor ? 'Contenedores' : 'Folios'} ${lote.primero} a ${lote.ultimo} apartados. Ya puedes imprimirlos.`)
  } catch (e) {
    avisar(e.message, 'error')
  } finally {
    apartando.value = false
  }
}

const etiquetas = computed(() => (elegido.value?.folios || []).map((folio) => ({ clave: folio, folio })))

const imprimir = () => window.print()
</script>

<template>
  <div class="velo" @click.self="emit('cerrar')" @keydown.esc="emit('cerrar')">
    <div class="dialogo ancho" role="dialog" aria-modal="true" :aria-label="titulo">
      <button class="boton fantasma icono cerrar" type="button" aria-label="Cerrar" @click="emit('cerrar')"><Icono nombre="cerrar" /></button>
      <span class="etiqueta">Inventario</span>
      <h2 class="raya">{{ titulo }}</h2>
      <p v-if="prueba" class="insignia aviso prueba">Modo prueba: folios TEST-, se borran desde Folios → Prueba</p>
      <p v-if="contenedor" class="tenue intro">
        Imprime etiquetas de contenedor (C-001, C-002…) y pégalas en tus cajas. Al registrar con
        <RouterLink to="/registro">Registrar con cámara</RouterLink>, escanear la de una caja la deja como contenedor activo: lo que
        registres queda en ella. Los números quedan apartados: ninguna caja nueva los repite.
      </p>
      <p v-else class="tenue intro">
        Imprime etiquetas sólo con QR y folio, pégalas a tus productos y regístralos después escaneándolas con
        <RouterLink to="/registro">Registrar con cámara</RouterLink>. Los folios quedan apartados: ningún producto nuevo los repite.
      </p>

      <div class="fila envuelve opciones">
        <select v-model="tamano" class="entrada pildora" aria-label="Tamaño de etiqueta" @change="alCambiarTamano">
          <option v-for="(nombre, clave) in TAMANOS" :key="clave" :value="clave">{{ nombre }}</option>
        </select>
        <label class="fila cuantos">
          <span>{{ contenedor ? 'Contenedores' : 'Folios' }}</span>
          <input v-model.number="cantidad" class="entrada num" type="number" min="1" max="500" step="1" />
        </label>
        <button class="boton" type="button" :disabled="apartando || !(cantidad >= 1)" @click="apartar">
          <Icono nombre="mas" :tam="18" /> {{ apartando ? 'Apartando…' : contenedor ? 'Apartar contenedores nuevos' : 'Apartar folios nuevos' }}
        </button>
      </div>

      <div v-if="cargando" class="vacio"><span class="cargando" /></div>
      <div v-else-if="lotes.length" class="lista">
        <button
          v-for="l in lotes"
          :key="l.id"
          type="button"
          class="fila entre renglon"
          :class="{ activo: elegido?.id === l.id }"
          @click="elegido = l"
        >
          <span class="crece">
            <strong class="num">{{ l.primero }} – {{ l.ultimo }}</strong>
            <small class="tenue"> · {{ fecha(l.creadoEn) }} · {{ l.creadoPor }}</small>
          </span>
          <span class="insignia num" :class="{ exito: l.usados === l.cantidad }">{{ l.usados }} / {{ l.cantidad }} {{ contenedor ? 'en uso' : 'registrados' }}</span>
        </button>
      </div>

      <template v-if="elegido">
        <div class="fila entre envuelve barra-hoja">
          <strong class="num">{{ elegido.primero }} – {{ elegido.ultimo }} · {{ etiquetas.length }} etiquetas<small v-if="etiquetas.length < elegido.cantidad" class="tenue"> (sin las anuladas)</small></strong>
          <div class="fila envuelve">
            <label v-if="!contenedor" class="casilla"><input v-model="espacioPrecio" type="checkbox" /> Espacio para el precio</label>
            <button class="boton" type="button" @click="imprimir"><Icono nombre="imprimir" :tam="18" /> Imprimir</button>
          </div>
        </div>
        <HojaEtiquetas :etiquetas="etiquetas" :tamano="tamano" :espacio-precio="espacioPrecio" />
      </template>
      <p v-else-if="!cargando" class="tenue">Aparta {{ contenedor ? 'contenedores' : 'folios' }} nuevos o elige una hoja anterior para reimprimirla.</p>
    </div>
  </div>
</template>

<style scoped>
.intro {
  margin: 0 0 14px;
}

.prueba {
  margin: 0 0 10px;
}

.opciones {
  gap: 10px;
  margin-bottom: 14px;
}

.opciones select {
  width: auto;
  min-height: 40px;
}

.cuantos {
  gap: 8px;
  font-weight: 600;
}

.cuantos input {
  width: 90px;
  min-height: 40px;
  text-align: right;
}

.lista {
  max-height: 26dvh;
  overflow-y: auto;
  margin-bottom: 14px;
  border: 1px solid var(--borde);
  border-radius: var(--radio);
}

.renglon {
  width: 100%;
  gap: 10px;
  padding: 10px 12px;
  border: 0;
  border-bottom: 1px solid var(--lavanda-100);
  background: transparent;
  text-align: left;
  cursor: pointer;
}

.renglon:last-child {
  border-bottom: 0;
}

.renglon.activo {
  background: var(--cielo-50);
}

.barra-hoja {
  gap: 10px;
  margin-bottom: 12px;
}

@media print {
  .dialogo {
    max-height: none;
    overflow: visible;
    box-shadow: none;
  }
}
</style>
