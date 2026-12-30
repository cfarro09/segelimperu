-- Varias asignaciones por cliente en el mismo mes (asignaciones adicionales).
-- Todas las del mes guardan el mismo presupuesto mensual y lo comparten: el saldo cuenta el presupuesto una vez por mes.
ALTER TABLE almacen_asignaciones
    DROP INDEX uk_almacen_cliente_periodo,
    ADD INDEX idx_almacen_cliente_periodo (cliente_id, periodo);
