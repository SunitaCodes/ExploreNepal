<?php

/**
 * Interaction - implicit feedback events (views, favourites, reviews, ratings).
 *
 * The collaborative recommender works on the aggregated interaction matrix
 * produced by matrix() and ratingMatrix().
 */

declare(strict_types=1);

class Interaction extends Model
{
    /** Weight applied to each interaction type. */
    public const WEIGHTS = [
        'view'     => 1.0,
        'favorite' => 3.0,
        'review'   => 4.0,
        'rating'   => 5.0,
    ];

    protected function table(): string
    {
        return 'interactions';
    }

    public function log(int $userId, int $destinationId, string $type): void
    {
        if (!isset(self::WEIGHTS[$type])) {
            return;
        }
        $this->db->execute(
            'INSERT INTO interactions (user_id, destination_id, type, weight) VALUES (?, ?, ?, ?)',
            [$userId, $destinationId, $type, self::WEIGHTS[$type]]
        );
    }

    /** Existence check for "has this user already viewed the page". */
    public function has(int $userId, int $destinationId, string $type): bool
    {
        return (int) $this->db->fetchColumn(
            'SELECT COUNT(*) FROM interactions WHERE user_id = ? AND destination_id = ? AND type = ?',
            [$userId, $destinationId, $type]
        ) > 0;
    }

    /**
     * Aggregated user x destination interaction matrix.
     *
     * @return array<int,array<int,float>> matrix[userId][destinationId] => score
     */
    public function matrix(): array
    {
        $rows = $this->db->fetchAll(
            'SELECT user_id, destination_id, SUM(weight) AS score
             FROM interactions
             GROUP BY user_id, destination_id'
        );

        $matrix = [];
        foreach ($rows as $row) {
            $matrix[(int) $row['user_id']][(int) $row['destination_id']] = (float) $row['score'];
        }
        return $matrix;
    }

    /**
     * User x destination matrix built from explicit ratings (1..5). Preferred
     * over the raw interaction matrix when enough ratings exist.
     *
     * @return array<int,array<int,float>>
     */
    public function ratingMatrix(): array
    {
        $rows = $this->db->fetchAll(
            'SELECT user_id, destination_id, AVG(rating) AS score
             FROM reviews
             WHERE status = "published"
             GROUP BY user_id, destination_id'
        );
        $matrix = [];
        foreach ($rows as $row) {
            $matrix[(int) $row['user_id']][(int) $row['destination_id']] = (float) $row['score'];
        }
        return $matrix;
    }

    /** Combine ratings and interaction scores into a single matrix. */
    public function combinedMatrix(): array
    {
        $combined = $this->matrix();
        $ratings = $this->ratingMatrix();
        foreach ($ratings as $userId => $destinations) {
            foreach ($destinations as $destinationId => $score) {
                // Ratings are the strongest signal: take the max of the two.
                $existing = $combined[$userId][$destinationId] ?? 0.0;
                $combined[$userId][$destinationId] = max($existing, $score);
            }
        }
        return $combined;
    }

    public function countAll(): int
    {
        return (int) $this->db->fetchColumn('SELECT COUNT(*) FROM interactions');
    }
}
