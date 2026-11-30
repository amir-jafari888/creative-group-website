<?php
declare(strict_types=1);

/**
 * Small PDO repository foundation.
 *
 * Concrete repositories must provide trusted table/column names in code.
 * User input is only ever bound as values, never interpolated as SQL syntax.
 */
abstract class BaseRepository
{
    public function __construct(protected readonly PDO $pdo)
    {
    }

    abstract protected function table(): string;

    protected function primaryKey(): string
    {
        return 'id';
    }

    /** @return list<string> Columns permitted for filtering and sorting. */
    protected function allowedColumns(): array
    {
        return [$this->primaryKey()];
    }

    public function findById(int|string $id): ?array
    {
        $table = self::identifier($this->table());
        $primaryKey = self::identifier($this->primaryKey());

        try {
            $statement = $this->pdo->prepare(
                sprintf('SELECT * FROM `%s` WHERE `%s` = :id LIMIT 1', $table, $primaryKey)
            );
            $statement->execute(['id' => $id]);
            $row = $statement->fetch();
            return $row === false ? null : $row;
        } catch (PDOException $exception) {
            throw self::databaseError('Unable to fetch database record.', $exception);
        }
    }

    public function exists(int|string $id): bool
    {
        $table = self::identifier($this->table());
        $primaryKey = self::identifier($this->primaryKey());

        try {
            $statement = $this->pdo->prepare(
                sprintf('SELECT 1 FROM `%s` WHERE `%s` = :id LIMIT 1', $table, $primaryKey)
            );
            $statement->execute(['id' => $id]);
            return $statement->fetchColumn() !== false;
        } catch (PDOException $exception) {
            throw self::databaseError('Unable to check database record.', $exception);
        }
    }

    /**
     * Equality filters only; sort and filter columns must be explicitly
     * allowlisted by the concrete repository.
     *
     * @return array{data: list<array<string, mixed>>, pagination: array{page:int, per_page:int, total:int, total_pages:int}}
     */
    public function paginate(
        array $filters = [],
        int $page = 1,
        int $perPage = 20,
        ?string $orderBy = null,
        string $direction = 'ASC'
    ): array {
        $page = max(1, $page);
        $perPage = min(100, max(1, $perPage));
        $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';

        $allowed = array_fill_keys(array_map(self::identifier(...), $this->allowedColumns()), true);
        $where = [];
        $parameters = [];

        foreach ($filters as $column => $value) {
            if (!is_string($column) || !isset($allowed[$column])) {
                throw new InvalidArgumentException('Unsupported repository filter.');
            }

            $safeColumn = self::identifier($column);
            if ($value === null) {
                $where[] = sprintf('`%s` IS NULL', $safeColumn);
            } else {
                $placeholder = 'filter_' . count($parameters);
                $where[] = sprintf('`%s` = :%s', $safeColumn, $placeholder);
                $parameters[$placeholder] = $value;
            }
        }

        $table = self::identifier($this->table());
        $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $sortColumn = $orderBy ?? $this->primaryKey();
        if (!isset($allowed[$sortColumn])) {
            throw new InvalidArgumentException('Unsupported repository sort column.');
        }

        $offset = ($page - 1) * $perPage;

        try {
            $count = $this->pdo->prepare(sprintf('SELECT COUNT(*) FROM `%s`%s', $table, $whereSql));
            $count->execute($parameters);
            $total = (int) $count->fetchColumn();

            $query = sprintf(
                'SELECT * FROM `%s`%s ORDER BY `%s` %s LIMIT :limit OFFSET :offset',
                $table,
                $whereSql,
                self::identifier($sortColumn),
                $direction
            );
            $statement = $this->pdo->prepare($query);
            foreach ($parameters as $key => $value) {
                $statement->bindValue(':' . $key, $value);
            }
            $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
            $statement->execute();

            return [
                'data' => $statement->fetchAll(),
                'pagination' => [
                    'page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                    'total_pages' => $total === 0 ? 0 : (int) ceil($total / $perPage),
                ],
            ];
        } catch (PDOException $exception) {
            throw self::databaseError('Unable to list database records.', $exception);
        }
    }

    protected static function identifier(string $identifier): string
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $identifier)) {
            throw new InvalidArgumentException('Invalid SQL identifier.');
        }

        return $identifier;
    }

    private static function databaseError(string $message, PDOException $exception): DatabaseException
    {
        error_log('[CTG][database] Query failed: ' . $exception::class);
        return new DatabaseException($message, 0, $exception);
    }
}
