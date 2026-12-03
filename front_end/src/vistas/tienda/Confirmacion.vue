<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { api } from '../../api.js'
import { dinero, METODOS } from '../../formato.js'
import Icono from '../../componentes/Icono.vue'
import Mancha from '../../componentes/Mancha.vue'

const route = useRoute()
const folio = route.params.folio
const config = ref(null)

// El pedido sólo lo conoce el navegador que lo hizo: no hay consulta pública por folio.
let pedido = null
try {
  pedido = JSON.parse(sessionStorage.getItem(`mikha.pedido.${folio}`) || 'null')
} catch {
  pedido = null
}

onMounted(async () => {
  config.value = await api('/tienda/config').catch(() => null)
})

const enlaceWhatsapp = computed(() => {
  if (!config.value?.whatsapp) return null
  const texto = `¡Hola! Acabo de hacer el pedido ${folio} en Mikha Store${pedido ? ` por ${dinero(pedido.total)}` : ''}.`
  return `https://wa.me/${config.value.whatsapp}?text=${encodeURIComponent(texto)}`
})
</script>

<template>
  <section class="contenedor confirmacion">
    <div class="tarjeta hoja">
      <Mancha color="cielo" :forma="3" class="mancha-a" />
      <Mancha color="violeta" :forma="1" class="mancha-b" />
      <div class="contenido">
        <span class="sello"><Icono nombre="check" :tam="40" /></span>
        <span class="etiqueta">Pedido recibido</span>
        <h1>¡Gracias{{ pedido ? `, ${pedido.cliente.nombre.split(' ')[0]}` : '' }}!</h1>
        <p class="suave">Tu número de pedido es</p>
        <p class="folio num">{{ folio }}</p>

        <template v-if="pedido">
          <p class="suave">
            {{ pedido.entrega === 'envio' ? 'Lo enviaremos a la dirección que nos diste.' : 'Te avisaremos cuando esté listo para recoger.' }}
            Pago: <strong>{{ METODOS[pedido.metodoPago] }}</strong> por <strong class="num">{{ dinero(pedido.total) }}</strong>.
          </p>
          <p v-if="pedido.envioPorConfirmar" class="insignia aviso">
            Envío a {{ pedido.localidad }}: te escribimos por WhatsApp con el costo antes de mandarlo.
          </p>
          <p v-if="pedido.ahorroOfertas > 0" class="insignia rosa">Con las ofertas te ahorraste {{ dinero(pedido.ahorroOfertas) }}</p>
          <div v-if="pedido.metodoPago === 'transferencia' && config?.datosTransferencia" class="transferencia">
            <span class="etiqueta">Datos para transferir</span>
            <p>{{ config.datosTransferencia }}</p>
            <p class="ayuda">Usa el folio {{ folio }} como concepto.</p>
          </div>
        </template>

        <p v-if="folio.includes('DEMO')" class="insignia rosa nota-demo">Pedido de demostración: no se guardó ni se apartó stock.</p>
        <p v-else class="suave">Te contactaremos por WhatsApp para confirmar los detalles.</p>

        <div class="fila envuelve" style="justify-content: center; margin-top: 24px">
          <a v-if="enlaceWhatsapp" :href="enlaceWhatsapp" class="boton violeta" target="_blank" rel="noopener">
            <Icono nombre="whatsapp" /> Escríbenos por WhatsApp
          </a>
          <RouterLink to="/" class="boton suave">Seguir comprando</RouterLink>
        </div>
      </div>
    </div>
  </section>
</template>

<style scoped>
.confirmacion {
  padding-top: 48px;
}

.hoja {
  position: relative;
  overflow: hidden;
  max-width: 640px;
  margin-inline: auto;
  padding: 56px 32px;
  text-align: center;
}

.mancha-a {
  top: -50px;
  left: -60px;
  width: 180px;
}

.mancha-b {
  right: -70px;
  bottom: -60px;
  width: 200px;
}

.contenido {
  position: relative;
}

.sello {
  display: grid;
  place-items: center;
  width: 80px;
  height: 80px;
  margin: 0 auto 18px;
  border-radius: 28px;
  background: var(--cielo);
  color: var(--tinta);
  transform: rotate(-6deg);
}

h1 {
  margin: 10px 0 14px;
}

.folio {
  display: inline-block;
  margin: 0 0 18px;
  padding: 8px 22px;
  border-radius: var(--pildora);
  background: var(--tinta);
  color: var(--crema);
  font-family: var(--fuente-display);
  font-size: 1.8rem;
  font-weight: 700;
  letter-spacing: 0.06em;
}

.transferencia {
  margin: 20px auto;
  max-width: 420px;
  padding: 18px;
  border-radius: var(--radio-lg);
  background: var(--violeta-50);
  border: 2px dashed var(--violeta-200);
  white-space: pre-line;
}

.transferencia p {
  margin: 8px 0 0;
}
</style>
