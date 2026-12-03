<script setup>
import { computed, ref } from 'vue'
import { agregar } from '../../estado/carrito.js'
import { esPrecioUnico } from '../../estado/tienda.js'
import { descuento, dinero, dineroCorto, vendidos } from '../../formato.js'
import Estrellas from '../../componentes/Estrellas.vue'
import FotoProducto from '../../componentes/FotoProducto.vue'
import Icono from '../../componentes/Icono.vue'

const props = defineProps({ producto: { type: Object, required: true } })

const pct = computed(() => descuento(props.producto))
const agotado = computed(() => props.producto.disponible === 0)
const aPrecioUnico = computed(() => esPrecioUnico(props.producto))
// De aquí sale la foto que vuela al carrito.
const foto = ref(null)
</script>

<template>
  <article class="tarjeta-producto">
    <RouterLink :to="{ name: 'producto', params: { slug: producto.slug } }" class="enlace-foto">
      <FotoProducto ref="foto" :imagen="producto.imagen" :nombre="producto.nombre" :color="producto.categoria?.color" :agotado="agotado" />
      <span v-if="aPrecioUnico && !agotado" class="liston">Todo a {{ dineroCorto(producto.precio) }}</span>
      <span v-if="pct >= 5 && !agotado" class="insignia rosa oferta num">−{{ pct }}%</span>
      <span v-else-if="producto.destacado && !agotado && !aPrecioUnico" class="insignia violeta oferta">Favorito</span>
    </RouterLink>
    <div class="cuerpo">
      <span v-if="producto.marca" class="etiqueta marca">{{ producto.marca }}</span>
      <span v-else-if="producto.categoria" class="etiqueta marca">{{ producto.categoria.nombre }}</span>
      <RouterLink :to="{ name: 'producto', params: { slug: producto.slug } }" class="nombre">{{ producto.nombre }}</RouterLink>
      <div v-if="producto.calificacion" class="social">
        <Estrellas :valor="producto.calificacion" :tam="12" />
        <span v-if="producto.vendidos" class="tenue">{{ vendidos(producto.vendidos) }}</span>
      </div>
      <div class="fila entre pie">
        <div class="precios">
          <strong class="num" :class="{ 'precio-unico': aPrecioUnico }">{{ dinero(producto.precio) }}</strong>
          <s v-if="producto.precioAnterior" class="tenue num">{{ dinero(producto.precioAnterior) }}</s>
        </div>
        <button
          class="boton icono chico"
          type="button"
          :disabled="agotado"
          :aria-label="`Agregar ${producto.nombre} al carrito`"
          @click="agregar(producto, 1, { desde: foto?.$el })"
        >
          <Icono nombre="mas" :tam="18" />
        </button>
      </div>
      <span v-if="producto.envioGratis" class="envio-gratis"><Icono nombre="envio" :tam="14" /> Envío gratis</span>
      <span v-if="producto.disponible > 0 && producto.disponible <= 5" class="quedan">¡Sólo quedan {{ producto.disponible }}!</span>
    </div>
  </article>
</template>

<style scoped>
.tarjeta-producto {
  display: flex;
  flex-direction: column;
  border-radius: var(--radio-lg);
  background: var(--superficie);
  border: 1px solid var(--borde);
  overflow: hidden;
  transition: transform 0.2s, box-shadow 0.2s;
}

.tarjeta-producto:hover {
  transform: translateY(-3px);
  box-shadow: var(--sombra-alta);
}

.enlace-foto {
  position: relative;
  display: block;
  margin: 8px 8px 0;
  border-radius: calc(var(--radio-lg) - 6px);
  overflow: hidden;
}

.oferta {
  position: absolute;
  top: 10px;
  right: 10px;
}

/* Amarillo del sello de la sección con letra morado oscuro (8:1). */
.liston {
  position: absolute;
  top: 10px;
  left: 10px;
  padding: 3px 9px;
  border-radius: var(--pildora);
  background: var(--aviso-200);
  color: var(--tinta);
  font-family: var(--fuente-display);
  font-size: 0.74rem;
  font-weight: 700;
  line-height: 1.4;
  white-space: nowrap;
  box-shadow: 0 2px 6px rgb(62 43 109 / 20%);
  transform: rotate(-4deg);
}

.cuerpo {
  display: flex;
  flex-direction: column;
  gap: 4px;
  flex: 1;
  padding: 12px 14px 14px;
}

.marca {
  font-size: 0.6rem;
  color: var(--texto-tenue);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.nombre {
  color: var(--tinta);
  font-weight: 700;
  font-size: 0.94rem;
  line-height: 1.3;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.social {
  display: flex;
  flex-direction: column;
  gap: 3px;
  font-size: 0.76rem;
}

.pie {
  margin-top: auto;
  padding-top: 8px;
}

.precios {
  display: flex;
  align-items: baseline;
  gap: 6px;
  flex-wrap: wrap;
  min-width: 0;
}

.precios strong {
  font-family: var(--fuente-display);
  font-size: 1.15rem;
}

.precios .precio-unico {
  color: var(--violeta-fuerte);
  font-size: 1.3rem;
}

.precios s {
  font-size: 0.8rem;
}

.envio-gratis {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-size: 0.75rem;
  font-weight: 700;
  color: var(--exito);
}

.quedan {
  font-size: 0.75rem;
  font-weight: 700;
  color: var(--cielo-texto);
}
</style>
