<?php
namespace Caja;
abstract class ReporteCaso
{
    protected const CAB = [
        "Fecha",
        "Tienda",
        "Cerrados",
        "Faltantes (S/)",
        "Sobrantes (S/)",
    ];
    protected function tabla(array $filas): array
    {
        $tabla = [self::CAB];
        $n = $f = $s = 0;
        foreach ($filas as $row) {
            $n += (int) $row["cerrados"];
            $f += (int) $row["faltantes"];
            $s += (int) $row["sobrantes"];
            $tabla[] = [
                $row["fecha"],
                $row["tienda"],
                $row["cerrados"],
                self::soles($row["faltantes"]),
                self::soles($row["sobrantes"]),
            ];
        }
        $tabla[] = ["Total", "", $n, self::soles($f), self::soles($s)];
        return $tabla;
    }
    private static function soles(int $cent): string
    {
        return sprintf("%d,%02d", intdiv($cent, 100), $cent % 100);
    }
    abstract function render(array $filas): void;
}
final class ReporteVista extends ReporteCaso
{
    function render(array $filas): void
    {
        header("Content-Type: text/html; charset=utf-8");
        echo "<table>";
        foreach ($this->tabla($filas) as $i => $fila) {
            $tag = $i ? "td" : "th";
            echo "<tr>";
            foreach ($fila as $dato) {
                echo "<$tag>" .
                    htmlspecialchars((string) $dato, ENT_QUOTES, "UTF-8") .
                    "</$tag>";
            }
            echo "</tr>";
        }
        echo "</table>";
    }
}
final class ReporteCsv extends ReporteCaso
{
    function render(array $filas): void
    {
        header("Content-Type: text/csv; charset=utf-8");
        header('Content-Disposition: attachment; filename="resumen-caja.csv"');
        $out = fopen("php://output", "wb");
        fwrite($out, "\xEF\xBB\xBF");
        foreach ($this->tabla($filas) as $fila) {
            fputcsv($out, $fila, ";", '"', "");
        }
        fclose($out);
    }
}
