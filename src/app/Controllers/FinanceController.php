<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AuthMiddleware;
use App\Core\Controller;
use App\Models\Employee;
use App\Models\Transaction;
use DateTimeImmutable;

final class FinanceController extends Controller
{
    private const TYPES = [Transaction::TYPE_INCOME, Transaction::TYPE_EXPENSE];
    private const PAYMENT_METHODS = ['Tiền mặt', 'Chuyển khoản', 'Thẻ', 'Khác'];

    public function __construct()
    {
        AuthMiddleware::checkPermission('finance.view');
    }

    public function index(): void
    {
        [$filters, $filterError] = $this->queryFilters();
        if ($filterError !== null) {
            $filters = $this->defaultQueryFilters();
        }
        $model = new Transaction();
        $result = $model->getPaginatedWithUser(
            $this->requestedPage(),
            self::ITEMS_PER_PAGE,
            $filters
        );
        $filteredSummary = $model->getSummary($filters);
        $globalSummary = $model->getSummary();
        $isFiltered = $filters['search'] !== ''
            || $filters['type'] !== 'all'
            || ($filters['payment_method'] !== '' && $filters['payment_method'] !== 'all')
            || $filters['date_from'] !== ''
            || $filters['date_to'] !== '';

        $this->render('finance/index', [
            'dailyTotals' => $model->getDailyTotals($filters),
            'error' => $filterError,
            'filters' => $filters,
            'filtered_income' => $filteredSummary['total_income'],
            'filtered_expense' => $filteredSummary['total_expense'],
            'global_balance' => $globalSummary['balance'],
            'isFiltered' => $isFiltered,
            'pageTitle' => 'Sổ quỹ Thu/Chi - Công ty TNHH Văn Toàn',
            'pagination' => $result['pagination'],
            'transactions' => $result['items'],
        ]);
    }

    public function show(string $id): void
    {
        if (preg_match('/\A[1-9][0-9]*\z/', $id) !== 1) {
            http_response_code(404);
            $transaction = null;
        } else {
            $transaction = (new Transaction())->getByIdWithDetails($id);
            if ($transaction === null) {
                http_response_code(404);
            }
        }

        $this->render('finance/show', [
            'pageTitle' => $transaction === null
                ? 'Không tìm thấy giao dịch - Công ty TNHH Văn Toàn'
                : 'Chi tiết ' . (string) $transaction['code'] . ' - Công ty TNHH Văn Toàn',
            'transaction' => $transaction,
        ]);
    }

    public function dayDetail(): void
    {
        $date = $_GET['date'] ?? null;
        if (!is_string($date) || !$this->isValidDate($date)) {
            http_response_code(400);
            $this->render('finance/day_detail', [
                'date' => is_string($date) ? $date : '',
                'error' => 'Ngày xem chi tiết không hợp lệ.',
                'pageTitle' => 'Chi tiết Sổ quỹ theo ngày - Công ty TNHH Văn Toàn',
                'receipts' => [],
                'transactions' => [],
            ]);
            return;
        }

        $details = (new Transaction())->getDayDetails($date);
        $displayDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $this->render('finance/day_detail', [
            'date' => $date,
            'displayDate' => $displayDate === false ? $date : $displayDate->format('d/m/Y'),
            'error' => null,
            'pageTitle' => 'Chi tiết Sổ quỹ ngày ' . $date . ' - Công ty TNHH Văn Toàn',
            'receipts' => $details['receipts'],
            'transactions' => $details['transactions'],
        ]);
    }

    public function exportCsv(): void
    {
        AuthMiddleware::checkPermission('finance.view');

        [$filters, $filterError] = $this->queryFilters();
        if ($filterError !== null) {
            http_response_code(400);
            header('Content-Type: text/plain; charset=UTF-8');
            echo $filterError;
            return;
        }

        $transactions = (new Transaction())->getAllWithUser($filters);
        $output = fopen('php://output', 'wb');
        if ($output === false) {
            throw new \RuntimeException('Không thể khởi tạo tệp CSV.');
        }

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="so-quy-thu-chi.csv"');
        header('X-Content-Type-Options: nosniff');
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv(
            $output,
            ['Mã phiếu', 'Loại', 'Khoản mục thu/chi', 'Nội dung / Diễn giải', 'Số tiền', 'Phương thức', 'Ngày giao dịch', 'Người lập', 'Ghi chú'],
            ',',
            '"',
            ''
        );

        foreach ($transactions as $transaction) {
            $description = trim((string) ($transaction['description'] ?? ''));
            if ($description === '') {
                $description = (string) ($transaction['note'] ?? '');
            }

            fputcsv($output, [
                $this->csvText($transaction['code']),
                $transaction['type'] === 'income' ? 'Thu' : 'Chi',
                $this->csvText($transaction['category']),
                $this->csvText($description),
                (string) $transaction['amount'],
                $this->csvText($transaction['payment_method']),
                (string) $transaction['trans_date'],
                $this->csvText($transaction['created_by_name'] ?? ''),
                $this->csvText($transaction['note'] ?? ''),
            ], ',', '"', '');
        }

        fclose($output);
        exit;
    }

    private function queryFilters(): array
    {
        $filters = $this->defaultQueryFilters();

        foreach (array_keys($filters) as $field) {
            if (!isset($_GET[$field])) {
                continue;
            }
            if (!is_string($_GET[$field])) {
                return [$filters, 'Tham số bộ lọc không hợp lệ.'];
            }
            $filters[$field] = trim($_GET[$field]);
        }

        if (strlen($filters['search']) > 255) {
            return [$filters, 'Từ khóa tìm kiếm không được vượt quá 255 ký tự.'];
        }
        if (!in_array($filters['type'], ['all', 'in', 'out'], true)) {
            return [$filters, 'Loại giao dịch được chọn không hợp lệ.'];
        }
        if (!in_array($filters['payment_method'], ['all', 'cash', 'bank_transfer', 'vnpay'], true)) {
            return [$filters, 'Phương thức thanh toán được chọn không hợp lệ.'];
        }
        foreach (['date_from', 'date_to'] as $field) {
            if ($filters[$field] !== '' && !$this->isValidDate($filters[$field])) {
                return [$filters, 'Ngày giao dịch được chọn không hợp lệ.'];
            }
        }

        if (
            $filters['date_from'] !== ''
            && $filters['date_to'] !== ''
            && $filters['date_from'] > $filters['date_to']
        ) {
            return [$filters, 'Ngày bắt đầu không được sau ngày kết thúc.'];
        }

        return [$filters, null];
    }

    private function defaultQueryFilters(): array
    {
        return [
            'search' => '',
            'type' => 'all',
            'payment_method' => 'all',
            'date_from' => '',
            'date_to' => '',
        ];
    }

    private function isValidDate(string $date): bool
    {
        if (preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $date) !== 1) {
            return false;
        }

        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $errors = DateTimeImmutable::getLastErrors();

        return $parsed !== false
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            && $parsed->format('Y-m-d') === $date;
    }

    public function create(): void
    {
        AuthMiddleware::checkPermission('finance.manage');
        $this->renderForm($this->emptyValues());
    }

    public function store(): void
    {
        AuthMiddleware::checkPermission('finance.manage');
        if (!$this->isPostRequest()) {
            http_response_code(405);
            header('Allow: POST');
            $this->renderForm($this->emptyValues(), 'Phương thức gửi yêu cầu không hợp lệ.');
            return;
        }

        $values = $this->postedFields();
        if (!$this->hasValidCsrfToken()) {
            http_response_code(403);
            $this->renderForm($values, 'Yêu cầu không hợp lệ hoặc phiên đã hết hạn.');
            return;
        }

        $selectedEmployee = null;
        $error = $this->validateFields($values, $selectedEmployee);
        if ($error !== null) {
            $this->renderForm($values, $error);
            return;
        }

        $description = $this->descriptionWithEmployee($values['description'], $selectedEmployee);
        (new Transaction())->insert([
            'code' => 'TC-' . strtoupper(bin2hex(random_bytes(6))),
            'type' => $values['type'],
            'category' => $values['category'],
            'description' => $description !== '' ? $description : null,
            'amount' => $values['amount'],
            'payment_method' => $values['payment_method'],
            'note' => null,
            'created_by' => (int) $_SESSION['user_id'],
            'trans_date' => $values['trans_date'],
        ]);

        $this->redirect('/finance/index');
    }

    private function renderForm(array $values, ?string $error = null): void
    {
        $this->render('finance/create', [
            'csrfToken' => $this->csrfToken(),
            'error' => $error,
            'pageTitle' => 'Lập phiếu Thu/Chi - Công ty TNHH Văn Toàn',
            'employees' => (new Employee())->findAll(),
            'paymentMethods' => self::PAYMENT_METHODS,
            'values' => $values,
        ]);
    }

    private function csvText(mixed $value): string
    {
        $text = (string) ($value ?? '');

        return preg_match('/\A[\x00-\x20]*[=+\-@]/', $text) === 1
            ? "'" . $text
            : $text;
    }

    private function emptyValues(): array
    {
        return [
            'type' => Transaction::TYPE_INCOME,
            'category' => '',
            'amount' => '',
            'employee_id' => '',
            'payment_method' => 'Chuyển khoản',
            'trans_date' => date('Y-m-d'),
            'description' => '',
        ];
    }

    private function postedFields(): array
    {
        $values = [];
        foreach (array_keys($this->emptyValues()) as $field) {
            $value = $_POST[$field] ?? '';
            $values[$field] = is_string($value) ? trim($value) : '';
        }

        return $values;
    }

    private function validateFields(array $values, ?array &$selectedEmployee = null): ?string
    {
        if (!in_array($values['type'], self::TYPES, true)) {
            return 'Loại giao dịch không hợp lệ.';
        }

        if (preg_match('/\A[^\r\n]{1,100}\z/u', $values['category']) !== 1) {
            return 'Khoản mục thu/chi là bắt buộc và không được vượt quá 100 ký tự.';
        }

        if ($values['employee_id'] !== '') {
            if (preg_match('/\A[1-9][0-9]*\z/', $values['employee_id']) !== 1) {
                return 'Nhân viên thực hiện được chọn không hợp lệ.';
            }

            $selectedEmployee = (new Employee())->findById($values['employee_id']);
            if ($selectedEmployee === null) {
                return 'Nhân viên thực hiện được chọn không tồn tại.';
            }
        }

        if (
            preg_match('/\A[0-9]{1,13}(?:\.[0-9]{1,2})?\z/', $values['amount']) !== 1
            || preg_match('/\A0(?:\.0{1,2})?\z/', $values['amount']) === 1
        ) {
            return 'Số tiền phải lớn hơn 0 và có tối đa 2 chữ số thập phân.';
        }

        if (!in_array($values['payment_method'], self::PAYMENT_METHODS, true)) {
            return 'Hình thức thanh toán không hợp lệ.';
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $values['trans_date']);
        $dateErrors = DateTimeImmutable::getLastErrors();
        if (
            $date === false
            || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
            || $date->format('Y-m-d') !== $values['trans_date']
        ) {
            return 'Ngày giao dịch không hợp lệ.';
        }

        $description = $this->descriptionWithEmployee($values['description'], $selectedEmployee);
        if (preg_match('/\A.{0,255}\z/us', $description) !== 1) {
            return 'Nội dung / Diễn giải không được vượt quá 255 ký tự, kể cả nhân viên thực hiện.';
        }

        return null;
    }

    private function descriptionWithEmployee(string $description, ?array $employee): string
    {
        if ($employee === null) {
            return $description;
        }

        $employeeLabel = 'Nhân viên thực hiện: '
            . (string) $employee['code']
            . ' - '
            . (string) $employee['full_name'];

        return trim($description . ($description !== '' ? "\n" : '') . $employeeLabel);
    }

    private function isPostRequest(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    private function hasValidCsrfToken(): bool
    {
        $sessionToken = $_SESSION['csrf_token'] ?? null;
        $submittedToken = $_POST['csrf_token'] ?? null;

        return is_string($sessionToken)
            && is_string($submittedToken)
            && $sessionToken !== ''
            && hash_equals($sessionToken, $submittedToken);
    }

    private function csrfToken(): string
    {
        $token = $_SESSION['csrf_token'] ?? null;
        if (!is_string($token) || !preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            $token = bin2hex(random_bytes(32));
            $_SESSION['csrf_token'] = $token;
        }

        return $token;
    }
}
