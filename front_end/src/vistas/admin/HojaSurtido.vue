<script setup>
import { computed } from 'vue'
import { fecha } from '../../formato.js'
import { agruparPorUbicacion } from '../../ubicaciones.js'
import Icono from '../../componentes/Icono.vue'

/**
 * Lista para surtir un pedido: los artículos agrupados por caja, en el orden
 * en que conviene abrirlas, con casillas para palomear. Se imprime en carta.
 */
const props = defineProps({ pedido: { type: Object, required: true } })
const emit = defineEmits(['cerrar'])

const grupos = computed(() => agruparPorUbicacion(props.pedido.articulos))
const cajas = computed(() => grupos.value.filter((g) => g.ubicacion).map((g) => g.ubicacion))
const piezas = computed(() => props.pedido.articulos.reduce((n, a) => n + a.cantidad, 0))

const imprimir = () => window.print()
</script>

<template>
  <div class="velo" @click.self="emit('cerrar')" @keydown.esc="emit('cerrar')">
    <div class="dialogo ancho" role="dialog" aria-modal="true" :aria-label="`Lista para surtir ${pedido.folio}`">
      <div class="fila entre envuelve barra-hoja">
        <strong>Lista para surtir</strong>
        <div class="fila">
          <button class="boton chico" type="button" @click="imprimir"><Icono nombre="imprimir" :tam="16" /> Imprimir</button>
          <button class="boton suave chico" type="button" @click="emit('cerrar')">Cerrar</button>
        </div>
      </div>

      <article class="hoja imprimible">
        <header class="cabeza">
          <div>
            <p class="titulo">Surtir pedido {{ pedido.folio }}</p>
            <p>{{ fecha(pedido.creadoEn) }}<template v-if="pedido.cliente.nombre"> · {{ pedido.cliente.nombre }}</template></p>
            <p v-if="pedido.canal === 'web'">
              {{ pedido.entrega === 'envio' ? `Envío a ${pedido.localidad || 'domicilio'}` : 'Recoge en tienda' }}
            </p>
          </div>
          <p class="piezas"><strong>{{ piezas }}</strong> piezas</p>
        </header>

        <p v-if="cajas.length" class="ruta">
          <strong>Cajas a abrir ({{ cajas.length }}):</strong> {{ cajas.join(' → ') }}
        </p>

        <section v-for="g in grupos" :key="g.ubicacion || 'sin'" class="grupo">
          <h3 class="caja">{{ g.ubicacion || 'Sin ubicación' }}</h3>
          <ul>
            <li v-for="(a, i) in g.elementos" :key="i">
              <span class="casilla-papel" aria-hidden="true" />
              <strong class="cantidad">{{ a.cantidad }} ×</strong>
              <span class="crece">{{ a.nombre }}</span>
              <small>{{ a.sku }}</small>
            </li>
          </ul>
        </section>

        <p v-if="pedido.notas" class="notas"><strong>Notas del cliente:</strong> {{ pedido.notas }}</p>
      </article>
    </div>
  </div>
</template>

<style scoped>
.barra-hoja {
  margin-bottom: 16px;
  padding-right: 4px;
}

.hoja {
  padding: 24px;
  border: 1px solid var(--borde);
  border-radius: var(--radio);
  background: #fff;
  color: #000;
  font-size: 14px;
}

.cabeza {
  display: flex;
  justify-content: space-between;
  gap: 16px;
  padding-bottom: 12px;
  border-bottom: 2px solid #000;
}

.cabeza p {
  margin: 0 0 2px;
}

.titulo {
  font-family: var(--fuente-display);
  font-size: 1.5rem;
  font-weight: 700;
}

.piezas {
  white-space: nowrap;
}

.piezas strong {
  font-size: 1.5rem;
}

.ruta {
  margin: 12px 0;
  padding: 8px 12px;
  border: 1px dashed #000;
  border-radius: 8px;
}

.grupo {
  break-inside: avoid;
  margin-top: 14px;
}

.caja {
  display: inline-block;
  margin: 0 0 6px;
  padding: 2px 12px;
  border: 2px solid #000;
  border-radius: 8px;
  font-size: 1.3rem;
}

ul {
  margin: 0;
  padding: 0;
  list-style: none;
}

li {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 6px 0;
  border-bottom: 1px solid #ddd;
}

.casilla-papel {
  flex: none;
  width: 18px;
  height: 18px;
  border: 2px solid #000;
  border-radius: 4px;
}

.cantidad {
  min-width: 42px;
}

.notas {
  margin: 16px 0 0;
  padding-top: 10px;
  border-top: 1px solid #000;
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
