<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Category extends Model
{
    protected string $table = 'categories';

    public function create(array $data): int
    {
        return (int) $this->insert($data);
    }

    public function search(string $keyword): array
    {
        $keyword = trim($keyword);
        $statement = $this->db->prepare(
            'SELECT categories.*, '
            . '(SELECT COUNT(*) FROM products WHERE products.category_id = categories.id) AS product_count '
            . 'FROM categories '
            . 'WHERE categories.name LIKE :prefix '
            . 'ORDER BY categories.id ASC'
        );
        $statement->execute(['prefix' => $keyword . '%']);

        return $statement->fetchAll();
    }

    public function getPaginated(string $keyword, int $page, int $perPage): array
    {
        $keyword = trim($keyword);
        $where = $keyword === '' ? '' : ' WHERE name LIKE :prefix';
        $parameters = $keyword === '' ? [] : [':prefix' => $keyword . '%'];

        return $this->paginate(
            'SELECT categories.*, '
                . '(SELECT COUNT(*) FROM products WHERE products.category_id = categories.id) AS product_count '
                . 'FROM categories' . $where . ' ORDER BY categories.id ASC',
            'SELECT COUNT(*) FROM categories' . $where,
            $parameters,
            $page,
            $perPage
        );
    }
}
