<?php
declare(strict_types=1);

/**
 * Persistence boundary for the Phase 4 content domains.
 * Table and column identifiers are fixed in code; request data is always bound.
 */
final class ContentRepository
{
    private const TABLES = [
        'category' => ['service_categories', ['title_fa','title_en','slug','description_fa','description_en','image','status','display_order'], false],
        'service' => ['services', ['title_fa','title_en','slug','description_fa','description_en','content_fa','content_en','icon','image','status','display_order'], true],
        'package' => ['service_packages', ['service_id','name_fa','name_en','slug','description_fa','description_en','estimated_days','revision_count','is_custom','is_featured','is_active','display_order'], false],
        'package_feature' => ['package_features', ['package_id','title_fa','title_en','is_included','display_order'], false],
        'package_price' => ['package_prices', ['package_id','currency_code','price','is_active'], false],
        'portfolio' => ['portfolio_items', ['title_fa','title_en','slug','client_id','description_fa','description_en','content_fa','content_en','cover_image','project_url','project_date','status','display_order'], true],
        'testimonial' => ['testimonials', ['client_id','person_name','company_name','job_title','content_fa','content_en','avatar','status','display_order'], false],
    ];

    public function __construct(private readonly PDO $pdo) {}

    public function create(string $entity, array $data): int
    {
        [$table, $columns] = $this->definition($entity);
        $data = array_intersect_key($data, array_flip($columns));
        if ($data === []) throw new InvalidArgumentException('No writable content fields were supplied.');
        $names = array_keys($data);
        $sql = sprintf('INSERT INTO `%s` (%s) VALUES (%s)', $table,
            implode(', ', array_map(static fn($v) => "`$v`", $names)),
            implode(', ', array_map(static fn($v) => ':' . $v, $names)));
        $statement = $this->pdo->prepare($sql);
        $statement->execute($data);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(string $entity, int $id, array $data): bool
    {
        [$table, $columns] = $this->definition($entity);
        $data = array_intersect_key($data, array_flip($columns));
        if ($data === []) throw new InvalidArgumentException('No writable content fields were supplied.');
        $assignments = [];
        foreach (array_keys($data) as $column) $assignments[] = "`$column` = :$column";
        $data['__id'] = $id;
        $where = $this->supportsSoftDelete($entity) ? ' AND deleted_at IS NULL' : '';
        $statement = $this->pdo->prepare(sprintf('UPDATE `%s` SET %s WHERE id = :__id%s', $table, implode(', ', $assignments), $where));
        $statement->execute($data);
        return $statement->rowCount() > 0 || $this->find($entity, $id) !== null;
    }

    public function find(string $entity, int $id): ?array
    {
        [$table] = $this->definition($entity);
        $where = $this->supportsSoftDelete($entity) ? ' AND deleted_at IS NULL' : '';
        $statement = $this->pdo->prepare(sprintf('SELECT * FROM `%s` WHERE id = :id%s LIMIT 1', $table, $where));
        $statement->execute(['id' => $id]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    public function delete(string $entity, int $id): bool
    {
        [$table] = $this->definition($entity);
        if ($this->supportsSoftDelete($entity)) {
            $statement = $this->pdo->prepare(sprintf('UPDATE `%s` SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL', $table));
        } elseif ($entity === 'category') {
            $statement = $this->pdo->prepare('UPDATE service_categories SET status = \'inactive\' WHERE id = :id');
        } elseif ($entity === 'package') {
            $statement = $this->pdo->prepare('UPDATE service_packages SET is_active = 0 WHERE id = :id');
        } elseif ($entity === 'testimonial') {
            $statement = $this->pdo->prepare('UPDATE testimonials SET status = \'hidden\' WHERE id = :id');
        } elseif (in_array($entity, ['package_feature','package_price'], true)) {
            $statement = $this->pdo->prepare(sprintf('DELETE FROM `%s` WHERE id = :id', $table));
        } else {
            throw new InvalidArgumentException('This content type cannot be archived.');
        }
        $statement->execute(['id' => $id]);
        return $statement->rowCount() > 0;
    }

    public function adminList(string $entity, int $page = 1, int $perPage = 20): array
    {
        [$table] = $this->definition($entity);
        $page = max(1, $page);
        $perPage = min(100, max(1, $perPage));
        $where = $this->supportsSoftDelete($entity) ? ' WHERE deleted_at IS NULL' : '';
        $count = $this->pdo->query("SELECT COUNT(*) FROM `$table`$where");
        $total = (int)$count->fetchColumn();
        $query = $this->pdo->prepare("SELECT * FROM `$table`$where ORDER BY id DESC LIMIT :limit OFFSET :offset");
        $query->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $query->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $query->execute();
        return ['data'=>$query->fetchAll(PDO::FETCH_ASSOC),'pagination'=>[
            'page'=>$page,'per_page'=>$perPage,'total'=>$total,
            'total_pages'=>$total === 0 ? 0 : (int)ceil($total / $perPage),
        ]];
    }

    public function settingsList(): array
    {
        return $this->pdo->query('SELECT id, setting_key, setting_value, value_type, group_name, is_public, updated_at FROM settings ORDER BY group_name, setting_key')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function exists(string $entity, int $id): bool
    {
        return $this->find($entity, $id) !== null;
    }

    public function currencyExists(string $code): bool
    {
        $statement = $this->pdo->prepare('SELECT 1 FROM currencies WHERE code = :code AND is_active = 1 LIMIT 1');
        $statement->execute(['code' => $code]);
        return $statement->fetchColumn() !== false;
    }

    public function relationExists(string $table, string $column, int $id): bool
    {
        $allowed = ['services' => 'id', 'service_packages' => 'id', 'clients' => 'id'];
        if (!isset($allowed[$table]) || $allowed[$table] !== $column) throw new InvalidArgumentException('Invalid relation target.');
        $statement = $this->pdo->prepare("SELECT 1 FROM `$table` WHERE `$column` = :id LIMIT 1");
        $statement->execute(['id' => $id]);
        return $statement->fetchColumn() !== false;
    }

    public function syncRelations(string $kind, int $parentId, array $ids): void
    {
        $map = [
            'category_services' => ['service_category_services', 'category_id', 'service_id'],
            'portfolio_services' => ['portfolio_item_services', 'portfolio_item_id', 'service_id'],
        ];
        if (!isset($map[$kind])) throw new InvalidArgumentException('Unsupported content relation.');
        [$table, $parentColumn, $childColumn] = $map[$kind];
        $delete = $this->pdo->prepare("DELETE FROM `$table` WHERE `$parentColumn` = :parent");
        $delete->execute(['parent' => $parentId]);
        $insert = $this->pdo->prepare("INSERT INTO `$table` (`$parentColumn`, `$childColumn`) VALUES (:parent, :child)");
        foreach ($ids as $id) $insert->execute(['parent' => $parentId, 'child' => $id]);
    }

    public function setSetting(string $key, ?string $value, string $type, string $group, bool $public): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO settings (setting_key, setting_value, value_type, group_name, is_public)
             VALUES (:setting_key, :setting_value, :value_type, :group_name, :is_public)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), value_type = VALUES(value_type),
             group_name = VALUES(group_name), is_public = VALUES(is_public)'
        );
        $statement->execute(['setting_key'=>$key,'setting_value'=>$value,'value_type'=>$type,'group_name'=>$group,'is_public'=>(int)$public]);
    }

    public function publicList(string $entity): array
    {
        $queries = [
            'categories' => 'SELECT * FROM service_categories WHERE status = \'active\' ORDER BY display_order ASC, id ASC',
            'services' => 'SELECT * FROM services WHERE status = \'published\' AND deleted_at IS NULL ORDER BY display_order ASC, id ASC',
            'packages' => 'SELECT p.*, s.title_fa AS service_title_fa, s.title_en AS service_title_en FROM service_packages p INNER JOIN services s ON s.id = p.service_id WHERE p.is_active = 1 AND s.status = \'published\' AND s.deleted_at IS NULL ORDER BY p.display_order ASC, p.id ASC',
            'portfolio' => 'SELECT * FROM portfolio_items WHERE status = \'published\' AND deleted_at IS NULL ORDER BY display_order ASC, id DESC',
            'testimonials' => 'SELECT * FROM testimonials WHERE status = \'published\' ORDER BY display_order ASC, id DESC',
            'settings' => 'SELECT setting_key, setting_value, value_type, group_name FROM settings WHERE is_public = 1 ORDER BY group_name, setting_key',
        ];
        if (!isset($queries[$entity])) throw new InvalidArgumentException('Unsupported public content collection.');
        return $this->pdo->query($queries[$entity])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function packageChildren(int $packageId): array
    {
        $visible = $this->pdo->prepare("SELECT 1 FROM service_packages p INNER JOIN services s ON s.id = p.service_id WHERE p.id = :id AND p.is_active = 1 AND s.status = 'published' AND s.deleted_at IS NULL LIMIT 1");
        $visible->execute(['id'=>$packageId]);
        if ($visible->fetchColumn() === false) throw new InvalidArgumentException('Public package was not found.');
        $features = $this->pdo->prepare('SELECT * FROM package_features WHERE package_id = :id ORDER BY display_order, id');
        $features->execute(['id'=>$packageId]);
        $prices = $this->pdo->prepare('SELECT pp.*, c.name AS currency_name, c.symbol FROM package_prices pp INNER JOIN currencies c ON c.code = pp.currency_code WHERE pp.package_id = :id AND pp.is_active = 1 AND c.is_active = 1 ORDER BY c.display_order');
        $prices->execute(['id'=>$packageId]);
        return ['features'=>$features->fetchAll(PDO::FETCH_ASSOC),'prices'=>$prices->fetchAll(PDO::FETCH_ASSOC)];
    }

    public function portfolioServices(int $portfolioId): array
    {
        $statement = $this->pdo->prepare('SELECT s.id, s.title_fa, s.title_en, s.slug FROM portfolio_item_services r INNER JOIN services s ON s.id = r.service_id WHERE r.portfolio_item_id = :id AND s.status = \'published\' AND s.deleted_at IS NULL ORDER BY s.display_order, s.id');
        $statement->execute(['id'=>$portfolioId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    private function definition(string $entity): array
    {
        if (!isset(self::TABLES[$entity])) throw new InvalidArgumentException('Unsupported content entity.');
        return self::TABLES[$entity];
    }

    private function supportsSoftDelete(string $entity): bool
    {
        return self::TABLES[$entity][2];
    }
}
