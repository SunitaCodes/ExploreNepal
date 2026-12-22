<?php
/**
 * User - registration, lookup and account management.
 *
 * Passwords are always hashed with password_hash() and verified with
 * password_verify(); plaintext passwords are never stored.
 */

declare(strict_types=1);

class User extends Model
{
    protected function table(): string
    {
        return 'users';
    }

    /**
     * Create a new user. Returns the new id.
     * Throws InvalidArgumentException when email/username is already taken.
     */
    public function create(string $name, string $email, string $username, string $password, string $role = 'user'): int
    {
        if ($this->emailExists($email)) {
            throw new InvalidArgumentException('That email address is already registered.');
        }
        if ($this->usernameExists($username)) {
            throw new InvalidArgumentException('That username is already taken.');
        }

        return $this->db->insert(
            'INSERT INTO users (name, email, username, password_hash, role)
             VALUES (?, ?, ?, ?, ?)',
            [
                $name,
                $email,
                $username,
                password_hash($password, PASSWORD_DEFAULT),
                $role,
            ]
        );
    }

    public function emailExists(string $email, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM users WHERE email = ?';
        $params = [$email];
        if ($exceptId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }
        return (int) $this->db->fetchColumn($sql, $params) > 0;
    }

    public function usernameExists(string $username, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM users WHERE username = ?';
        $params = [$username];
        if ($exceptId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }
        return (int) $this->db->fetchColumn($sql, $params) > 0;
    }

    public function findByEmail(string $email): ?array
    {
        return $this->db->fetch('SELECT * FROM users WHERE email = ? LIMIT 1', [$email]);
    }

    public function findByUsername(string $username): ?array
    {
        return $this->db->fetch('SELECT * FROM users WHERE username = ? LIMIT 1', [$username]);
    }

    /** Find a user by either email or username (used by the login form). */
    public function findByEmailOrUsername(string $login): ?array
    {
        return $this->db->fetch(
            'SELECT * FROM users WHERE email = ? OR username = ? LIMIT 1',
            [$login, $login]
        );
    }

    /** Verify a plaintext password against the stored hash. */
    public function verifyPassword(array $user, string $password): bool
    {
        return password_verify($password, $user['password_hash'] ?? '');
    }

    /** Authenticate and return the user row, or null on failure. */
    public function attempt(string $login, string $password): ?array
    {
        $user = $this->findByEmailOrUsername($login);
        if ($user === null || ($user['status'] ?? 'active') !== 'active') {
            return null;
        }
        return $this->verifyPassword($user, $password) ? $user : null;
    }

    public function isAdmin(array $user): bool
    {
        return ($user['role'] ?? 'user') === 'admin';
    }

    /** Paginated listing with optional search. */
    public function paginate(string $search = '', int $limit = 20, int $offset = 0): array
    {
        $params = [];
        $where = '';
        if ($search !== '') {
            $where = 'WHERE name LIKE ? OR email LIKE ? OR username LIKE ?';
            $like = '%' . $search . '%';
            $params = [$like, $like, $like];
        }
        $params[] = $limit;
        $params[] = $offset;

        return $this->db->fetchAll(
            "SELECT * FROM users {$where} ORDER BY created_at DESC LIMIT ? OFFSET ?",
            $params
        );
    }

    public function countSearch(string $search = ''): int
    {
        if ($search === '') {
            return $this->count();
        }
        $like = '%' . $search . '%';
        return (int) $this->db->fetchColumn(
            'SELECT COUNT(*) FROM users WHERE name LIKE ? OR email LIKE ? OR username LIKE ?',
            [$like, $like, $like]
        );
    }

    public function updateRole(int $id, string $role): bool
    {
        if (!in_array($role, ['user', 'admin'], true)) {
            return false;
        }
        return $this->db->execute('UPDATE users SET role = ? WHERE id = ?', [$role, $id]) >= 0;
    }

    public function updateStatus(int $id, string $status): bool
    {
        if (!in_array($status, ['active', 'suspended'], true)) {
            return false;
        }
        return $this->db->execute('UPDATE users SET status = ? WHERE id = ?', [$status, $id]) >= 0;
    }

    /**
     * Admin/self update of profile fields. Email/username uniqueness is
     * re-checked so the DB never sees a duplicate.
     */
    public function update(int $id, string $name, string $email, string $username): bool
    {
        if ($this->emailExists($email, $id)) {
            throw new InvalidArgumentException('That email address is already registered.');
        }
        if ($this->usernameExists($username, $id)) {
            throw new InvalidArgumentException('That username is already taken.');
        }
        return $this->db->execute(
            'UPDATE users SET name = ?, email = ?, username = ? WHERE id = ?',
            [$name, $email, $username, $id]
        ) >= 0;
    }

    public function updatePassword(int $id, string $password): bool
    {
        return $this->db->execute(
            'UPDATE users SET password_hash = ? WHERE id = ?',
            [password_hash($password, PASSWORD_DEFAULT), $id]
        ) >= 0;
    }

    public function deleteUser(int $id): bool
    {
        return $this->db->execute('DELETE FROM users WHERE id = ?', [$id]) > 0;
    }
}
