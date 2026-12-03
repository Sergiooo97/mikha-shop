# Despliegue en el hosting (cPanel)

## 1. Preparar en tu equipo

```powershell
cd front_end
npm install
npm run build          # escribe la app en ../public
cd ..
composer install --no-dev --optimize-autoloader
```

El hosting no necesita Node.js: la app se sube ya compilada.

## 2. Qué subir

| Carpeta / archivo | ¿Subir? | Por qué |
| --- | --- | --- |
| `bin/`, `config/`, `src/` | Sí | Código del backend |
| `public/` | Sí | Raíz web: `index.php`, la app compilada, el `.htaccess` y los archivos de la PWA (`sw.js`, `workbox-*.js`, `manifest.webmanifest`) |
| `public/.htaccess` | **Sí, imprescindible** | Sin él, `/pos`, `/admin` y `/api` dan 404 |
| `vendor/` | Sí | Dependencias de PHP (o `composer install` en el servidor) |
| `composer.json`, `composer.lock` | Sí | Para reinstalar dependencias |
| `.env` | Sí | Valores por defecto, sin secretos |
| `.env.prod.local` | **Sí, sólo al servidor** | Conexión a la base en `localhost` y secreto propio |
| `.env.local` | **No** | Es la configuración de tu equipo; en el servidor fijaría `APP_ENV=dev` |
| `front_end/` | No | Código fuente; ya está compilado en `public/` |
| `var/` | No | Caché, sesiones y registros; se regeneran solos |
| `database/` | No hace falta | SQL para ejecutar en phpMyAdmin |
| `almacen/` | **No, y no lo borres en el servidor** | Fotos de los productos que sube el panel; se crea sola |

Los clientes FTP y el administrador de archivos de cPanel **ocultan los archivos
que empiezan por punto** (`.htaccess`, `.env`, `.env.prod.local`). Es lo que más
fácil se olvida.

## 3. Raíz del dominio

El dominio (o subdominio) debe apuntar a **`public/`**, no a la raíz del proyecto.
En cPanel: Dominios > el dominio > Raíz del documento. Nunca deben quedar
accesibles por web `src/`, `config/`, `var/`, `almacen/` ni los `.env*`.

### Dominio principal (raíz fija en `public_html`)

**No subas el proyecto dentro de `public_html`**. En su lugar:

```
/home/<usuario>/
├── mikhastore/      el proyecto completo, sin la carpeta public/
└── public_html/     el CONTENIDO de public/ (index.php, index.html, .htaccess, assets/, brand/)
```

`public/index.php` busca el proyecto un nivel arriba y, si no está, en
`../mikhastore`: no hay que editar nada. La carpeta debe llamarse exactamente
`mikhastore` y estar al lado de `public_html`.

## 4. Base de datos y usuarios

La base es `<usuario>_mikha_shop` (MySQL 5.7), **compartida** con redSoc,
mikha-shop y el padrón. La tienda sólo crea y usa tablas `tienda_*`.

1. Crea las tablas, de una de estas dos formas:
   - **phpMyAdmin:** base `<usuario>_mikha_shop`, pestaña SQL, ejecuta
     [`database/tienda.sql`](database/tienda.sql).
   - **Consola en tu equipo** (con `.env.local`):
     `php bin/console doctrine:schema:update --dump-sql` para revisar que sólo
     haya `CREATE TABLE tienda_*` / `ALTER TABLE tienda_*`, y `--force` para aplicar.
2. Crea tu usuario administrador. Desde tu equipo (la base es la misma) o por SSH:
   ```bash
   php bin/console app:crear-usuario tu@correo.com "Tu nombre"
   ```
   Los cajeros se dan de alta después desde el panel, en *Usuarios*.
3. Opcional: `php bin/console app:datos-demo` carga un catálogo de ejemplo
   (SKU `DEMO-…`) para probar. Bórralo desde el panel antes de abrir la tienda.
4. Por SSH o con el «Terminal» de cPanel: `php bin/console cache:clear --env=prod`.
   Sin terminal, borra la carpeta `var/cache/` del servidor.

## 5. Datos de la tienda

En `.env.prod.local` del servidor (y en `.env.local` para verlo en local):

```
TIENDA_WHATSAPP=5215512345678
TIENDA_DATOS_TRANSFERENCIA="Banco X · CLABE 000000000000000000 · A nombre de ..."
TIENDA_ENVIO_GRATIS_DESDE=999
TIENDA_PRECIO_UNICO=10
```

Después borra `var/cache/`.

## 6. Requisitos del hosting

- PHP 8.2 o superior, con `pdo_mysql`, `gd` (fotos; con WebP si se puede), `ctype` e `iconv`
- `mod_rewrite` con `AllowOverride All`; si no, el `.htaccess` se ignora sin aviso
- `mod_headers` para la caché de los assets y las cabeceras de seguridad
- HTTPS: la cookie de sesión de la caja y el panel viaja cifrada, y sin HTTPS
  el navegador no ofrece instalar la app

## 7. Comprobaciones tras subir

- `/` abre la tienda con el logo y las categorías.
- `/pos` y `/admin` llevan a `/acceso`; con tu correo y contraseña entras.
- `/api/tienda/config` devuelve JSON (si devuelve HTML o 404, falta el `.htaccess`).
- Sube una foto a un producto desde el panel y ábrela en la tienda: si falla,
  revisa que `almacen/` tenga permiso de escritura, como `var/`.
- Haz un pedido de prueba en la tienda y cancélalo desde *Pedidos*: el stock debe volver.
- Abre la tienda en el celular (Chrome en Android): a los segundos debe subir la
  invitación «Instalar app». `/manifest.webmanifest` y `/sw.js` deben abrir.

## 8. Al publicar una versión nueva

1. `npm run build` en `front_end/` y sube `public/` (sin borrar `index.php` ni `.htaccess`).
2. Si cambiaste código PHP, sube `src/` o `config/` y vacía `var/cache/`.
3. Si cambiaste una entidad: `doctrine:schema:update --dump-sql` en tu equipo,
   revisa que sólo toque `tienda_*`, aplícalo (o ejecútalo en phpMyAdmin) y
   actualiza `database/tienda.sql`. Los cambios ya preparados viven en
   [`database/actualizaciones/`](database/actualizaciones/): córrelos una vez,
   en orden, **antes** de subir el código que los usa.
