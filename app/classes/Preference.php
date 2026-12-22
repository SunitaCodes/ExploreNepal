<?php
/**
 * Preference - per-user travel preferences used by the content-based filter.
 */

declare(strict_types=1);

class Preference extends Model
{
    protected function table(): string
    {
        return 'preferences';
    }

    /** Return the user's preference row, or sensible defaults for new users. */
    public function forUser(int $userId): array
    {
        $row = $this->db->fetch('SELECT * FROM preferences WHERE user_id = ? LIMIT 1', [$userId]);
        if ($row === null) {
            return [
                'user_id'    => $userId,
                'interests'  => '',
                'budget'     => 'medium',
                'duration'   => 5,
                'activities' => '',
            ];
        }
        return $row;
    }

    /** True when the user has explicitly saved a preference row. */
    public function exists(int $userId): bool
    {
        return (int) $this->db->fetchColumn(
            'SELECT COUNT(*) FROM preferences WHERE user_id = ?',
            [$userId]
        ) > 0;
    }

    /**
     * Insert or update preferences.
     *
     * @param array $interests  list of categories / regions
     * @param array $activities list of activities
     */
    public function save(int $userId, array $interests, string $budget, int $duration, array $activities): void
    {
        $this->db->execute(
            'INSERT INTO preferences (user_id, interests, budget, duration, activities)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                interests = VALUES(interests),
                budget = VALUES(budget),
                duration = VALUES(duration),
                activities = VALUES(activities)',
            [
                $userId,
                implode(',', $interests),
                $budget,
                $duration,
                implode(',', $activities),
            ]
        );
    }

    /** Interests as an array (helper for views and the recommender). */
    public function interestList(array $preference): array
    {
        return list_to_array($preference['interests'] ?? '');
    }

    public function activityList(array $preference): array
    {
        return list_to_array($preference['activities'] ?? '');
    }
}
