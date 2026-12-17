<?php
namespace Caja;
final class Controlador
{
    function __construct(
        private RepositorioCaso $repo,
        private ServicioCaso $servicio,
    ) {}
    function atender(): void
    {
        $id = $_SESSION["id"] ?? 0;
        $token = $_SESSION["token"] ??= bin2hex(random_bytes(24));
        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            if (!hash_equals($token, $_SERVER["HTTP_X_CSRF"] ?? "")) {
                throw new Fallo("Sesión vencida. Recarga la página.", 403);
            }
            $datos = json_decode(file_get_contents("php://input"), true);
            if (!is_array($datos)) {
                throw new Fallo("Solicitud inválida.", 400);
            }
            $destino = "sesion";
            switch ($datos["accion"] ?? "") {
                case "entrar":
                    $cuenta =
                        $this->repo->filas(
                            "SELECT id,clave FROM cuentas WHERE usuario=?",
                            [$datos["usuario"] ?? ""],
                        )[0] ?? null;
                    if (
                        !$cuenta ||
                        !password_verify(
                            $datos["clave"] ?? "",
                            $cuenta["clave"],
                        )
                    ) {
                        throw new Fallo(
                            "Usuario o contraseña incorrectos.",
                            401,
                        );
                    }
                    session_regenerate_id(true);
                    $_SESSION = ["id" => $cuenta["id"]];
                    break;
                case "salir":
                    $_SESSION = [];
                    session_destroy();
                    break;
                default:
                    if (!$id) {
                        throw new Fallo("Inicia sesión.", 401);
                    }
                    $this->servicio->operar($id, $datos);
                    $destino =
                        "detalle&codigo=" . rawurlencode($datos["codigo"]);
            }
            header("Location: api.php?q=" . $destino, true, 303);
            return;
        }
        if ($_SERVER["REQUEST_METHOD"] !== "GET") {
            throw new Fallo("Método inválido.", 405);
        }
        $q = $_GET["q"] ?? "sesion";
        if ($q === "sesion") {
            echo json_encode([
                "token" => $token,
                "cuenta" => $id ? $this->servicio->cuenta($id) : null,
            ]);
            return;
        }
        if (!$id) {
            throw new Fallo("Inicia sesión.", 401);
        }
        if ($q === "detalle") {
            echo json_encode(
                $this->servicio->detalle($id, $_GET["codigo"] ?? ""),
            );
            return;
        }
        if (in_array($q, ["resumen", "csv"], true)) {
            $filas = $this->servicio->resumen(
                $id,
                $_GET["fecha"] ?? "",
                $_GET["tienda"] ?? "",
            );
            ($q === "csv" ? new ReporteCsv() : new ReporteVista())->render(
                $filas,
            );
            return;
        }
        throw new Fallo("Consulta desconocida.", 404);
    }
}
