<script setup>
import { avisos } from '../estado/avisos.js'
import Icono from './Icono.vue'
</script>

<template>
  <div class="avisos" role="status" aria-live="polite">
    <TransitionGroup name="aviso">
      <div v-for="a in avisos.lista" :key="a.id" class="aviso" :class="a.tipo">
        <Icono :nombre="a.tipo === 'error' ? 'cerrar' : 'check'" :tam="18" />
        <span>{{ a.texto }}</span>
      </div>
    </TransitionGroup>
  </div>
</template>

<style scoped>
.avisos {
  position: fixed;
  right: 16px;
  bottom: 16px;
  z-index: 80;
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 8px;
  max-width: calc(100% - 32px);
  pointer-events: none;
}

@media (max-width: 720px) {
  /* Encima de la barra inferior de la tienda. */
  .avisos {
    right: 12px;
    left: 12px;
    bottom: calc(80px + env(safe-area-inset-bottom));
    align-items: center;
  }
}

.aviso {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 18px;
  border-radius: var(--pildora);
  background: var(--tinta);
  color: var(--crema);
  font-weight: 600;
  font-size: 0.92rem;
  box-shadow: var(--sombra-alta);
}

.aviso svg {
  flex: none;
  color: var(--cielo-300);
}

.aviso.error {
  background: var(--peligro);
  color: #fff;
}

.aviso.error svg {
  color: #fff;
}

.aviso-enter-active,
.aviso-leave-active {
  transition: all 0.2s ease;
}

.aviso-enter-from,
.aviso-leave-to {
  opacity: 0;
  transform: translateY(10px);
}
</style>
