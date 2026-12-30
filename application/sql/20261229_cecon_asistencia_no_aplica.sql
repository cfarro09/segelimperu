-- Monitor de asistencia: clientes que no aplican un día (no se trabaja, feriado, servicio suspendido).
-- La marca vale solo para esa fecha y la pone quien tiene acceso a Operaciones; no cambia el horario del cliente ni su asistencia.
-- creado_en va en UTC, como las fechas del API. Mientras la tabla no exista, el monitor funciona sin esta opción.
CREATE TABLE IF NOT EXISTS cecon_asistencia_no_aplica (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  cliente_id INT UNSIGNED NOT NULL,
  fecha DATE NOT NULL,
  motivo VARCHAR(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  usuario_id INT NOT NULL,
  creado_en DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_cecon_no_aplica (cliente_id, fecha),
  KEY idx_cecon_no_aplica_fecha (fecha),
  CONSTRAINT fk_cecon_no_aplica_cliente FOREIGN KEY (cliente_id) REFERENCES almacen_clientes (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
