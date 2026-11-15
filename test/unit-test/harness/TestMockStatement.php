<?php

declare(strict_types=1);

/**
 * In-Memory Mock Statement yang mengeksekusi query SQL pada database mock engine.
 */
class TestMockStatement extends PDOStatement
{
    private $pdo;
    private string $sql;
    private array $rows = [];
    private int $cursor = 0;
    private int $affectedRows = 0;
    private array $boundParams = [];

    public function __construct($pdo, string $sql)
    {
        $this->pdo = $pdo;
        $this->sql = $sql;
    }

    public function bindValue(string|int $param, mixed $value, int $type = PDO::PARAM_STR): bool
    {
        $this->boundParams[$param] = $value;
        return true;
    }

    public function bindParam(string|int $param, mixed &$var, int $type = PDO::PARAM_STR, int $maxLength = 0, mixed $driverOptions = null): bool
    {
        $this->boundParams[$param] = &$var;
        return true;
    }

    public function execute(?array $params = null): bool
    {
        $finalParams = ($params !== null && !empty($params)) ? $params : $this->boundParams;
        $this->rows   = $this->pdo->executePrepared($this->sql, $finalParams);
        $this->cursor = 0;
        if (!empty($this->rows) && isset($this->rows[0][0]) && is_int($this->rows[0][0])) {
            $this->affectedRows = $this->rows[0][0];
        } else {
            $this->affectedRows = count($this->rows);
        }
        return true;
    }

    public function rowCount(): int
    {
        return $this->affectedRows;
    }

    public function fetch(int $mode = PDO::FETCH_DEFAULT, int $cursorOrientation = PDO::FETCH_ORI_NEXT, int $cursorOffset = 0): mixed
    {
        if (!isset($this->rows[$this->cursor])) {
            return false;
        }
        $row = $this->rows[$this->cursor++];
        if ($mode === PDO::FETCH_COLUMN) {
            return reset($row);
        }
        return $row;
    }

    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array
    {
        if ($mode === PDO::FETCH_COLUMN) {
            return array_map(fn(array $r) => reset($r), $this->rows);
        }
        return $this->rows;
    }

    public function fetchColumn(int $column = 0): mixed
    {
        if (!isset($this->rows[$this->cursor])) {
            return false;
        }
        $row  = array_values($this->rows[$this->cursor++]);
        return $row[$column] ?? false;
    }
}

