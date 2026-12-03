-- Ubicación física de cada producto (la caja: C-01, C-02...) (2026-11-01).
-- Correr una sola vez en phpMyAdmin, ANTES de subir el código nuevo.
-- Sólo la ve el personal en el panel; la tienda en línea no la muestra.
ALTER TABLE tienda_producto ADD ubicacion VARCHAR(30) DEFAULT NULL;
