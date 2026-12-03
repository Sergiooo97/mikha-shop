# Mikha Store

Punto de venta y tienda en línea en un solo sistema, con el mismo inventario.

| Parte | Ruta | Quién la usa |
| --- | --- | --- |
| Tienda en línea | `/` | Clientes: catálogo, carrito y pedido sin crear cuenta |
| Punto de venta | `/pos` | Cajeros y administradores: cobro en mostrador, ticket y corte de caja |
| Panel | `/admin` | Administradores: resumen, pedidos, productos, categorías y usuarios |
| Acceso del personal | `/acceso` | Login de la caja y del panel |

- **Backend:** Symfony 7.4 (PHP 8.2+) + Doctrine, API JSON en `/api`.
- **Frontend:** Vue 3 + Vue Router + Vite, en [`front_end/`](front_end/). Compila a `public/`.
- **Base de datos:** MySQL 5.7 remota en `mikha.shop`, **la misma para tu equipo y para el hosting**,
  compartida con redSoc, mikha-shop y el padrón. La tienda sólo usa tablas `tienda_*`
  (ver `schema_filter` en [`config/packages/doctrine.yaml`](config/packages/doctrine.yaml)).

## Cómo funciona el inventario

Cada producto tiene un solo stock. Una venta en caja o un pedido en línea lo
descuenta **al momento**, con una sentencia que sólo resta si alcanza: dos cajas
(o la caja y la web) vendiendo la última pieza a la vez no dejan el stock en
negativo. Si falta una pieza, no se descuenta nada y no queda pedido a medias.

Cancelar un pedido o una venta (desde el panel) devuelve las piezas.

Los importes se guardan en **centavos** (enteros): `12950` = $129.50.

Cada producto lleva **hasta 6 fotos**. Se suben desde su formulario en el panel
(se pueden elegir varias a la vez); la primera es la portada, la que usan la
caja, el carrito y las listas, y la ficha de la tienda muestra todas en
galería. Se reducen a 1200 px y se guardan en `almacen/productos/`.

**Ubicación (sólo personal):** cada producto puede llevar la caja donde está
guardado (`C-01`, `C-02`…; «c1» se corrige solo a «C-01»). En el panel:
filtro por caja y **Mapa de cajas** imprimible (con «una caja por hoja» para
pegarla en la caja); en el detalle de un pedido, los artículos salen en orden
de caja y la **Lista para surtir** se imprime agrupada por caja, con casillas.
La tienda en línea nunca la muestra.

## Folios, etiquetas QR y venta con cámara

| Qué | Formato | Ejemplo |
| --- | --- | --- |
| Producto | `P-` + 5 cifras, consecutivo | `P-00042` |
| Contenedor (caja) | `C-` + 3 cifras | `C-007` |

El folio del producto **es su SKU**: si se deja vacío al darlo de alta, se
asigna el siguiente libre; borrarlo al editar le da uno nuevo. Un SKU no puede
tener forma de folio de contenedor (`C-001`), para que el escáner nunca los
confunda. Ambos usan sólo mayúsculas, cifras y guion: así el QR sale en modo
alfanumérico (más chico y fácil de leer).

**Etiquetas:** panel → Productos → **Etiquetas QR** (de los productos
filtrados) o **Etiqueta** desde el formulario de un producto. Se elige cuántas
de cada uno («una por pieza» toma las existencias), tamaño 50 × 30 o 38 × 25 mm,
y se imprimen en hoja carta con líneas de corte.

**Folios en blanco y Registrar con cámara:** la otra forma de etiquetar es al
revés: primero la etiqueta, luego el producto.

1. Panel → **Folios** → **Imprimir folios en blanco**: aparta N folios
   seguidos (32 por hoja en mediana, 50 en chica) y los imprime sólo con QR y
   folio, con un espacio opcional para escribir el precio. La hoja queda en
   `tienda_folio_lote` y cada folio en `tienda_folio`, así que el folio
   automático nunca repite uno que ya está pegado en una pieza. Cada hoja
   muestra cuántos de sus folios ya se registraron y se puede reimprimir.
2. Se pegan las etiquetas a los productos.
3. **Registrar con cámara** (`/registro`, en el menú del panel y como acceso
   directo de la app): se escanea el folio, con la misma cámara se toman las
   fotos (cuadradas, hasta 6; la primera es la portada) y se capturan nombre,
   precio, existencias, categoría y contenedor. «Guardar» regresa a escanear
   el siguiente.
   - Un código de barras de fábrica que no existe también sirve: el producto
     se registra con ese código y un folio automático.
   - Escanear la etiqueta de un contenedor lo deja como **contenedor activo**:
     lo que se registre después queda en él (se recuerda en el teléfono).
   - Un folio que ya tiene producto avisa cuál es, sin tocarlo.

   - **Asistente con IA (opcional):** si el servidor tiene `KIMI_API_KEY` y se
     enciende «Sugerir datos con IA» en el paso de fotos (apagado por omisión;
     también hay un botón en los datos), se mandan hasta 3 fotos a un modelo de visión de Kimi
     (Moonshot AI), que sugiere nombre, descripción, categoría, color y
     material. Sólo llena lo que no se ha escrito; todo se revisa antes de
     guardar. Si ninguna categoría encaja, propone una y ofrece crearla. No
     sugiere precio.

Las dos formas conviven: ambas terminan en el mismo folio `P-00042`.

**Panel → Folios** lista todo folio emitido, en tres pestañas: **Productos**
(P-), **Contenedores** (C-) y **Prueba** (TEST-). Cada uno muestra su estado
(*en blanco* / *registrado*, o en contenedores *vacío* / *con productos*;
o *anulado*) y su origen: **de una hoja** en blanco o **manual** (asignado o
escrito al registrar un producto, o un contenedor escrito a mano en
«Ubicación»). Desde ahí se reimprime la etiqueta de uno o de todos los del
filtro, útil para los manuales.

- **Un folio real nunca se borra ni se repite.** Uno en blanco cuya etiqueta
  se perdió o dañó se **anula** (también «los libres de esta hoja») y se puede
  reactivar. Un folio anulado no se puede registrar.
- **Borrar un producto** (panel → Productos) sólo se puede si nunca aparece en
  una venta o pedido; si ya se vendió, se desmarca «Activo» y deja de
  venderse sin perder el historial. Al borrarlo, su folio queda emitido y
  vuelve a estar *en blanco*: la etiqueta pegada sirve para registrarlo de
  nuevo.
- **Contenedores:** «Contenedores en blanco» aparta C-001, C-002… y los
  imprime en etiqueta grande (95 × 55 mm, 8 por hoja) para pegar en las cajas.
  Llevan tres cifras: «C-1», «C 01» o una etiqueta vieja «C-01» se leen como
  `C-001`. Uno con productos dentro no se puede anular; su contenido enlaza a
  Productos filtrado por esa ubicación.
- **Modo prueba:** en «Registrar con cámara», el interruptor «Modo prueba»
  registra con folios `TEST-00001` (escaneando una etiqueta TEST- o con «Sin
  etiqueta»). Esos productos nunca se venden (inactivos, fuera de la tienda en
  línea; la caja rechaza los TEST-). En Folios → **Prueba** se borran de
  verdad, uno por uno (con su producto y fotos) o con **Borrar todo lo de
  prueba**. También se pueden imprimir hojas de prueba.

| Variable (`.env.local` / `.env.prod.local`) | Para qué |
| --- | --- |
| `KIMI_API_KEY` | Clave de platform.kimi.ai; sin ella el asistente no aparece |
| `KIMI_MODELO` | Opcional; `kimi-k2.6` por omisión (el más barato, ~7 s; Kimi lo retira a fines de diciembre de 2026). `kimi-k3.1-pro` reconoce mejor (~15 s, unas 3 veces más caro) |
| `KIMI_API_URL` | Opcional; `https://api.moonshot.ai/v1` por omisión |

**Venta con cámara:** en la caja, botón **Cámara** (o el acceso directo «Vender
con cámara» de la app instalada, `/pos?camara=1`). Lee QR y códigos de barras
de fábrica (EAN, UPC, Code 128): cada lectura suma una pieza, con pitido y
vibración. Un producto que se queda frente a la cámara no se cuenta dos veces:
para otra pieza igual se retira y se vuelve a acercar, o se usa +. Si la venta
se cobró desde la cámara, «Nueva venta» vuelve a abrirla.

- La cámara del navegador **sólo funciona en https** (o en `localhost`). Para
  probar desde el celular en la red local: `npm run dev:https` en `front_end/`
  y aceptar el certificado autofirmado la primera vez.
- El lector usa el nativo del navegador cuando existe (Chrome en Android) y si
  no, uno en WebAssembly (`assets/zxing_reader-*.wasm`, ~1 MB) servido por la
  propia tienda, no por un CDN. Sólo lo descarga quien abre la cámara.
- Un lector físico USB/Bluetooth funciona sin cambios: teclea el código y Enter
  en el buscador de la caja.

## Pedidos en línea

No hay pasarela de pago: el cliente elige **transferencia** o **efectivo** (al
recibir o al recoger), y la tienda lo confirma por WhatsApp. El pedido entra como
*Pendiente* y en el panel avanza: Confirmado → Enviado/listo → Entregado.

### Envíos

La tienda (en Cacalchén) envía sólo a las **localidades** de la lista, cada una
con su precio; se agregan, editan, apagan o quitan en el panel → **Envíos**.
Al pagar, el cliente elige su localidad y ve el costo. El envío sale gratis si
el pedido lleva un producto marcado con **envío gratis** (promoción, en el
formulario del producto) o si pasa de `TIENDA_ENVIO_GRATIS_DESDE`.

Si su localidad no está, puede elegir **«Otra localidad cercana»**: el pedido
entra con el envío *por acordar*, se platica por WhatsApp y en el detalle del
pedido (panel → Pedidos) se fija el costo, con lo que se rehace el total. Ese
mismo campo sirve para corregir el envío de cualquier pedido aún no entregado.

Los datos de la tienda se configuran en `.env` / `.env.prod.local`:

| Variable | Para qué |
| --- | --- |
| `TIENDA_ENVIO_GRATIS_DESDE` | Envío gratis desde este subtotal (999); `0` lo quita |
| `TIENDA_WHATSAPP` | Número con lada (5215512345678) para el botón de WhatsApp |
| `TIENDA_DATOS_TRANSFERENCIA` | Banco, CLABE y titular que ve el cliente al confirmar |
| `TIENDA_PRECIO_UNICO` | Precio en pesos de la sección «Todo a $X» (10); `0` la apaga |

### Todo a $10

Es la sección que más se destaca: una banda violeta con sello amarillo es lo
primero de la portada (con atajos por categoría y una fila de productos), hay
una píldora fija en el encabezado y, en el celular, un botón central elevado en
la barra inferior. Su página, `/todo-a-10`, lista los productos cuyo precio es
exactamente `TIENDA_PRECIO_UNICO`, con filtros por categoría y conteo.

Para meter un producto basta con ponerle ese precio en el panel. Si además se
le pone **precio anterior**, se ve tachado con su porcentaje, como si hubiera
bajado a $10. En cualquier lista de la tienda esos productos llevan el listón
«Todo a $10».

## Arrancar en tu equipo

Requisitos: PHP 8.2+ con `pdo_mysql`, `gd`; Composer; Node 20+; Symfony CLI (opcional).

```powershell
composer install
cd front_end; npm install; cd ..
```

`.env.local` (no se sube) ya apunta a la base remota en `mikha.shop` por TLS, con
las mismas credenciales que redSoc.

**La primera vez**, crea las tablas `tienda_*` (ver [DESPLIEGUE.md](DESPLIEGUE.md) §4):

```powershell
php bin/console doctrine:schema:update --dump-sql   # revisa: sólo CREATE TABLE tienda_*
php bin/console doctrine:schema:update --force
php bin/console app:crear-usuario tu@correo.com "Tu nombre"          # administrador
php bin/console app:crear-usuario caja@correo.com "Caja 1" --cajero   # opcional
php bin/console app:datos-demo                                         # opcional: catálogo de ejemplo
```

Luego, en dos terminales:

```powershell
symfony server:start --no-tls   # backend en http://127.0.0.1:8000
cd front_end; npm run dev       # app en http://localhost:5180 (reenvía /api al backend)
```

`--no-tls`: Vite reenvía `/api` a `http://127.0.0.1:8000`; si el CLI de Symfony
sirviera HTTPS (con su certificado local instalado) el reenvío fallaría. Vite usa
el **5180** fijo porque el 5173 lo ocupan otros proyectos.

Sin Symfony CLI: `php -S 127.0.0.1:8000 -t public`. Si es lento, apaga Xdebug con
`-d xdebug.mode=off`: el servidor de PHP atiende una petición a la vez.

> **Ojo:** como la base es la misma del hosting, lo que hagas en local (ventas,
> pedidos, cambios de stock) **es real**. Para practicar, usa productos de prueba
> y cancélalos después.

## App instalable (PWA)

La tienda se instala como app en Android, iPhone y escritorio. La configuración
está en [`front_end/vite.config.js`](front_end/vite.config.js) (`VitePWA`).

- **Invitación al entrar:** 1.5 s después de abrir la tienda sube una hoja
  «Lleva Mikha Store en tu celular» con el botón **Instalar app** (Chrome, Edge,
  Samsung Internet). En iPhone/iPad (Safari no tiene botón de instalar) muestra
  los pasos: Compartir → Agregar a inicio. Si la cierran, no vuelve a salir sola
  en 3 días; el botón **App** del encabezado y la banda de la portada siguen ahí.
  Ya instalada, nada de esto se muestra. Lógica en
  [`estado/instalacion.js`](front_end/src/estado/instalacion.js).
- **Accesos directos** (mantener pulsado el ícono en Android): Todo a $10,
  Catálogo, Ofertas y Punto de venta.
- **Sin conexión:** la app y el último catálogo visto abren sin señal; las fotos
  quedan guardadas. La caja, el panel y los pedidos siempre van al servidor.
- **Actualizaciones:** al publicar un build nuevo, la app instalada lo toma sola
  en la siguiente visita.
- Requiere **HTTPS** en el hosting (en local, `localhost` basta).

## Catálogo de demostración (modo JSON)

Para ver la tienda, la caja y el panel con **muchos productos y fotos**, sin
cargar nada en la base:

```
# .env.local
TIENDA_FUENTE=json
```

Toma el catálogo de [`datos/catalogo-demo.json`](datos/catalogo-demo.json): 621
productos en 11 categorías, con galería de fotos, marca, calificación, vendidos,
ofertas, envío y garantía. Se generó con [`datos/generar_catalogo_demo.py`](datos/generar_catalogo_demo.py)
a partir de los datos de prueba de [DummyJSON](https://dummyjson.com),
traducidos al español y con variantes de color/capacidad/presentación. Lo de
hasta $99 (y parte de lo de hasta $249) cuesta $10 para llenar la sección
«Todo a $10»; tres de cada cinco muestran su precio anterior tachado. Las
fotos se cargan desde `cdn.dummyjson.com` (hace falta internet; si una no carga,
se ve el marcador de la marca).

En este modo:

- Los pedidos en línea y las ventas de caja **se simulan**: se validan y calculan
  igual, el folio dice `DEMO` (`W-DEMO-…`, `V-DEMO-…`), pero no se guardan ni
  descuentan stock. Por eso el corte de caja y la lista de pedidos no cambian.
- Productos y categorías son de **sólo lectura** en el panel.
- El acceso del personal sigue usando la base (`tienda_usuario`).
- Una franja «Demo» lo avisa en la tienda, la caja y el panel.

Quita la línea (o pon `TIENDA_FUENTE=bd`) para volver al catálogo real. En el
hosting no la pongas.

## Comandos

| Comando | Qué hace |
| --- | --- |
| `app:crear-usuario <correo> [nombre] [--cajero]` | Alta de personal, o cambio de contraseña si ya existe |
| `app:datos-demo` | 4 categorías y 14 productos de ejemplo (SKU `DEMO-…`). Sólo corre con la tienda vacía |

## Punto de venta

- Escanea el código de barras o teclea el SKU y pulsa Enter (el escáner lo hace solo).
- Toca un producto para sumarlo; el número en cielo indica cuántos van en el ticket.
- **F2** (o Ctrl+Enter) cobra; **F4** vuelve al buscador.
- Descuento en pesos o en porcentaje. En efectivo calcula el cambio, con botones de billetes.
- Ticket imprimible para térmica de 58/80 mm. **Corte** del día por forma de pago:
  cada cajero ve el suyo, el administrador el de toda la tienda.

## Estructura

```
src/
  Entity/          Usuario, Categoria, Producto, Pedido, PedidoArticulo (tablas tienda_*)
  Controller/      TiendaController (público), PosController, SesionController, Admin/*
  Service/         Ventas (alta/cancelación con inventario), Almacen (fotos), Texto
  Security/        Login JSON, protección contra peticiones de otros sitios
  Command/         app:crear-usuario, app:datos-demo
database/tienda.sql   Esquema para phpMyAdmin
front_end/src/
  vistas/tienda/   Portada, catálogo, producto, carrito, pago, confirmación
  vistas/pos/      Caja, cobro, ticket, corte
  vistas/admin/    Resumen, pedidos, productos, categorías, usuarios
  estilos/marca.css  Paleta y formas de la marca
front_end/public/brand/  Logotipos e íconos (generados desde material_diseño/)
```

## Marca

Paleta de [`material_diseño/paleta.png`](material_diseño/paleta.png): fondo crema
`#FFFDF7` (el `#FFFBEF` de la paleta, aclarado), cielo `#86E1FF` (primario), lavanda `#C2C5FA`, rosa `#FFE3F6`, azul
violeta `#8C61FC` (botones secundarios) y morado oscuro `#3E2B6D` para el texto.
Los tokens viven en `front_end/src/estilos/marca.css`. Títulos en Fredoka
(redondeada, como el logotipo), texto en DM Sans, etiquetas en mayúsculas
espaciadas, cuadros muy redondeados, botones píldora y manchas orgánicas en las
esquinas.

Los logos e íconos de `front_end/public/brand/` se generan desde
`material_diseño/` (logo con el fondo quitado, versiones blanca y negra, íconos
de la app y maskable de Android):

```bash
python material_diseño/generar_marca.py material_diseño front_end/public/brand
```

Las categorías guardan su color con las claves de la paleta anterior
(`coral`, `morado`, `crema`, `ciruela`); el front las pinta como cielo,
violeta, rosa y morado oscuro.
