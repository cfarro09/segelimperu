-- Entregas parciales: una asignación aprobada puede tener adelantos de materiales antes del reparto mensual.
-- Cada entrega (adelanto o reparto) es un despacho con su guía y su cargo; lo pendiente = aprobado - entregado.
ALTER TABLE almacen_despachos
    ADD COLUMN tipo ENUM('reparto','adelanto') NOT NULL DEFAULT 'reparto' AFTER periodo,
    ADD INDEX idx_despacho_asignacion (asignacion_id),
    DROP INDEX uq_despacho_asignacion;
