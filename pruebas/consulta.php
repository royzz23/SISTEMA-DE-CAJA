<?php
require __DIR__ . "/../config/inicio.php";
$c = $config;
$db = new mysqli(
    $c["host"],
    $c["usuario"],
    $c["clave"],
    $c["base"],
    $c["puerto"],
);
$db->set_charset("utf8mb4");
$db->begin_transaction(MYSQLI_TRANS_START_READ_ONLY);
$q = $db->prepare('SELECT t.codigo,t.estado,t.version,a.contado,c.esperado,c.diferencia,c.resultado,
 (SELECT COUNT(*) FROM historial WHERE turno=t.codigo AND accion="Cierre") AS controles
 FROM turnos t LEFT JOIN arqueos a ON a.turno=t.codigo AND a.version=t.version
 LEFT JOIN cierres c ON c.turno=t.codigo WHERE t.codigo=?');
$q->execute([$argv[1] ?? "T-16"]);
print_r($q->get_result()->fetch_assoc());
$db->rollback();
