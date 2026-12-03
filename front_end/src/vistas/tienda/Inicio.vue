<script setup>
import { onMounted, ref } from 'vue'
import { api } from '../../api.js'
import { abrirInvitacion, sePuedeInstalar } from '../../estado/instalacion.js'
import { cargarConfig } from '../../estado/tienda.js'
import { descuento, dinero, sinRepetirFoto } from '../../formato.js'
import Icono from '../../componentes/Icono.vue'
import Mancha from '../../componentes/Mancha.vue'
import BandaPrecioUnico from './BandaPrecioUnico.vue'
import BannerNavidad from './BannerNavidad.vue'
import TarjetaProducto from './TarjetaProducto.vue'

const destacados = ref([])
const ofertas = ref([])
const masVendidos = ref([])
const categorias = ref([])
const config = ref(null)
const cargando = ref(true)

const lista = (consulta) => api(`/tienda/productos?${consulta}`).then((r) => r.productos).catch(() => [])

onMounted(async () => {
  const cfg = await cargarConfig()
  // Lo de «Todo a $X» tiene su propia banda arriba: aquí no se repite.
  const sinPrecioUnico = cfg?.precioUnico ? `&excluirPrecio=${cfg.precioUnico}` : ''
  const [d, o, v, c] = await Promise.all([
    lista('destacados=1&porPagina=10'),
    lista(`orden=descuento&porPagina=30${sinPrecioUnico}`),
    lista('orden=vendidos&porPagina=20'),
    api('/tienda/categorias').catch(() => []),
  ])
  destacados.value = d
  // Con pocas ofertas o pocas ventas (catálogo chico) esas secciones no se muestran.
  ofertas.value = sinRepetirFoto(o.filter((p) => descuento(p) >= 5 && p.disponible > 0)).slice(0, 10)
  masVendidos.value = sinRepetirFoto(v.filter((p) => p.vendidos && p.disponible > 0)).slice(0, 10)
  categorias.value = c
  config.value = cfg
  cargando.value = false
})

// Cada categoría toma un color de la paleta para su tarjeta. Las claves son
// las que guarda la categoría (nombres de la paleta anterior).
const ESTILO = {
  // Letra morado oscuro sobre cielo (8:1); el blanco no llega a 2:1.
  coral: { fondo: 'var(--cielo)', texto: 'var(--tinta)', mancha: 'cielo-claro' },
  // Blanco sobre violeta: 5.5:1.
  morado: { fondo: 'var(--violeta-fuerte)', texto: '#fff', mancha: 'violeta' },
  crema: { fondo: 'var(--rosa)', texto: 'var(--tinta)', mancha: 'rosa' },
  ciruela: { fondo: 'var(--tinta)', texto: 'var(--crema)', mancha: 'violeta' },
}
</script>

<template>
  <!-- Lo primero que se ve: la sección «Todo a $X». -->
  <BandaPrecioUnico />
  <!-- Sólo en temporada (fechas en campanas.js). -->
  <BannerNavidad />

  <section class="portada">
    <Mancha color="cielo" :forma="1" class="mancha-a" />
    <Mancha color="rosa" :forma="2" class="mancha-b" />
    <div class="contenedor portada-rejilla">
      <div class="portada-texto">
        <Mancha color="rosa-claro" :forma="3" class="mancha-tarjeta" />
        <span class="etiqueta">Mikha Store · Tienda en línea</span>
        <h1>Detalles que <span class="cielo">alegran</span> el <span class="rosa">día</span>.</h1>
        <p class="lema">Regalos, papelería y cositas para tu casa, elegidos con cariño. Pide en línea y recibe en tu puerta o recoge en tienda.</p>
        <div class="fila envuelve">
          <RouterLink :to="{ name: 'catalogo' }" class="boton grande">Ver catálogo <Icono nombre="flecha" :tam="18" /></RouterLink>
          <RouterLink :to="{ name: 'catalogo', query: { orden: 'descuento' } }" class="boton grande contorno secundario">Ver ofertas</RouterLink>
        </div>
      </div>
      <div class="portada-arte" aria-hidden="true">
        <div class="cuadro cuadro-logo">
          <img src="/brand/logo.png" alt="" width="640" height="349" />
        </div>
        <div class="cuadro cuadro-violeta"><Icono nombre="corazon" :tam="56" /></div>
        <div class="cuadro cuadro-cielo"><span>¡Hola!</span></div>
      </div>
    </div>
  </section>

  <section v-if="sePuedeInstalar()" class="contenedor">
    <button type="button" class="banda-app" @click="abrirInvitacion">
      <img src="/brand/icono-192.png" alt="" width="52" height="52" />
      <span class="crece">
        <strong>Instala la app de Mikha Store</strong>
        <span>Ábrela desde tu pantalla de inicio, más rápida y con las ofertas del día.</span>
      </span>
      <span class="boton chico"><Icono nombre="descargar" :tam="16" /> Instalar</span>
    </button>
  </section>

  <section v-if="config" class="contenedor beneficios">
    <div class="beneficio">
      <span class="icono-redondo cielo"><Icono nombre="envio" /></span>
      <div>
        <strong>Envío gratis</strong>
        <span class="tenue">en compras desde {{ dinero(config.envioGratisDesde) }}</span>
      </div>
    </div>
    <div class="beneficio">
      <span class="icono-redondo violeta"><Icono nombre="tienda" /></span>
      <div>
        <strong>Recoge en tienda</strong>
        <span class="tenue">sin costo, cuando te avisemos</span>
      </div>
    </div>
    <div class="beneficio">
      <span class="icono-redondo rosa"><Icono nombre="corazon" /></span>
      <div>
        <strong>Hecho con cariño</strong>
        <span class="tenue">empacamos cada pedido a mano</span>
      </div>
    </div>
  </section>

  <section v-if="categorias.length" class="contenedor seccion">
    <h2 class="raya">Explora por categoría</h2>
    <div class="categorias">
      <RouterLink
        v-for="(c, i) in categorias"
        :key="c.id"
        :to="{ name: 'catalogo', params: { categoria: c.slug } }"
        class="categoria"
        :style="{ background: (ESTILO[c.color] || ESTILO.coral).fondo, color: (ESTILO[c.color] || ESTILO.coral).texto }"
      >
        <Mancha :color="(ESTILO[c.color] || ESTILO.coral).mancha" :forma="(i % 3) + 1" class="mancha-categoria" />
        <span class="nombre-categoria">{{ c.nombre }}</span>
        <Icono nombre="flecha" :tam="22" class="flecha-categoria" />
      </RouterLink>
    </div>
  </section>

  <section v-if="ofertas.length" class="contenedor seccion">
    <div class="banda-ofertas">
      <Mancha color="rosa-purpura" :forma="3" class="mancha-ofertas" />
      <div class="fila entre envuelve cabeza-ofertas">
        <div>
          <span class="etiqueta">Por tiempo limitado</span>
          <h2>Ofertas del día</h2>
        </div>
        <RouterLink :to="{ name: 'catalogo', query: { orden: 'descuento' } }" class="boton tinta">Ver todas <Icono nombre="flecha" :tam="18" /></RouterLink>
      </div>
      <div class="carrusel">
        <TarjetaProducto v-for="p in ofertas" :key="p.id" :producto="p" />
      </div>
    </div>
  </section>

  <section id="destacados" class="contenedor seccion">
    <div class="fila entre envuelve">
      <h2 class="raya">Lo más querido</h2>
      <RouterLink :to="{ name: 'catalogo' }" class="boton fantasma">Ver todo <Icono nombre="flecha" :tam="18" /></RouterLink>
    </div>
    <div v-if="cargando" class="vacio"><span class="cargando" /></div>
    <div v-else-if="destacados.length" class="rejilla-productos">
      <TarjetaProducto v-for="p in destacados" :key="p.id" :producto="p" />
    </div>
    <p v-else class="vacio">Muy pronto tendremos productos aquí.</p>
  </section>

  <section v-if="masVendidos.length" class="contenedor seccion">
    <div class="fila entre envuelve">
      <h2 class="raya violeta">Lo más vendido</h2>
      <RouterLink :to="{ name: 'catalogo', query: { orden: 'vendidos' } }" class="boton fantasma">Ver todo <Icono nombre="flecha" :tam="18" /></RouterLink>
    </div>
    <div class="carrusel">
      <TarjetaProducto v-for="p in masVendidos" :key="p.id" :producto="p" />
    </div>
  </section>
</template>

<style scoped>
.portada {
  position: relative;
  overflow: hidden;
  padding: 72px 0 56px;
}

.mancha-a {
  top: -60px;
  left: -90px;
  width: 260px;
}

.mancha-b {
  top: -40px;
  right: -110px;
  width: 300px;
  transform: rotate(160deg);
}

.portada-rejilla {
  position: relative;
  z-index: 1;
  display: grid;
  grid-template-columns: 1.1fr 0.9fr;
  align-items: center;
  gap: 48px;
}

.portada-texto h1 {
  margin: 14px 0 18px;
  font-size: clamp(2.6rem, 6vw, 4.6rem);
}

.lema {
  max-width: 480px;
  font-size: 1.12rem;
  color: var(--texto-suave);
  margin-bottom: 28px;
}

.portada-arte {
  position: relative;
  display: grid;
  grid-template-columns: repeat(6, 1fr);
  grid-template-rows: repeat(6, 1fr);
  aspect-ratio: 1;
  max-width: 460px;
  width: 100%;
  justify-self: center;
}

.cuadro {
  display: grid;
  place-items: center;
  border-radius: var(--radio-xl);
  box-shadow: var(--sombra-alta);
}

.cuadro-logo {
  grid-area: 1 / 1 / 5 / 5;
  background: var(--papel);
  border: 2px solid var(--lavanda-200);
  transform: rotate(-4deg);
  z-index: 2;
}

.cuadro-logo img {
  width: 84%;
  height: auto;
}

.cuadro-violeta {
  grid-area: 4 / 4 / 7 / 7;
  background: var(--gradiente-secundario);
  color: #fff;
  transform: rotate(6deg);
  z-index: 3;
}

.cuadro-cielo {
  grid-area: 2 / 4 / 4 / 7;
  background: var(--cielo);
  transform: rotate(8deg) translate(12%, -18%);
  z-index: 1;
}

.cuadro-cielo span {
  font-family: var(--fuente-display);
  font-weight: 700;
  font-size: clamp(1.4rem, 3vw, 2.2rem);
  color: var(--tinta);
}

@media (max-width: 820px) {
  .portada {
    padding-top: 40px;
  }

  .portada-rejilla {
    grid-template-columns: 1fr;
  }

  .portada-arte {
    max-width: 320px;
  }
}

.beneficios {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 16px;
  padding: 20px;
  border-radius: var(--radio-xl);
  background: var(--papel);
  border: 1px solid var(--borde);
}

.beneficio {
  display: flex;
  align-items: center;
  gap: 14px;
}

.beneficio div {
  display: flex;
  flex-direction: column;
  line-height: 1.3;
}

.beneficio .tenue {
  font-size: 0.88rem;
}

.icono-redondo {
  display: grid;
  place-items: center;
  width: 48px;
  height: 48px;
  flex: none;
  border-radius: 16px;
  color: #fff;
}

.icono-redondo.cielo {
  background: var(--cielo);
  color: var(--tinta);
}

.icono-redondo.violeta {
  background: var(--violeta);
}

.icono-redondo.rosa {
  background: var(--rosa-200);
  color: var(--tinta);
}

@media (max-width: 720px) {
  .beneficios {
    grid-template-columns: 1fr;
  }
}

.seccion {
  margin-top: 64px;
}

.seccion h2 {
  margin-bottom: 24px;
}

.categorias {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 16px;
}

.categoria {
  position: relative;
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  min-height: 150px;
  padding: 22px;
  overflow: hidden;
  border-radius: var(--radio-xl);
  transition: transform 0.2s;
}

.categoria:hover {
  transform: translateY(-4px) rotate(-1deg);
  color: inherit;
}

.mancha-categoria {
  top: -40px;
  right: -50px;
  width: 150px;
  opacity: 0.9;
}

.nombre-categoria {
  position: relative;
  font-family: var(--fuente-display);
  font-weight: 700;
  font-size: 1.6rem;
}

.flecha-categoria {
  position: relative;
}

.rejilla-productos {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
  gap: 16px;
}

/* Fila que se desliza de lado, como los carruseles de un marketplace. */
.carrusel {
  display: grid;
  grid-auto-flow: column;
  grid-auto-columns: minmax(190px, 210px);
  gap: 14px;
  overflow-x: auto;
  padding: 4px 2px 12px;
  scroll-snap-type: x mandatory;
  scrollbar-width: thin;
}

.carrusel > * {
  scroll-snap-align: start;
}

.banda-ofertas {
  position: relative;
  overflow: hidden;
  padding: 28px 24px 16px;
  border-radius: var(--radio-xl);
  background: var(--gradiente);
}

.mancha-ofertas {
  top: -70px;
  right: -60px;
  width: 260px;
  opacity: 0.55;
}

.cabeza-ofertas {
  position: relative;
  margin-bottom: 18px;
}

.cabeza-ofertas h2 {
  margin: 6px 0 0;
  color: var(--tinta);
  font-size: clamp(1.8rem, 3.5vw, 2.6rem);
}

.cabeza-ofertas .etiqueta {
  color: var(--tinta);
}

.banda-ofertas .carrusel {
  position: relative;
}

@media (max-width: 520px) {
  .rejilla-productos {
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
  }
}

.mancha-tarjeta {
  display: none;
}

/* Invitación a instalar dentro de la página (además de la hoja que sale al entrar). */
.banda-app {
  display: flex;
  align-items: center;
  gap: 14px;
  width: 100%;
  margin-bottom: 20px;
  padding: 14px 16px;
  border: 2px solid var(--cielo-200);
  border-radius: var(--radio-lg);
  background: var(--cielo-50);
  color: var(--tinta);
  text-align: left;
  cursor: pointer;
}

.banda-app img {
  flex: none;
  border-radius: 14px;
}

.banda-app strong {
  display: block;
}

.banda-app .crece > span {
  font-size: 0.88rem;
  color: var(--texto-suave);
}

/* Las manchas de las esquinas de la página sólo caben en pantallas anchas:
   más angostas, quedarían detrás del título. */
@media (max-width: 1240px) {
  .mancha-a,
  .mancha-b {
    display: none;
  }
}

/* ---------- Celular ---------- */
@media (max-width: 720px) {
  .portada {
    padding: 14px 0 20px;
  }

  /* Por ahora el celular abre directo en el contenido, sin la tarjeta del
     título: quitar estas dos reglas la vuelve a mostrar. */
  .portada {
    padding-bottom: 0;
  }

  .portada-rejilla {
    display: none;
  }

  /* El título va en una tarjeta con el gradiente principal: letra morado
     oscuro 7:1 o más en todo el degradado. */
  .portada-texto {
    position: relative;
    overflow: hidden;
    padding: 26px 22px 24px;
    border-radius: var(--radio-xl);
    background: var(--gradiente);
    box-shadow: var(--sombra-alta);
  }

  .portada-texto > :not(.mancha-tarjeta) {
    position: relative;
  }

  .mancha-tarjeta {
    display: block;
    top: -48px;
    right: -46px;
    width: 130px;
    opacity: 0.9;
  }

  .portada-texto .etiqueta {
    font-size: 0.62rem;
  }

  .portada-texto h1 {
    margin: 12px 0 12px;
    font-size: 2.25rem;
    line-height: 1.05;
  }

  /* Sobre el degradado los acentos van en sus tonos oscuros (5:1 o más). */
  .portada-texto h1 .cielo {
    color: #08577a;
  }

  .portada-texto h1 .rosa {
    color: #a12a68;
  }

  .lema {
    font-size: 0.98rem;
    color: var(--tinta);
    margin-bottom: 20px;
  }

  .portada-texto .fila {
    flex-wrap: nowrap;
    gap: 10px;
  }

  .portada-texto .boton.grande {
    flex: 1;
    min-height: 50px;
    padding: 0 14px;
    font-size: 0.95rem;
  }

  /* El botón cielo se perdería sobre el degradado: va en morado oscuro. */
  .portada-texto .boton.grande:not(.secundario) {
    --b-fondo: var(--tinta);
    --b-texto: var(--crema);
    --b-hover: #2e1f55;
  }

  .secundario {
    --b-fondo: rgb(255 255 255 / 55%);
    --b-hover: rgb(255 255 255 / 80%);
    box-shadow: none;
  }

  .portada-arte {
    display: none;
  }

  .banda-app {
    margin: 0 0 4px;
    padding: 12px;
  }

  .banda-app .crece > span {
    display: none;
  }

  /* Beneficios: tira que se desliza, en lugar de tres bloques apilados. */
  .beneficios {
    display: flex;
    gap: 10px;
    overflow-x: auto;
    padding: 0;
    border: 0;
    background: none;
    scrollbar-width: none;
    margin-top: 12px;
  }

  .beneficio {
    flex: none;
    gap: 10px;
    padding: 10px 14px 10px 10px;
    border: 1px solid var(--borde);
    border-radius: var(--radio-lg);
    background: var(--papel);
  }

  .beneficio .tenue {
    font-size: 0.78rem;
  }

  .beneficio strong {
    font-size: 0.88rem;
  }

  .icono-redondo {
    width: 38px;
    height: 38px;
    border-radius: 12px;
  }

  .seccion {
    margin-top: 36px;
  }

  .seccion h2 {
    margin-bottom: 16px;
    font-size: 1.45rem;
  }

  /* Categorías: fila deslizable de mosaicos chicos. */
  .categorias {
    display: grid;
    grid-auto-flow: column;
    grid-auto-columns: 132px;
    grid-template-columns: none;
    gap: 10px;
    overflow-x: auto;
    scrollbar-width: none;
    padding-bottom: 4px;
  }

  .categoria {
    min-height: 96px;
    padding: 14px;
    border-radius: var(--radio-lg);
  }

  .nombre-categoria {
    font-size: 1.05rem;
    line-height: 1.1;
  }

  .flecha-categoria {
    display: none;
  }

  .mancha-categoria {
    width: 90px;
    top: -30px;
    right: -34px;
  }

  .banda-ofertas {
    margin-inline: -4px;
    padding: 20px 14px 10px;
    border-radius: var(--radio-lg);
  }

  .cabeza-ofertas {
    margin-bottom: 12px;
  }

  .cabeza-ofertas .boton {
    min-height: 38px;
    padding: 0 14px;
    font-size: 0.85rem;
  }

  .carrusel {
    grid-auto-columns: 158px;
    gap: 10px;
  }
}
</style>
