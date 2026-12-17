<?php
if (PHP_SAPI !== "cli") {
    exit();
}
require __DIR__ . "/inicio.php";
$base = $config["base"];
if (!preg_match('/^[a-zA-Z0-9_]+$/D', $base)) {
    exit("Nombre de base inválido.\n");
}
$db = conexion(["base" => ""] + $config);
$db->exec("CREATE DATABASE IF NOT EXISTS `$base` CHARACTER SET utf8mb4");
$db->exec("USE `$base`");
if ($db->query("SHOW TABLES")->fetch()) {
    fwrite(STDERR, "La base ya contiene tablas. Usa una base vacía.\n");
    exit(1);
}
foreach (["esquema", "datos", "resumen"] as $f) {
    $db->exec(file_get_contents(__DIR__ . "/../sql/$f.sql"));
}
echo "Instalación completada en $base.\n";
