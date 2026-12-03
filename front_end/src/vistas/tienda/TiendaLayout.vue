<script setup>
import { onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api } from '../../api.js'
import { carrito, piezas } from '../../estado/carrito.js'
import { abrirInvitacion, invitarCuandoSePueda, sePuedeInstalar } from '../../estado/instalacion.js'
import { cargarConfig, precioUnico } from '../../estado/tienda.js'
import { dineroCorto } from '../../formato.js'
import AvisoDemo from '../../componentes/AvisoDemo.vue'
import Icono from '../../componentes/Icono.vue'
import SelloPrecio from '../../componentes/SelloPrecio.vue'
import Carrito from './Carrito.vue'

const route = useRoute()
const router = useRouter()
const categorias = ref([])
const busqueda = ref(route.query.q || '')

onMounted(async () => {
  // La invitación a instalar sale un momento después de entrar, no encima de la carga.
  setTimeout(invitarCuandoSePueda, 1500)
  // La configuración trae el precio de «Todo a $X» para el menú y las tarjetas.
  cargarConfig()
  categorias.value = await api('/tienda/categorias').catch(() => [])
})

watch(
  () => route.query.q,
  (q) => (busqueda.value = q || ''),
)

function buscar() {
  const q = busqueda.value.trim()
  router.push({ name: 'catalogo', query: q ? { q } : {} })
}

// Pestaña activa de la barra inferior (móvil).
const pestana = () => {
  if (route.name === 'inicio') return 'inicio'
  if (route.name === 'todo-a-10') return 'diez'
  if (route.name === 'catalogo' && route.query.orden === 'descuento') return 'ofertas'
  if (route.name === 'catalogo' || route.name === 'producto') return 'catalogo'
  return ''
}

const anio = new Date().getFullYear()
</script>

<template>
  <div class="tienda">
    <AvisoDemo />
    <header class="encabezado">
      <div class="contenedor barra">
        <RouterLink to="/" class="logo" aria-label="Mikha Store, inicio">
          <img src="/brand/logo.png" alt="Mikha Store" width="640" height="349" />
        </RouterLink>

        <RouterLink v-if="precioUnico() !== null" :to="{ name: 'todo-a-10' }" class="pildora-diez" active-class="activa">
          <Icono nombre="destello" :tam="18" /> Todo a {{ dineroCorto(precioUnico()) }}
        </RouterLink>

        <nav class="navegacion" aria-label="Categorías">
          <RouterLink :to="{ name: 'catalogo' }" class="enlace" exact-active-class="activo">Todo</RouterLink>
          <RouterLink v-for="c in categorias" :key="c.id" :to="{ name: 'catalogo', params: { categoria: c.slug } }" class="enlace" active-class="activo">
            {{ c.nombre }}
          </RouterLink>
        </nav>

        <form class="buscador" role="search" @submit.prevent="buscar">
          <Icono nombre="buscar" :tam="18" />
          <input v-model="busqueda" type="search" enterkeyhint="search" placeholder="Buscar productos" aria-label="Buscar productos" />
        </form>

        <button v-if="sePuedeInstalar()" class="boton suave instalar" type="button" aria-label="Instalar la app" @click="abrirInvitacion">
          <Icono nombre="descargar" :tam="18" /> <span>App</span>
        </button>

        <button class="boton carrito-boton" type="button" data-destino-carrito :aria-label="`Carrito, ${piezas} artículos`" @click="carrito.abierto = true">
          <Icono nombre="carrito" />
          <span class="num">{{ piezas }}</span>
        </button>
      </div>
    </header>

    <main>
      <RouterView />
    </main>

    <footer class="pie">
      <div class="contenedor pie-rejilla">
        <div>
          <img src="/brand/logo-blanco.png" alt="Mikha Store" class="pie-logo" width="480" height="294" />
          <p class="pie-lema">Detalles que transmiten cercanía, creatividad, alegría y confianza.</p>
          <button v-if="sePuedeInstalar()" class="boton chico instalar-pie" type="button" @click="abrirInvitacion">
            <Icono nombre="descargar" :tam="16" /> Instalar la app
          </button>
        </div>
        <div>
          <span class="etiqueta">Tienda</span>
          <ul>
            <li><RouterLink :to="{ name: 'catalogo' }">Catálogo completo</RouterLink></li>
            <li v-for="c in categorias" :key="c.id">
              <RouterLink :to="{ name: 'catalogo', params: { categoria: c.slug } }">{{ c.nombre }}</RouterLink>
            </li>
          </ul>
        </div>
        <div>
          <span class="etiqueta">Ayuda</span>
          <ul>
            <li>Envíos a todo México</li>
            <li>Recoge gratis en tienda</li>
            <li>Paga con transferencia o en efectivo</li>
          </ul>
        </div>
      </div>
      <div class="contenedor pie-legal">
        <span>© {{ anio }} Mikha Store</span>
        <RouterLink to="/acceso" class="acceso-personal">Acceso del personal</RouterLink>
      </div>
    </footer>

    <!-- Barra inferior tipo app, sólo en celular. -->
    <nav class="barra-inferior" :class="{ 'con-diez': precioUnico() !== null }" aria-label="Navegación principal">
      <RouterLink to="/" class="pestana" :class="{ activa: pestana() === 'inicio' }">
        <Icono nombre="inicio" :tam="22" /><span>Inicio</span>
      </RouterLink>
      <RouterLink :to="{ name: 'catalogo' }" class="pestana" :class="{ activa: pestana() === 'catalogo' }">
        <Icono nombre="categorias" :tam="22" /><span>Categorías</span>
      </RouterLink>
      <!-- En medio y más grande que las demás: la sección que se quiere destacar. -->
      <RouterLink v-if="precioUnico() !== null" :to="{ name: 'todo-a-10' }" class="pestana pestana-diez" :class="{ activa: pestana() === 'diez' }">
        <!-- La envoltura se posiciona aquí: el sello trae su propio estilo de raíz. -->
        <span class="sello-pestana"><SelloPrecio :precio="precioUnico()" texto="" :tam="58" /></span>
        <span class="etiqueta-pestana">Todo a {{ dineroCorto(precioUnico()) }}</span>
      </RouterLink>
      <RouterLink :to="{ name: 'catalogo', query: { orden: 'descuento' } }" class="pestana" :class="{ activa: pestana() === 'ofertas' }">
        <Icono nombre="oferta" :tam="22" /><span>Ofertas</span>
      </RouterLink>
      <button type="button" class="pestana" :class="{ activa: carrito.abierto }" @click="carrito.abierto = true">
        <span class="con-globo" data-destino-carrito>
          <Icono nombre="carrito" :tam="22" />
          <span v-if="piezas" class="globo num">{{ piezas > 99 ? '99+' : piezas }}</span>
        </span>
        <span>Carrito</span>
      </button>
    </nav>

    <Carrito />
  </div>
</template>

<style scoped>
.tienda {
  display: flex;
  flex-direction: column;
  min-height: 100dvh;
}

main {
  flex: 1;
}

.encabezado {
  position: sticky;
  top: 0;
  z-index: 30;
  background: rgb(255 253 247 / 94%);
  backdrop-filter: blur(12px);
  border-bottom: 1px solid var(--borde);
}

.barra {
  display: flex;
  align-items: center;
  gap: 18px;
  min-height: 76px;
}

.logo {
  flex: none;
}

.logo img {
  width: auto;
  height: 56px;
}

/* Siempre a la vista (también cuando el menú de categorías se oculta). */
.pildora-diez {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  flex: none;
  min-height: 44px;
  padding: 0 18px;
  border-radius: var(--pildora);
  background: var(--gradiente-promo);
  color: #fff;
  font-family: var(--fuente-display);
  font-weight: 700;
  font-size: 1.02rem;
  white-space: nowrap;
  box-shadow: 0 8px 18px -10px rgb(91 48 214 / 80%);
  transition: transform 0.15s, filter 0.15s;
}

.pildora-diez svg {
  color: var(--aviso-200);
}

.pildora-diez:hover,
.pildora-diez.activa {
  color: #fff;
  filter: brightness(1.08);
  transform: translateY(-1px);
}

.pildora-diez.activa {
  box-shadow: 0 0 0 3px var(--aviso-200), 0 8px 18px -10px rgb(91 48 214 / 80%);
}

.navegacion {
  display: flex;
  gap: 4px;
  flex: 1;
  min-width: 0;
  overflow-x: auto;
  scrollbar-width: none;
}

.enlace {
  padding: 8px 14px;
  border-radius: var(--pildora);
  color: var(--tinta);
  font-weight: 600;
  font-size: 0.95rem;
  white-space: nowrap;
}

.enlace:hover {
  background: var(--lavanda-100);
  color: var(--tinta);
}

.enlace.activo {
  background: var(--cielo);
  color: var(--tinta);
}

.buscador {
  display: flex;
  align-items: center;
  gap: 10px;
  width: 260px;
  height: 46px;
  padding: 0 16px;
  border: 2px solid var(--borde);
  border-radius: var(--pildora);
  background: #fff;
  color: var(--texto-tenue);
}

.buscador:focus-within {
  border-color: var(--violeta-300);
  box-shadow: 0 0 0 4px var(--violeta-100);
}

.buscador input {
  flex: 1;
  min-width: 0;
  border: 0;
  outline: 0;
  background: transparent;
  color: var(--tinta);
  font-size: 1rem;
}

.buscador input::placeholder {
  color: var(--texto-tenue);
}

.carrito-boton {
  padding: 0 18px;
}

.instalar {
  padding: 0 14px;
}

.pie {
  position: relative;
  margin-top: 80px;
  padding: 56px 0 24px;
  background: var(--tinta);
  color: var(--tinta-20);
  border-radius: var(--radio-xl) var(--radio-xl) 0 0;
}

/* Franja con el gradiente principal sobre el pie. */
.pie::before {
  content: '';
  position: absolute;
  inset: 0 0 auto;
  height: 6px;
  border-radius: var(--radio-xl) var(--radio-xl) 0 0;
  background: var(--gradiente);
}

.pie .etiqueta {
  color: var(--cielo-300);
  margin-bottom: 12px;
}

.pie-rejilla {
  display: grid;
  grid-template-columns: 1.4fr 1fr 1fr;
  gap: 40px;
}

.pie-logo {
  width: 160px;
  height: auto;
  margin-bottom: 16px;
}

.pie-lema {
  max-width: 300px;
  color: var(--tinta-20);
}

.instalar-pie {
  margin-top: 4px;
}

.pie ul {
  margin: 0;
  padding: 0;
  list-style: none;
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.pie a {
  color: var(--crema);
}

.pie a:hover {
  color: var(--cielo-300);
}

.pie-legal {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  margin-top: 40px;
  padding-top: 20px;
  border-top: 1px solid rgb(255 253 247 / 14%);
  font-size: 0.85rem;
  color: var(--tinta-40);
}

.pie .acceso-personal {
  color: var(--tinta-40);
}

.barra-inferior {
  display: none;
}

@media (max-width: 1080px) {
  .navegacion {
    display: none;
  }

  .buscador {
    flex: 1;
    width: auto;
  }
}

/* ---------- Celular: encabezado compacto + barra inferior ---------- */
@media (max-width: 720px) {
  .tienda {
    /* Lo último de la página no queda tapado por la barra inferior. */
    padding-bottom: calc(68px + env(safe-area-inset-bottom));
  }

  /* Una sola fila: logo, buscador (lo que sobre) y, si aplica, instalar. */
  .barra {
    gap: 10px;
    min-height: 0;
    padding: 8px 0;
  }

  .logo img {
    height: 42px;
  }

  .buscador {
    flex: 1;
    min-width: 0;
    width: auto;
    height: 42px;
    gap: 8px;
    padding: 0 14px;
    border-width: 1.5px;
    background: #fff;
  }

  .buscador input {
    font-size: 0.95rem;
  }

  /* Sólo el ícono, para dejarle espacio al buscador. */
  .instalar {
    width: 42px;
    min-height: 42px;
    padding: 0;
  }

  .instalar span {
    display: none;
  }

  /* En el celular la sección vive en la barra inferior. */
  .pildora-diez {
    display: none;
  }

  /* El carrito vive en la barra inferior. */
  .carrito-boton {
    display: none;
  }

  .pie {
    margin-top: 48px;
    padding: 36px 0 20px;
  }

  .pie-rejilla {
    grid-template-columns: 1fr 1fr;
    gap: 24px;
  }

  .pie-rejilla > :first-child {
    grid-column: 1 / -1;
  }

  .pie-logo {
    width: 120px;
  }

  .pie-legal {
    flex-direction: column;
    margin-top: 24px;
  }

  .barra-inferior {
    position: fixed;
    inset: auto 0 0;
    z-index: 40;
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    padding: 6px 8px calc(6px + env(safe-area-inset-bottom));
    background: rgb(255 253 247 / 97%);
    backdrop-filter: blur(12px);
    border-top: 1px solid var(--borde);
    box-shadow: 0 -8px 24px -16px rgb(62 43 109 / 30%);
  }

  .pestana {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 3px;
    padding: 6px 0;
    border: 0;
    border-radius: var(--radio);
    background: none;
    color: var(--texto-tenue);
    font: 600 0.72rem var(--fuente);
    cursor: pointer;
  }

  .pestana.activa {
    color: var(--tinta);
  }

  .pestana.activa::before {
    content: '';
    position: absolute;
    top: -6px;
    width: 28px;
    height: 3px;
    border-radius: 0 0 3px 3px;
    background: var(--violeta);
  }

  .pestana.activa svg {
    color: var(--violeta-fuerte);
  }

  .barra-inferior.con-diez {
    grid-template-columns: repeat(2, 1fr) 1.2fr repeat(2, 1fr);
  }

  /* El sello sobresale de la barra, como el botón central de una app. */
  .pestana-diez {
    color: var(--violeta-fuerte);
    font-weight: 700;
    white-space: nowrap;
  }

  /* Sobresale de la barra y su orilla de abajo cae donde va el ícono de las demás. */
  .sello-pestana {
    position: absolute;
    top: -30px;
    left: 50%;
    display: grid;
    margin-left: -29px;
  }

  /* El espacio del ícono (22px) más el hueco (3px): la etiqueta queda a la
     altura de las de las otras pestañas. */
  .etiqueta-pestana {
    margin-top: 25px;
  }

  .pestana-diez.activa {
    color: var(--violeta-fuerte);
  }

  .pestana-diez.activa::before {
    display: none;
  }

  .pestana-diez.activa .sello-pestana {
    outline: 3px solid var(--violeta);
    outline-offset: 2px;
    border-radius: 50%;
  }

  .con-globo {
    position: relative;
    display: inline-flex;
  }

  .globo {
    position: absolute;
    top: -6px;
    right: -12px;
    min-width: 18px;
    height: 18px;
    padding: 0 5px;
    border-radius: var(--pildora);
    background: var(--rosa-fuerte);
    color: var(--tinta);
    font-size: 0.66rem;
    font-weight: 700;
    line-height: 18px;
    text-align: center;
    box-shadow: 0 0 0 2px var(--papel);
  }
}
</style>
