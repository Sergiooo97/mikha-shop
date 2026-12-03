<script setup>
import { onMounted } from 'vue'
import { cargarConfig, esDemo } from '../estado/tienda.js'

// Franja que avisa que el catálogo es de prueba y que nada se guarda.
defineProps({ texto: { type: String, default: 'Catálogo de demostración: los pedidos se simulan y no se guardan.' } })

onMounted(cargarConfig)
</script>

<template>
  <div v-if="esDemo()" class="aviso-demo" role="note">
    <span class="insignia rosa">Demo</span>
    <span class="largo">{{ texto }}</span>
    <span class="corto">Los pedidos y ventas no se guardan.</span>
  </div>
</template>

<style scoped>
.aviso-demo {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  padding: 7px 16px;
  background: var(--tinta);
  color: var(--crema);
  font-size: 0.82rem;
  font-weight: 600;
  text-align: center;
}

.aviso-demo .insignia {
  flex: none;
}

.corto {
  display: none;
}

@media (max-width: 720px) {
  .aviso-demo {
    padding: 5px 12px;
    font-size: 0.75rem;
  }

  .largo {
    display: none;
  }

  .corto {
    display: inline;
  }
}
</style>
