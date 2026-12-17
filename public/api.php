<?php
use Caja\{Controlador, RepositorioPDO, ServicioCaso, Fallo};
header("Content-Type: application/json; charset=utf-8");
session_start([
    "cookie_httponly" => true,
    "cookie_samesite" => "Strict",
    "use_strict_mode" => true,
]);
try {
    require __DIR__ . "/../config/inicio.php";
    $repo = new RepositorioPDO(conexion($config));
    (new Controlador($repo, new ServicioCaso($repo, $config)))->atender();
} catch (Fallo $e) {
    http_response_code($e->getCode());
    echo json_encode(["error" => $e->getMessage()]);
} catch (\Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    echo json_encode([
        "error" =>
            "No se completó la operación. Revisa la conexión y el registro del servidor.",
    ]);
}
