<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Product extends Model
{
    protected string $table = 'products';

    private static ?array $imageAttributionsCache = null;

    public function getAllWithCategory(): array
    {
        $statement = $this->db->query(
            'SELECT products.*, categories.name AS category_name '
            . 'FROM products '
            . 'LEFT JOIN categories ON categories.id = products.category_id '
            . 'ORDER BY products.name ASC, products.id ASC'
        );

        return $statement->fetchAll();
    }

    public function search(string $keyword): array
    {
        $keyword = trim($keyword);
        $statement = $this->db->prepare(
            'SELECT products.*, categories.name AS category_name '
            . 'FROM products '
            . 'LEFT JOIN categories ON categories.id = products.category_id '
            . 'WHERE products.name LIKE :name_prefix '
            . 'ORDER BY products.name ASC, products.id ASC'
        );
        $statement->execute(['name_prefix' => $keyword . '%']);

        return $statement->fetchAll();
    }

    public function getPaginatedWithCategory(string $keyword, int $page, int $perPage): array
    {
        $keyword = trim($keyword);
        $where = $keyword === ''
            ? ''
            : ' WHERE products.name LIKE :name_prefix';
        $parameters = $keyword === ''
            ? []
            : [':name_prefix' => $keyword . '%'];
        $from = ' FROM products '
            . 'LEFT JOIN categories ON categories.id = products.category_id';

        return $this->paginate(
            'SELECT products.*, categories.name AS category_name'
                . $from . $where
                . ' ORDER BY products.name ASC, products.id ASC',
            'SELECT COUNT(*)' . $from . $where,
            $parameters,
            $page,
            $perPage
        );
    }

    public function findByIdWithCategory(int|string $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT products.*, categories.name AS category_name '
            . 'FROM products '
            . 'LEFT JOIN categories ON categories.id = products.category_id '
            . 'WHERE products.id = :id '
            . 'LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $product = $statement->fetch();

        return $product === false ? null : $product;
    }

    public function getImages(array $product): array
    {
        $baseUrl = rtrim(defined('BASE_URL') ? BASE_URL : '', '/');
        $placeholder = $baseUrl . '/assets/images/product-placeholder.svg';
        $images = [];

        foreach (['image_1', 'image_2', 'image_3', 'image_4'] as $field) {
            $path = trim((string) ($product[$field] ?? ''));
            if ($path === '') {
                $images[] = $placeholder;
                continue;
            }

            if (preg_match('/\Ahttps?:\/\//i', $path) === 1) {
                $images[] = $path;
                continue;
            }

            $path = ltrim(str_replace('\\', '/', $path), '/');
            if (
                !str_starts_with($path, 'uploads/')
                || preg_match('~(?:\A|/)\.\.(?:/|\z)~', $path) === 1
            ) {
                $images[] = $placeholder;
                continue;
            }

            $images[] = $baseUrl . '/' . $path;
        }

        return $images;
    }

    public function getImageAttributions(array $product): array
    {
        if (self::$imageAttributionsCache === null) {
            $attributionPath = dirname(__DIR__, 2)
                . DIRECTORY_SEPARATOR . 'public'
                . DIRECTORY_SEPARATOR . 'uploads'
                . DIRECTORY_SEPARATOR . 'products'
                . DIRECTORY_SEPARATOR . 'credits.json';
            if (!is_file($attributionPath)) {
                self::$imageAttributionsCache = [];
            } else {
                $contents = file_get_contents($attributionPath);
                if (!is_string($contents)) {
                    throw new \RuntimeException('Không thể đọc thông tin ghi công ảnh sản phẩm.');
                }

                try {
                    $decoded = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
                } catch (\JsonException $exception) {
                    throw new \RuntimeException('Thông tin ghi công ảnh sản phẩm không hợp lệ.', 0, $exception);
                }
                if (!is_array($decoded)) {
                    throw new \RuntimeException('Thông tin ghi công ảnh sản phẩm không hợp lệ.');
                }
                self::$imageAttributionsCache = $decoded;
            }
        }

        $sku = (string) ($product['sku'] ?? '');
        $productAttributions = self::$imageAttributionsCache[$sku] ?? [];
        if (!is_array($productAttributions)) {
            return [];
        }

        $attributions = [];
        foreach (['image_1', 'image_2', 'image_3', 'image_4'] as $field) {
            $attribution = $productAttributions[$field] ?? null;
            if (
                is_array($attribution)
                && isset($attribution['path'], $product[$field])
                && (string) $attribution['path'] === (string) $product[$field]
            ) {
                $attributions[] = $attribution;
            }
        }

        return $attributions;
    }

    public function getByCategoryId(int|string $categoryId): array
    {
        $statement = $this->db->prepare(
            'SELECT * FROM products '
            . 'WHERE category_id = :category_id '
            . 'ORDER BY name ASC, id ASC'
        );
        $statement->execute(['category_id' => $categoryId]);

        return $statement->fetchAll();
    }

    public function getPaginatedByCategoryId(
        int|string $categoryId,
        int $page,
        int $perPage
    ): array {
        return $this->paginate(
            'SELECT * FROM products '
                . 'WHERE category_id = :category_id '
                . 'ORDER BY name ASC, id ASC',
            'SELECT COUNT(*) FROM products WHERE category_id = :category_id',
            [':category_id' => $categoryId],
            $page,
            $perPage
        );
    }

    public function getLowStockProducts(): array
    {
        $statement = $this->db->query(
            'SELECT products.*, categories.name AS category_name '
            . 'FROM products '
            . 'LEFT JOIN categories ON categories.id = products.category_id '
            . 'WHERE products.stock_qty <= products.min_stock '
            . 'ORDER BY products.stock_qty ASC, products.name ASC, products.id ASC'
        );

        return $statement->fetchAll();
    }
}
