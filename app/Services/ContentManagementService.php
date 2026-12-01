<?php
declare(strict_types=1);

final class ContentManagementService
{
    private ContentRepository $content;
    private AuthorizationService $authorization;

    private const PERMISSIONS = [
        'category'=>'services.manage','service'=>'services.manage','package'=>'services.manage',
        'package_feature'=>'services.manage','package_price'=>'services.manage',
        'portfolio'=>'portfolio.manage','testimonial'=>'testimonials.manage',
    ];

    private const FIELDS = [
        'category'=>['title_fa','title_en','slug','description_fa','description_en','image','status','display_order'],
        'service'=>['title_fa','title_en','slug','description_fa','description_en','content_fa','content_en','icon','image','status','display_order'],
        'package'=>['service_id','name_fa','name_en','slug','description_fa','description_en','estimated_days','revision_count','is_custom','is_featured','is_active','display_order'],
        'package_feature'=>['package_id','title_fa','title_en','is_included','display_order'],
        'package_price'=>['package_id','currency_code','price','is_active'],
        'portfolio'=>['title_fa','title_en','slug','client_id','description_fa','description_en','content_fa','content_en','cover_image','project_url','project_date','status','display_order'],
        'testimonial'=>['client_id','person_name','company_name','job_title','content_fa','content_en','avatar','status','display_order'],
    ];

    public function __construct(private readonly PDO $pdo)
    {
        $this->content = new ContentRepository($pdo);
        $this->authorization = new AuthorizationService($pdo);
    }

    public function list(int $actorId, string $entity, int $page = 1, int $perPage = 20): array
    {
        $this->authorize($actorId, $entity);
        return $this->content->adminList($entity, $page, $perPage);
    }

    public function get(int $actorId, string $entity, int $id): array
    {
        $this->authorize($actorId, $entity);
        if ($id < 1) throw new InvalidArgumentException('Content identifier is invalid.');
        $record = $this->content->find($entity, $id);
        if ($record === null) throw new InvalidArgumentException('Content record was not found.');
        return $record;
    }

    public function listSettings(int $actorId): array
    {
        $this->authorization->assertPermission($actorId, 'settings.manage');
        return $this->content->settingsList();
    }

    public function create(int $actorId, string $entity, array $data): int
    {
        $this->authorize($actorId, $entity);
        $data = $this->validate($entity, $data, true);
        $id = $this->content->create($entity, $data);
        $this->log($actorId, 'content.created', $entity, $id);
        return $id;
    }

    public function update(int $actorId, string $entity, int $id, array $data): void
    {
        $this->authorize($actorId, $entity);
        if ($id < 1 || !$this->content->exists($entity, $id)) throw new InvalidArgumentException('Content record was not found.');
        $data = $this->validate($entity, $data, false);
        $this->content->update($entity, $id, $data);
        $this->log($actorId, 'content.updated', $entity, $id);
    }

    public function archive(int $actorId, string $entity, int $id): void
    {
        $this->authorize($actorId, $entity);
        if ($id < 1 || !$this->content->exists($entity, $id)) throw new InvalidArgumentException('Content record was not found.');
        $this->content->delete($entity, $id);
        $this->log($actorId, 'content.archived', $entity, $id);
    }

    public function syncCategoryServices(int $actorId, int $categoryId, array $serviceIds): void
    {
        $this->authorization->assertPermission($actorId, 'services.manage');
        if (!$this->content->exists('category', $categoryId)) throw new InvalidArgumentException('Category was not found.');
        $ids = $this->normalizeIds($serviceIds);
        foreach ($ids as $id) if (!$this->content->relationExists('services', 'id', $id)) throw new InvalidArgumentException('A selected service was not found.');
        $this->transaction(fn() => $this->content->syncRelations('category_services', $categoryId, $ids));
        $this->log($actorId, 'content.category_services_synced', 'category', $categoryId);
    }

    public function syncPortfolioServices(int $actorId, int $portfolioId, array $serviceIds): void
    {
        $this->authorization->assertPermission($actorId, 'portfolio.manage');
        if (!$this->content->exists('portfolio', $portfolioId)) throw new InvalidArgumentException('Portfolio item was not found.');
        $ids = $this->normalizeIds($serviceIds);
        foreach ($ids as $id) if (!$this->content->relationExists('services', 'id', $id)) throw new InvalidArgumentException('A selected service was not found.');
        $this->transaction(fn() => $this->content->syncRelations('portfolio_services', $portfolioId, $ids));
        $this->log($actorId, 'content.portfolio_services_synced', 'portfolio', $portfolioId);
    }

    public function setSetting(int $actorId, string $key, mixed $value, string $type = 'string', string $group = 'general', bool $public = false): void
    {
        $this->authorization->assertPermission($actorId, 'settings.manage');
        $key = trim($key); $group = trim($group);
        if (!preg_match('/^[a-z][a-z0-9_.-]{1,149}$/D', $key) || !preg_match('/^[a-z][a-z0-9_-]{1,99}$/D', $group)
            || !in_array($type, ['string','integer','boolean','json'], true)) throw new InvalidArgumentException('Setting metadata is invalid.');
        if ($type === 'json') $stored = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        elseif ($type === 'boolean') {
            if (!in_array($value, [true,false,0,1,'0','1'], true)) throw new InvalidArgumentException('Setting value must be boolean.');
            $stored = in_array($value, [true,1,'1'], true) ? '1' : '0';
        }
        elseif ($type === 'integer') {
            if (!is_int($value) && !(is_string($value) && preg_match('/^-?\d+$/D', $value))) throw new InvalidArgumentException('Setting value must be an integer.');
            $stored = (string)$value;
        } else {
            if (!is_scalar($value) && $value !== null) throw new InvalidArgumentException('Setting value must be scalar.');
            $stored = $value === null ? null : (string)$value;
        }
        if ($stored !== null && strlen($stored) > 100000) throw new InvalidArgumentException('Setting value is too large.');
        $this->content->setSetting($key, $stored, $type, $group, $public);
        $this->log($actorId, 'content.setting_updated', 'setting', null, ['key'=>$key]);
    }

    private function authorize(int $actorId, string $entity): void
    {
        if (!isset(self::PERMISSIONS[$entity])) throw new InvalidArgumentException('Unsupported content entity.');
        $this->authorization->assertPermission($actorId, self::PERMISSIONS[$entity]);
    }

    private function validate(string $entity, array $data, bool $creating): array
    {
        if (!isset(self::FIELDS[$entity])) throw new InvalidArgumentException('Unsupported content entity.');
        $data = array_intersect_key($data, array_flip(self::FIELDS[$entity]));
        if ($data === []) throw new InvalidArgumentException('No valid content fields were supplied.');
        foreach ($data as $key => $value) {
            if ($value === null) {
                if (in_array($key, ['title_fa','name_fa','person_name','content_fa','slug','service_id','package_id','currency_code','price'], true)) throw new InvalidArgumentException('A required content field is null.');
                continue;
            }
            if (in_array($key, ['display_order','estimated_days','revision_count','service_id','package_id','client_id'], true)) {
                if ($value === null && $key === 'client_id') continue;
                if (!is_int($value) && !(is_string($value) && ctype_digit($value))) throw new InvalidArgumentException('A numeric content field is invalid.');
                $number = (int)$value;
                if ($number < 0 || (in_array($key, ['service_id','package_id'], true) && $number < 1)) throw new InvalidArgumentException('A numeric content field is out of range.');
                $data[$key] = $number;
            } elseif (in_array($key, ['is_custom','is_featured','is_active','is_included'], true)) {
                if (!in_array($value, [0,1,'0','1',true,false], true)) throw new InvalidArgumentException('A boolean content field is invalid.');
                $data[$key] = (int)(bool)$value;
            } elseif (in_array($key, ['image','cover_image','avatar'], true)) {
                if ($value !== null && (!is_string($value) || !preg_match('#^assets/uploads/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_-][A-Za-z0-9_.-]{0,180}\\.(?:jpg|jpeg|png|webp|avif|gif)$#Di', $value) || str_contains($value, '..'))) throw new InvalidArgumentException('Media paths must point to the managed uploads directory.');
            } elseif ($key === 'project_url') {
                if ($value !== null && (!is_string($value) || filter_var($value, FILTER_VALIDATE_URL) === false || !in_array(parse_url($value, PHP_URL_SCHEME), ['http','https'], true))) throw new InvalidArgumentException('Project URL must use HTTP or HTTPS.');
            } elseif ($key === 'project_date') {
                if ($value !== null) {
                    $date = is_string($value) ? DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;
                    $errors = DateTimeImmutable::getLastErrors();
                    if ($date === false || $date->format('Y-m-d') !== $value || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) throw new InvalidArgumentException('Project date is invalid.');
                }
            } elseif ($key === 'price') {
                if (!is_numeric($value) || (float)$value < 0 || !preg_match('/^\d{1,15}(\.\d{1,4})?$/D', (string)$value)) throw new InvalidArgumentException('Package price is invalid.');
            } elseif ($key === 'currency_code') {
                if (!is_string($value) || !preg_match('/^[A-Z]{3}$/D', $value)) throw new InvalidArgumentException('Currency code is invalid.');
            } elseif (is_string($value)) {
                $value = trim($value);
                if ($value === '' && in_array($key, ['title_fa','name_fa','person_name','content_fa','slug'], true)) throw new InvalidArgumentException('A required content field is empty.');
                $max = str_contains($key, 'content_') ? 100000 : (str_contains($key, 'description_') ? 20000 : 255);
                if ((preg_match_all('/./us', $value) ?: 0) > $max) throw new InvalidArgumentException('A content field exceeds its maximum length.');
                if ($key === 'slug' && !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $value)) throw new InvalidArgumentException('Slug format is invalid.');
                if ($key === 'status') {
                    $allowedStatuses = match ($entity) {
                        'category' => ['active','inactive'],
                        'service','portfolio','testimonial' => ['draft','published','archived','hidden'],
                        default => [],
                    };
                    if (!in_array($value, $allowedStatuses, true)) throw new InvalidArgumentException('Content status is invalid for this entity.');
                }
                $data[$key] = $value;
            } else {
                throw new InvalidArgumentException('A content field has an invalid type.');
            }
        }
        if ($creating) {
            $required = match($entity) {
                'category','service' => ['title_fa','slug'],
                'package' => ['service_id','name_fa','slug'],
                'package_feature' => ['package_id','title_fa'],
                'package_price' => ['package_id','currency_code','price'],
                'portfolio' => ['title_fa','slug'],
                'testimonial' => ['person_name','content_fa'],
            };
            foreach ($required as $field) if (!array_key_exists($field, $data)) throw new InvalidArgumentException('Required content fields are missing.');
        }
        if (isset($data['service_id']) && !$this->content->relationExists('services','id',(int)$data['service_id'])) throw new InvalidArgumentException('Selected service was not found.');
        if (isset($data['package_id']) && !$this->content->relationExists('service_packages','id',(int)$data['package_id'])) throw new InvalidArgumentException('Selected package was not found.');
        if (isset($data['client_id']) && $data['client_id'] !== null && !$this->content->relationExists('clients','id',(int)$data['client_id'])) throw new InvalidArgumentException('Selected client was not found.');
        if (isset($data['currency_code']) && !$this->content->currencyExists((string)$data['currency_code'])) throw new InvalidArgumentException('Selected currency is not active or does not exist.');
        return $data;
    }

    private function transaction(callable $callback): mixed
    {
        $level = $this->pdo->inTransaction();
        if ($level) throw new LogicException('Nested CMS transactions are not supported by this service.');
        $this->pdo->beginTransaction();
        try { $result = $callback(); $this->pdo->commit(); return $result; }
        catch (Throwable $exception) { if ($this->pdo->inTransaction()) $this->pdo->rollBack(); throw $exception; }
    }

    private function normalizeIds(array $ids): array
    {
        $normalized = [];
        foreach ($ids as $id) {
            if (!is_int($id) && !(is_string($id) && ctype_digit($id))) throw new InvalidArgumentException('Relation identifiers are invalid.');
            $id = (int)$id;
            if ($id < 1) throw new InvalidArgumentException('Relation identifiers are invalid.');
            $normalized[$id] = $id;
        }
        return array_values($normalized);
    }

    private function log(int $actorId, string $action, string $entity, ?int $id, array $metadata = []): void
    {
        ActivityLogService::record($actorId, $action, 'CMS content operation', $metadata, $entity, $id);
    }
}
