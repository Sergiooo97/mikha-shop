<script setup>
import { onMounted, reactive, ref } from 'vue'
import { api } from '../../api.js'
import { avisar, confirmar } from '../../estado/avisos.js'
import { olvidarConfig } from '../../estado/tienda.js'
import { aCentavos, aPesos } from '../../formato.js'
import Icono from '../../componentes/Icono.vue'

/**
 * Localidades a las que se envía y su precio. Los precios se editan en pesos
 * («15» o «15.50») y viajan en centavos.
 */
const zonas = ref([])
const cargando = ref(true)
const nueva = reactive({ nombre: '', costo: '' })
const errores = ref({})

// El precio en pesos de cada fila, mientras se edita.
const precios = reactive({})

onMounted(async () => {
  try {
    zonas.value = await api('/admin/envios')
    zonas.value.forEach((z) => (precios[z.id] = aPesos(z.costo)))
  } catch (e) {
    avisar(e.message, 'error')
  }
  cargando.value = false
})

async function crear() {
  errores.value = {}
  const costo = aCentavos(nueva.costo)
  if (!Number.isFinite(costo) || costo < 0) {
    errores.value = { costo: 'Escribe el precio (0 = gratis).' }
    return
  }
  try {
    const z = await api('/admin/envios', { metodo: 'POST', datos: { nombre: nueva.nombre, costo, orden: zonas.value.length } })
    zonas.value.push(z)
    olvidarConfig()
    precios[z.id] = aPesos(z.costo)
    nueva.nombre = ''
    nueva.costo = ''
    avisar(`${z.nombre} agregada.`)
  } catch (e) {
    errores.value = e.campos || { nombre: e.message }
  }
}

async function guardar(z) {
  const costo = aCentavos(precios[z.id])
  if (!Number.isFinite(costo) || costo < 0) {
    precios[z.id] = aPesos(z.costo)
    avisar('Ese precio no es válido.', 'error')
    return
  }
  try {
    Object.assign(z, await api(`/admin/envios/${z.id}`, { metodo: 'PUT', datos: { ...z, costo } }))
    precios[z.id] = aPesos(z.costo)
    olvidarConfig()
    avisar(`${z.nombre} guardada.`)
  } catch (e) {
    avisar(e.campos?.nombre || e.campos?.costo || e.message, 'error')
  }
}

async function mover(i, delta) {
  const lista = zonas.value
  const j = i + delta
  if (j < 0 || j >= lista.length) return
  ;[lista[i], lista[j]] = [lista[j], lista[i]]
  await Promise.all(lista.map((z, orden) => (z.orden !== orden ? api(`/admin/envios/${z.id}`, { metodo: 'PUT', datos: { ...z, orden } }).then(() => (z.orden = orden)) : null)))
  olvidarConfig()
}

async function borrar(z) {
  const ok = await confirmar({
    titulo: `¿Quitar ${z.nombre}?`,
    texto: 'Ya no se ofrecerá al pagar. Los pedidos que ya la usaron no cambian. Si sólo es por un tiempo, mejor desmarca «Activa».',
    aceptar: 'Quitar',
    peligro: true,
  })
  if (!ok) return
  try {
    await api(`/admin/envios/${z.id}`, { metodo: 'DELETE' })
    zonas.value = zonas.value.filter((x) => x.id !== z.id)
    olvidarConfig()
    avisar(`${z.nombre} quitada.`)
  } catch (e) {
    avisar(e.message, 'error')
  }
}
</script>

<template>
  <span class="etiqueta">Tienda en línea</span>
  <h1 class="raya">Envíos</h1>
  <p class="tenue intro">
    Las localidades a las que envías y lo que cuesta cada envío. El cliente elige la suya al pagar; si no está en la lista
    puede pedir «otra localidad cercana» y el costo lo fijas tú en el pedido. Un producto marcado con <strong>envío gratis</strong>
    hace gratis el envío de todo su pedido.
  </p>

  <form class="tarjeta relleno fila envuelve nueva" @submit.prevent="crear">
    <label class="campo crece" :class="{ error: errores.nombre }">
      <span>Nueva localidad</span>
      <input v-model="nueva.nombre" class="entrada" maxlength="80" placeholder="Ej. Muxupip" required />
      <small v-if="errores.nombre" class="mensaje-error">{{ errores.nombre }}</small>
    </label>
    <label class="campo precio" :class="{ error: errores.costo }">
      <span>Precio del envío ($)</span>
      <input v-model="nueva.costo" class="entrada num" inputmode="decimal" placeholder="0.00" required />
      <small v-if="errores.costo" class="mensaje-error">{{ errores.costo }}</small>
    </label>
    <button class="boton agregar" type="submit"><Icono nombre="mas" :tam="18" /> Agregar</button>
  </form>

  <div class="tarjeta">
    <div v-if="cargando" class="vacio"><span class="cargando" /></div>
    <p v-else-if="!zonas.length" class="vacio">Aún no hay localidades: mientras, todo envío se acuerda por WhatsApp.</p>
    <ul v-else class="lista">
      <li v-for="(z, i) in zonas" :key="z.id" :class="{ apagada: !z.activa }">
        <div class="orden">
          <button class="boton fantasma icono chico" type="button" :disabled="i === 0" aria-label="Subir" @click="mover(i, -1)">↑</button>
          <button class="boton fantasma icono chico" type="button" :disabled="i === zonas.length - 1" aria-label="Bajar" @click="mover(i, 1)">↓</button>
        </div>
        <input v-model="z.nombre" class="entrada nombre" maxlength="80" :aria-label="`Nombre de ${z.nombre}`" @change="guardar(z)" />
        <label class="dinero-campo">
          <span aria-hidden="true">$</span>
          <input v-model="precios[z.id]" class="entrada num" inputmode="decimal" :aria-label="`Precio del envío a ${z.nombre}`" @change="guardar(z)" />
        </label>
        <label class="casilla"><input v-model="z.activa" type="checkbox" @change="guardar(z)" /> Activa</label>
        <button class="boton fantasma icono chico" type="button" :aria-label="`Quitar ${z.nombre}`" @click="borrar(z)"><Icono nombre="basura" :tam="18" /></button>
      </li>
    </ul>
  </div>
</template>

<style scoped>
h1 {
  margin: 8px 0 8px;
}

.intro {
  margin-bottom: 20px;
  max-width: 680px;
}

.nueva {
  margin-bottom: 20px;
  align-items: flex-start;
}

.precio {
  width: 170px;
}

.agregar {
  align-self: flex-end;
}

.lista {
  margin: 0;
  padding: 8px 16px;
  list-style: none;
}

.lista li {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
  padding: 10px 0;
  border-bottom: 1px solid var(--lavanda-100);
}

.lista li:last-child {
  border-bottom: 0;
}

.lista .entrada {
  min-height: 40px;
}

.nombre {
  flex: 1;
  min-width: 160px;
}

.dinero-campo {
  display: flex;
  align-items: center;
  gap: 6px;
  font-weight: 700;
  color: var(--texto-suave);
}

.dinero-campo .entrada {
  width: 100px;
}

.apagada .nombre,
.apagada .dinero-campo {
  opacity: 0.55;
}

.orden {
  display: flex;
  gap: 2px;
}

@media (max-width: 720px) {
  .precio,
  .agregar {
    width: 100%;
  }

  /* Nombre a lo ancho; debajo, precio, activa y quitar. */
  .lista {
    padding: 4px 12px;
  }

  .lista li {
    gap: 8px 10px;
  }

  .orden {
    order: 2;
  }

  .nombre {
    order: 1;
    flex-basis: 100%;
  }

  .dinero-campo {
    order: 3;
  }

  .casilla {
    order: 4;
    margin-left: auto;
  }

  .lista li > button {
    order: 5;
  }
}
</style>
