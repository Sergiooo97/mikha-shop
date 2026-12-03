<script setup>
// Íconos de trazo redondeado, a juego con la tipografía de la marca.
defineProps({ nombre: { type: String, required: true }, tam: { type: [Number, String], default: 20 } })

const TRAZOS = {
  carrito: 'M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.5L21 8H6.2M10 21h.01M17 21h.01',
  buscar: 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14Zm10 3-5-5',
  cerrar: 'M18 6 6 18M6 6l12 12',
  mas: 'M12 5v14M5 12h14',
  menos: 'M5 12h14',
  basura: 'M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3',
  check: 'm5 12 5 5L20 7',
  flecha: 'M5 12h14m-6-6 6 6-6 6',
  atras: 'M19 12H5m6 6-6-6 6-6',
  caja: 'M3 10h18v10H3zM7 10V6h10v4M8 15h3',
  panel: 'M4 4h7v7H4zM13 4h7v4h-7zM13 10h7v10h-7zM4 13h7v7H4z',
  salir: 'M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 17l5-5-5-5M15 12H3',
  tienda: 'M4 9h16l-1-5H5L4 9Zm0 0v11h16V9M9 20v-6h6v6',
  pedidos: 'M8 4h8v3H8zM6 6H5v15h14V6h-1M9 12h6M9 16h4',
  productos: 'M12 3 3 7.5 12 12l9-4.5L12 3ZM3 7.5V17l9 4.5 9-4.5V7.5M12 12v9.5',
  categorias: 'M4 6h.01M4 12h.01M4 18h.01M8 6h12M8 12h12M8 18h12',
  usuarios: 'M16 20v-1a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v1M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm13 9v-1a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8',
  imprimir: 'M6 9V3h12v6M6 18H4v-7h16v7h-2M8 14h8v7H8z',
  foto: 'M4 7h3l2-3h6l2 3h3v13H4zM12 17a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z',
  editar: 'M4 20h4L19 9l-4-4L4 16v4ZM14 6l4 4',
  envio: 'M3 6h11v10H3zM14 10h4l3 3v3h-7M7 19a2 2 0 1 0 0-4 2 2 0 0 0 0 4Zm10 0a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z',
  corazon: 'M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z',
  menu: 'M4 7h16M4 12h16M4 17h16',
  reloj: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm0-13v4l3 2',
  escaner: 'M4 7V4h3M17 4h3v3M20 17v3h-3M7 20H4v-3M8 8v8M11 8v8M14 8v8M17 8v8',
  qr: 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h2v2h-2zM18 14h2M14 18v2h2M18 18h2v2h-2zM7 7h.01M17 7h.01M7 17h.01',
  linterna: 'M8 3h8v4l-2 4v10h-4V11L8 7V3ZM8 7h8M12 14v2',
  dinero: 'M3 7h18v10H3zM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM6 10v.01M18 14v.01',
  tarjeta: 'M3 6h18v12H3zM3 10h18M7 15h4',
  banco: 'M3 10 12 4l9 6M5 10v8M9.5 10v8M14.5 10v8M19 10v8M3 20h18',
  descargar: 'M12 4v11m-5-5 5 5 5-5M5 20h14',
  compartir: 'M12 15V3m-4 4 4-4 4 4M7 10H5v11h14V10h-2',
  inicio: 'M4 11 12 4l8 7v9h-5v-6H9v6H4z',
  oferta: 'M4 12V4h8l8 8-8 8-8-8Zm4.5-4.5h.01',
  destello: 'M12 3c.6 4.6 2.4 6.4 7 7-4.6.6-6.4 2.4-7 7-.6-4.6-2.4-6.4-7-7 4.6-.6 6.4-2.4 7-7ZM19 16c.2 1.6.9 2.3 2.5 2.5-1.6.2-2.3.9-2.5 2.5-.2-1.6-.9-2.3-2.5-2.5 1.6-.2 2.3-.9 2.5-2.5Z',
  whatsapp: 'M4 20l1.3-4A8 8 0 1 1 8 18.7L4 20Zm5-11c0 3.5 2.5 6 6 6l1-1.5-2-1-1 1c-1-.5-2-1.5-2.5-2.5l1-1-1-2L9 9Z',
}
</script>

<template>
  <svg
    :width="tam"
    :height="tam"
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-width="2.2"
    stroke-linecap="round"
    stroke-linejoin="round"
    aria-hidden="true"
    focusable="false"
  >
    <path :d="TRAZOS[nombre]" />
  </svg>
</template>
