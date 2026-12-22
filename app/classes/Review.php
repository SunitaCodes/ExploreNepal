<?php

/**
 * Review - user ratings and written reviews for destinations.
 */

declare(strict_types=1);

class Review extends Model
{
    protected function table(): string
    {
        return 'reviews';
    }

    /** Published reviews for a destination, newest first. */
    public function forDestination(int $destinationId, string $status = 'published'): array
    {
        return $this->db->fetchAll(
            'SELECT r.*, u.name AS author_name, u.username AS author_username
             FROM reviews r
             JOIN users u ON u.id = r.user_id
             WHERE r.destination_id = ? AND r.status = ?
             ORDER BY r.created_at DESC',
            [$destinationId, $status]
        );
    }

    /** A single user's review for a destination (they may only have one). */
    public function forUserAndDestination(int $userId, int $destinationId): ?array
    {
        return $this->db->fetch(
            'SELECT * FROM reviews WHERE user_id = ? AND destination_id = ? LIMIT 1',
            [$userId, $destinationId]
        );
    }

    public function create(int $userId, int $destinationId, int $rating, string $title, string $comment): int
    {
        $id = $this->db->insert(
            'INSERT INTO reviews (user_id, destination_id, rating, title, comment, status)
             VALUES (?, ?, ?, ?, ?, "published")',
            [$userId, $destinationId, $rating, $title, $comment]
        );
        (new Destination($this->db))->refreshAggregates($destinationId);
        return $id;
    }

    public function update(int $id, int $rating, string $title, string $comment): bool
    {
        $review = $this->find($id);
        if ($review === null) {
            return false;
        }
        $this->db->execute(
            'UPDATE reviews SET rating = ?, title = ?, comment = ? WHERE id = ?',
            [$rating, $title, $comment, $id]
        );
        (new Destination($this->db))->refreshAggregates((int) $review['destination_id']);
        return true;
    }

    public function deleteReview(int $id): bool
    {
        $review = $this->find($id);
        if ($review === null) {
            return false;
        }
        $this->db->execute('DELETE FROM reviews WHERE id = ?', [$id]);
        (new Destination($this->db))->refreshAggregates((int) $review['destination_id']);
        return true;
    }

    public function setStatus(int $id, string $status): bool
    {
        if (!in_array($status, ['published', 'pending', 'hidden'], true)) {
            return false;
        }
        $review = $this->find($id);
        if ($review === null) {
            return false;
        }
        $this->db->execute('UPDATE reviews SET status = ? WHERE id = ?', [$status, $id]);
        (new Destination($this->db))->refreshAggregates((int) $review['destination_id']);
        return true;
    }

    /** Reviews belonging to one user (for the dashboard). */
    public function forUser(int $userId): array
    {
        return $this->db->fetchAll(
            'SELECT r.*, d.name AS destination_name, d.slug AS destination_slug
             FROM reviews r
             JOIN destinations d ON d.id = r.destination_id
             WHERE r.user_id = ?
             ORDER BY r.created_at DESC',
            [$userId]
        );
    }

    /** Admin moderation listing with optional filters. */
    public function paginate(array $filters = [], int $limit = 20, int $offset = 0): array
    {
        $conditions = [];
        $params = [];
        if (!empty($filters['status'])) {
            $conditions[] = 'r.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['q'])) {
            $like = '%' . $filters['q'] . '%';
            $conditions[] = '(r.title LIKE ? OR r.comment LIKE ? OR u.name LIKE ? OR d.name LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $params[] = $limit;
        $params[] = $offset;

        return $this->db->fetchAll(
            "SELECT r.*, u.name AS author_name, d.name AS destination_name
             FROM reviews r
             JOIN users u ON u.id = r.user_id
             JOIN destinations d ON d.id = r.destination_id
             {$where}
             ORDER BY r.created_at DESC
             LIMIT ? OFFSET ?",
            $params
        );
    }

    public function countFiltered(array $filters = []): int
    {
        $conditions = [];
        $params = [];
        if (!empty($filters['status'])) {
            $conditions[] = 'r.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['q'])) {
            $like = '%' . $filters['q'] . '%';
            $conditions[] = '(r.title LIKE ? OR r.comment LIKE ? OR u.name LIKE ? OR d.name LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        return (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM reviews r
             JOIN users u ON u.id = r.user_id
             JOIN destinations d ON d.id = r.destination_id
             {$where}",
            $params
        );
    }

    /** Distribution of ratings (5 stars -> 1 star) for a destination. */
    public function ratingBreakdown(int $destinationId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT rating, COUNT(*) AS total FROM reviews
             WHERE destination_id = ? AND status = "published"
             GROUP BY rating',
            [$destinationId]
        );
        $breakdown = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        foreach ($rows as $row) {
            $breakdown[(int) $row['rating']] = (int) $row['total'];
        }
        return $breakdown;
    }

    public function countAll(): int
    {
        return (int) $this->db->fetchColumn('SELECT COUNT(*) FROM reviews');
    }

    /** Latest published reviews across all destinations (home page testimonials). */
    public function latest(int $limit = 3): array
    {
        return $this->db->fetchAll(
            'SELECT r.*, u.name AS author_name, d.name AS destination_name, d.slug AS destination_slug
             FROM reviews r
             JOIN users u ON u.id = r.user_id
             JOIN destinations d ON d.id = r.destination_id
             WHERE r.status = "published" AND r.rating >= 4
             ORDER BY r.created_at DESC
             LIMIT ?',
            [$limit]
        );
    }
}
