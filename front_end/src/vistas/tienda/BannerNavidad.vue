<script setup>
import { computed } from 'vue'
import { campanaActiva } from '../../campanas.js'
import { precioUnico } from '../../estado/tienda.js'
import { dineroCorto } from '../../formato.js'
import Icono from '../../componentes/Icono.vue'

/**
 * Banner de la temporada navideña en la portada (fechas en campanas.js).
 * Con la paleta de la marca: cielo de noche morado, regalo cielo con moño
 * rosa, estrella amarilla y nieve suave.
 */
const activa = campanaActiva('navidad')
const desde = computed(() => (precioUnico() === null ? null : dineroCorto(precioUnico())))

// Copos fijos (no aleatorios): el banner se ve igual en cada visita.
const COPOS = Array.from({ length: 26 }, (_, i) => ({
  izquierda: (i * 37) % 100,
  tam: 3 + (i % 4) * 1.5,
  retraso: -((i * 1.7) % 9),
  duracion: 7 + (i % 5),
}))
</script>

<template>
  <section v-if="activa" class="contenedor envoltura-navidad">
    <div class="banner-navidad">
      <div class="nieve" aria-hidden="true">
        <span
          v-for="(c, i) in COPOS"
          :key="i"
          :style="{ left: `${c.izquierda}%`, width: `${c.tam}px`, height: `${c.tam}px`, animationDelay: `${c.retraso}s`, animationDuration: `${c.duracion}s` }"
        />
      </div>

      <!-- Esferas colgando del borde de arriba. -->
      <svg class="esferas" viewBox="0 0 220 110" aria-hidden="true" focusable="false">
        <line x1="40" y1="0" x2="40" y2="46" />
        <circle cx="40" cy="58" r="13" fill="#fd84c3" />
        <rect x="35" y="43" width="10" height="5" rx="1.5" fill="#fcd34d" />
        <line x1="105" y1="0" x2="105" y2="72" />
        <circle cx="105" cy="86" r="17" fill="#86e1ff" />
        <rect x="99" y="67" width="12" height="6" rx="2" fill="#fcd34d" />
        <line x1="170" y1="0" x2="170" y2="30" />
        <circle cx="170" cy="41" r="11" fill="#fcd34d" />
        <rect x="166" y="28" width="8" height="4" rx="1.5" fill="#fff" />
      </svg>

      <div class="texto">
        <span class="etiqueta"><Icono nombre="destello" :tam="14" /> Temporada navideña</span>
        <h2>Los regalos de esta Navidad, <span class="resalte">aquí</span></h2>
        <p>
          Detalles para todos en tu lista: belleza, hogar, accesorios, cocina y mucho más. Te lo enviamos a tu puerta o lo
          recoges en tienda.
        </p>
        <div class="fila envuelve botones">
          <RouterLink :to="{ name: 'catalogo' }" class="boton grande ver">Ver regalos <Icono nombre="flecha" :tam="18" /></RouterLink>
          <RouterLink v-if="desde" :to="{ name: 'todo-a-10' }" class="boton grande desde">Regalos desde {{ desde }}</RouterLink>
        </div>
      </div>

      <!-- Regalo con estrella: el dibujo de la temporada. -->
      <svg class="regalo" viewBox="0 0 200 210" aria-hidden="true" focusable="false">
        <path class="estrella" d="M150 18l6 13 14 2-10 10 2 14-12-7-12 7 2-14-10-10 14-2z" />
        <path class="estrella chica" d="M40 44l3.5 7 7.5 1-5.5 5.5 1.3 7.7L40 61.6l-6.8 3.6 1.3-7.7L29 52l7.5-1z" />
        <rect x="38" y="104" width="124" height="96" rx="14" fill="#86e1ff" />
        <rect x="30" y="84" width="140" height="30" rx="10" fill="#45cffd" />
        <rect x="90" y="84" width="20" height="116" fill="#fd84c3" />
        <rect x="38" y="140" width="124" height="16" fill="#fd84c3" opacity="0.9" />
        <path d="M100 84c-10-26-44-34-48-14-3 16 26 18 48 14Z" fill="#fd84c3" />
        <path d="M100 84c10-26 44-34 48-14 3 16-26 18-48 14Z" fill="#ff9fd0" />
        <circle cx="100" cy="82" r="9" fill="#fcd34d" />
      </svg>
    </div>
  </section>
</template>

<style scoped>
.envoltura-navidad {
  margin-top: 28px;
}

/* Noche morada: letra blanca 9:1 o más en todo el degradado. */
.banner-navidad {
  position: relative;
  overflow: hidden;
  display: flex;
  align-items: center;
  gap: 24px;
  min-height: 280px;
  padding: 44px 48px 40px;
  border-radius: var(--radio-xl);
  background:
    radial-gradient(circle at 85% 110%, rgb(253 132 195 / 35%), transparent 45%),
    linear-gradient(135deg, #2a1c52 0%, var(--tinta) 45%, #4b2fb0 100%);
  color: #fff;
  box-shadow: 0 24px 48px -24px rgb(42 28 82 / 70%);
}

.nieve {
  position: absolute;
  inset: 0;
  pointer-events: none;
}

.nieve span {
  position: absolute;
  top: -10px;
  border-radius: 50%;
  background: #fff;
  opacity: 0.75;
}

@media (prefers-reduced-motion: no-preference) {
  .nieve span {
    animation: caer linear infinite;
  }
}

@keyframes caer {
  from {
    transform: translate(0, 0);
  }

  to {
    transform: translate(18px, 340px);
  }
}

/* Sin animación los copos quedan quietos, repartidos a lo alto. */
@media (prefers-reduced-motion: reduce) {
  .nieve span:nth-child(3n) {
    top: 30%;
  }

  .nieve span:nth-child(3n + 1) {
    top: 65%;
  }
}

.esferas {
  position: absolute;
  top: 0;
  right: 26%;
  width: 200px;
}

.esferas line {
  stroke: rgb(255 255 255 / 45%);
  stroke-width: 1.5;
}

.texto {
  position: relative;
  flex: 1;
  max-width: 600px;
}

.etiqueta {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  color: var(--aviso-200);
}

h2 {
  margin: 10px 0 12px;
  color: #fff;
  font-size: clamp(2rem, 4.2vw, 3.2rem);
  font-weight: 700;
  line-height: 1.05;
}

.resalte {
  color: var(--rosa-200);
}

p {
  max-width: 520px;
  margin: 0 0 22px;
  font-size: 1.05rem;
  color: var(--tinta-10);
}

.botones {
  gap: 10px;
}

/* Amarillo de la estrella con letra morado oscuro (8:1). */
.ver {
  --b-fondo: var(--aviso-200);
  --b-texto: var(--tinta);
  --b-hover: #fde68a;
}

.desde {
  --b-fondo: rgb(255 255 255 / 12%);
  --b-texto: #fff;
  --b-hover: rgb(255 255 255 / 22%);
  box-shadow: inset 0 0 0 2px rgb(255 255 255 / 45%);
}

.regalo {
  position: relative;
  flex: none;
  width: 230px;
  margin-right: 12px;
  filter: drop-shadow(0 18px 24px rgb(20 10 50 / 45%));
}

.estrella {
  fill: var(--aviso-200);
}

@media (prefers-reduced-motion: no-preference) {
  .estrella {
    transform-box: fill-box;
    transform-origin: center;
    animation: brillar 2.4s ease-in-out infinite;
  }

  .estrella.chica {
    animation-delay: -1.2s;
  }
}

@keyframes brillar {
  50% {
    transform: scale(0.8);
    opacity: 0.7;
  }
}

@media (max-width: 900px) {
  .esferas {
    right: 4%;
    width: 150px;
  }

  .regalo {
    width: 170px;
  }
}

/* ---------- Celular ---------- */
@media (max-width: 720px) {
  .envoltura-navidad {
    margin-top: 16px;
  }

  .banner-navidad {
    flex-direction: column-reverse;
    align-items: stretch;
    gap: 6px;
    min-height: 0;
    margin-inline: -4px;
    padding: 18px 18px 22px;
    border-radius: var(--radio-lg);
  }

  .regalo {
    align-self: flex-end;
    width: 104px;
    margin: 0 4px -8px 0;
  }

  .esferas {
    right: auto;
    left: 18px;
    width: 120px;
  }

  .etiqueta {
    font-size: 0.6rem;
  }

  h2 {
    margin-top: 6px;
    font-size: 1.85rem;
  }

  p {
    font-size: 0.9rem;
    line-height: 1.45;
    margin-bottom: 16px;
  }

  .botones .boton {
    flex: 1;
    min-height: 48px;
    padding: 0 14px;
    font-size: 0.95rem;
  }
}
</style>
