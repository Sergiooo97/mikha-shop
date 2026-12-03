-- Galería de hasta 6 fotos por producto (2026-10-30).
-- Correr una sola vez en phpMyAdmin, sobre la base de la tienda.
-- Los productos que ya tienen foto la conservan como portada: no hace falta mover datos.
ALTER TABLE tienda_producto ADD imagenes JSON DEFAULT NULL;
