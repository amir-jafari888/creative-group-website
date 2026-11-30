<?php
declare(strict_types=1);

final class PublicContentService
{
    private ContentRepository $content;
    private readonly PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->content = new ContentRepository($pdo);
    }

    public function services(): array { return $this->content->publicList('services'); }
    public function currencies(): array
    {
        return $this->pdo->query('SELECT code,name,symbol,decimal_places FROM currencies WHERE is_active=1 ORDER BY display_order,code')->fetchAll(PDO::FETCH_ASSOC);
    }
    public function categories(): array { return $this->content->publicList('categories'); }
    public function packages(): array
    {
        $packages = $this->content->publicList('packages');
        foreach ($packages as &$package) $package['details'] = $this->content->packageChildren((int)$package['id']);
        unset($package);
        return $packages;
    }
    public function portfolio(): array
    {
        $items = $this->content->publicList('portfolio');
        foreach ($items as &$item) $item['services'] = $this->content->portfolioServices((int)$item['id']);
        unset($item);
        return $items;
    }
    public function testimonials(): array { return $this->content->publicList('testimonials'); }
    public function settings(): array
    {
        $settings = [];
        foreach ($this->content->publicList('settings') as $row) {
            $value = $row['setting_value'];
            if ($row['value_type'] === 'json') {
                try { $value = json_decode((string)$value, true, 512, JSON_THROW_ON_ERROR); }
                catch (JsonException) { $value = null; }
            } elseif ($row['value_type'] === 'integer') $value = (int)$value;
            elseif ($row['value_type'] === 'boolean') $value = $value === '1';
            $settings[$row['setting_key']] = $value;
        }
        return $settings;
    }
    public function packageDetails(int $packageId): array
    {
        if ($packageId < 1) throw new InvalidArgumentException('Package identifier is invalid.');
        return $this->content->packageChildren($packageId);
    }
}
