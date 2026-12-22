<?php
/**
 * Favorite - destinations saved by a user (explicit positive signal).
 */

declare(strict_types=1);

class Favorite extends Model
{
    protected function table(): string
    {
        return 'favorites';
    }

    public function exists(int $userId, int $destinationId): bool
    {
        return (int) $this->db->fetchColumn(
            'SELECT COUNT(*) FROM favorites WHERE user_id = ? AND destination_id = ?',
            [$userId, $destinationId]
        ) > 0;
    }

    public function add(int $userId, int $destinationId): void
    {
        $this->db->execute(
            'INSERT IGNORE INTO favorites (user_id, destination_id) VALUES (?, ?)',
            [$userId, $destinationId]
        );
        (new Destination($this->db))->refreshAggregates($destinationId);
    }

    public function remove(int $userId, int $destinationId): void
    {
        $this->db->execute(
            'DELETE FROM favorites WHERE user_id = ? AND destination_id = ?',
            [$userId, $destinationId]
        );
        (new Destination($this->db))->refreshAggregates($destinationId);
    }

    /** Toggle and return the new state (true = now favourited). */
    public function toggle(int $userId, int $destinationId): bool
    {
        if ($this->exists($userId, $destinationId)) {
            $this->remove($userId, $destinationId);
            return false;
        }
        $this->add($userId, $destinationId);
        return true;
    }

    /** All favourites for a user, joined with destination details. */
    public function forUser(int $userId): array
    {
        return $this->db->fetchAll(
            'SELECT d.*, f.created_at AS favorited_at
             FROM favorites f
             JOIN destinations d ON d.id = f.destination_id
             WHERE f.user_id = ?
             ORDER BY f.created_at DESC',
            [$userId]
        );
    }

    public function destinationIdsForUser(int $userId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT destination_id FROM favorites WHERE user_id = ?',
            [$userId]
        );
        return array_map(static fn ($r) => (int) $r['destination_id'], $rows);
    }

    public function countForDestination(int $destinationId): int
    {
        return (int) $this->db->fetchColumn(
            'SELECT COUNT(*) FROM favorites WHERE destination_id = ?',
            [$destinationId]
        );
    }

    public function countForUser(int $userId): int
    {
        return (int) $this->db->fetchColumn(
            'SELECT COUNT(*) FROM favorites WHERE user_id = ?',
            [$userId]
        );
    }
}
