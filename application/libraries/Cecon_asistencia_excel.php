<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once APPPATH.'libraries/Almacen_excel.php';

// Reporte de asistencia en Excel: una hoja con cada operario y otra con el estado de cada cliente por día.
class Cecon_asistencia_excel
{
    public function reporte(array $operarios, array $clientes, $titulo)
    {
        if (!class_exists('ZipArchive')) throw new RuntimeException('La extensión ZIP es necesaria para exportar Excel.');
        $writer = new Cecon_asistencia_excel_escritor();
        $writer->setAuthor('Segelim Perú'); $writer->setCompany('Segelim Perú'); $writer->setTitle($titulo);

        $this->hoja($writer, 'Asistencia', array('Fecha' => array('DD/MM/YYYY', 14), 'Código' => array('string', 14), 'Cliente' => array('string', 42), 'Supervisor' => array('string', 26),
            'Operario' => array('string', 36), 'Hora de llegada' => array('HH:MM', 18), 'Observación' => array('string', 50), 'Registrado por' => array('string', 26)),
            array_map(function ($o) {
                return array(self::dia($o->fecha), (string) $o->codigo, (string) $o->cliente, $o->supervisor !== '' ? $o->supervisor : 'Sin supervisor',
                    $o->operario, self::hora($o->attended_at), $o->observacion, (string) $o->registrado_por);
            }, $operarios));

        $this->hoja($writer, 'Resumen por cliente', array('Fecha' => array('DD/MM/YYYY', 14), 'Código' => array('string', 14), 'Cliente' => array('string', 42), 'Supervisor' => array('string', 26),
            'Horario' => array('string', 36), 'Estado' => array('string', 18), 'Operarios' => array('integer', 14), 'Primera llegada' => array('HH:MM', 18), 'Última llegada' => array('HH:MM', 18), 'Nota' => array('string', 40)),
            array_map(function ($c) {
                $nota = $c->no_aplica ? $c->motivo : ($c->fuera_de_horario && !$c->registrada ? 'No trabaja este día según su horario' : '');
                return array(self::dia($c->fecha), (string) $c->codigo, (string) $c->nombre, $c->supervisor !== '' ? $c->supervisor : 'Sin supervisor', $c->servicio,
                    $c->registrada ? 'Con asistencia' : ($c->no_aplica ? 'No aplica' : 'Sin asistencia'), $c->operarios, self::hora($c->primero), self::hora($c->ultimo), $nota);
            }, $clientes));

        $contenido = $writer->writeToString();
        if (!is_string($contenido) || substr($contenido, 0, 2) !== 'PK') throw new RuntimeException('No se pudo generar el archivo Excel.');
        return $contenido;
    }

    private function hoja($writer, $nombre, array $columnas, array $filas)
    {
        $anchos = array_column($columnas, 1);
        $writer->writeSheetHeader($nombre, array_map(function ($c) { return $c[0]; }, $columnas), array('suppress_row' => true, 'widths' => $anchos, 'freeze_rows' => 1, 'auto_filter' => 1));
        $base = array('font' => 'Arial', 'font-size' => 11, 'color' => '#374151', 'valign' => 'center', 'wrap_text' => true, 'border' => 'bottom', 'border-color' => '#E5E9EE');
        $writer->writeSheetRow($nombre, array_keys($columnas), array_merge($base, array('fill' => '#225D97', 'color' => '#FFFFFF', 'font-style' => 'bold', 'height' => 32)));
        foreach ($filas as $i => $fila) {
            $lineas = 1;
            foreach ($fila as $n => $valor) if (is_string($valor)) $lineas = max($lineas, ceil(mb_strlen($valor) / ($anchos[$n] - 4)) + substr_count($valor, "\n"));
            $writer->writeSheetRow($nombre, $fila, array_merge($base, array('height' => max(25, $lineas * 15)), $i % 2 ? array('fill' => '#F3F6FA') : array()));
        }
    }

    // Fechas y horas como números de Excel, para que se puedan ordenar y filtrar.
    private static function dia($fecha) { return (int) (new DateTime('1899-12-30', new DateTimeZone('UTC')))->diff(new DateTime($fecha, new DateTimeZone('UTC')))->days; }

    private static function hora($utc)
    {
        $hora = Cecon_model::hora($utc);
        if ($hora === '') return '';
        list($h, $m) = explode(':', $hora);
        return ((int) $h * 60 + (int) $m) / 1440;
    }
}

// Los números van como número aunque la columna sea de fecha; los textos, siempre como texto (nunca como fórmula).
class Cecon_asistencia_excel_escritor extends Almacen_excel_escritor
{
    protected function writeCell(XLSXWriter_BuffererWriter &$file, $row_number, $column_number, $value, $num_format_type, $cell_style_idx)
    {
        parent::writeCell($file, $row_number, $column_number, $value, is_int($value) || is_float($value) ? 'n_numeric' : $num_format_type, $cell_style_idx);
    }
}
