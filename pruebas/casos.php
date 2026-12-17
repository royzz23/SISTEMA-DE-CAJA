<?php
use Caja\{RepositorioPDO, ServicioCaso, Fallo};
require __DIR__ . "/../config/inicio.php";
if (PHP_SAPI !== "cli") {
    exit();
}
$config["reloj"] = "2026-12-16 18:00:00";
$config["limite"] = 200;
$db = conexion($config);
$r = new RepositorioPDO($db);
function verificar($ok, $mensaje = "Resultado inesperado")
{
    if (!$ok) {
        throw new Exception($mensaje);
    }
}
function rechazo($fn, $codigo)
{
    try {
        $fn();
    } catch (Fallo $e) {
        verificar($e->getCode() === $codigo, $e->getMessage());
        return;
    }
    throw new Exception("Se esperaba $codigo");
}
function foto()
{
    global $r;
    $datos = [];
    foreach (
        ["turnos", "arqueos", "lineas", "cierres", "historial", "movimientos"]
        as $tabla
    ) {
        $datos[$tabla] = $r->filas("SELECT * FROM $tabla ORDER BY 1,2");
    }
    return $datos;
}
function iniciar($monedas = 3, $extra = 0, $limite = 200)
{
    global $db, $r, $config;
    $db->exec(
        "DELETE FROM historial; DELETE FROM cierres; DELETE FROM lineas; DELETE FROM arqueos; DELETE FROM movimientos; DELETE FROM turnos; DELETE FROM permisos; DELETE FROM cuentas; DELETE FROM tiendas;",
    );
    $db->exec(file_get_contents(__DIR__ . "/../sql/datos.sql"));
    $r->ejecutar("UPDATE lineas SET cantidad=? WHERE valor=100", [$monedas]);
    if ($extra) {
        $r->ejecutar("INSERT INTO lineas VALUES('T-16',1,1,?)", [$extra]);
    }
    $r->ejecutar("UPDATE arqueos SET contado=?", [
        42000 + $monedas * 100 + $extra,
    ]);
    return new ServicioCaso($r, ["limite" => $limite] + $config);
}
function cerrar($servicio, $id = 2, $motivo = "Faltante al dar vuelto", $v = 1)
{
    $servicio->operar($id, [
        "codigo" => "T-16",
        "version" => $v,
        "accion" => "cerrar",
        "motivo" => $motivo,
    ]);
}
function estado($caso, $estado, $cierres, $eventos)
{
    global $r;
    $t = $r->filas(
        "SELECT estado,version,(SELECT COUNT(*) FROM cierres) n,(SELECT COUNT(*) FROM historial) h FROM turnos WHERE codigo='T-16'",
    )[0];
    verificar(
        $t["estado"] === $estado &&
            $t["n"] === $cierres &&
            $t["h"] === $eventos,
        $caso,
    );
    echo "$caso OK " . json_encode($t, JSON_UNESCAPED_UNICODE) . PHP_EOL;
}
$base = "prueba_caja_" . bin2hex(random_bytes(6));
$db->exec("CREATE DATABASE $base CHARACTER SET utf8mb4");
try {
    $db->exec("USE $base");
    foreach (["esquema", "resumen"] as $f) {
        $db->exec(file_get_contents(__DIR__ . "/../sql/$f.sql"));
    }
    $s = iniciar();
    $detalle = $s->detalle(1, "T-16");
    verificar(
        $detalle["esperado"] === 42500 &&
            $detalle["contado"] === 42300 &&
            $detalle["ventas"]["Tarjeta"] === 24500,
    );
    cerrar($s);
    $c = foto()["cierres"][0];
    verificar(
        $c["diferencia"] === -200 &&
            $c["resultado"] === "Cerrado con diferencia" &&
            $c["actor"] === 2,
    );
    estado("P01", "Cerrado", 1, 2);
    $res = $s->resumen(4, "2026-12-16", "1");
    verificar(
        count($res) === 1 &&
            (int) $res[0]["faltantes"] === 200 &&
            (int) $res[0]["sobrantes"] === 0,
    );
    rechazo(fn() => $s->resumen(6, "", "1"), 403);
    verificar(!$s->resumen(6, "", ""));
    $s = iniciar(5);
    cerrar($s, 2, "");
    verificar(foto()["cierres"][0]["resultado"] === "Cuadrado");
    estado("P02", "Cerrado", 1, 2);
    $s = iniciar();
    $antes = foto();
    rechazo(fn() => cerrar($s, 2, ""), 409);
    verificar(foto() === $antes);
    estado("P03", "En revisión", 0, 1);
    $s = iniciar(2);
    rechazo(fn() => cerrar($s), 409);
    $op = [
        "codigo" => "T-16",
        "version" => 1,
        "accion" => "devolver",
        "motivo" => "Recontar monedas",
    ];
    rechazo(fn() => $s->operar(2, ["motivo" => ""] + $op), 409);
    $s->operar(2, $op);
    verificar(foto()["arqueos"][0]["contado"] === 42200);
    estado("P04", "Abierto", 0, 2);
    $s->operar(1, [
        "codigo" => "T-16",
        "version" => 1,
        "accion" => "enviar",
        "lineas" => [10000 => 4, 2000 => 1, 100 => 5],
    ]);
    rechazo(fn() => cerrar($s), 409);
    verificar(count(foto()["arqueos"]) === 2);
    cerrar($s, 2, "", 2);
    estado("P04 reenvío corregido", "Cerrado", 1, 4);
    $s = iniciar();
    cerrar($s);
    $antes = foto();
    rechazo(fn() => cerrar($s), 409);
    verificar(foto() === $antes && $s->resumen(4, "2026-12-16", "1") === $res);
    estado("P05", "Cerrado", 1, 2);
    $s = iniciar();
    $antes = foto();
    rechazo(fn() => cerrar($s, 3), 403);
    verificar(foto() === $antes);
    estado("P06", "En revisión", 0, 1);
    $s = iniciar();
    $antes = foto();
    $db->exec(
        "CREATE TRIGGER fallo BEFORE INSERT ON historial FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Fallo P07'",
    );
    try {
        cerrar($s);
        throw new Exception("Faltó el fallo");
    } catch (PDOException $e) {
        verificar($e->getCode() === "45000" && foto() === $antes);
    }
    $db->exec("DROP TRIGGER fallo");
    estado("P07 rollback", "En revisión", 0, 1);
    cerrar($s);
    estado("P07 reintento", "Cerrado", 1, 2);
    echo "Con límite 150 se espera aceptar 42350 con motivo y rechazar 42349.\n";
    $s = iniciar(3, 50, 150);
    cerrar($s);
    estado("423,50", "Cerrado", 1, 2);
    $s = iniciar(3, 49, 150);
    rechazo(fn() => cerrar($s), 409);
    estado("423,49", "En revisión", 0, 1);
    $s = iniciar(6);
    cerrar($s, 2, "Sobrante al dar vuelto");
    $res = $s->resumen(4, "", "")[0];
    verificar((int) $res["faltantes"] === 0 && (int) $res["sobrantes"] === 100);
    estado("Sobrante", "Cerrado", 1, 2);
} finally {
    $db->exec("DROP DATABASE $base");
}
