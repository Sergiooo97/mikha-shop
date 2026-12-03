<script setup>
import { dinero, fecha, METODOS } from '../../formato.js'

// Ticket para impresora térmica de 58/80 mm (o PDF desde el diálogo de impresión).
defineProps({ venta: { type: Object, required: true } })
</script>

<template>
  <div class="ticket imprimible">
    <img src="/brand/logo-negro.png" alt="Mikha Store" class="logo" width="480" height="294" />
    <p class="centro">¡Gracias por tu compra!</p>
    <p class="centro dato">{{ venta.folio }} · {{ fecha(venta.creadoEn) }}</p>
    <p v-if="venta.cajero" class="centro dato">Te atendió: {{ venta.cajero }}</p>
    <p v-if="venta.cliente.nombre" class="centro dato">Cliente: {{ venta.cliente.nombre }}</p>
    <hr />
    <table>
      <tbody>
        <tr v-for="(a, i) in venta.articulos" :key="i">
          <td>{{ a.cantidad }} × {{ a.nombre }}<br /><small>{{ dinero(a.precioUnitario) }} c/u</small></td>
          <td class="der">{{ dinero(a.importe) }}</td>
        </tr>
      </tbody>
    </table>
    <hr />
    <table>
      <tbody>
        <tr><td>Subtotal</td><td class="der">{{ dinero(venta.subtotal) }}</td></tr>
        <tr v-if="venta.descuento"><td>Descuento</td><td class="der">−{{ dinero(venta.descuento) }}</td></tr>
        <tr class="total"><td>Total</td><td class="der">{{ dinero(venta.total) }}</td></tr>
        <tr><td>{{ METODOS[venta.metodoPago] }}</td><td class="der">{{ dinero(venta.pagoRecibido ?? venta.total) }}</td></tr>
        <tr v-if="venta.cambio !== null"><td>Cambio</td><td class="der">{{ dinero(venta.cambio) }}</td></tr>
      </tbody>
    </table>
    <hr />
    <p class="centro dato">Compra también en línea</p>
  </div>
</template>

<style scoped>
.ticket {
  width: 100%;
  max-width: 300px;
  margin: 0 auto;
  padding: 16px;
  background: #fff;
  color: #000;
  font: 13px/1.4 'DM Sans', monospace;
}

.logo {
  width: 120px;
  height: auto;
  margin: 0 auto 6px;
  /* Versión monocroma de la marca: las térmicas sólo imprimen negro. */
  filter: brightness(0);
}

p {
  margin: 2px 0;
}

.dato {
  font-size: 11px;
}

hr {
  border: 0;
  border-top: 1px dashed #000;
  margin: 8px 0;
}

table {
  width: 100%;
  border-collapse: collapse;
}

td {
  padding: 2px 0;
  vertical-align: top;
}

small {
  font-size: 10px;
}

.der {
  text-align: right;
  white-space: nowrap;
  padding-left: 8px;
}

.total td {
  font-weight: 700;
  font-size: 16px;
  padding-top: 4px;
}
</style>
