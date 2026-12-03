import { existsSync, readdirSync, rmSync } from 'node:fs'
import { resolve } from 'node:path'
import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import basicSsl from '@vitejs/plugin-basic-ssl'
import { VitePWA } from 'vite-plugin-pwa'

// El build va a public/ de Symfony, junto a index.php: Apache sirve la app
// como archivos estáticos y pasa /api a Symfony.
const salida = resolve(import.meta.dirname, '../public')
// Lo que hay en public/ y no sale de este build. Todo lo demás se regenera.
const DEL_BACKEND = ['index.php', '.htaccess', 'bundles']

/**
 * Vacía public/ antes de compilar, salvo los archivos de Symfony.
 *
 * `emptyOutDir` no sirve aquí: borraría index.php y el .htaccess. Y sin
 * limpiar, cada build dejaría ahí los assets de la versión anterior.
 */
function limpiarSalida() {
  let destino
  return {
    name: 'limpiar-salida',
    apply: 'build',
    configResolved(config) {
      destino = resolve(config.root, config.build.outDir)
    },
    buildStart() {
      if (!existsSync(destino)) return
      for (const nombre of readdirSync(destino)) {
        if (!DEL_BACKEND.includes(nombre)) rmSync(resolve(destino, nombre), { recursive: true, force: true })
      }
    },
  }
}

// `npm run dev:https`: el celular sólo abre la cámara en https (o en localhost).
// El certificado es autofirmado: el navegador pide aceptarlo la primera vez.
const conHttps = process.argv.includes('https') // vite --mode https

export default defineConfig({
  server: {
    // host: true permite abrir la tienda o la caja desde el celular en la misma red Wi-Fi
    host: true,
    // Puerto propio: el 5173 lo usan otros proyectos, y con otro Vite ahí
    // `localhost:5173` abriría esa app en vez de la tienda.
    port: 5180,
    strictPort: true,
    // El backend (`symfony serve` o `php -S 127.0.0.1:8000 -t public`).
    proxy: { '/api': process.env.VITE_BACKEND_URL || 'http://127.0.0.1:8000' },
  },
  preview: { host: true },
  build: {
    outDir: salida,
    emptyOutDir: false,
  },
  plugins: [
    limpiarSalida(),
    vue(),
    conHttps && basicSsl(),
    VitePWA({
      registerType: 'autoUpdate',
      // El registro lo hace main.js (virtual:pwa-register) para controlar cuándo.
      injectRegister: false,
      manifest: {
        id: '/',
        name: 'Mikha Store',
        short_name: 'Mikha',
        description: 'Regalos, papelería, moda y cositas para tu casa. Compra en línea y recibe en tu puerta.',
        lang: 'es-MX',
        dir: 'ltr',
        start_url: '/',
        scope: '/',
        // Sin `orientation`: la caja se usa en tabletas horizontales.
        display: 'standalone',
        // Crema: la barra del sistema se funde con el encabezado de la tienda.
        theme_color: '#FFFDF7',
        background_color: '#FFFDF7',
        categories: ['shopping', 'lifestyle'],
        icons: [
          { src: '/brand/icono-192.png', sizes: '192x192', type: 'image/png', purpose: 'any' },
          { src: '/brand/icono-512.png', sizes: '512x512', type: 'image/png', purpose: 'any' },
          { src: '/brand/maskable-192.png', sizes: '192x192', type: 'image/png', purpose: 'maskable' },
          { src: '/brand/maskable-512.png', sizes: '512x512', type: 'image/png', purpose: 'maskable' },
        ],
        // Mantener pulsado el ícono de la app en Android muestra estos accesos.
        shortcuts: [
          { name: 'Todo a $10', url: '/todo-a-10', icons: [{ src: '/brand/icono-192.png', sizes: '192x192' }] },
          { name: 'Catálogo', url: '/catalogo', icons: [{ src: '/brand/icono-192.png', sizes: '192x192' }] },
          { name: 'Ofertas', url: '/catalogo?orden=descuento', icons: [{ src: '/brand/icono-192.png', sizes: '192x192' }] },
          { name: 'Punto de venta', url: '/pos', icons: [{ src: '/brand/icono-192.png', sizes: '192x192' }] },
          { name: 'Vender con cámara', url: '/pos?camara=1', icons: [{ src: '/brand/icono-192.png', sizes: '192x192' }] },
          { name: 'Registrar con cámara', url: '/registro', icons: [{ src: '/brand/icono-192.png', sizes: '192x192' }] },
        ],
      },
      workbox: {
        globPatterns: ['**/*.{js,css,html,png,svg,ico,webp,webmanifest}'],
        // Toda navegación abre la app guardada; la API siempre va al servidor.
        navigateFallback: 'index.html',
        navigateFallbackDenylist: [/^\/api\//],
        cleanupOutdatedCaches: true,
        runtimeCaching: [
          {
            // El lector de códigos (WebAssembly, ~1 MB): sólo lo baja quien abre
            // la cámara, no cada visitante de la tienda. Su nombre cambia con
            // cada versión, así que no caduca.
            urlPattern: ({ url }) => url.pathname.endsWith('.wasm'),
            handler: 'CacheFirst',
            options: { cacheName: 'lector-codigos', expiration: { maxEntries: 2 } },
          },
          {
            // Fotos del catálogo de demostración (cdn.dummyjson.com).
            urlPattern: ({ url }) => url.hostname === 'cdn.dummyjson.com',
            handler: 'CacheFirst',
            options: {
              cacheName: 'fotos-demo',
              expiration: { maxEntries: 600, maxAgeSeconds: 60 * 60 * 24 * 30 },
              cacheableResponse: { statuses: [0, 200] },
            },
          },
          {
            // Fotos propias: cambiar la foto cambia la URL, así que no caducan.
            urlPattern: ({ url }) => url.pathname.startsWith('/api/imagenes/'),
            handler: 'CacheFirst',
            options: { cacheName: 'fotos-productos', expiration: { maxEntries: 400, maxAgeSeconds: 60 * 60 * 24 * 60 } },
          },
          {
            // Catálogo público: lo más nuevo si hay red; lo último visto si no.
            // Sólo /api/tienda: la caja y el panel nunca se guardan en el teléfono.
            urlPattern: ({ url, request }) => request.method === 'GET' && url.pathname.startsWith('/api/tienda/'),
            handler: 'NetworkFirst',
            options: { cacheName: 'catalogo', networkTimeoutSeconds: 4, expiration: { maxEntries: 120, maxAgeSeconds: 60 * 60 * 24 } },
          },
          {
            urlPattern: ({ url }) => url.hostname === 'fonts.googleapis.com' || url.hostname === 'fonts.gstatic.com',
            handler: 'StaleWhileRevalidate',
            options: { cacheName: 'fuentes', expiration: { maxEntries: 20, maxAgeSeconds: 60 * 60 * 24 * 365 } },
          },
        ],
      },
      // Permite probar la instalación con `npm run dev`.
      devOptions: { enabled: true, type: 'module', navigateFallback: 'index.html' },
    }),
  ],
})
