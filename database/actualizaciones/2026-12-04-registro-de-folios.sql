-- Registro de folios, contenedores y modo prueba (2026-12-04).
-- Correr una sola vez en phpMyAdmin, sobre la base de la tienda, ANTES de subir
-- el código nuevo. Requiere la actualización 2026-12-03-folios-en-blanco.sql.
--
-- Cada folio emitido («P-00042», o «TEST-00003» en modo prueba) queda en
-- tienda_folio: el número nunca se le vuelve a dar a otro producto, y uno
-- libre se puede anular (etiqueta perdida). Lo de prueba se borra de verdad.
-- Los contenedores («C-007», tres cifras) también son folios: se imprimen en
-- hojas en blanco y se anulan igual.

ALTER TABLE tienda_folio_lote ADD prueba TINYINT DEFAULT 0 NOT NULL, ADD tipo VARCHAR(12) DEFAULT 'producto' NOT NULL;

CREATE TABLE tienda_folio (id INT AUTO_INCREMENT NOT NULL, codigo VARCHAR(20) NOT NULL, prueba TINYINT DEFAULT 0 NOT NULL, tipo VARCHAR(12) DEFAULT 'producto' NOT NULL, anulado TINYINT DEFAULT 0 NOT NULL, creado_en DATETIME NOT NULL, lote_id INT DEFAULT NULL, UNIQUE INDEX uniq_tienda_folio_codigo (codigo), INDEX IDX_D1FE9B2B172197C (lote_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`;

ALTER TABLE tienda_folio ADD CONSTRAINT FK_D1FE9B2B172197C FOREIGN KEY (lote_id) REFERENCES tienda_folio_lote (id) ON DELETE SET NULL;

-- Los folios de las hojas ya impresas (una fila por folio; hasta 1000 por hoja).
INSERT INTO tienda_folio (lote_id, codigo, prueba, anulado, creado_en)
SELECT l.id, CONCAT('P-', LPAD(l.desde + n.i, 5, '0')), 0, 0, l.creado_en
FROM tienda_folio_lote l
JOIN (
  SELECT a.d + 10 * b.d + 100 * c.d AS i
  FROM (SELECT 0 d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) a
  CROSS JOIN (SELECT 0 d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) b
  CROSS JOIN (SELECT 0 d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) c
) n ON n.i <= l.hasta - l.desde;

-- Los folios que ya usan productos registrados sin hoja.
INSERT IGNORE INTO tienda_folio (codigo, prueba, anulado, creado_en)
SELECT sku, 0, 0, creado_en FROM tienda_producto WHERE sku REGEXP '^P-[0-9]{5,}$';

-- Contenedores con tres cifras, como su etiqueta: «C-01» pasa a «C-001».
-- (Una etiqueta vieja «C-01» se sigue leyendo como C-001.)
UPDATE tienda_producto
SET ubicacion = CONCAT('C-0', SUBSTRING(ubicacion, 3))
WHERE ubicacion REGEXP '^C-[0-9]{2}$';

-- Los contenedores que ya usan productos quedan emitidos (como manuales).
INSERT IGNORE INTO tienda_folio (codigo, prueba, tipo, anulado, creado_en)
SELECT ubicacion, 0, 'contenedor', 0, MIN(creado_en) FROM tienda_producto
WHERE ubicacion REGEXP '^C-[0-9]{3,4}$'
GROUP BY ubicacion;
