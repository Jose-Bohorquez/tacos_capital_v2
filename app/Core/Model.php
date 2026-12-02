<?php

abstract class Model
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /** Ejecuta $fn en transacción; si ya hay una abierta, se une a ella (la externa decide el commit). */
    protected function enTransaccion(callable $fn): mixed
    {
        $propia = !$this->db->inTransaction();
        if ($propia) { $this->db->beginTransaction(); }
        try {
            $r = $fn();
            if ($propia) { $this->db->commit(); }
            return $r;
        } catch (Throwable $e) {
            if ($propia && $this->db->inTransaction()) { $this->db->rollBack(); }
            throw $e;
        }
    }
}
