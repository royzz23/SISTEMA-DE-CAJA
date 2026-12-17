<?php
namespace Caja;
interface RepositorioCaso
{
    function filas(string $sql, array $params = []): array;
    function ejecutar(string $sql, array $params = []): void;
    function transaccion(callable $operacion): mixed;
}
final class RepositorioPDO implements RepositorioCaso
{
    function __construct(private \PDO $db) {}
    private function consulta($sql, $params)
    {
        $q = $this->db->prepare($sql);
        $q->execute($params);
        return $q;
    }
    function filas(string $sql, array $params = []): array
    {
        $q = $this->consulta($sql, $params);
        $datos = $q->fetchAll();
        $q->closeCursor();
        return $datos;
    }
    function ejecutar(string $sql, array $params = []): void
    {
        $this->consulta($sql, $params);
    }
    function transaccion(callable $operacion): mixed
    {
        $this->db->beginTransaction();
        try {
            $res = $operacion();
            $this->db->commit();
            return $res;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
