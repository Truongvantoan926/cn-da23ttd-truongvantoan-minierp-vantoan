<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use InvalidArgumentException;
use PDO;
use PDOStatement;

final class Transaction extends Model
{
    public const TYPE_INCOME = 'income';
    public const TYPE_EXPENSE = 'expense';

    protected string $table = 'transactions';

    public function getSummary(array $filters = []): array
    {
        [$where, $parameters] = $this->filterConditions($filters);
        $statement = $this->db->prepare(
            "SELECT
                COALESCE(SUM(CASE WHEN type = :summary_income THEN amount ELSE 0 END), 0) AS total_income,
                COALESCE(SUM(CASE WHEN type = :summary_expense THEN amount ELSE 0 END), 0) AS total_expense,
                COALESCE(SUM(CASE
                    WHEN type = :balance_income THEN amount
                    WHEN type = :balance_expense THEN -amount
                    ELSE 0
                END), 0) AS balance
             FROM transactions"
            . $where
        );
        $parameters[':summary_income'] = self::TYPE_INCOME;
        $parameters[':summary_expense'] = self::TYPE_EXPENSE;
        $parameters[':balance_income'] = self::TYPE_INCOME;
        $parameters[':balance_expense'] = self::TYPE_EXPENSE;
        $this->executeWithParameters($statement, $parameters);

        return $statement->fetch();
    }

    public function getAllWithUser(array $filters = []): array
    {
        [$where, $parameters] = $this->filterConditions($filters);
        $statement = $this->db->prepare(
            'SELECT transactions.*, '
            . 'COALESCE(NULLIF(employees.full_name, \'\'), users.username) AS created_by_name '
            . 'FROM transactions '
            . 'LEFT JOIN users ON users.id = transactions.created_by '
            . 'LEFT JOIN employees ON employees.id = users.employee_id '
            . $where
            . ' ORDER BY transactions.trans_date DESC, transactions.id DESC'
        );
        $this->executeWithParameters($statement, $parameters);

        return $statement->fetchAll();
    }

    public function getPaginatedWithUser(int $page, int $perPage, array $filters = []): array
    {
        $from = ' FROM transactions '
            . 'LEFT JOIN users ON users.id = transactions.created_by '
            . 'LEFT JOIN employees ON employees.id = users.employee_id';
        [$where, $parameters] = $this->filterConditions($filters);

        return $this->paginate(
            'SELECT transactions.*, '
                . 'COALESCE(NULLIF(employees.full_name, \'\'), users.username) AS created_by_name'
                . $from
                . $where
                . ' ORDER BY transactions.trans_date DESC, transactions.id DESC',
            'SELECT COUNT(*)' . $from . $where,
            $parameters,
            $page,
            $perPage
        );
    }

    public function getByIdWithDetails(int|string $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT transactions.*, '
            . 'COALESCE(NULLIF(employees.full_name, \'\'), users.username) AS created_by_name '
            . 'FROM transactions '
            . 'LEFT JOIN users ON users.id = transactions.created_by '
            . 'LEFT JOIN employees ON employees.id = users.employee_id '
            . 'WHERE transactions.id = :id LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $transaction = $statement->fetch();
        if ($transaction === false) {
            return null;
        }

        $receipt = $this->findLinkedReceipt($transaction);
        if ($receipt !== null) {
            $receipt['items'] = $this->getReceiptItems((int) $receipt['id']);
        }

        $transaction['receipt'] = $receipt;

        return $transaction;
    }

    public function getDayDetails(string $date): array
    {
        return [
            'transactions' => $this->getTransactionsForDate($date),
            'receipts' => $this->getReceiptsForDate($date),
        ];
    }

    public function getDailyTotals(array $filters = []): array
    {
        [$where, $parameters] = $this->filterConditions($filters);
        $statement = $this->db->prepare(
            'SELECT trans_date, '
                . 'COALESCE(SUM(CASE WHEN type = :summary_income THEN amount ELSE 0 END), 0) AS total_income, '
                . 'COALESCE(SUM(CASE WHEN type = :summary_expense THEN amount ELSE 0 END), 0) AS total_expense '
                . 'FROM transactions'
            . $where
            . ' GROUP BY trans_date ORDER BY trans_date DESC'
        );
        $parameters[':summary_income'] = self::TYPE_INCOME;
        $parameters[':summary_expense'] = self::TYPE_EXPENSE;
        $this->executeWithParameters($statement, $parameters);

        $totals = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $totals[(string) $row['trans_date']] = $row;
        }

        return $totals;
    }

    public function getAvailableYears(): array
    {
        $statement = $this->db->query(
            'SELECT DISTINCT YEAR(trans_date) AS transaction_year '
            . 'FROM transactions ORDER BY transaction_year DESC'
        );
        $years = array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
        $currentYear = (int) date('Y');
        if (!in_array($currentYear, $years, true)) {
            $years[] = $currentYear;
            rsort($years, SORT_NUMERIC);
        }

        return $years;
    }

    private function findLinkedReceipt(array $transaction): ?array
    {
        if (
            $transaction['ref_type'] === 'inventory_receipt'
            && filter_var($transaction['ref_id'], FILTER_VALIDATE_INT) !== false
        ) {
            $statement = $this->db->prepare(
                $this->receiptSelect() . ' WHERE inventory_receipts.id = :receipt_id LIMIT 1'
            );
            $statement->execute(['receipt_id' => $transaction['ref_id']]);
            $receipt = $statement->fetch();
            if ($receipt !== false) {
                return $receipt;
            }
        }

        $description = (string) ($transaction['description'] ?? '');
        $note = (string) ($transaction['note'] ?? '');
        $referenceText = trim($description . ' ' . $note);
        if ($referenceText === '') {
            return null;
        }

        $statement = $this->db->prepare(
            $this->receiptSelect()
            . ' WHERE LOCATE(inventory_receipts.code, :reference_text) > 0 '
            . 'ORDER BY inventory_receipts.id DESC LIMIT 1'
        );
        $statement->execute(['reference_text' => $referenceText]);
        $receipt = $statement->fetch();

        return $receipt === false ? null : $receipt;
    }

    private function receiptSelect(): string
    {
        return 'SELECT inventory_receipts.id, inventory_receipts.code, '
            . 'inventory_receipts.type, inventory_receipts.partner_id, '
            . 'inventory_receipts.total_amount, inventory_receipts.payment_status, '
            . 'inventory_receipts.created_at, inventory_receipts.note, '
            . 'CASE WHEN inventory_receipts.type = \'IN\' THEN \'Nhà cung cấp\' '
            . 'ELSE \'Khách hàng\' END AS partner_type, '
            . 'CASE WHEN inventory_receipts.type = \'IN\' THEN suppliers.name '
            . 'ELSE customers.name END AS partner_name '
            . 'FROM inventory_receipts '
            . 'LEFT JOIN suppliers ON inventory_receipts.type = \'IN\' '
            . 'AND suppliers.id = inventory_receipts.partner_id '
            . 'LEFT JOIN customers ON inventory_receipts.type = \'OUT\' '
            . 'AND customers.id = inventory_receipts.partner_id';
    }

    private function getReceiptItems(int $receiptId): array
    {
        $statement = $this->db->prepare(
            'SELECT products.sku, products.name AS product_name, '
            . 'inventory_receipt_items.qty, inventory_receipt_items.price, '
            . 'inventory_receipt_items.total '
            . 'FROM inventory_receipt_items '
            . 'INNER JOIN products ON products.id = inventory_receipt_items.product_id '
            . 'WHERE inventory_receipt_items.receipt_id = :receipt_id '
            . 'ORDER BY inventory_receipt_items.id ASC'
        );
        $statement->execute(['receipt_id' => $receiptId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    private function getTransactionsForDate(string $date): array
    {
        $statement = $this->db->prepare(
            'SELECT transactions.*, '
            . 'COALESCE(NULLIF(employees.full_name, \'\'), users.username) AS created_by_name, '
            . '(SELECT inventory_receipts.code FROM inventory_receipts '
            . 'WHERE (transactions.ref_type = \'inventory_receipt\' '
            . 'AND transactions.ref_id = inventory_receipts.id) '
            . 'OR LOCATE(inventory_receipts.code, CONCAT('
            . 'COALESCE(transactions.description, \'\'), \' \', COALESCE(transactions.note, \'\')'
            . ')) > 0 '
            . 'ORDER BY CASE WHEN transactions.ref_type = \'inventory_receipt\' '
            . 'AND transactions.ref_id = inventory_receipts.id THEN 0 ELSE 1 END, '
            . 'inventory_receipts.id DESC LIMIT 1) AS receipt_code '
            . 'FROM transactions '
            . 'LEFT JOIN users ON users.id = transactions.created_by '
            . 'LEFT JOIN employees ON employees.id = users.employee_id '
            . 'WHERE transactions.trans_date = :trans_date '
            . 'ORDER BY transactions.id ASC'
        );
        $statement->execute(['trans_date' => $date]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    private function getReceiptsForDate(string $date): array
    {
        $statement = $this->db->prepare(
            'SELECT inventory_receipts.id, inventory_receipts.code, '
            . 'inventory_receipts.type, inventory_receipts.total_amount, '
            . 'inventory_receipts.payment_status, inventory_receipts.created_at, '
            . 'CASE WHEN inventory_receipts.type = \'IN\' THEN \'Nhà cung cấp\' '
            . 'ELSE \'Khách hàng\' END AS partner_type, '
            . 'CASE WHEN inventory_receipts.type = \'IN\' THEN suppliers.name '
            . 'ELSE customers.name END AS partner_name, '
            . 'inventory_receipt_items.id AS item_id, products.sku, '
            . 'products.name AS product_name, inventory_receipt_items.qty, '
            . 'inventory_receipt_items.price, inventory_receipt_items.total '
            . 'FROM inventory_receipts '
            . 'LEFT JOIN suppliers ON inventory_receipts.type = \'IN\' '
            . 'AND suppliers.id = inventory_receipts.partner_id '
            . 'LEFT JOIN customers ON inventory_receipts.type = \'OUT\' '
            . 'AND customers.id = inventory_receipts.partner_id '
            . 'LEFT JOIN inventory_receipt_items '
            . 'ON inventory_receipt_items.receipt_id = inventory_receipts.id '
            . 'LEFT JOIN products ON products.id = inventory_receipt_items.product_id '
            . 'WHERE DATE(inventory_receipts.created_at) = :receipt_date '
            . 'ORDER BY inventory_receipts.created_at ASC, inventory_receipts.id ASC, '
            . 'inventory_receipt_items.id ASC'
        );
        $statement->execute(['receipt_date' => $date]);

        $receipts = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $receiptId = (string) $row['id'];
            if (!isset($receipts[$receiptId])) {
                $receipts[$receiptId] = [
                    'id' => $row['id'],
                    'code' => $row['code'],
                    'type' => $row['type'],
                    'total_amount' => $row['total_amount'],
                    'payment_status' => $row['payment_status'],
                    'created_at' => $row['created_at'],
                    'partner_type' => $row['partner_type'],
                    'partner_name' => $row['partner_name'],
                    'items' => [],
                ];
            }

            if ($row['item_id'] !== null) {
                $receipts[$receiptId]['items'][] = [
                    'sku' => $row['sku'],
                    'product_name' => $row['product_name'],
                    'qty' => $row['qty'],
                    'price' => $row['price'],
                    'total' => $row['total'],
                ];
            }
        }

        return array_values($receipts);
    }

    private function filterConditions(array $filters): array
    {
        $conditions = [];
        $parameters = [];
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $conditions[] = '(transactions.code LIKE :filter_code '
                . 'OR transactions.category LIKE :filter_category '
                . 'OR COALESCE(NULLIF(transactions.description, \'\'), transactions.note, \'\') '
                . 'LIKE :filter_description '
                . 'OR EXISTS ('
                . 'SELECT 1 FROM inventory_receipts '
                . 'LEFT JOIN suppliers ON inventory_receipts.type = \'IN\' '
                . 'AND suppliers.id = inventory_receipts.partner_id '
                . 'LEFT JOIN customers ON inventory_receipts.type = \'OUT\' '
                . 'AND customers.id = inventory_receipts.partner_id '
                . 'WHERE ((transactions.ref_type = \'inventory_receipt\' '
                . 'AND transactions.ref_id = inventory_receipts.id) '
                . 'OR LOCATE(inventory_receipts.code, CONCAT('
                . 'COALESCE(transactions.description, \'\'), \' \', COALESCE(transactions.note, \'\')'
                . ')) > 0) '
                . 'AND (CASE WHEN inventory_receipts.type = \'IN\' THEN suppliers.name '
                . 'ELSE customers.name END) LIKE :filter_partner_name))';
            $likeSearch = '%' . $search . '%';
            $parameters[':filter_code'] = $likeSearch;
            $parameters[':filter_category'] = $likeSearch;
            $parameters[':filter_description'] = $likeSearch;
            $parameters[':filter_partner_name'] = $likeSearch;
        }

        $type = (string) ($filters['type'] ?? 'all');
        if ($type === 'in') {
            $conditions[] = 'transactions.type = :filter_type';
            $parameters[':filter_type'] = self::TYPE_INCOME;
        } elseif ($type === 'out') {
            $conditions[] = 'transactions.type = :filter_type';
            $parameters[':filter_type'] = self::TYPE_EXPENSE;
        } elseif ($type !== 'all') {
            throw new InvalidArgumentException('Bộ lọc loại giao dịch không hợp lệ.');
        }

        $paymentMethod = (string) ($filters['payment_method'] ?? 'all');
        if ($paymentMethod !== '' && $paymentMethod !== 'all') {
            $storedPaymentMethods = match ($paymentMethod) {
                'cash' => ['cash', 'Tiền mặt'],
                'bank_transfer' => ['bank_transfer', 'Chuyển khoản'],
                'vnpay' => ['vnpay'],
                default => throw new InvalidArgumentException('Bộ lọc phương thức thanh toán không hợp lệ.'),
            };
            $paymentMethodPlaceholders = [];
            foreach ($storedPaymentMethods as $index => $storedPaymentMethod) {
                $placeholder = ':filter_payment_method_' . $index;
                $paymentMethodPlaceholders[] = $placeholder;
                $parameters[$placeholder] = $storedPaymentMethod;
            }
            $conditions[] = 'transactions.payment_method IN ('
                . implode(', ', $paymentMethodPlaceholders)
                . ')';
        }

        $dateFrom = (string) ($filters['date_from'] ?? '');
        if ($dateFrom !== '') {
            $conditions[] = 'DATE(transactions.trans_date) >= :filter_date_from';
            $parameters[':filter_date_from'] = $dateFrom;
        }

        $dateTo = (string) ($filters['date_to'] ?? '');
        if ($dateTo !== '') {
            $conditions[] = 'DATE(transactions.trans_date) <= :filter_date_to';
            $parameters[':filter_date_to'] = $dateTo;
        }

        return [
            $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions),
            $parameters,
        ];
    }

    private function executeWithParameters(PDOStatement $statement, array $parameters): void
    {
        foreach ($parameters as $placeholder => $value) {
            $type = match (true) {
                is_int($value) => PDO::PARAM_INT,
                is_bool($value) => PDO::PARAM_BOOL,
                $value === null => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            };
            $statement->bindValue($placeholder, $value, $type);
        }

        $statement->execute();
    }
}
