<script setup>
import { avisar } from '../estado/avisos.js'
import { descartar, instalacion, instalar } from '../estado/instalacion.js'
import Icono from './Icono.vue'

async function aceptar() {
  if (await instalar()) avisar('¡Listo! Mikha Store ya está en tu pantalla de inicio.')
}

const VENTAJAS = [
  { icono: 'reloj', titulo: 'Abre en un toque', texto: 'Desde tu pantalla de inicio, sin buscar la página.' },
  { icono: 'corazon', titulo: 'Ofertas primero', texto: 'Las del día te esperan al abrir la app.' },
  { icono: 'envio', titulo: 'Más rápida', texto: 'Las fotos y el catálogo se guardan en tu celular.' },
]
</script>

<template>
  <Transition name="hoja">
    <div v-if="instalacion.abierta" class="velo-invitacion" @click.self="descartar" @keydown.esc="descartar">
      <section class="hoja" role="dialog" aria-modal="true" aria-labelledby="titulo-instalar">
        <span class="asa" aria-hidden="true" />
        <button class="boton fantasma icono chico cerrar" type="button" aria-label="Ahora no" @click="descartar"><Icono nombre="cerrar" :tam="18" /></button>

        <div class="cabeza">
          <img src="/brand/icono-192.png" alt="" width="72" height="72" class="icono-app" />
          <div>
            <span class="etiqueta">App gratis</span>
            <h2 id="titulo-instalar">Lleva Mikha Store en tu celular</h2>
          </div>
        </div>

        <ul class="ventajas">
          <li v-for="v in VENTAJAS" :key="v.titulo">
            <span class="punto"><Icono :nombre="v.icono" :tam="18" /></span>
            <span><strong>{{ v.titulo }}</strong>{{ v.texto }}</span>
          </li>
        </ul>

        <template v-if="instalacion.disponible">
          <button class="boton grande ancho" type="button" @click="aceptar"><Icono nombre="descargar" /> Instalar app</button>
        </template>
        <ol v-else-if="instalacion.ios" class="pasos-ios">
          <li><span class="num-paso">1</span> Toca <strong>Compartir</strong> <Icono nombre="compartir" :tam="18" class="en-linea" /> en la barra de Safari.</li>
          <li><span class="num-paso">2</span> Elige <strong>Agregar a inicio</strong>.</li>
          <li><span class="num-paso">3</span> Toca <strong>Agregar</strong>: listo.</li>
        </ol>

        <button class="boton fantasma ancho ahora-no" type="button" @click="descartar">Ahora no</button>
      </section>
    </div>
  </Transition>
</template>

<style scoped>
.velo-invitacion {
  position: fixed;
  inset: 0;
  z-index: 70;
  display: flex;
  align-items: flex-end;
  justify-content: center;
  background: rgb(62 43 109 / 50%);
  backdrop-filter: blur(2px);
}

.hoja {
  position: relative;
  width: min(480px, 100%);
  padding: 14px 22px calc(18px + env(safe-area-inset-bottom));
  border-radius: var(--radio-xl) var(--radio-xl) 0 0;
  background: var(--papel);
  box-shadow: var(--sombra-alta);
}

.asa {
  display: block;
  width: 44px;
  height: 5px;
  margin: 0 auto 14px;
  border-radius: 5px;
  background: var(--tinta-20);
}

.cerrar {
  position: absolute;
  top: 12px;
  right: 12px;
}

.cabeza {
  display: flex;
  align-items: center;
  gap: 16px;
  padding-right: 32px;
}

.icono-app {
  flex: none;
  border-radius: 20px;
  box-shadow: 0 6px 18px -6px rgb(69 207 253 / 60%);
}

.cabeza h2 {
  margin: 4px 0 0;
  font-size: 1.45rem;
}

.cabeza .etiqueta {
  color: var(--cielo-texto);
}

.ventajas {
  display: flex;
  flex-direction: column;
  gap: 12px;
  margin: 20px 0;
  padding: 0;
  list-style: none;
}

.ventajas li {
  display: flex;
  gap: 12px;
  font-size: 0.92rem;
  color: var(--texto-suave);
  line-height: 1.35;
}

.ventajas strong {
  display: block;
  color: var(--tinta);
}

.punto {
  display: grid;
  place-items: center;
  width: 36px;
  height: 36px;
  flex: none;
  border-radius: 12px;
  background: var(--cielo-100);
  color: var(--cielo-texto);
}

.pasos-ios {
  display: flex;
  flex-direction: column;
  gap: 10px;
  margin: 0 0 6px;
  padding: 16px;
  list-style: none;
  border-radius: var(--radio-lg);
  background: var(--lavanda-100);
  font-size: 0.95rem;
}

.pasos-ios li {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.num-paso {
  display: grid;
  place-items: center;
  width: 24px;
  height: 24px;
  border-radius: 8px;
  background: var(--tinta);
  color: var(--crema);
  font-size: 0.8rem;
  font-weight: 700;
}

.en-linea {
  color: var(--violeta);
}

.ahora-no {
  margin-top: 6px;
}

@media (min-width: 721px) {
  .velo-invitacion {
    align-items: center;
  }

  .hoja {
    border-radius: var(--radio-xl);
    padding-bottom: 18px;
  }

  .asa {
    display: none;
  }
}

.hoja-enter-active,
.hoja-leave-active {
  transition: opacity 0.25s ease;
}

.hoja-enter-active .hoja,
.hoja-leave-active .hoja {
  transition: transform 0.3s cubic-bezier(0.2, 0.9, 0.3, 1.1);
}

.hoja-enter-from,
.hoja-leave-to {
  opacity: 0;
}

.hoja-enter-from .hoja,
.hoja-leave-to .hoja {
  transform: translateY(40px);
}
</style>
