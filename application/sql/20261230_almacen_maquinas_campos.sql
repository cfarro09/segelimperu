-- Datos del inventario del cliente: su código propio (SG), descripción completa, medida y accesorios.
ALTER TABLE almacen_maquinas
  ADD COLUMN codigo_sg varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' AFTER codigo,
  ADD COLUMN descripcion varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' AFTER tipo,
  ADD COLUMN medida varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' AFTER serie,
  ADD COLUMN accesorios varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' AFTER medida;
