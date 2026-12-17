<?php
namespace Caja;
class Fallo extends \RuntimeException {}
final class ServicioCaso
{
    const VALORES = [
        20000,
        10000,
        5000,
        2000,
        1000,
        500,
        200,
        100,
        50,
        20,
        10,
        5,
        1,
    ];
    function __construct(private RepositorioCaso $r, private array $config) {}
    function cuenta(int $id): array
    {
        $nombre =
            $this->r->filas("SELECT nombre FROM cuentas WHERE id=?", [$id])[0][
                "nombre"
            ] ?? null;
        if (!$nombre) {
            throw new Fallo("Inicia sesión.", 401);
        }
        $permisos = $this->r->filas(
            "SELECT p.tienda,s.nombre,p.rol FROM permisos p JOIN tiendas s ON s.id=p.tienda WHERE cuenta=?",
            [$id],
        );
        $turnos = $this->r->filas(
            "SELECT t.codigo FROM turnos t JOIN permisos p ON p.tienda=t.tienda WHERE p.cuenta=? AND (p.rol='Jefe de tienda' OR (p.rol='Cajero' AND t.cajero=p.cuenta)) ORDER BY t.fecha DESC,t.codigo",
            [$id],
        );
        return compact("nombre", "permisos", "turnos");
    }
    private function autorizar(
        int $id,
        string $codigo,
        string $accion,
        bool $bloquear = false,
    ): array {
        $sql = 'SELECT t.*,p.rol,s.nombre tiendaNombre,c.nombre cajeroNombre FROM turnos t
    JOIN tiendas s ON s.id=t.tienda JOIN cuentas c ON c.id=t.cajero
    JOIN permisos p ON p.tienda=t.tienda AND p.cuenta=? WHERE t.codigo=?';
        $t =
            $this->r->filas($sql . ($bloquear ? " FOR UPDATE" : ""), [
                $id,
                $codigo,
            ])[0] ?? null;
        $jefe = $t && $t["rol"] === "Jefe de tienda" && $id !== $t["cajero"];
        $propio = $t && $t["rol"] === "Cajero" && $id === $t["cajero"];
        if (
            !match ($accion) {
                "ver" => $propio || $jefe,
                "enviar" => $propio,
                "cerrar", "devolver" => $jefe,
                default => false,
            }
        ) {
            throw new Fallo("Sin permiso para este turno.", 403);
        }
        return $t;
    }
    private function calcular(array $t, bool $bloquear): array
    {
        $codigo = $t["codigo"];
        $lock = $bloquear ? " FOR UPDATE" : "";
        $mov = $this->r->filas(
            "SELECT * FROM movimientos WHERE turno=? ORDER BY serie,numero" .
                $lock,
            [$codigo],
        );
        $esperado = $t["fondo"];
        $ventas = ["Efectivo" => 0, "Tarjeta" => 0, "Digital" => 0];
        foreach ($mov as $m) {
            $venta = $m["tipo"] === "Venta";
            if ($venta) {
                $ventas[$m["medio"]] += $m["importe"];
            }
            if ($m["medio"] === "Efectivo") {
                $esperado += ($venta ? 1 : -1) * $m["importe"];
            }
        }
        $arqueos = $this->r->filas(
            "SELECT * FROM arqueos WHERE turno=? ORDER BY version DESC" . $lock,
            [$codigo],
        );
        foreach ($arqueos as &$a) {
            $a["lineas"] = $this->r->filas(
                "SELECT valor,cantidad FROM lineas WHERE turno=? AND version=? ORDER BY valor DESC" .
                    $lock,
                [$codigo, $a["version"]],
            );
            $suma = 0;
            foreach ($a["lineas"] as $l) {
                $suma += $l["valor"] * $l["cantidad"];
            }
            if ($suma !== $a["contado"]) {
                throw new Fallo("Desglose inconsistente.", 409);
            }
        }
        $contado =
            $t["estado"] === "Abierto" ? null : $arqueos[0]["contado"] ?? null;
        $diferencia = $contado === null ? null : $contado - $esperado;
        return compact(
            "mov",
            "esperado",
            "ventas",
            "arqueos",
            "contado",
            "diferencia",
        );
    }
    function detalle(int $id, string $codigo): array
    {
        return $this->r->transaccion(function () use ($id, $codigo) {
            $t = $this->autorizar($id, $codigo, "ver");
            $historial = $this->r->filas(
                "SELECT h.*,c.nombre FROM historial h JOIN cuentas c ON c.id=h.actor WHERE turno=? ORDER BY h.id DESC",
                [$codigo],
            );
            $cierre =
                $this->r->filas("SELECT * FROM cierres WHERE turno=?", [
                    $codigo,
                ])[0] ?? null;
            return $t +
                $this->calcular($t, false) +
                compact("historial", "cierre") + [
                    "valores" => self::VALORES,
                    "limite" => $this->config["limite"],
                ];
        });
    }
    function operar(int $id, array $datos): void
    {
        $codigo = $datos["codigo"] ?? "";
        $accion = $datos["accion"] ?? "";
        $this->autorizar($id, $codigo, $accion);
        $this->r->transaccion(function () use ($id, $datos, $codigo, $accion) {
            $t = $this->autorizar($id, $codigo, $accion, true);
            $v = $t["version"];
            $ahora = $this->config["reloj"] ?? date("Y-m-d H:i:s");
            if (
                ($datos["version"] ?? null) !== $v ||
                $t["estado"] !==
                    ($accion === "enviar" ? "Abierto" : "En revisión")
            ) {
                throw new Fallo(
                    "El turno cambió. Actualiza para consultar la versión vigente.",
                    409,
                );
            }
            $motivo = trim($datos["motivo"] ?? "");
            if (mb_strlen($motivo) > 500) {
                throw new Fallo("Máximo 500 caracteres.", 422);
            }
            if ($accion === "enviar") {
                $lineas = $datos["lineas"] ?? null;
                if (!is_array($lineas) || !$lineas) {
                    throw new Fallo("Falta el conteo.", 422);
                }
                $total = 0;
                foreach ($lineas as $valor => $cantidad) {
                    if (
                        !in_array($valor, self::VALORES, true) ||
                        !is_int($cantidad) ||
                        $cantidad < 0 ||
                        $cantidad > 9999
                    ) {
                        throw new Fallo(
                            "Cantidad o denominación inválida.",
                            422,
                        );
                    }
                    $total += $valor * $cantidad;
                }
                ++$v;
                $this->r->ejecutar("INSERT INTO arqueos VALUES(?,?,?,?)", [
                    $codigo,
                    $v,
                    $total,
                    $ahora,
                ]);
                foreach ($lineas as $valor => $cantidad) {
                    if ($cantidad) {
                        $this->r->ejecutar(
                            "INSERT INTO lineas VALUES(?,?,?,?)",
                            [$codigo, $v, $valor, $cantidad],
                        );
                    }
                }
                $estado = "En revisión";
                $evento = "Envío";
                $motivo = "";
            } elseif ($accion === "devolver") {
                if ($motivo === "") {
                    throw new Fallo(
                        "Indica por qué solicitas otro conteo.",
                        409,
                    );
                }
                $estado = "Abierto";
                $evento = "Devolución";
            } else {
                $res = $this->calcular($t, true);
                $dif = $res["diferencia"];
                if ($dif === null || $res["arqueos"][0]["version"] !== $v) {
                    throw new Fallo("No hay arqueo vigente.", 409);
                }
                if (abs($dif) > $this->config["limite"]) {
                    throw new Fallo(
                        "Fuera de tolerancia. Devuelve el conteo.",
                        409,
                    );
                }
                if ($dif !== 0 && $motivo === "") {
                    throw new Fallo("Explica la diferencia para cerrar.", 409);
                }
                $resultado = $dif === 0 ? "Cuadrado" : "Cerrado con diferencia";
                $this->r->ejecutar(
                    "INSERT INTO cierres VALUES(?,?,?,?,?,?,?,?)",
                    [
                        $codigo,
                        $v,
                        $res["esperado"],
                        $dif,
                        $resultado,
                        $motivo,
                        $id,
                        $ahora,
                    ],
                );
                $estado = "Cerrado";
                $evento = "Cierre";
            }
            $this->r->ejecutar(
                "UPDATE turnos SET estado=?,version=? WHERE codigo=?",
                [$estado, $v, $codigo],
            );
            $this->r->ejecutar(
                "INSERT INTO historial(turno,version,accion,motivo,actor,instante) VALUES(?,?,?,?,?,?)",
                [$codigo, $v, $evento, $motivo, $id, $ahora],
            );
        });
    }
    function resumen(int $id, string $fecha, string $tienda): array
    {
        $ambitos = $this->r->filas(
            "SELECT tienda FROM permisos WHERE cuenta=? AND rol='Auditoría'",
            [$id],
        );
        if (
            !$ambitos ||
            ($tienda !== "" &&
                !in_array(
                    $tienda,
                    array_map("strval", array_column($ambitos, "tienda")),
                    true,
                ))
        ) {
            throw new Fallo("Tienda fuera de tu ámbito.", 403);
        }
        if (
            $fecha !== "" &&
            (!preg_match('/^\d{4}-\d\d-\d\d$/D', $fecha) ||
                date("Y-m-d", strtotime($fecha) ?: 0) !== $fecha)
        ) {
            throw new Fallo("Fecha inválida.", 422);
        }
        return $this->r->filas("CALL resumen(?,?,?)", [
            $id,
            $fecha ?: null,
            $tienda ?: null,
        ]);
    }
}
