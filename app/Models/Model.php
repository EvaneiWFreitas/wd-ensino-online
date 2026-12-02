<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

/**
 * Modelo base com CRUD seguro (sempre com prepared statements).
 * As tabelas e colunas vêm de código, nunca diretamente do usuário.
 */
class Model
{
    protected string $table = '';
    protected string $primaryKey = 'id';
    protected array $fillable = [];
    protected PDO $db;

    public function __construct(?PDO $db = null, ?string $table = null)
    {
        $this->db = $db ?? db();
        if ($table !== null) {
            if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $table)) {
                throw new \InvalidArgumentException('Nome de tabela inválido.');
            }
            $this->table = $table;
        }
    }

    public static function on(string $table): self
    {
        return new self(null, $table);
    }

    public function table(): string
    {
        return $this->table;
    }

    public function all(string $order = 'id DESC'): array
    {
        return $this->db->query("SELECT * FROM {$this->table} ORDER BY {$this->safeOrder($order)}")->fetchAll();
    }

    public function find(int|string $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE {$this->primaryKey} = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function where(array $conditions, string $order = 'id DESC', ?int $limit = null): array
    {
        [$sql, $params] = $this->buildWhere($conditions);
        $limitSql = $limit !== null ? ' LIMIT ' . max(1, $limit) : '';
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} {$sql} ORDER BY {$this->safeOrder($order)}{$limitSql}");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function first(array $conditions): ?array
    {
        $rows = $this->where($conditions, 'id DESC', 1);
        return $rows[0] ?? null;
    }

    public function create(array $data): int
    {
        $data = $this->filter($data);
        if ($data === []) {
            throw new \InvalidArgumentException('Nenhum campo válido para inserção.');
        }
        $columns = array_keys($data);
        $marks = array_fill(0, count($columns), '?');
        $stmt = $this->db->prepare(
            'INSERT INTO ' . $this->table . ' (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $marks) . ')'
        );
        $stmt->execute(array_values($data));
        return (int) $this->db->lastInsertId();
    }

    public function update(int|string $id, array $data): bool
    {
        $data = $this->filter($data);
        if ($data === []) {
            return false;
        }
        $sets = [];
        foreach (array_keys($data) as $column) {
            $sets[] = "{$column} = ?";
        }
        $params = array_values($data);
        $params[] = $id;
        $stmt = $this->db->prepare(
            'UPDATE ' . $this->table . ' SET ' . implode(', ', $sets) . " WHERE {$this->primaryKey} = ?"
        );
        return $stmt->execute($params);
    }

    public function delete(int|string $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE {$this->primaryKey} = ?");
        return $stmt->execute([$id]);
    }

    public function count(array $conditions = []): int
    {
        [$sql, $params] = $this->buildWhere($conditions);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM {$this->table} {$sql}");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function paginate(array $conditions = [], int $page = 1, int $perPage = 15, string $order = 'id DESC'): array
    {
        $info = paginateInfo($this->count($conditions), $page, $perPage);
        [$sql, $params] = $this->buildWhere($conditions);
        $stmt = $this->db->prepare(
            "SELECT * FROM {$this->table} {$sql} ORDER BY {$this->safeOrder($order)} LIMIT {$info['perPage']} OFFSET {$info['offset']}"
        );
        $stmt->execute($params);
        $info['rows'] = $stmt->fetchAll();
        return $info;
    }

    public function raw(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function rawOne(string $sql, array $params = []): ?array
    {
        $rows = $this->raw($sql, $params);
        return $rows[0] ?? null;
    }

    protected function filter(array $data): array
    {
        $allowed = $this->fillable;
        if ($allowed === []) {
            return $data;
        }
        $result = [];
        foreach ($data as $key => $value) {
            if (in_array($key, $allowed, true)) {
                $result[$key] = $value;
            }
        }
        return $result;
    }

    private function buildWhere(array $conditions): array
    {
        if ($conditions === []) {
            return ['', []];
        }
        $parts = [];
        $params = [];
        foreach ($conditions as $column => $value) {
            if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', (string) $column)) {
                continue;
            }
            if (is_array($value)) {
                $marks = array_fill(0, count($value), '?');
                $parts[] = "{$column} IN (" . implode(', ', $marks) . ')';
                $params = array_merge($params, $value);
            } elseif ($value === null) {
                $parts[] = "{$column} IS NULL";
            } else {
                $parts[] = "{$column} = ?";
                $params[] = $value;
            }
        }
        return [$parts === [] ? '' : 'WHERE ' . implode(' AND ', $parts), $params];
    }

    private function safeOrder(string $order): string
    {
        $parts = explode(' ', trim($order));
        $column = preg_replace('/[^a-zA-Z0-9_.,]/', '', $parts[0] ?? 'id') ?: 'id';
        $direction = strtoupper($parts[1] ?? 'DESC');
        return $column . ' ' . ($direction === 'ASC' ? 'ASC' : 'DESC');
    }
}
