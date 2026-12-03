<script setup>
import { watch } from 'vue'
import { useRouter } from 'vue-router'
import { ahorro, carrito, cambiarCantidad, conEnvioGratis, piezas, ponerAlDia, quitar, rebajaPorPieza, subtotal } from '../../estado/carrito.js'
import { dinero } from '../../formato.js'
import FotoProducto from '../../componentes/FotoProducto.vue'
import Icono from '../../componentes/Icono.vue'

const router = useRouter()

// Al abrirlo, precios y ofertas al día (un carrito guardado puede traer precios viejos).
watch(
  () => carrito.abierto,
  (abierto) => abierto && ponerAlDia(),
)

function pagar() {
  carrito.abierto = false
  router.push({ name: 'pagar' })
}
</script>

<template>
  <Teleport to="body">
    <div v-if="carrito.abierto" class="velo" @click.self="carrito.abierto = false" @keydown.esc="carrito.abierto = false">
      <aside class="panel-lateral" role="dialog" aria-modal="true" aria-label="Tu carrito">
        <header class="fila entre cabeza">
          <h2 class="raya">Tu carrito</h2>
          <button class="boton fantasma icono" type="button" aria-label="Cerrar carrito" @click="carrito.abierto = false">
            <Icono nombre="cerrar" />
          </button>
        </header>

        <div v-if="!carrito.articulos.length" class="vacio crece">
          <p>Tu carrito está vacío.</p>
          <RouterLink class="boton suave" :to="{ name: 'catalogo' }" @click="carrito.abierto = false">Ver productos</RouterLink>
        </div>

        <ul v-else class="lista crece">
          <li v-for="a in carrito.articulos" :key="a.productoId" class="articulo">
            <FotoProducto class="miniatura" :imagen="a.imagen" :nombre="a.nombre" :color="a.color" />
            <div class="crece">
              <RouterLink :to="{ name: 'producto', params: { slug: a.slug } }" class="nombre" @click="carrito.abierto = false">{{ a.nombre }}</RouterLink>
              <div class="num precio-pieza">
                <span class="tenue">{{ dinero(a.precio) }}</span>
                <s v-if="rebajaPorPieza(a)" class="tenue">{{ dinero(a.precioAnterior) }}</s>
              </div>
              <div class="fila" style="margin-top: 8px">
                <div class="paso-cantidad">
                  <button type="button" aria-label="Quitar uno" @click="cambiarCantidad(a.productoId, a.cantidad - 1)">−</button>
                  <span>{{ a.cantidad }}</span>
                  <button type="button" aria-label="Agregar uno" :disabled="a.cantidad >= a.disponible" @click="cambiarCantidad(a.productoId, a.cantidad + 1)">+</button>
                </div>
                <button class="boton fantasma icono chico" type="button" :aria-label="`Quitar ${a.nombre}`" @click="quitar(a.productoId)">
                  <Icono nombre="basura" :tam="18" />
                </button>
              </div>
            </div>
            <div class="importe">
              <strong class="num">{{ dinero(a.precio * a.cantidad) }}</strong>
              <s v-if="rebajaPorPieza(a)" class="tenue num">{{ dinero(a.precioAnterior * a.cantidad) }}</s>
            </div>
          </li>
        </ul>

        <footer v-if="carrito.articulos.length" class="pie-carrito">
          <template v-if="ahorro">
            <div class="fila entre linea">
              <span class="suave">Precio regular</span>
              <span class="num suave">{{ dinero(subtotal + ahorro) }}</span>
            </div>
            <div class="fila entre linea descuento">
              <span>Descuento por ofertas</span>
              <strong class="num">−{{ dinero(ahorro) }}</strong>
            </div>
          </template>
          <div class="fila entre">
            <span class="suave">Subtotal · {{ piezas }} {{ piezas === 1 ? 'pieza' : 'piezas' }}</span>
            <strong class="total num">{{ dinero(subtotal) }}</strong>
          </div>
          <p v-if="conEnvioGratis" class="ayuda envio-gratis"><Icono nombre="envio" :tam="14" /> ¡Tu pedido tiene envío gratis!</p>
          <p v-else class="ayuda">El envío depende de tu localidad; lo ves al finalizar.</p>
          <p v-if="ahorro" class="ahorras"><Icono nombre="oferta" :tam="16" /> ¡Te ahorras {{ dinero(ahorro) }} con las ofertas!</p>
          <button class="boton grande ancho" type="button" @click="pagar">
            Finalizar compra <Icono nombre="flecha" :tam="18" />
          </button>
        </footer>
      </aside>
    </div>
  </Teleport>
</template>

<style scoped>
.cabeza {
  padding: 24px 24px 8px;
}

.cabeza h2 {
  margin: 0;
  font-size: 1.6rem;
}

.lista {
  margin: 0;
  padding: 8px 24px;
  list-style: none;
  overflow-y: auto;
}

.articulo {
  display: flex;
  align-items: flex-start;
  gap: 14px;
  padding: 14px 0;
  border-bottom: 1px solid var(--lavanda-100);
}

.miniatura {
  width: 72px;
  flex: none;
  border-radius: var(--radio);
}

.nombre {
  color: var(--tinta);
  font-weight: 700;
}

.pie-carrito {
  padding: 20px 24px 24px;
  border-top: 1px solid var(--borde);
  background: var(--lavanda-50);
}

.total {
  font-family: var(--fuente-display);
  font-size: 1.5rem;
}

.envio-gratis {
  display: flex;
  align-items: center;
  gap: 6px;
  color: var(--exito);
  font-weight: 700;
}

.precio-pieza {
  display: flex;
  gap: 6px;
  font-size: 0.9rem;
}

.importe {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
}

.importe s {
  font-size: 0.8rem;
}

.linea {
  margin-bottom: 4px;
  font-size: 0.92rem;
}

.descuento {
  color: var(--rosa-texto);
  margin-bottom: 8px;
}

.ahorras {
  display: flex;
  align-items: center;
  gap: 6px;
  margin: 0 0 12px;
  padding: 8px 12px;
  border-radius: var(--radio-sm);
  background: var(--rosa);
  color: var(--rosa-texto);
  font-size: 0.88rem;
  font-weight: 700;
}
</style>
