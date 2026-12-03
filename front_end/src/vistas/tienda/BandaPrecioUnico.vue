<script setup>
import { computed, ref, watch } from 'vue'
import { api } from '../../api.js'
import { precioUnico } from '../../estado/tienda.js'
import { descuento, dineroCorto, sinRepetirFoto } from '../../formato.js'
import Icono from '../../componentes/Icono.vue'
import Mancha from '../../componentes/Mancha.vue'
import SelloPrecio from '../../componentes/SelloPrecio.vue'
import TarjetaProducto from './TarjetaProducto.vue'

/**
 * Lo primero de la portada: la sección «Todo a $X» con su estampa, atajos por
 * categoría y una fila de productos. Sin sección (o sin productos) no se muestra.
 */
const productos = ref([])
const total = ref(0)
const categorias = ref([])

const precio = computed(precioUnico)
const mayorBaja = computed(() => Math.max(0, ...productos.value.map(descuento)))
const corto = computed(() => dineroCorto(precio.value))

watch(
  precio,
  async (p) => {
    if (p === null) return
    const r = await api(`/tienda/productos?precio=${p}&orden=vendidos&porPagina=24`).catch(() => null)
    if (!r) return
    productos.value = sinRepetirFoto(r.productos.filter((x) => x.disponible > 0)).slice(0, 12)
    total.value = r.total
    categorias.value = r.categorias || []
  },
  { immediate: true },
)
</script>

<template>
  <section v-if="precio !== null && productos.length" class="contenedor envoltura-diez">
    <div class="banda-diez">
      <Mancha color="rosa-claro" :forma="1" class="mancha-diez-a" />
      <Mancha color="violeta-claro" :forma="3" class="mancha-diez-b" />

      <div class="cabeza">
        <RouterLink :to="{ name: 'todo-a-10' }" class="sello-enlace" tabindex="-1" aria-hidden="true">
          <SelloPrecio :precio="precio" :tam="132" class="sello-banda" />
        </RouterLink>
        <div class="titulos">
          <span class="etiqueta"><Icono nombre="destello" :tam="14" /> Sección especial</span>
          <h2>Todo a <span class="precio-grande">{{ corto }}</span></h2>
          <p>
            {{ total }} productos a sólo {{ corto }}<template v-if="mayorBaja >= 20">, algunos con hasta −{{ mayorBaja }}%</template>.
            ¡Llena tu carrito sin pensarlo dos veces!
          </p>
        </div>
        <RouterLink :to="{ name: 'todo-a-10' }" class="boton grande entrar">
          Entrar a Todo a {{ corto }} <Icono nombre="flecha" :tam="20" />
        </RouterLink>
      </div>

      <nav v-if="categorias.length > 1" class="atajos" :aria-label="`Todo a ${corto} por categoría`">
        <RouterLink v-for="c in categorias" :key="c.slug" :to="{ name: 'todo-a-10', query: { categoria: c.slug } }" class="atajo">
          {{ c.nombre }} <span class="num">{{ c.total }}</span>
        </RouterLink>
      </nav>

      <div class="carrusel">
        <TarjetaProducto v-for="p in productos" :key="p.id" :producto="p" />
        <RouterLink :to="{ name: 'todo-a-10' }" class="ver-todos">
          <SelloPrecio :precio="precio" :tam="84" texto="" />
          <strong>Ver los {{ total }}</strong>
          <span class="fila">Entrar <Icono nombre="flecha" :tam="16" /></span>
        </RouterLink>
      </div>
    </div>
  </section>
</template>

<style scoped>
.envoltura-diez {
  margin-top: 28px;
}

.banda-diez {
  position: relative;
  overflow: hidden;
  padding: 30px 28px 18px;
  border-radius: var(--radio-xl);
  background: var(--gradiente-promo);
  color: #fff;
  box-shadow: 0 24px 48px -24px rgb(91 48 214 / 60%);
}

.mancha-diez-a {
  top: -70px;
  right: 18%;
  width: 220px;
  opacity: 0.35;
}

.mancha-diez-b {
  bottom: -90px;
  left: -60px;
  width: 260px;
  opacity: 0.3;
}

.cabeza {
  position: relative;
  display: grid;
  grid-template-columns: auto 1fr auto;
  align-items: center;
  gap: 24px;
}

.sello-enlace {
  display: grid;
  transition: transform 0.2s;
}

.sello-enlace:hover {
  transform: scale(1.05) rotate(4deg);
}

.titulos .etiqueta {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  color: var(--aviso-200);
}

.titulos h2 {
  margin: 6px 0 6px;
  color: #fff;
  font-size: clamp(2.4rem, 5vw, 3.8rem);
  font-weight: 700;
  line-height: 1;
}

/* Amarillo del sello: 3.2:1 o más sobre el degradado, letra grande. */
.precio-grande {
  color: var(--aviso-200);
}

.titulos p {
  max-width: 520px;
  margin: 0;
  font-size: 1.05rem;
  color: #fff;
}

/* Amarillo con letra morado oscuro (8:1): el botón que más se ve de la página. */
.entrar {
  --b-fondo: var(--aviso-200);
  --b-texto: var(--tinta);
  --b-hover: #fde68a;
  box-shadow: 0 10px 24px -10px rgb(30 10 80 / 60%);
}

.atajos {
  position: relative;
  display: flex;
  gap: 8px;
  margin: 22px 0 4px;
  overflow-x: auto;
  scrollbar-width: none;
}

.atajo {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  flex: none;
  min-height: 38px;
  padding: 0 8px 0 16px;
  border-radius: var(--pildora);
  background: rgb(255 255 255 / 16%);
  color: #fff;
  font-weight: 600;
  font-size: 0.9rem;
  white-space: nowrap;
  transition: background 0.15s;
}

.atajo:hover {
  background: rgb(255 255 255 / 28%);
  color: #fff;
}

.atajo span {
  padding: 2px 9px;
  border-radius: var(--pildora);
  background: #fff;
  color: var(--violeta-fuerte);
  font-size: 0.75rem;
  font-weight: 700;
}

.carrusel {
  position: relative;
  display: grid;
  grid-auto-flow: column;
  grid-auto-columns: minmax(190px, 210px);
  gap: 14px;
  margin-top: 14px;
  overflow-x: auto;
  padding: 4px 2px 12px;
  scroll-snap-type: x mandatory;
  scrollbar-width: thin;
}

.carrusel > * {
  scroll-snap-align: start;
}

.ver-todos {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 10px;
  border: 2px dashed rgb(255 255 255 / 55%);
  border-radius: var(--radio-lg);
  color: #fff;
  font-size: 1.1rem;
  text-align: center;
  transition: background 0.15s;
}

.ver-todos:hover {
  background: rgb(255 255 255 / 12%);
  color: #fff;
}

.ver-todos strong {
  font-family: var(--fuente-display);
  font-size: 1.4rem;
}

.ver-todos .fila {
  gap: 6px;
  font-weight: 700;
  font-size: 0.95rem;
}

@media (max-width: 900px) {
  .cabeza {
    grid-template-columns: auto 1fr;
  }

  .entrar {
    grid-column: 1 / -1;
  }
}

/* ---------- Celular: es lo primero que se ve al entrar ---------- */
@media (max-width: 720px) {
  .envoltura-diez {
    margin-top: 14px;
  }

  .banda-diez {
    margin-inline: -4px;
    padding: 20px 14px 10px;
    border-radius: var(--radio-lg);
  }

  .cabeza {
    gap: 12px 14px;
  }

  .sello-banda {
    --tam: 92px !important;
  }

  .titulos .etiqueta {
    font-size: 0.6rem;
  }

  .titulos h2 {
    font-size: 2.3rem;
  }

  .titulos p {
    font-size: 0.88rem;
    line-height: 1.4;
  }

  .entrar {
    min-height: 52px;
    font-size: 1rem;
  }

  .atajos {
    margin: 14px -14px 0;
    padding: 0 14px;
  }

  .atajo {
    min-height: 34px;
    font-size: 0.82rem;
  }

  .carrusel {
    grid-auto-columns: 158px;
    gap: 10px;
    margin-top: 10px;
  }
}
</style>
