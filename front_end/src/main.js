import { createApp } from 'vue'
import { registerSW } from 'virtual:pwa-register'
// Antes de montar: escucha el aviso de «se puede instalar» desde el primer momento.
import './estado/instalacion.js'
import App from './App.vue'
import { router } from './router.js'
import './estilos/marca.css'

createApp(App).use(router).mount('#app')

// Service worker de la PWA. `autoUpdate`: al publicar una versión nueva, se
// activa sola en la siguiente visita.
registerSW({ immediate: true })
