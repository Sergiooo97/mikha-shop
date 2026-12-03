<script setup>
import { nextTick, ref, watch } from 'vue'
import { pregunta } from '../estado/avisos.js'

const botonAceptar = ref(null)

function responder(valor) {
  pregunta.visible = false
  pregunta.responder?.(valor)
}

watch(
  () => pregunta.visible,
  async (visible) => {
    if (visible) {
      await nextTick()
      botonAceptar.value?.focus()
    }
  },
)
</script>

<template>
  <div v-if="pregunta.visible" class="velo" @click.self="responder(false)" @keydown.esc="responder(false)">
    <div class="dialogo" role="alertdialog" aria-modal="true" :aria-label="pregunta.titulo">
      <h3>{{ pregunta.titulo }}</h3>
      <p v-if="pregunta.texto" class="suave">{{ pregunta.texto }}</p>
      <div class="fila" style="justify-content: flex-end; margin-top: 20px">
        <button class="boton suave" type="button" @click="responder(false)">Cancelar</button>
        <button ref="botonAceptar" class="boton" :class="{ peligro: pregunta.peligro }" type="button" @click="responder(true)">
          {{ pregunta.aceptar }}
        </button>
      </div>
    </div>
  </div>
</template>
