-- Envíos por localidad (2026-11-01).
-- Correr una sola vez en phpMyAdmin, sobre la base de la tienda, ANTES de subir
-- el código nuevo. Los precios van en centavos (500 = $5.00) y después se
-- editan desde el panel → Envíos.

CREATE TABLE tienda_zona_envio (id INT AUTO_INCREMENT NOT NULL, nombre VARCHAR(80) NOT NULL, costo INT NOT NULL, activa TINYINT NOT NULL, orden INT NOT NULL, UNIQUE INDEX uniq_tienda_zona_envio_nombre (nombre), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`;

ALTER TABLE tienda_producto ADD envio_gratis TINYINT DEFAULT 0 NOT NULL;

ALTER TABLE tienda_pedido ADD localidad VARCHAR(80) DEFAULT '' NOT NULL, ADD envio_por_confirmar TINYINT DEFAULT 0 NOT NULL;

-- Cacalchén primero (donde está la tienda); el resto, por nombre.
INSERT INTO tienda_zona_envio (nombre, costo, activa, orden) VALUES
  ('Cacalchén', 500, 1, 0),
  ('Bokobá', 1500, 1, 1),
  ('Citilcum', 2000, 1, 2),
  ('Euán', 1500, 1, 3),
  ('Hoctún', 2000, 1, 4),
  ('Kimbilá', 2000, 1, 5),
  ('Motul', 2000, 1, 6),
  ('Tekantó', 1500, 1, 7),
  ('Tixkokob', 2000, 1, 8);
