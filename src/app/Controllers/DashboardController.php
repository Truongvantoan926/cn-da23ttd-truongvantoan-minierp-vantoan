<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AuthMiddleware;
use App\Core\Controller;
use App\Core\Database;
use App\Models\Employee;
use App\Models\Product;
use App\Models\Receipt;
use App\Models\Transaction;
use PDO;

final class DashboardController extends Controller
{
    public function __construct()
    {
        AuthMiddleware::checkPermission('dashboard.view');
    }

    public function index(): void
    {
        $username = $_SESSION['username'] ?? 'Người dùng';
        if (!is_string($username) || $username === '') {
            $username = 'Người dùng';
        }

        $canViewHr = AuthMiddleware::hasPermission('hr.view');
        $canViewInventory = AuthMiddleware::hasPermission('inventory.view');
        $canViewFinance = AuthMiddleware::hasPermission('finance.view');
        $employeeCount = $canViewHr ? (new Employee())->countAll() : 0;
        $productCount = 0;
        $receiptCount = 0;
        $recentReceipts = [];
        $lowStockProducts = [];
        if ($canViewInventory) {
            $productModel = new Product();
            $receiptModel = new Receipt();
            $productCount = $productModel->countAll();
            $receiptCount = $receiptModel->countAll();
            $recentReceipts = $receiptModel->getRecent();
            $lowStockProducts = $productModel->getLowStockProducts();
        }
        $financeSummary = $canViewFinance ? (new Transaction())->getSummary() : null;
        $totalIncome = (float) ($financeSummary['total_income'] ?? 0);
        $totalExpense = (float) ($financeSummary['total_expense'] ?? 0);
        $netBalance = (float) ($financeSummary['balance'] ?? ($totalIncome - $totalExpense));
        $cashbookPeriodText = 'Năm ' . date('Y');
        if ($canViewFinance) {
            $periodStatement = Database::getInstance()->getConnection()->prepare(
                'SELECT MIN(YEAR(trans_date)) AS min_year, MAX(YEAR(trans_date)) AS max_year '
                . 'FROM transactions WHERE type IN (:income_type, :expense_type)'
            );
            $periodStatement->execute([
                'income_type' => Transaction::TYPE_INCOME,
                'expense_type' => Transaction::TYPE_EXPENSE,
            ]);
            $period = $periodStatement->fetch(PDO::FETCH_ASSOC);
            $minYear = $period['min_year'] ?? null;
            $maxYear = $period['max_year'] ?? null;
            if (!empty($minYear) && !empty($maxYear)) {
                $cashbookPeriodText = (int) $minYear === (int) $maxYear
                    ? 'Năm ' . (int) $minYear
                    : 'Từ năm ' . (int) $minYear . ' đến năm ' . (int) $maxYear;
            }
        }
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_error']);

        $this->render('dashboard/index', [
            'canViewFinance' => $canViewFinance,
            'canViewHr' => $canViewHr,
            'canViewInventory' => $canViewInventory,
            'employeeCount' => $employeeCount,
            'productCount' => $productCount,
            'receiptCount' => $receiptCount,
            'financeSummary' => $financeSummary,
            'totalIncome' => $totalIncome,
            'totalExpense' => $totalExpense,
            'netBalance' => $netBalance,
            'cashbookPeriodText' => $cashbookPeriodText,
            'recentReceipts' => $recentReceipts,
            'lowStockProducts' => $lowStockProducts,
            'flashError' => is_string($flashError) ? $flashError : null,
            'username' => $username,
            'pageTitle' => 'Dashboard - Công ty TNHH Văn Toàn',
        ]);
    }
}
