-- Hojas de folios impresos en blanco (2026-12-03).
-- Correr una sola vez en phpMyAdmin, sobre la base de la tienda, ANTES de subir
-- el código nuevo: sin esta tabla, dar de alta un producto falla.
-- Cada fila aparta un rango de folios (P-00051 a P-00150) para que el folio
-- automático nunca repita uno que ya está pegado en una pieza.

CREATE TABLE tienda_folio_lote (id INT AUTO_INCREMENT NOT NULL, desde INT NOT NULL, hasta INT NOT NULL, creado_por VARCHAR(120) NOT NULL, creado_en DATETIME NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`;
