<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use InvalidArgumentException;
use PDO;

final class ActivityLog extends Model
{
    protected string $table = 'activity_logs';

    public function log(string $action, string $description): void
    {
        if (!preg_match('/\A[a-zA-Z][a-zA-Z0-9._-]{0,99}\z/', $action)) {
            throw new InvalidArgumentException('Hành động nhật ký không hợp lệ.');
        }

        $userId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
        if ($userId === false || $userId < 1) {
            $userId = null;
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        if (
            !is_string($ip)
            || strlen($ip) > 45
            || filter_var($ip, FILTER_VALIDATE_IP) === false
        ) {
            $ip = null;
        }

        $statement = $this->db->prepare(
            'INSERT INTO activity_logs (user_id, action, description, ip_address) '
            . 'VALUES (:user_id, :action, :description, :ip_address)'
        );
        $statement->execute([
            'user_id' => $userId,
            'action' => $action,
            'description' => $description,
            'ip_address' => $ip,
        ]);
    }

    public function getRecent(int $limit = 50): array
    {
        $limit = max(1, min(50, $limit));
        $statement = $this->db->query(
            'SELECT activity_logs.id, activity_logs.user_id, activity_logs.action, '
            . 'activity_logs.description, activity_logs.ip_address, activity_logs.created_at, '
            . 'COALESCE(employees.full_name, users.full_name, users.username, '
            . '\'Tài khoản không còn tồn tại\') '
            . 'AS user_name '
            . 'FROM activity_logs '
            . 'LEFT JOIN users ON users.id = activity_logs.user_id '
            . 'LEFT JOIN employees ON employees.id = users.employee_id '
            . 'ORDER BY activity_logs.created_at DESC, activity_logs.id DESC '
            . 'LIMIT ' . $limit
        );

        return $statement->fetchAll();
    }

    public function getFilterActions(): array
    {
        $statement = $this->db->query(
            'SELECT DISTINCT action FROM activity_logs ORDER BY action'
        );

        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }

    public function getPaginated(
        int $page,
        int $perPage,
        string $keyword = '',
        string $date = '',
        string $action = ''
    ): array {
        $from = ' FROM activity_logs '
            . 'LEFT JOIN users ON users.id = activity_logs.user_id '
            . 'LEFT JOIN employees ON employees.id = users.employee_id';
        $conditions = [];
        $parameters = [];
        $keyword = mb_convert_encoding(trim($keyword), 'UTF-8', 'UTF-8');
        $action = trim($action);

        if ($keyword !== '') {
            $conditions[] = 'users.username COLLATE utf8mb4_unicode_ci '
                . 'LIKE :keyword_actor';
            $keywordPattern = '%' . $keyword . '%';
            $parameters[':keyword_actor'] = $keywordPattern;
        }

        if ($date !== '') {
            $conditions[] = 'DATE(activity_logs.created_at) = :date';
            $parameters[':date'] = $date;
        }

        if ($action !== '') {
            $conditions[] = 'activity_logs.action = :action';
            $parameters[':action'] = $action;
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        return $this->paginate(
            'SELECT activity_logs.id, activity_logs.user_id, activity_logs.action, '
                . 'activity_logs.description, activity_logs.ip_address, activity_logs.created_at, '
                . 'COALESCE(employees.full_name, users.full_name, users.username, '
                . '\'Tài khoản không còn tồn tại\') '
                . 'AS user_name'
                . $from
                . $where
                . ' ORDER BY activity_logs.created_at DESC, activity_logs.id DESC',
            'SELECT COUNT(*)' . $from . $where,
            $parameters,
            $page,
            $perPage
        );
    }
}
