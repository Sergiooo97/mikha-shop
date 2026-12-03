<script setup>
import { onMounted, ref } from 'vue'
import { api } from '../../api.js'
import { avisar } from '../../estado/avisos.js'
import { sesion } from '../../estado/sesion.js'
import { dinero } from '../../formato.js'
import Icono from '../../componentes/Icono.vue'
import GraficaSemana from './GraficaSemana.vue'

const resumen = ref(null)

onMounted(async () => {
  document.title = 'Panel · Mikha Store'
  try {
    resumen.value = await api('/admin/resumen')
  } catch (e) {
    avisar(e.message, 'error')
  }
})

const saludo = (() => {
  const h = new Date().getHours()
  return h < 12 ? 'Buenos días' : h < 19 ? 'Buenas tardes' : 'Buenas noches'
})()
</script>

<template>
  <span class="etiqueta">Resumen</span>
  <h1 class="raya">{{ saludo }}, {{ sesion.usuario?.nombre.split(' ')[0] }}</h1>

  <div v-if="!resumen" class="vacio"><span class="cargando" /></div>
  <template v-else>
    <RouterLink v-if="resumen.pendientesWeb" :to="{ name: 'admin-pedidos', query: { canal: 'web', estado: 'pendiente' } }" class="alerta-pedidos">
      <Icono nombre="pedidos" />
      <span class="crece"><strong>{{ resumen.pendientesWeb }} {{ resumen.pendientesWeb === 1 ? 'pedido en línea espera' : 'pedidos en línea esperan' }}</strong> confirmación.</span>
      <Icono nombre="flecha" />
    </RouterLink>

    <section class="cifras">
      <div class="cifra destacada">
        <span class="etiqueta">Vendido hoy</span>
        <strong class="num">{{ dinero(resumen.hoy.total) }}</strong>
        <small>{{ resumen.hoy.ventas }} {{ resumen.hoy.ventas === 1 ? 'venta' : 'ventas' }}</small>
      </div>
      <div class="cifra">
        <span class="etiqueta">Mostrador</span>
        <strong class="num">{{ dinero(resumen.hoy.pos) }}</strong>
      </div>
      <div class="cifra">
        <span class="etiqueta">En línea</span>
        <strong class="num">{{ dinero(resumen.hoy.web) }}</strong>
      </div>
      <div class="cifra">
        <span class="etiqueta">Ticket promedio</span>
        <strong class="num">{{ dinero(resumen.hoy.ticketPromedio) }}</strong>
      </div>
    </section>

    <section class="rejilla">
      <div class="tarjeta relleno grafica-caja">
        <GraficaSemana :dias="resumen.semana" />
      </div>

      <div class="tarjeta relleno">
        <h3>Por resurtir</h3>
        <p v-if="!resumen.porResurtir.length" class="tenue">Todo el inventario está por encima del mínimo.</p>
        <ul v-else class="lista">
          <li v-for="p in resumen.porResurtir" :key="p.id">
            <span class="crece">{{ p.nombre }}<small class="tenue"> · {{ p.sku }}</small></span>
            <span class="insignia" :class="p.stock === 0 ? 'peligro' : 'aviso'">{{ p.stock === 0 ? 'Agotado' : `${p.stock} pzas` }}</span>
          </li>
        </ul>
        <RouterLink :to="{ name: 'admin-productos' }" class="boton fantasma chico" style="margin-top: 12px">Ir a productos</RouterLink>
      </div>

      <div class="tarjeta relleno">
        <h3>Más vendidos · 30 días</h3>
        <p v-if="!resumen.masVendidos.length" class="tenue">Aún no hay ventas.</p>
        <ol v-else class="lista ranking">
          <li v-for="(p, i) in resumen.masVendidos" :key="p.nombre">
            <span class="puesto">{{ i + 1 }}</span>
            <span class="crece">{{ p.nombre }}</span>
            <span class="num tenue">{{ p.piezas }} pzas</span>
            <strong class="num">{{ dinero(p.importe) }}</strong>
          </li>
        </ol>
      </div>
    </section>
  </template>
</template>

<style scoped>
h1 {
  margin: 8px 0 28px;
}

.alerta-pedidos {
  display: flex;
  align-items: center;
  gap: 14px;
  margin-bottom: 20px;
  padding: 16px 20px;
  border-radius: var(--radio-lg);
  background: var(--cielo-100);
  color: var(--tinta);
}

.alerta-pedidos:hover {
  background: var(--cielo-200);
  color: var(--tinta);
}

.alerta-pedidos svg {
  color: var(--cielo-fuerte);
}

.cifras {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 16px;
  margin-bottom: 20px;
}

.cifra {
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding: 20px;
  border-radius: var(--radio-lg);
  background: var(--papel);
  border: 1px solid var(--borde);
}

.cifra .etiqueta {
  font-size: 0.62rem;
  color: var(--texto-tenue);
}

.cifra strong {
  font-family: var(--fuente-display);
  font-size: 1.8rem;
  line-height: 1.1;
}

.cifra.destacada {
  background: var(--tinta);
  border-color: var(--tinta);
  color: var(--crema);
}

.cifra.destacada .etiqueta {
  color: var(--cielo-300);
}

.cifra.destacada small {
  color: var(--tinta-40);
}

.rejilla {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 20px;
}

.grafica-caja {
  grid-column: 1 / -1;
}

.lista {
  margin: 0;
  padding: 0;
  list-style: none;
}

.lista li {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 0;
  border-bottom: 1px solid var(--lavanda-100);
  font-size: 0.92rem;
}

.puesto {
  display: grid;
  place-items: center;
  width: 26px;
  height: 26px;
  border-radius: 9px;
  background: var(--violeta-100);
  color: var(--violeta-fuerte);
  font-weight: 700;
  font-size: 0.8rem;
}

@media (max-width: 1000px) {
  .cifras {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 720px) {
  .rejilla {
    grid-template-columns: 1fr;
  }
}
</style>
