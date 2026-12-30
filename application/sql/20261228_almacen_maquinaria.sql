-- Maquinaria de almacén: una ficha por máquina (con N° de serie) y su historial de alquileres y cambios de estado.
CREATE TABLE IF NOT EXISTS almacen_maquinas (
  id int unsigned NOT NULL AUTO_INCREMENT,
  codigo varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  tipo varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  marca varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  modelo varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  serie varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  estado enum('operativa','mantenimiento','malograda','baja') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'operativa',
  alquilada tinyint(1) NOT NULL DEFAULT 0,
  cliente_id int unsigned DEFAULT NULL,
  sede varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  alquilada_desde date DEFAULT NULL,
  fecha_ingreso date DEFAULT NULL,
  valor decimal(11,2) DEFAULT NULL,
  foto varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  observaciones varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  creado_por int unsigned NOT NULL,
  creado_en timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_almacen_maquina_codigo (codigo),
  KEY idx_almacen_maquina_estado (estado, alquilada),
  KEY fk_almacen_maquina_cliente (cliente_id),
  CONSTRAINT fk_almacen_maquina_cliente FOREIGN KEY (cliente_id) REFERENCES almacen_clientes (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS almacen_maquinas_movimientos (
  id int unsigned NOT NULL AUTO_INCREMENT,
  maquina_id int unsigned NOT NULL,
  tipo enum('registro','alquiler','devolucion','estado') COLLATE utf8mb4_unicode_ci NOT NULL,
  fecha date NOT NULL,
  cliente_id int unsigned DEFAULT NULL,
  sede varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  detalle varchar(300) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  usuario_id int unsigned NOT NULL,
  creado_en timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_almacen_maquina_mov (maquina_id, fecha),
  KEY fk_almacen_maquina_mov_cliente (cliente_id),
  CONSTRAINT fk_almacen_maquina_mov_maquina FOREIGN KEY (maquina_id) REFERENCES almacen_maquinas (id),
  CONSTRAINT fk_almacen_maquina_mov_cliente FOREIGN KEY (cliente_id) REFERENCES almacen_clientes (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
