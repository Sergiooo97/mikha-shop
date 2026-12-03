<script setup>
import { ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { salir, sesion } from '../../estado/sesion.js'
import AvisoDemo from '../../componentes/AvisoDemo.vue'
import Icono from '../../componentes/Icono.vue'
import Mancha from '../../componentes/Mancha.vue'

const route = useRoute()
const router = useRouter()
const menuAbierto = ref(false)

watch(() => route.fullPath, () => (menuAbierto.value = false))

const SECCIONES = [
  { ruta: 'admin', nombre: 'Resumen', icono: 'panel' },
  { ruta: 'admin-pedidos', nombre: 'Pedidos y ventas', icono: 'pedidos' },
  { ruta: 'admin-productos', nombre: 'Productos', icono: 'productos' },
  { ruta: 'admin-folios', nombre: 'Folios', icono: 'qr' },
  { ruta: 'registro', nombre: 'Registrar con cámara', icono: 'escaner' },
  { ruta: 'admin-categorias', nombre: 'Categorías', icono: 'categorias' },
  { ruta: 'admin-envios', nombre: 'Envíos', icono: 'envio' },
  { ruta: 'admin-usuarios', nombre: 'Usuarios', icono: 'usuarios' },
]

async function cerrarSesion() {
  await salir()
  router.replace({ name: 'acceso' })
}
</script>

<template>
  <div class="admin">
    <aside class="lateral" :class="{ abierto: menuAbierto }">
      <Mancha color="violeta" :forma="2" class="mancha-lateral" />
      <RouterLink to="/admin" class="logo"><img src="/brand/logo-blanco.png" alt="Mikha Store" width="480" height="294" /></RouterLink>
      <span class="etiqueta subtitulo">Panel</span>
      <nav class="menu" aria-label="Secciones del panel">
        <RouterLink v-for="s in SECCIONES" :key="s.ruta" :to="{ name: s.ruta }" class="opcion-menu" exact-active-class="activa">
          <Icono :nombre="s.icono" :tam="20" /> {{ s.nombre }}
        </RouterLink>
      </nav>
      <div class="accesos">
        <RouterLink to="/pos" class="boton ancho"><Icono nombre="caja" :tam="18" /> Abrir caja</RouterLink>
        <a href="/" target="_blank" rel="noopener" class="boton ancho fantasma claro"><Icono nombre="tienda" :tam="18" /> Ver tienda</a>
      </div>
      <div class="usuario">
        <span class="crece">{{ sesion.usuario?.nombre }}<small>{{ sesion.usuario?.email }}</small></span>
        <button class="boton fantasma icono claro" type="button" aria-label="Cerrar sesión" title="Cerrar sesión" @click="cerrarSesion"><Icono nombre="salir" /></button>
      </div>
    </aside>

    <div class="principal">
      <header class="barra-movil">
        <button class="boton fantasma icono" type="button" aria-label="Menú" @click="menuAbierto = !menuAbierto"><Icono nombre="menu" /></button>
        <img src="/brand/logo.png" alt="Mikha Store" width="640" height="349" />
        <RouterLink to="/pos" class="boton suave chico caja-movil"><Icono nombre="caja" :tam="16" /> Caja</RouterLink>
      </header>
      <AvisoDemo texto="Catálogo de demostración (datos/catalogo-demo.json): productos y categorías son de sólo lectura; las ventas se simulan." />
      <main class="contenido">
        <RouterView />
      </main>
    </div>

    <!-- Tocar fuera del menú lo cierra. -->
    <div v-if="menuAbierto" class="velo-menu" @click="menuAbierto = false" />

    <!-- Celular: lo más usado a un toque, con «agregar producto» en medio. -->
    <nav class="barra-admin" aria-label="Accesos del panel">
      <RouterLink :to="{ name: 'admin' }" class="pestana" exact-active-class="activa"><Icono nombre="panel" :tam="22" /><span>Resumen</span></RouterLink>
      <RouterLink :to="{ name: 'admin-pedidos' }" class="pestana" active-class="activa"><Icono nombre="pedidos" :tam="22" /><span>Pedidos</span></RouterLink>
      <RouterLink :to="{ name: 'admin-productos', query: { nuevo: '1' } }" class="pestana pestana-agregar" aria-label="Agregar producto">
        <span class="circulo-agregar"><Icono nombre="mas" :tam="28" /></span>
        <span>Agregar</span>
      </RouterLink>
      <RouterLink :to="{ name: 'admin-productos' }" class="pestana" active-class="activa"><Icono nombre="productos" :tam="22" /><span>Productos</span></RouterLink>
      <button type="button" class="pestana" :class="{ activa: menuAbierto }" @click="menuAbierto = !menuAbierto">
        <Icono nombre="menu" :tam="22" /><span>Más</span>
      </button>
    </nav>
  </div>
</template>

<style scoped>
.admin {
  display: grid;
  grid-template-columns: 260px 1fr;
  min-height: 100dvh;
}

.lateral {
  position: sticky;
  top: 0;
  display: flex;
  flex-direction: column;
  gap: 8px;
  height: 100dvh;
  padding: 28px 18px 18px;
  overflow: hidden;
  background: var(--tinta);
  color: var(--crema);
}

.mancha-lateral {
  bottom: -60px;
  left: -80px;
  width: 260px;
  opacity: 0.35;
}

.logo {
  position: relative;
  padding: 0 10px;
}

.logo img {
  width: 132px;
  height: auto;
}

.subtitulo {
  position: relative;
  padding: 0 10px;
  margin: 6px 0 18px;
  color: var(--cielo-300);
}

.menu {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.opcion-menu {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 14px;
  border-radius: var(--radio);
  color: var(--tinta-20);
  font-weight: 600;
}

.opcion-menu:hover {
  background: rgb(255 253 247 / 8%);
  color: var(--crema);
}

.opcion-menu.activa {
  background: var(--crema);
  color: var(--tinta);
}

.opcion-menu.activa svg {
  color: var(--cielo-texto);
}

.accesos {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 6px;
  margin-top: auto;
}

.claro {
  --b-texto: var(--crema);
  --b-hover: rgb(255 253 247 / 10%);
}

.usuario {
  position: relative;
  display: flex;
  align-items: center;
  gap: 8px;
  margin-top: 12px;
  padding: 12px 6px 0 10px;
  border-top: 1px solid rgb(255 253 247 / 12%);
  font-weight: 600;
  font-size: 0.9rem;
}

.usuario small {
  display: block;
  font-weight: 400;
  color: var(--tinta-40);
  overflow: hidden;
  text-overflow: ellipsis;
}

.principal {
  min-width: 0;
}

.contenido {
  padding: 32px clamp(16px, 3vw, 40px) 48px;
  max-width: 1280px;
}

.barra-movil,
.barra-admin,
.velo-menu {
  display: none;
}

@media (max-width: 900px) {
  .admin {
    grid-template-columns: 1fr;
  }

  .lateral {
    position: fixed;
    inset: 0 auto 0 0;
    z-index: 40;
    width: 270px;
    transform: translateX(-100%);
    transition: transform 0.2s;
  }

  .lateral.abierto {
    transform: none;
    box-shadow: var(--sombra-alta);
  }

  .barra-movil {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 16px;
    border-bottom: 1px solid var(--borde);
    background: var(--papel);
  }

  .barra-movil {
    position: sticky;
    top: 0;
    z-index: 20;
  }

  .barra-movil img {
    height: 36px;
    width: auto;
  }

  .caja-movil {
    margin-left: auto;
  }

  .contenido {
    padding: 20px 16px calc(96px + env(safe-area-inset-bottom));
  }

  .velo-menu {
    display: block;
    position: fixed;
    inset: 0;
    z-index: 35;
    background: rgb(62 43 109 / 45%);
    animation: aparecer 0.15s ease-out;
  }

  .barra-admin {
    position: fixed;
    inset: auto 0 0;
    z-index: 30;
    display: grid;
    grid-template-columns: repeat(2, 1fr) 1.2fr repeat(2, 1fr);
    padding: 6px 8px calc(6px + env(safe-area-inset-bottom));
    background: rgb(255 253 247 / 97%);
    backdrop-filter: blur(12px);
    border-top: 1px solid var(--borde);
    box-shadow: 0 -8px 24px -16px rgb(62 43 109 / 30%);
  }

  .pestana {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 3px;
    padding: 6px 0;
    border: 0;
    border-radius: var(--radio);
    background: none;
    color: var(--texto-tenue);
    font: 600 0.72rem var(--fuente);
    cursor: pointer;
  }

  .pestana.activa {
    color: var(--tinta);
  }

  .pestana.activa svg {
    color: var(--violeta-fuerte);
  }

  .pestana.activa::before {
    content: '';
    position: absolute;
    top: -6px;
    width: 28px;
    height: 3px;
    border-radius: 0 0 3px 3px;
    background: var(--violeta);
  }

  /* Sobresale de la barra; su orilla de abajo cae donde va el ícono de las demás. */
  .circulo-agregar {
    position: absolute;
    top: -26px;
    left: 50%;
    display: grid;
    place-items: center;
    width: 56px;
    height: 56px;
    margin-left: -28px;
    border-radius: 50%;
    background: var(--gradiente-promo);
    color: #fff;
    box-shadow: 0 0 0 4px var(--crema), 0 10px 20px -8px rgb(91 48 214 / 70%);
  }

  .pestana-agregar {
    color: var(--violeta-fuerte);
    font-weight: 700;
  }

  /* El hueco del ícono (22px) más el espacio (3px), como en las otras pestañas. */
  .pestana-agregar > span:last-child {
    margin-top: 25px;
  }
}
</style>
