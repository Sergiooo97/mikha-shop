<script setup>
import Mancha from '../componentes/Mancha.vue'
</script>

<template>
  <main class="no-encontrado">
    <Mancha color="cielo" :forma="3" class="mancha-a" />
    <div class="contenido">
      <img src="/brand/logo.png" alt="Mikha Store" width="640" height="349" />
      <h1>Esta página se nos perdió</h1>
      <p class="suave">Puede que el enlace esté mal escrito o que el producto ya no exista.</p>
      <RouterLink to="/" class="boton grande">Volver a la tienda</RouterLink>
    </div>
  </main>
</template>

<style scoped>
.no-encontrado {
  position: relative;
  display: grid;
  place-items: center;
  min-height: 100dvh;
  padding: 24px 16px;
  overflow: hidden;
  text-align: center;
}

.mancha-a {
  right: -80px;
  bottom: -60px;
  width: 320px;
}

.contenido {
  position: relative;
  max-width: 460px;
}

img {
  width: 170px;
  height: auto;
  margin: 0 auto 28px;
}
</style>
