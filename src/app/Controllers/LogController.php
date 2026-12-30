<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AuthMiddleware;
use App\Core\Controller;
use App\Models\ActivityLog;

final class LogController extends Controller
{
    public function __construct()
    {
        AuthMiddleware::checkPermission('audit.view');
    }

    public function index(): void
    {
        $keyword = is_string($_GET['keyword'] ?? null)
            ? trim($_GET['keyword'])
            : '';
        $dateFilter = is_string($_GET['date'] ?? null)
            ? trim($_GET['date'])
            : '';
        if (
            $dateFilter !== ''
            && (
                !preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $dateFilter)
                || !checkdate(
                    (int) substr($dateFilter, 5, 2),
                    (int) substr($dateFilter, 8, 2),
                    (int) substr($dateFilter, 0, 4)
                )
            )
        ) {
            $dateFilter = '';
        }

        $actionFilter = is_string($_GET['action'] ?? null)
            ? trim($_GET['action'])
            : '';
        $activityLog = new ActivityLog();
        $result = $activityLog->getPaginated(
            $this->requestedPage(),
            self::ITEMS_PER_PAGE,
            $keyword,
            $dateFilter,
            $actionFilter
        );
        $this->render('logs/index', [
            'actions' => $activityLog->getFilterActions(),
            'actionFilter' => $actionFilter,
            'dateFilter' => $dateFilter,
            'keyword' => $keyword,
            'logs' => $result['items'],
            'pagination' => $result['pagination'],
            'pageTitle' => 'Nhật ký hệ thống - Công ty TNHH Văn Toàn',
        ]);
    }
}
