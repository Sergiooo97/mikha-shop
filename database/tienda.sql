-- Tablas de Mikha Store (punto de venta + tienda en línea).
-- Ejecutar en phpMyAdmin, pestaña «SQL».
--
-- Generado a partir de las entidades de src/Entity
-- (`php bin/console doctrine:schema:create --dump-sql`). Si una entidad
-- cambia, hay que actualizar este archivo.
--
-- Base de datos: <usuario>_mikha_shop (MySQL 5.7, cPanel de mikha.shop),
-- COMPARTIDA con redSoc, mikha-shop y el padrón. Selecciónala en phpMyAdmin
-- antes de ejecutar. Este script sólo crea tablas `tienda_*`; no toca las demás.
--
-- Alternativa desde la consola, con la conexión de .env.local funcionando:
--   php bin/console doctrine:schema:update --dump-sql   (revisar)
--   php bin/console doctrine:schema:update --force      (aplicar)
-- El `schema_filter` de config/packages/doctrine.yaml limita ambos comandos
-- a las tablas `tienda_*`.
--
-- Importes en centavos (INT): 12950 = $129.50.

CREATE TABLE tienda_categoria (id INT AUTO_INCREMENT NOT NULL, nombre VARCHAR(80) NOT NULL, slug VARCHAR(90) NOT NULL, color VARCHAR(20) NOT NULL, orden INT NOT NULL, activa TINYINT NOT NULL, UNIQUE INDEX uniq_tienda_categoria_slug (slug), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`;

CREATE TABLE tienda_folio (id INT AUTO_INCREMENT NOT NULL, codigo VARCHAR(20) NOT NULL, prueba TINYINT DEFAULT 0 NOT NULL, tipo VARCHAR(12) DEFAULT 'producto' NOT NULL, anulado TINYINT DEFAULT 0 NOT NULL, creado_en DATETIME NOT NULL, lote_id INT DEFAULT NULL, UNIQUE INDEX uniq_tienda_folio_codigo (codigo), INDEX IDX_D1FE9B2B172197C (lote_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`;

CREATE TABLE tienda_folio_lote (id INT AUTO_INCREMENT NOT NULL, desde INT NOT NULL, hasta INT NOT NULL, creado_por VARCHAR(120) NOT NULL, creado_en DATETIME NOT NULL, prueba TINYINT DEFAULT 0 NOT NULL, tipo VARCHAR(12) DEFAULT 'producto' NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`;

CREATE TABLE tienda_pedido (id INT AUTO_INCREMENT NOT NULL, folio VARCHAR(20) DEFAULT NULL, canal VARCHAR(10) NOT NULL, estado VARCHAR(20) NOT NULL, cliente_nombre VARCHAR(120) NOT NULL, cliente_telefono VARCHAR(30) NOT NULL, cliente_email VARCHAR(180) NOT NULL, entrega VARCHAR(10) NOT NULL, direccion LONGTEXT NOT NULL, localidad VARCHAR(80) DEFAULT '' NOT NULL, envio_por_confirmar TINYINT DEFAULT 0 NOT NULL, notas LONGTEXT NOT NULL, metodo_pago VARCHAR(20) NOT NULL, subtotal INT NOT NULL, descuento INT NOT NULL, envio INT NOT NULL, total INT NOT NULL, pago_recibido INT DEFAULT NULL, cambio INT DEFAULT NULL, creado_en DATETIME NOT NULL, actualizado_en DATETIME NOT NULL, usuario_id INT DEFAULT NULL, INDEX idx_tienda_pedido_creado (creado_en), INDEX idx_tienda_pedido_canal_estado (canal, estado), UNIQUE INDEX uniq_tienda_pedido_folio (folio), INDEX IDX_9312560EDB38439E (usuario_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`;

CREATE TABLE tienda_pedido_articulo (id INT AUTO_INCREMENT NOT NULL, nombre VARCHAR(160) NOT NULL, sku VARCHAR(40) NOT NULL, precio_unitario INT NOT NULL, cantidad INT NOT NULL, importe INT NOT NULL, pedido_id INT NOT NULL, producto_id INT DEFAULT NULL, INDEX IDX_7711C3284854653A (pedido_id), INDEX IDX_7711C3287645698E (producto_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`;

CREATE TABLE tienda_producto (id INT AUTO_INCREMENT NOT NULL, nombre VARCHAR(160) NOT NULL, slug VARCHAR(180) NOT NULL, sku VARCHAR(40) NOT NULL, codigo_barras VARCHAR(40) DEFAULT NULL, descripcion LONGTEXT NOT NULL, precio INT NOT NULL, precio_anterior INT DEFAULT NULL, stock INT NOT NULL, stock_minimo INT NOT NULL, imagen VARCHAR(80) DEFAULT NULL, imagenes JSON DEFAULT NULL, ubicacion VARCHAR(30) DEFAULT NULL, activo TINYINT NOT NULL, en_linea TINYINT NOT NULL, destacado TINYINT NOT NULL, envio_gratis TINYINT DEFAULT 0 NOT NULL, creado_en DATETIME NOT NULL, actualizado_en DATETIME NOT NULL, categoria_id INT DEFAULT NULL, INDEX idx_tienda_producto_codigo_barras (codigo_barras), UNIQUE INDEX uniq_tienda_producto_slug (slug), UNIQUE INDEX uniq_tienda_producto_sku (sku), INDEX IDX_1A9DC7353397707A (categoria_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`;

CREATE TABLE tienda_usuario (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, nombre VARCHAR(120) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, activo TINYINT NOT NULL, creado_en DATETIME NOT NULL, ultimo_acceso DATETIME DEFAULT NULL, UNIQUE INDEX uniq_tienda_usuario_email (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`;

CREATE TABLE tienda_zona_envio (id INT AUTO_INCREMENT NOT NULL, nombre VARCHAR(80) NOT NULL, costo INT NOT NULL, activa TINYINT NOT NULL, orden INT NOT NULL, UNIQUE INDEX uniq_tienda_zona_envio_nombre (nombre), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`;

ALTER TABLE tienda_folio ADD CONSTRAINT FK_D1FE9B2B172197C FOREIGN KEY (lote_id) REFERENCES tienda_folio_lote (id) ON DELETE SET NULL;

ALTER TABLE tienda_pedido ADD CONSTRAINT FK_9312560EDB38439E FOREIGN KEY (usuario_id) REFERENCES tienda_usuario (id) ON DELETE SET NULL;

ALTER TABLE tienda_pedido_articulo ADD CONSTRAINT FK_7711C3284854653A FOREIGN KEY (pedido_id) REFERENCES tienda_pedido (id) ON DELETE CASCADE;

ALTER TABLE tienda_pedido_articulo ADD CONSTRAINT FK_7711C3287645698E FOREIGN KEY (producto_id) REFERENCES tienda_producto (id) ON DELETE SET NULL;

ALTER TABLE tienda_producto ADD CONSTRAINT FK_1A9DC7353397707A FOREIGN KEY (categoria_id) REFERENCES tienda_categoria (id) ON DELETE SET NULL;


-- Localidades de envío iniciales (se editan en el panel → Envíos).

INSERT INTO tienda_zona_envio (nombre, costo, activa, orden) VALUES ('Cacalchén', 500, 1, 0), ('Bokobá', 1500, 1, 1), ('Citilcum', 2000, 1, 2), ('Euán', 1500, 1, 3), ('Hoctún', 2000, 1, 4), ('Kimbilá', 2000, 1, 5), ('Motul', 2000, 1, 6), ('Tekantó', 1500, 1, 7), ('Tixkokob', 2000, 1, 8);
