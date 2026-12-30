<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Permissions for the two operational warehouse roles, shared by routes and views. */
class Almacen_acceso
{
    public static function roles()
    {
        return array('SP' => 'Supervisor', 'AL' => 'Almacén', 'CM' => 'Comercial');
    }

    // Usuarios de almacén con acceso adicional a Operaciones (CECON, monitor de asistencia, usuarios de la app), sin cambiar su rol.
    const ACCESO_OPERACIONES = array(17); // 17: Maria Carranza (supervisora)
    public static function puede_operaciones($rol, $id_usu)
    {
        return in_array($rol, array('AD', 'SA'), true) || in_array((int) $id_usu, self::ACCESO_OPERACIONES, true);
    }

    public static function es_operativo($rol)
    {
        return isset(self::roles()[$rol]);
    }

    public static function inicio($rol)
    {
        if ($rol === 'SP') return 'almacen/asignacion';
        return $rol === 'CM' ? 'almacen/clientes' : 'almacen/revision_asignaciones';
    }

    public static function permite($rol, $controlador, $metodo, $id_usu = 0)
    {
        $controlador = strtolower($controlador);
        $metodo = strtolower($metodo);
        if ($controlador !== 'almacen') {
            if (!self::es_operativo($rol)) return true;
            if (in_array($controlador, array('cecon', 'usuarios_app'), true) && self::puede_operaciones($rol, $id_usu)) return true;
            if ($controlador === 'index') return $metodo === 'index';
            return $controlador === 'login' && in_array($metodo, array('index', 'access_login', 'logout', 'logueado'), true);
        }
        if (in_array($rol, array('AD', 'SA'), true)) return true;
        $consulta_asignaciones = array('index', 'asignacion', 'asignaciones', 'imprimir_asignacion', 'exportar_asignacion');
        $pendientes = array('pendientes', 'pendiente', 'guardar_pendiente', 'cargos', 'subir_cargo', 'registrar_cargo', 'cargo_archivo');
        if ($rol === 'SP') return in_array($metodo, array_merge($consulta_asignaciones, $pendientes, array('guardar_asignacion', 'eliminar_asignacion')), true);
        // Comercial: solo crear y editar los datos de clientes (sin asignaciones ni inventario).
        if ($rol === 'CM') return in_array($metodo, array('index', 'clientes', 'cliente', 'guardar_cliente'), true);
        if ($rol === 'AL') {
            return in_array($metodo, array_merge($consulta_asignaciones, array(
                'productos', 'producto', 'guardar', 'inventario', 'movimiento', 'pendientes', 'pendiente', 'guardar_pendiente', 'atender_pendiente', 'cargos', 'subir_cargo', 'registrar_cargo', 'cargo_archivo', 'verificar_cargo',
                'clientes', 'cliente', 'guardar_cliente', 'guardar_asignacion', 'eliminar_asignacion',
                'revision_asignaciones', 'revisar_asignacion', 'guardar_revision_asignacion', 'decidir_asignacion',
                'despacho', 'confirmar_despacho', 'guia_salida',
                'ordenes_compra', 'consolidar_compras', 'orden_compra', 'guardar_compra', 'crear_compra_manual', 'linea_compra', 'imprimir_compra', 'exportar_compra',
                'maquinaria', 'maquina', 'guardar_maquina', 'alquilar_maquina', 'devolver_maquina', 'maquina_foto'
            )), true);
        }
        return false;
    }
}
