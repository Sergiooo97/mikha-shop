<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { api } from '../../api.js'
import { agregar, carrito } from '../../estado/carrito.js'
import { esPrecioUnico } from '../../estado/tienda.js'
import { descuento, dinero, dineroCorto, sinRepetirFoto, vendidos } from '../../formato.js'
import Estrellas from '../../componentes/Estrellas.vue'
import FotoProducto from '../../componentes/FotoProducto.vue'
import Icono from '../../componentes/Icono.vue'
import Mancha from '../../componentes/Mancha.vue'
import TarjetaProducto from './TarjetaProducto.vue'

const route = useRoute()
const producto = ref(null)
const relacionados = ref([])
const noExiste = ref(false)
const cantidad = ref(1)
const fotoActiva = ref(null)
const fotoGrande = ref(null)

const enCarrito = computed(() => carrito.articulos.find((a) => a.productoId === producto.value?.id)?.cantidad || 0)
const maximo = computed(() => Math.max(0, (producto.value?.disponible || 0) - enCarrito.value))
const ahorro = computed(() => (producto.value?.precioAnterior ? producto.value.precioAnterior - producto.value.precio : 0))
const pct = computed(() => (producto.value ? descuento(producto.value) : 0))
// La galería sólo existe en el catálogo de demostración; con la base hay una sola foto.
const fotos = computed(() => {
  const p = producto.value
  if (!p) return []
  return p.imagenes?.length ? p.imagenes : p.imagen ? [p.imagen] : []
})

const DETALLES = [
  ['envio', 'envio'],
  ['garantia', 'check'],
  ['devoluciones', 'atras'],
]

watch(
  () => route.params.slug,
  async (slug) => {
    producto.value = null
    noExiste.value = false
    cantidad.value = 1
    relacionados.value = []
    try {
      producto.value = await api(`/tienda/productos/${encodeURIComponent(slug)}`)
      fotoActiva.value = fotos.value[0] || null
      document.title = `${producto.value.nombre} · Mikha Store`
      if (producto.value.categoria) {
        const r = await api(`/tienda/productos?categoria=${producto.value.categoria.slug}&orden=vendidos&porPagina=11`).catch(() => null)
        const otros = (r?.productos || []).filter((p) => p.id !== producto.value.id && p.imagen !== producto.value.imagen)
        relacionados.value = sinRepetirFoto(otros).slice(0, 10)
      }
    } catch {
      noExiste.value = true
    }
  },
  { immediate: true },
)

function alCarrito() {
  agregar(producto.value, cantidad.value, { desde: fotoGrande.value?.$el })
  cantidad.value = 1
}
</script>

<template>
  <section class="contenedor detalle">
    <div v-if="noExiste" class="vacio">
      <h2>Este producto ya no está disponible</h2>
      <RouterLink :to="{ name: 'catalogo' }" class="boton">Ver el catálogo</RouterLink>
    </div>

    <div v-else-if="!producto" class="vacio"><span class="cargando" /></div>

    <template v-else>
      <nav class="migas" aria-label="Ruta">
        <RouterLink to="/">Inicio</RouterLink>
        <span>/</span>
        <RouterLink v-if="producto.categoria" :to="{ name: 'catalogo', params: { categoria: producto.categoria.slug } }">{{ producto.categoria.nombre }}</RouterLink>
        <RouterLink v-else :to="{ name: 'catalogo' }">Catálogo</RouterLink>
      </nav>

      <div class="rejilla">
        <div class="galeria">
          <div class="marco-foto">
            <Mancha :color="producto.categoria?.color === 'morado' ? 'cielo' : 'lavanda'" :forma="2" class="mancha-foto" />
            <FotoProducto
              ref="fotoGrande"
              class="foto-grande"
              :imagen="fotoActiva"
              :nombre="producto.nombre"
              :color="producto.categoria?.color"
              :agotado="producto.disponible === 0"
            />
            <span v-if="pct >= 5" class="insignia rosa pct num">−{{ pct }}%</span>
          </div>
          <div v-if="fotos.length > 1" class="miniaturas" role="list" aria-label="Fotos del producto">
            <button
              v-for="(f, i) in fotos"
              :key="f"
              type="button"
              role="listitem"
              class="miniatura"
              :class="{ activa: f === fotoActiva }"
              :aria-label="`Ver foto ${i + 1}`"
              @click="fotoActiva = f"
            >
              <FotoProducto :imagen="f" :nombre="producto.nombre" :color="producto.categoria?.color" />
            </button>
          </div>
        </div>

        <div class="info">
          <span class="etiqueta">{{ producto.marca || producto.categoria?.nombre }}</span>
          <h1>{{ producto.nombre }}</h1>

          <div v-if="producto.calificacion" class="fila envuelve social">
            <Estrellas :valor="producto.calificacion" :resenas="producto.resenas" :tam="16" />
            <span v-if="producto.vendidos" class="tenue">· {{ vendidos(producto.vendidos) }}</span>
          </div>

          <div class="precios">
            <strong class="num">{{ dinero(producto.precio) }}</strong>
            <s v-if="producto.precioAnterior" class="tenue num">{{ dinero(producto.precioAnterior) }}</s>
            <span v-if="ahorro > 0" class="insignia rosa">Ahorras {{ dinero(ahorro) }}</span>
          </div>

          <RouterLink v-if="esPrecioUnico(producto)" :to="{ name: 'todo-a-10' }" class="aviso-diez">
            <Icono nombre="destello" :tam="18" />
            <span class="crece">Es de la sección <strong>Todo a {{ dineroCorto(producto.precio) }}</strong>: hay mucho más a ese precio.</span>
            <Icono nombre="flecha" :tam="18" />
          </RouterLink>

          <p v-if="producto.envioGratis" class="insignia exito envio-gratis"><Icono nombre="envio" :tam="14" /> Envío gratis en tu pedido</p>
          <p v-if="producto.disponible === 0" class="insignia tinta">Agotado por ahora</p>
          <p v-else-if="producto.disponible <= 5" class="insignia aviso">¡Quedan sólo {{ producto.disponible }}!</p>
          <p v-else class="insignia exito">Disponible</p>

          <p v-if="producto.descripcion" class="descripcion">{{ producto.descripcion }}</p>

          <div v-if="producto.disponible > 0" class="fila envuelve comprar">
            <div class="paso-cantidad">
              <button type="button" aria-label="Quitar uno" :disabled="cantidad <= 1" @click="cantidad--">−</button>
              <span>{{ cantidad }}</span>
              <button type="button" aria-label="Agregar uno" :disabled="cantidad >= maximo" @click="cantidad++">+</button>
            </div>
            <button class="boton grande crece" type="button" :disabled="maximo === 0" @click="alCarrito">
              <Icono nombre="carrito" /> {{ maximo === 0 ? 'Ya tienes todas en tu carrito' : 'Agregar al carrito' }}
            </button>
          </div>
          <p v-if="enCarrito" class="ayuda">Tienes {{ enCarrito }} en tu carrito.</p>

          <ul class="ventajas">
            <template v-if="producto.envio">
              <li v-for="[campo, icono] in DETALLES" v-show="producto[campo]" :key="campo"><Icono :nombre="icono" :tam="18" /> {{ producto[campo] }}</li>
            </template>
            <template v-else>
              <li><Icono nombre="envio" :tam="18" /> Envíos a todo México</li>
              <li><Icono nombre="tienda" :tam="18" /> Recoge gratis en tienda</li>
            </template>
          </ul>
        </div>
      </div>

      <section v-if="relacionados.length" class="relacionados">
        <h2 class="raya">También te puede gustar</h2>
        <div class="carrusel">
          <TarjetaProducto v-for="p in relacionados" :key="p.id" :producto="p" />
        </div>
      </section>
    </template>
  </section>
</template>

<style scoped>
.detalle {
  padding-top: 28px;
}

.migas {
  display: flex;
  gap: 8px;
  font-size: 0.9rem;
  color: var(--texto-tenue);
  margin-bottom: 24px;
}

.rejilla {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 56px;
  align-items: start;
}

.galeria {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.marco-foto {
  position: relative;
}

.mancha-foto {
  bottom: -40px;
  left: -50px;
  width: 200px;
  opacity: 0.9;
}

.foto-grande {
  position: relative;
  border-radius: var(--radio-xl);
  box-shadow: var(--sombra-alta);
}

.pct {
  position: absolute;
  top: 16px;
  right: 16px;
  font-size: 0.9rem;
  padding: 6px 14px;
}

.miniaturas {
  position: relative;
  display: flex;
  gap: 10px;
  overflow-x: auto;
  padding: 2px;
}

.miniatura {
  flex: none;
  width: 72px;
  padding: 0;
  border: 2px solid transparent;
  border-radius: var(--radio);
  background: none;
  overflow: hidden;
  cursor: pointer;
}

.miniatura.activa {
  border-color: var(--cielo-300);
}

.info h1 {
  margin: 10px 0 12px;
  font-size: clamp(1.8rem, 3.6vw, 2.6rem);
}

.social {
  gap: 6px;
  margin-bottom: 14px;
  font-size: 0.9rem;
}

.precios {
  display: flex;
  align-items: baseline;
  flex-wrap: wrap;
  gap: 12px;
  margin-bottom: 16px;
}

.aviso-diez {
  display: flex;
  align-items: center;
  gap: 10px;
  margin: -4px 0 16px;
  padding: 12px 16px;
  border-radius: var(--radio);
  background: var(--gradiente-promo);
  color: #fff;
  font-size: 0.92rem;
}

.aviso-diez:hover {
  color: #fff;
  filter: brightness(1.08);
}

.aviso-diez svg:first-child {
  color: var(--aviso-200);
}

.precios strong {
  font-family: var(--fuente-display);
  font-size: 2.2rem;
  color: var(--cielo-texto);
}

.descripcion {
  margin: 20px 0 28px;
  font-size: 1.05rem;
  color: var(--texto-suave);
  white-space: pre-line;
}

.comprar {
  margin-bottom: 8px;
}

.comprar .paso-cantidad {
  min-height: 56px;
}

.ventajas {
  display: flex;
  flex-wrap: wrap;
  gap: 18px;
  margin: 28px 0 0;
  padding: 18px 0 0;
  list-style: none;
  border-top: 1px solid var(--borde);
  color: var(--texto-suave);
  font-size: 0.92rem;
}

.ventajas li {
  display: flex;
  align-items: center;
  gap: 8px;
}

.relacionados {
  margin-top: 72px;
}

.relacionados h2 {
  margin-bottom: 20px;
}

.carrusel {
  display: grid;
  grid-auto-flow: column;
  grid-auto-columns: minmax(190px, 210px);
  gap: 14px;
  overflow-x: auto;
  padding: 4px 2px 12px;
  scroll-snap-type: x mandatory;
}

.carrusel > * {
  scroll-snap-align: start;
}

@media (max-width: 820px) {
  .rejilla {
    grid-template-columns: 1fr;
    gap: 40px;
  }
}
</style>
