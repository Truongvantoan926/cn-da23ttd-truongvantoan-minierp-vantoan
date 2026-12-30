<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Customer extends Model
{
    protected string $table = 'customers';

    public function create(array $data): int
    {
        return (int) $this->insert($data);
    }

    public function updateBankDetails(int|string $id, array $details): int
    {
        return $this->update($id, [
            'bank_name' => $details['bank_name'],
            'bank_account' => $details['bank_account'],
            'account_holder' => $details['bank_owner'],
        ]);
    }

    public function getPaginated(int $page, int $perPage, string $search = ''): array
    {
        $search = trim($search);
        if ($search !== '') {
            $conditions = ' WHERE name LIKE :search_name';
            $parameters = [':search_name' => $search . '%'];

            return $this->paginate(
                'SELECT * FROM customers' . $conditions . ' ORDER BY id DESC',
                'SELECT COUNT(*) FROM customers' . $conditions,
                $parameters,
                $page,
                $perPage
            );
        }

        return $this->paginate(
            'SELECT * FROM customers ORDER BY id DESC',
            'SELECT COUNT(*) FROM customers',
            [],
            $page,
            $perPage
        );
    }

    public function getTopPurchasingCustomers(string $period = 'all'): array
    {
        $periodCondition = $this->periodCondition($period);
        $where = 'WHERE inventory_receipts.type = \'OUT\'';
        if ($periodCondition !== null) {
            $where .= ' AND ' . $periodCondition;
        }

        $statement = $this->db->query(
            'SELECT customers.id, customers.code, customers.name, '
            . 'COUNT(inventory_receipts.id) AS total_orders, '
            . 'SUM(inventory_receipts.total_amount) AS total_purchased '
            . 'FROM customers '
            . 'INNER JOIN inventory_receipts '
            . 'ON inventory_receipts.partner_id = customers.id '
            . 'AND inventory_receipts.type = \'OUT\' '
            . $where . ' '
            . 'GROUP BY customers.id, customers.code, customers.name '
            . 'ORDER BY total_purchased DESC, customers.name ASC '
            . 'LIMIT 5'
        );

        return $statement->fetchAll();
    }

    private function periodCondition(string $period): ?string
    {
        return match ($period) {
            'week' => 'inventory_receipts.created_at >= '
                . 'DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY) '
                . 'AND inventory_receipts.created_at <= NOW()',
            'month' => 'inventory_receipts.created_at >= '
                . 'DATE_FORMAT(CURDATE(), \'%Y-%m-01\') '
                . 'AND inventory_receipts.created_at <= NOW()',
            default => null,
        };
    }
}
