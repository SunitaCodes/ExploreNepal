<?php
/**
 * Model - small base class shared by the domain models.
 *
 * Provides access to the shared PDO wrapper and a couple of reusable helpers
 * so that each model only contains its own query logic.
 */

declare(strict_types=1);

abstract class Model
{
    protected Database $db;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? Database::getInstance();
    }

    /** Fetch a single row by primary key, or null. */
    public function find(int $id): ?array
    {
        return $this->db->fetch(
            sprintf('SELECT * FROM `%s` WHERE id = ? LIMIT 1', $this->table()),
            [$id]
        );
    }

    /** Total number of rows in the table. */
    public function count(): int
    {
        return (int) $this->db->fetchColumn(sprintf('SELECT COUNT(*) FROM `%s`', $this->table()));
    }

    /** Table name for this model (must be implemented by subclasses). */
    abstract protected function table(): string;
}
