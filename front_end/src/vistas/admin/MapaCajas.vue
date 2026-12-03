<script setup>
import { computed, ref } from 'vue'
import { agruparPorUbicacion } from '../../ubicaciones.js'
import Icono from '../../componentes/Icono.vue'

/**
 * Qué hay en cada caja, para imprimir. Con «una caja por hoja» sale una hoja
 * por caja, para pegarla en ella.
 */
const props = defineProps({ productos: { type: Array, required: true } })
const emit = defineEmits(['cerrar'])

const unaPorHoja = ref(false)
const grupos = computed(() => agruparPorUbicacion(props.productos))
const cajas = computed(() => grupos.value.filter((g) => g.ubicacion).length)
const hoy = new Intl.DateTimeFormat('es-MX', { dateStyle: 'long' }).format(new Date())

const imprimir = () => window.print()
</script>

<template>
  <div class="velo" @click.self="emit('cerrar')" @keydown.esc="emit('cerrar')">
    <div class="dialogo ancho" role="dialog" aria-modal="true" aria-label="Mapa de cajas">
      <div class="fila entre envuelve barra-hoja">
        <strong>Mapa de cajas · {{ cajas }} {{ cajas === 1 ? 'caja' : 'cajas' }}</strong>
        <div class="fila envuelve">
          <label class="casilla"><input v-model="unaPorHoja" type="checkbox" /> Una caja por hoja</label>
          <button class="boton chico" type="button" @click="imprimir"><Icono nombre="imprimir" :tam="16" /> Imprimir</button>
          <button class="boton suave chico" type="button" @click="emit('cerrar')">Cerrar</button>
        </div>
      </div>

      <article class="hoja imprimible" :class="{ 'una-por-hoja': unaPorHoja }">
        <p v-if="!unaPorHoja" class="encabezado">Mapa de cajas · Mikha Store · {{ hoy }}</p>
        <p v-if="!grupos.length" class="vacio">No hay productos con esos filtros.</p>
        <section v-for="g in grupos" :key="g.ubicacion || 'sin'" class="grupo">
          <header class="fila entre">
            <h3 class="caja">{{ g.ubicacion || 'Sin ubicación' }}</h3>
            <span>{{ g.elementos.length }} {{ g.elementos.length === 1 ? 'producto' : 'productos' }}</span>
          </header>
          <table>
            <tbody>
              <tr v-for="p in g.elementos" :key="p.id">
                <td>{{ p.nombre }}</td>
                <td class="sku">{{ p.sku }}</td>
                <td class="der">{{ p.stock }} pzas</td>
              </tr>
            </tbody>
          </table>
        </section>
      </article>
    </div>
  </div>
</template>

<style scoped>
.barra-hoja {
  margin-bottom: 16px;
  gap: 10px;
}

.hoja {
  padding: 24px;
  border: 1px solid var(--borde);
  border-radius: var(--radio);
  background: #fff;
  color: #000;
  font-size: 13px;
}

.encabezado {
  margin: 0 0 8px;
  padding-bottom: 8px;
  border-bottom: 2px solid #000;
  font-weight: 700;
}

.grupo {
  break-inside: avoid;
  margin-top: 16px;
}

.una-por-hoja .grupo {
  break-after: page;
  margin-top: 0;
  margin-bottom: 24px;
}

.caja {
  margin: 0;
  font-size: 1.4rem;
}

/* Para pegar en la caja: el nombre bien grande. */
.una-por-hoja .caja {
  font-size: 4rem;
  line-height: 1;
}

table {
  width: 100%;
  margin-top: 6px;
  border-collapse: collapse;
}

td {
  padding: 5px 4px;
  border-bottom: 1px solid #ddd;
  vertical-align: top;
}

.sku {
  width: 120px;
  color: #444;
}

.der {
  width: 80px;
  text-align: right;
  white-space: nowrap;
}

@media print {
  .hoja {
    border: 0;
    padding: 0;
  }

  .dialogo {
    max-height: none;
    overflow: visible;
    box-shadow: none;
  }
}
</style>
