<?php

declare(strict_types=1);

namespace App\Services;

use Core\BaseModel;
use Core\Database;
use PDO;

final class CrudService
{
    public function all(BaseModel $model): array
    {
        $stmt = Database::pdo()->query('SELECT * FROM ' . $model->table() . ' ORDER BY id DESC');
        return $stmt->fetchAll();
    }

    public function find(BaseModel $model, int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM ' . $model->table() . ' WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(BaseModel $model, array $payload): int
    {
        $data = $this->filterFillable($model, $payload);
        if ($data === []) {
            return 0;
        }

        $columns = array_keys($data);
        $params = array_map(static fn(string $column): string => ':' . $column, $columns);

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $model->table(),
            implode(', ', $columns),
            implode(', ', $params)
        );

        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($data);
        return (int) Database::pdo()->lastInsertId();
    }

    public function update(BaseModel $model, int $id, array $payload): bool
    {
        $data = $this->filterFillable($model, $payload);
        if ($data === []) {
            return false;
        }

        $set = implode(', ', array_map(static fn(string $column): string => $column . ' = :' . $column, array_keys($data)));
        $sql = sprintf('UPDATE %s SET %s WHERE id = :id', $model->table(), $set);
        $data['id'] = $id;

        $stmt = Database::pdo()->prepare($sql);
        return $stmt->execute($data);
    }

    public function delete(BaseModel $model, int $id): bool
    {
        $stmt = Database::pdo()->prepare('DELETE FROM ' . $model->table() . ' WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    public function findUserForLogin(string $identity): ?array
    {
        $pdo = Database::pdo();
        $columns = $this->tableColumns('users');
        $conditions = [];
        if (in_array('email', $columns, true)) {
            $conditions[] = 'email = :identity';
        }
        if (in_array('phone', $columns, true)) {
            $conditions[] = 'phone = :identity';
        }
        if (in_array('username', $columns, true)) {
            $conditions[] = 'username = :identity';
        }

        if ($conditions === []) {
            return null;
        }

        $sql = 'SELECT * FROM users WHERE ' . implode(' OR ', $conditions) . ' LIMIT 1';
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['identity' => $identity]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    public function verifyPassword(array $user, string $password): bool
    {
        if (isset($user['password']) && password_verify($password, (string) $user['password'])) {
            return true;
        }

        if (isset($user['password_hash']) && password_verify($password, (string) $user['password_hash'])) {
            return true;
        }

        return isset($user['password']) && hash_equals((string) $user['password'], $password);
    }

    /** @return string|null Error message on failure, null on success (user inserted). */
    public function registerSiteUser(string $name, string $email, string $username, string $phone, string $password, string $passwordConfirmation): ?string
    {
        $name = trim($name);
        $email = trim($email);
        $username = trim($username);
        $phone = trim($phone);

        $nameLen = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);
        if ($name === '' || $nameLen < 2) {
            return 'Vui long nhap ho ten (toi thieu 2 ky tu).';
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 'Email khong hop le.';
        }

        if ($this->findUserForLogin($email) !== null) {
            return 'Email da duoc su dung.';
        }

        if ($username !== '') {
            if ($this->findUserForLogin($username) !== null) {
                return 'Ten dang nhap da ton tai.';
            }
        }

        if ($phone !== '') {
            if ($this->findUserForLogin($phone) !== null) {
                return 'So dien thoai da duoc su dung.';
            }
        }

        if (strlen($password) < 6) {
            return 'Mat khau toi thieu 6 ky tu.';
        }

        if (!hash_equals($password, $passwordConfirmation)) {
            return 'Mat khau xac nhan khong khop.';
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $pdo = Database::pdo();
        $sql = 'INSERT INTO users (name, email, username, phone, password, role, status) VALUES (:name, :email, :username, :phone, :password, \'user\', 1)';
        $stmt = $pdo->prepare($sql);

        try {
            $stmt->execute([
                'name' => $name,
                'email' => $email,
                'username' => $username !== '' ? $username : null,
                'phone' => $phone !== '' ? $phone : null,
                'password' => $hash,
            ]);
        } catch (\PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                return 'Email, so dien thoai hoac ten dang nhap da ton tai.';
            }

            return 'Khong the tao tai khoan. Thu lai sau.';
        }

        return null;
    }

    private function filterFillable(BaseModel $model, array $payload): array
    {
        $allowed = array_flip($model->fillable());
        return array_filter(
            $payload,
            static fn($key): bool => isset($allowed[$key]),
            ARRAY_FILTER_USE_KEY
        );
    }

    private function tableColumns(string $table): array
    {
        $stmt = Database::pdo()->prepare('SHOW COLUMNS FROM ' . $table);
        $stmt->execute();
        return array_map(static fn(array $col): string => $col['Field'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }
}
