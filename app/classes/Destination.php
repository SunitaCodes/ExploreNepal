<?php
/**
 * Destination - destination catalogue queries (listing, filtering, CRUD).
 */

declare(strict_types=1);

class Destination extends Model
{
    protected function table(): string
    {
        return 'destinations';
    }

    public const CATEGORIES = ['trekking', 'cultural', 'wildlife', 'lake', 'adventure', 'pilgrimage'];
    public const REGIONS = ['Gandaki', 'Lumbini', 'Bagmati', 'Province 1', 'Province 2', 'Karnali', 'Sudurpashchim'];
    public const BUDGETS = ['low', 'medium', 'high'];
    public const DIFFICULTIES = ['easy', 'moderate', 'challenging'];

    /**
     * Filtered + sorted listing with pagination.
     *
     * @param array $filters q, category, region, budget, difficulty, sort
     */
    public function paginate(array $filters = [], int $limit = 9, int $offset = 0): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $order = $this->buildOrder($filters['sort'] ?? 'popular');

        $params[] = $limit;
        $params[] = $offset;

        return $this->db->fetchAll(
            "SELECT * FROM destinations {$where} ORDER BY {$order} LIMIT ? OFFSET ?",
            $params
        );
    }

    public function countFiltered(array $filters = []): int
    {
        [$where, $params] = $this->buildWhere($filters);
        return (int) $this->db->fetchColumn("SELECT COUNT(*) FROM destinations {$where}", $params);
    }

    private function buildWhere(array $filters): array
    {
        $conditions = [];
        $params = [];

        if (!empty($filters['q'])) {
            $like = '%' . $filters['q'] . '%';
            $conditions[] = '(name LIKE ? OR short_description LIKE ? OR description LIKE ? OR region LIKE ? OR category LIKE ? OR activities LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like, $like);
        }
        if (!empty($filters['category']) && in_array($filters['category'], self::CATEGORIES, true)) {
            $conditions[] = 'category = ?';
            $params[] = $filters['category'];
        }
        if (!empty($filters['region']) && in_array($filters['region'], self::REGIONS, true)) {
            $conditions[] = 'region = ?';
            $params[] = $filters['region'];
        }
        if (!empty($filters['budget']) && in_array($filters['budget'], self::BUDGETS, true)) {
            $conditions[] = 'budget_level = ?';
            $params[] = $filters['budget'];
        }
        if (!empty($filters['difficulty']) && in_array($filters['difficulty'], self::DIFFICULTIES, true)) {
            $conditions[] = 'difficulty = ?';
            $params[] = $filters['difficulty'];
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        return [$where, $params];
    }

    private function buildOrder(string $sort): string
    {
        return match ($sort) {
            'rating'     => 'rating_avg DESC, rating_count DESC',
            'reviews'    => 'rating_count DESC, rating_avg DESC',
            'name'       => 'name ASC',
            'newest'     => 'created_at DESC',
            'price_low'  => "FIELD(budget_level,'low','medium','high') ASC, name ASC",
            'price_high' => "FIELD(budget_level,'high','medium','low') ASC, name ASC",
            default      => 'featured DESC, rating_count DESC, rating_avg DESC',
        };
    }

    public function findBySlug(string $slug): ?array
    {
        return $this->db->fetch('SELECT * FROM destinations WHERE slug = ? LIMIT 1', [$slug]);
    }

    public function titleCase(string $value): string
    {
        return ucwords(str_replace('-', ' ', $value));
    }

    /** Destinations flagged as featured, for the home page hero cards. */
    public function featured(int $limit = 6): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM destinations WHERE featured = 1 ORDER BY rating_avg DESC LIMIT ?',
            [$limit]
        );
    }

    /** Most popular by rating count / favourites. */
    public function popular(int $limit = 6): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM destinations ORDER BY rating_count DESC, favorite_count DESC, rating_avg DESC LIMIT ?',
            [$limit]
        );
    }

    public function topRated(int $limit = 6): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM destinations WHERE rating_count > 0 ORDER BY rating_avg DESC, rating_count DESC LIMIT ?',
            [$limit]
        );
    }

    public function all(): array
    {
        return $this->db->fetchAll('SELECT * FROM destinations ORDER BY name ASC');
    }

    /** Distinct category list actually present in the data. */
    public function categories(): array
    {
        return $this->db->fetchAll(
            'SELECT category, COUNT(*) AS total FROM destinations GROUP BY category ORDER BY category ASC'
        );
    }

    public function regions(): array
    {
        return $this->db->fetchAll(
            'SELECT region, COUNT(*) AS total FROM destinations GROUP BY region ORDER BY region ASC'
        );
    }

    public function incrementView(int $id): void
    {
        $this->db->execute('UPDATE destinations SET view_count = view_count + 1 WHERE id = ?', [$id]);
    }

    /** Recompute cached rating/favourite aggregates after a review change. */
    public function refreshAggregates(int $id): void
    {
        $this->db->execute(
            'UPDATE destinations d SET
                d.rating_avg = COALESCE((SELECT ROUND(AVG(r.rating),2) FROM reviews r
                    WHERE r.destination_id = d.id AND r.status = "published"), 0),
                d.rating_count = (SELECT COUNT(*) FROM reviews r
                    WHERE r.destination_id = d.id AND r.status = "published"),
                d.favorite_count = (SELECT COUNT(*) FROM favorites f WHERE f.destination_id = d.id)
             WHERE d.id = ?',
            [$id]
        );
    }

    /**
     * Insert or update a destination. $data keys mirror the table columns.
     * When updating, pass $id.
     */
    public function save(array $data, ?int $id = null): int
    {
        $columns = [
            'name', 'slug', 'category', 'region', 'short_description', 'description',
            'location', 'latitude', 'longitude', 'activities', 'best_season',
            'suggested_duration', 'duration_days', 'budget_level', 'difficulty',
            'image_url', 'featured',
        ];

        $values = [];
        foreach ($columns as $column) {
            $values[$column] = $data[$column] ?? null;
        }
        $values['featured'] = !empty($values['featured']) ? 1 : 0;
        $values['duration_days'] = (int) ($values['duration_days'] ?? 1);
        $values['latitude'] = ($values['latitude'] === '' || $values['latitude'] === null) ? null : (float) $values['latitude'];
        $values['longitude'] = ($values['longitude'] === '' || $values['longitude'] === null) ? null : (float) $values['longitude'];

        if ($id === null) {
            $placeholders = implode(', ', array_fill(0, count($columns), '?'));
            $sql = 'INSERT INTO destinations (`' . implode('`,`', $columns) . '`) VALUES (' . $placeholders . ')';
            return $this->db->insert($sql, array_values($values));
        }

        $assignments = implode(', ', array_map(fn ($c) => "`{$c}` = ?", $columns));
        $sql = "UPDATE destinations SET {$assignments} WHERE id = ?";
        $params = array_values($values);
        $params[] = $id;
        $this->db->execute($sql, $params);
        return $id;
    }

    public function deleteDestination(int $id): bool
    {
        return $this->db->execute('DELETE FROM destinations WHERE id = ?', [$id]) > 0;
    }

    /** Generate a URL-safe unique slug. */
    public function uniqueSlug(string $name, ?int $exceptId = null): string
    {
        $base = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $name), '-'));
        if ($base === '') {
            $base = 'destination';
        }
        $slug = $base;
        $i = 2;
        while (true) {
            $sql = 'SELECT COUNT(*) FROM destinations WHERE slug = ?';
            $params = [$slug];
            if ($exceptId !== null) {
                $sql .= ' AND id <> ?';
                $params[] = $exceptId;
            }
            if ((int) $this->db->fetchColumn($sql, $params) === 0) {
                return $slug;
            }
            $slug = $base . '-' . $i++;
        }
    }
}
