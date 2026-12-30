<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DomainException;
use PDO;
use Throwable;

final class Receipt extends Model
{
    protected string $table = 'inventory_receipts';

    public function getAllWithDetails(): array
    {
        $statement = $this->db->query(
            $this->detailsSelect()
            . ' ORDER BY inventory_receipts.created_at DESC, inventory_receipts.id DESC'
        );

        return $statement->fetchAll();
    }

    public function getPaginatedWithDetails(
        int $page,
        int $perPage,
        string $search = '',
        string $type = '',
        string $period = 'all'
    ): array {
        $conditions = [];
        $parameters = [];
        $search = trim($search);

        if ($search !== '') {
            $conditions[] = '(inventory_receipts.code LIKE :receipt_code '
                . 'OR COALESCE(suppliers.name, customers.name) LIKE :partner_name)';
            $searchPattern = '%' . $search . '%';
            $parameters[':receipt_code'] = $searchPattern;
            $parameters[':partner_name'] = $searchPattern;
        }

        if (in_array($type, ['IN', 'OUT'], true)) {
            $conditions[] = 'inventory_receipts.type = :receipt_type';
            $parameters[':receipt_type'] = $type;
        }

        $periodCondition = $this->periodCondition($period);
        if ($periodCondition !== null) {
            $conditions[] = $periodCondition;
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $from = $this->detailsFrom();

        return $this->paginate(
            $this->detailsSelect() . $where
                . ' ORDER BY inventory_receipts.created_at DESC, inventory_receipts.id DESC',
            'SELECT COUNT(*) ' . $from . $where,
            $parameters,
            $page,
            $perPage
        );
    }

    public function getBestSellingProducts(string $period = 'all'): array
    {
        $periodCondition = $this->periodCondition($period);
        $where = 'WHERE inventory_receipts.type = \'OUT\'';
        if ($periodCondition !== null) {
            $where .= ' AND ' . $periodCondition;
        }

        $statement = $this->db->query(
            'SELECT products.sku, products.name, '
            . 'SUM(inventory_receipt_items.qty) AS total_quantity, '
            . 'SUM(inventory_receipt_items.qty * inventory_receipt_items.price) AS total_revenue '
            . 'FROM inventory_receipts '
            . 'INNER JOIN inventory_receipt_items '
            . 'ON inventory_receipt_items.receipt_id = inventory_receipts.id '
            . 'INNER JOIN products ON products.id = inventory_receipt_items.product_id '
            . $where . ' '
            . 'GROUP BY products.id, products.sku, products.name '
            . 'ORDER BY total_quantity DESC, products.name ASC '
            . 'LIMIT 5'
        );

        return $statement->fetchAll();
    }

    public function getRecent(): array
    {
        $statement = $this->db->query(
            $this->detailsSelect()
            . ' ORDER BY inventory_receipts.created_at DESC, inventory_receipts.id DESC LIMIT 5'
        );

        return $statement->fetchAll();
    }

    public function getByIdWithDetails(int|string $receiptId): ?array
    {
        $statement = $this->db->prepare(
            $this->detailsSelect() . ' WHERE inventory_receipts.id = :receipt_id LIMIT 1'
        );
        $statement->execute(['receipt_id' => $receiptId]);
        $receipt = $statement->fetch();

        return $receipt === false ? null : $receipt;
    }

    public function confirmPayment(int|string $receiptId, ?int $userId): ?bool
    {
        $this->db->beginTransaction();

        try {
            $statement = $this->db->prepare(
                'SELECT inventory_receipts.id, inventory_receipts.code, inventory_receipts.type, '
                . 'inventory_receipts.partner_id, '
                . 'inventory_receipts.total_amount, inventory_receipts.payment_status, '
                . 'COALESCE(suppliers.name, customers.name) AS partner_name '
                . 'FROM inventory_receipts '
                . 'LEFT JOIN suppliers ON inventory_receipts.type = \'IN\' '
                . 'AND suppliers.id = inventory_receipts.partner_id '
                . 'LEFT JOIN customers ON inventory_receipts.type = \'OUT\' '
                . 'AND customers.id = inventory_receipts.partner_id '
                . 'WHERE inventory_receipts.id = :receipt_id FOR UPDATE'
            );
            $statement->execute(['receipt_id' => $receiptId]);
            $receipt = $statement->fetch(PDO::FETCH_ASSOC);

            if ($receipt === false) {
                $this->db->commit();
                return null;
            }

            if ($receipt['payment_status'] === 'paid') {
                $this->db->commit();
                return false;
            }

            if ($receipt['payment_status'] !== 'pending') {
                throw new DomainException('Phiếu đã bị hủy và không thể thanh toán lại.');
            }

            if ((float) $receipt['total_amount'] <= 0) {
                throw new DomainException('Phiếu có tổng tiền bằng 0 nên không thể xác nhận chuyển khoản.');
            }

            if (!$this->hasRecordedTransaction($receipt['id'])) {
                $isInbound = $receipt['type'] === 'IN';
                $this->insertTransaction(
                    $receipt,
                    $isInbound ? Transaction::TYPE_EXPENSE : Transaction::TYPE_INCOME,
                    $isInbound ? 'Nhập kho' : 'Xuất kho',
                    $userId
                );
            }

            $update = $this->db->prepare(
                "UPDATE inventory_receipts SET payment_status = 'paid', paid_at = NOW() "
                . "WHERE id = :receipt_id AND payment_status = 'pending'"
            );
            $update->execute(['receipt_id' => $receipt['id']]);
            if ($update->rowCount() !== 1) {
                throw new DomainException('Trạng thái thanh toán phiếu đã thay đổi.');
            }

            (new ActivityLog())->log(
                'receipt.payment.confirm',
                sprintf(
                    'Xác nhận thanh toán phiếu %s (#%d), số tiền %s.',
                    $receipt['code'],
                    $receipt['id'],
                    $receipt['total_amount']
                )
            );

            $this->db->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    public function recordInboundPayment(int|string $receiptId, int $userId): void
    {
        if (!$this->db->inTransaction()) {
            throw new DomainException('Ghi nhận thanh toán phiếu nhập phải nằm trong transaction tạo phiếu.');
        }

        $statement = $this->db->prepare(
            'SELECT inventory_receipts.id, inventory_receipts.code, inventory_receipts.type, '
            . 'inventory_receipts.partner_id, '
            . 'inventory_receipts.total_amount, inventory_receipts.payment_status, '
            . 'COALESCE(suppliers.name, customers.name) AS partner_name '
            . 'FROM inventory_receipts '
            . 'LEFT JOIN suppliers ON inventory_receipts.type = \'IN\' '
            . 'AND suppliers.id = inventory_receipts.partner_id '
            . 'LEFT JOIN customers ON inventory_receipts.type = \'OUT\' '
            . 'AND customers.id = inventory_receipts.partner_id '
            . 'WHERE inventory_receipts.id = :receipt_id FOR UPDATE'
        );
        $statement->execute(['receipt_id' => $receiptId]);
        $receipt = $statement->fetch(PDO::FETCH_ASSOC);

        if (
            $receipt === false
            || $receipt['type'] !== 'IN'
            || $receipt['payment_status'] !== 'paid'
        ) {
            throw new DomainException('Không thể tự động ghi nhận thanh toán cho phiếu nhập kho.');
        }

        if ((float) $receipt['total_amount'] <= 0) {
            throw new DomainException('Tổng tiền phiếu nhập phải lớn hơn 0 để ghi vào sổ quỹ.');
        }

        if (!$this->hasRecordedTransaction($receipt['id'])) {
            $this->insertTransaction(
                $receipt,
                Transaction::TYPE_EXPENSE,
                'Nhập kho',
                $userId
            );
        }
        (new ActivityLog())->log(
            'receipt.payment.auto',
            sprintf(
                'Tự động ghi nhận thanh toán phiếu nhập %s (#%d), số tiền %s.',
                $receipt['code'],
                $receipt['id'],
                $receipt['total_amount']
            )
        );
    }

    private function insertTransaction(array $receipt, string $type, string $category, ?int $userId): void
    {
        $transactionInsert = $this->db->prepare(
            'INSERT INTO transactions '
            . '(code, type, category, description, amount, ref_type, ref_id, payment_method, note, created_by, trans_date) '
            . 'VALUES (:code, :type, :category, :description, :amount, :ref_type, :ref_id, :payment_method, '
            . ':note, ' . ($userId === null ? 'NULL' : ':created_by') . ', CURRENT_DATE)'
        );
        $receiptAction = $receipt['type'] === 'IN' ? 'nhập kho' : 'xuất kho';
        $partnerName = trim((string) ($receipt['partner_name'] ?? ''));
        if ($partnerName === '') {
            $partnerName = 'Đối tác #' . (string) ($receipt['partner_id'] ?? '');
        }
        $parameters = [
            'code' => 'TC-' . strtoupper(bin2hex(random_bytes(8))),
            'type' => $type,
            'category' => $category,
            'description' => sprintf(
                'Thanh toán %s %s - %s',
                $receiptAction,
                $receipt['code'],
                $partnerName
            ),
            'amount' => $receipt['total_amount'],
            'ref_type' => 'inventory_receipt',
            'ref_id' => $receipt['id'],
            'payment_method' => 'Chuyển khoản',
            'note' => 'Thanh toán phiếu ' . $receipt['code'],
        ];
        if ($userId !== null) {
            $parameters['created_by'] = $userId;
        }
        $transactionInsert->execute($parameters);
    }

    private function hasRecordedTransaction(int|string $receiptId): bool
    {
        $statement = $this->db->prepare(
            'SELECT 1 FROM transactions '
            . 'WHERE ref_type = \'inventory_receipt\' AND ref_id = :receipt_id LIMIT 1'
        );
        $statement->execute(['receipt_id' => $receiptId]);

        return $statement->fetchColumn() !== false;
    }

    private function detailsSelect(): string
    {
        return 'SELECT inventory_receipts.*, '
            . 'COALESCE((SELECT SUM(receipt_items.qty) '
            . 'FROM inventory_receipt_items AS receipt_items '
            . 'WHERE receipt_items.receipt_id = inventory_receipts.id), 0) AS total_quantity, '
            . 'COALESCE(suppliers.name, customers.name) AS partner_name, '
            . 'COALESCE(suppliers.code, customers.code) AS partner_code, '
            . 'COALESCE(suppliers.phone, customers.phone) AS partner_phone, '
            . 'COALESCE(suppliers.address, customers.address) AS partner_address, '
            . 'COALESCE(suppliers.email, customers.email) AS partner_email, '
            . 'COALESCE(suppliers.bank_name, customers.bank_name) AS partner_bank_name, '
            . 'COALESCE(suppliers.bank_account, customers.bank_account) AS partner_bank_account, '
            . 'COALESCE(suppliers.account_holder, customers.account_holder) AS partner_account_holder, '
            . 'employees.full_name AS employee_name '
            . $this->detailsFrom();
    }

    private function detailsFrom(): string
    {
        return 'FROM inventory_receipts '
            . 'LEFT JOIN suppliers '
            . 'ON inventory_receipts.type = \'IN\' AND suppliers.id = inventory_receipts.partner_id '
            . 'LEFT JOIN customers '
            . 'ON inventory_receipts.type = \'OUT\' AND customers.id = inventory_receipts.partner_id '
            . 'LEFT JOIN employees ON employees.id = inventory_receipts.employee_id';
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
