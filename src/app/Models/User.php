<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use PDO;

final class User extends Model
{
    protected string $table = 'users';

    public function findByUsername(string $username): array|false
    {
        $statement = $this->db->prepare(
            'SELECT * FROM users WHERE username = :username LIMIT 1'
        );
        $statement->execute(['username' => $username]);

        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    public function findByEmail(string $email): array|false
    {
        $statement = $this->db->prepare(
            'SELECT * FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 2'
        );
        $statement->execute(['email' => $email]);
        $matches = $statement->fetchAll(PDO::FETCH_ASSOC);

        return count($matches) === 1 ? $matches[0] : false;
    }

    public function findLowestPrivilegeRoleId(): ?int
    {
        $roleId = $this->db->query(
            'SELECT id FROM roles ORDER BY level ASC, id ASC LIMIT 1'
        )->fetchColumn();

        return $roleId === false ? null : (int) $roleId;
    }

    public function createAccount(
        string $username,
        string $passwordHash,
        string $fullName,
        ?string $phone,
        ?string $email,
        int $roleId
    ): string {
        return $this->insert([
            'username' => $username,
            'full_name' => $fullName,
            'phone' => $phone,
            'email' => $email,
            'password_hash' => $passwordHash,
            'role_id' => $roleId,
        ]);
    }

    public function getAccountsWithRoles(string $search = '', ?int $roleId = null): array
    {
        $sql = 'SELECT users.id, users.username, users.full_name, users.phone, users.email, '
            . 'users.role_id, roles.name AS role_name '
            . 'FROM users '
            . 'INNER JOIN roles ON roles.id = users.role_id '
            . 'WHERE 1 = 1';
        $parameters = [];

        if ($search !== '') {
            $sql .= ' AND (users.username LIKE :username_search '
                . 'OR users.full_name LIKE :full_name_search '
                . 'OR users.email LIKE :email_search)';
            $searchPattern = '%' . $search . '%';
            $parameters['username_search'] = $searchPattern;
            $parameters['full_name_search'] = $searchPattern;
            $parameters['email_search'] = $searchPattern;
        }

        if ($roleId !== null) {
            $sql .= ' AND users.role_id = :role_id';
            $parameters['role_id'] = $roleId;
        }

        $sql .= ' ORDER BY users.username ASC, users.id ASC';
        $statement = $this->db->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAssignableRoles(): array
    {
        $statement = $this->db->query(
            'SELECT id, name FROM roles ORDER BY level ASC, name ASC, id ASC'
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findAccountWithRoleById(int $userId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT users.id, users.username, users.email, users.role_id, roles.name AS role_name '
            . 'FROM users '
            . 'INNER JOIN roles ON roles.id = users.role_id '
            . 'WHERE users.id = :user_id LIMIT 1'
        );
        $statement->execute(['user_id' => $userId]);
        $account = $statement->fetch(PDO::FETCH_ASSOC);

        return $account === false ? null : $account;
    }

    public function countUsersWithRoleId(int $roleId): int
    {
        $statement = $this->db->prepare(
            'SELECT COUNT(*) FROM users WHERE role_id = :role_id'
        );
        $statement->execute(['role_id' => $roleId]);

        return (int) $statement->fetchColumn();
    }

    public function updateRoleAndRecoveryEmail(int $userId, int $roleId, ?string $email): int
    {
        $statement = $this->db->prepare(
            'UPDATE users SET role_id = :role_id, email = :email WHERE id = :user_id'
        );
        $statement->execute([
            'role_id' => $roleId,
            'email' => $email,
            'user_id' => $userId,
        ]);

        return $statement->rowCount();
    }

    public function deleteAccount(int $userId): int
    {
        $statement = $this->db->prepare('DELETE FROM users WHERE id = :user_id');
        $statement->execute(['user_id' => $userId]);

        return $statement->rowCount();
    }

    public function findRoleLevelById(int $roleId): ?int
    {
        $statement = $this->db->prepare(
            'SELECT level FROM roles WHERE id = :role_id LIMIT 1'
        );
        $statement->execute(['role_id' => $roleId]);
        $level = $statement->fetchColumn();

        return $level === false ? null : (int) $level;
    }

    public function getProfileById(int $userId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT users.id, users.username, users.email, users.role_id, users.employee_id, '
            . 'COALESCE(NULLIF(employees.full_name, \'\'), NULLIF(users.full_name, \'\'), users.username) '
            . 'AS full_name, '
            . 'COALESCE(NULLIF(employees.phone, \'\'), users.phone, \'\') AS phone, '
            . 'roles.name AS role_name '
            . 'FROM users '
            . 'LEFT JOIN employees ON employees.id = users.employee_id '
            . 'LEFT JOIN roles ON roles.id = users.role_id '
            . 'WHERE users.id = :user_id LIMIT 1'
        );
        $statement->execute(['user_id' => $userId]);
        $profile = $statement->fetch(PDO::FETCH_ASSOC);

        return $profile === false ? null : $profile;
    }

    public function updateProfile(int $userId, string $fullName, ?string $phone, ?string $email): int
    {
        $statement = $this->db->prepare(
            'UPDATE users '
            . 'LEFT JOIN employees ON employees.id = users.employee_id '
            . 'SET users.full_name = :user_full_name, users.phone = :user_phone, users.email = :email, '
            . 'employees.full_name = :employee_full_name, employees.phone = :employee_phone '
            . 'WHERE users.id = :user_id'
        );
        $statement->execute([
            'user_full_name' => $fullName,
            'user_phone' => $phone,
            'email' => $email,
            'employee_full_name' => $fullName,
            'employee_phone' => $phone,
            'user_id' => $userId,
        ]);

        return $statement->rowCount();
    }

    public function findPasswordHashById(int $userId): ?string
    {
        $statement = $this->db->prepare(
            'SELECT password_hash FROM users WHERE id = :user_id LIMIT 1'
        );
        $statement->execute(['user_id' => $userId]);
        $passwordHash = $statement->fetchColumn();

        return is_string($passwordHash) ? $passwordHash : null;
    }

    public function updatePasswordHash(int $userId, string $passwordHash): int
    {
        $statement = $this->db->prepare(
            'UPDATE users SET password_hash = :password_hash WHERE id = :user_id'
        );
        $statement->execute([
            'password_hash' => $passwordHash,
            'user_id' => $userId,
        ]);

        return $statement->rowCount();
    }
}
