<?php
/**
 * Route - route planning (offline estimation) and saving routes for users.
 *
 * Distance/time estimation is a documented OFFLINE FALLBACK: it measures the
 * great-circle (haversine) distance between known places and multiplies by a
 * road-winding factor plus a fixed allowance. It does NOT call any live
 * routing service, so the numbers are clearly labelled as estimates.
 */

declare(strict_types=1);

class Route extends Model
{
    protected function table(): string
    {
        return 'routes';
    }

    /**
     * Coordinates (lat, lng) of well known Nepali towns and destinations used
     * by the offline estimator. Keyed by lower-case name.
     */
    public const PLACES = [
        'kathmandu'          => [27.7172, 85.3240],
        'pokhara'            => [28.2096, 83.9856],
        'chitwan'            => [27.5106, 84.3621],
        'sauraha'            => [27.5798, 84.4990],
        'lumbini'            => [27.4833, 83.2761],
        'bhaktapur'          => [27.6710, 85.4298],
        'patan'              => [27.6588, 85.3247],
        'nagarkot'           => [27.7154, 85.5206],
        'bandipur'           => [27.9378, 84.4100],
        'manakamana'         => [27.9100, 84.5800],
        'mugling'            => [27.8560, 84.5670],
        'ghandruk'           => [28.3772, 83.8072],
        'mustang'            => [29.1899, 83.9561],
        'jomsom'             => [28.7807, 83.7227],
        'lo manthang'        => [29.1899, 83.9561],
        'rara lake'          => [29.5275, 82.0875],
        'rara'               => [29.5275, 82.0875],
        'nepalgunj'          => [28.0500, 81.6167],
        'janakpur'           => [26.7288, 85.9256],
        'ilam'               => [26.9094, 87.9282],
        'birtamod'           => [26.6395, 88.1040],
        'dharan'             => [26.8123, 87.2830],
        'biratnagar'         => [26.4525, 87.2718],
        'birgunj'            => [27.0104, 84.8770],
        'himalaya'           => [27.0500, 85.0000],
        'everest base camp'  => [28.0026, 86.8528],
        'lukla'              => [27.6866, 86.7310],
        'namche bazaar'      => [27.8046, 86.7140],
        'annapurna base camp'=> [28.5306, 83.8781],
        'manaslu'            => [28.5497, 84.5597],
        'butwal'             => [27.7000, 83.4500],
        'narayanghat'        => [27.7000, 84.4333],
        'hetauda'            => [27.4287, 85.0322],
        'birgunj '           => [27.0104, 84.8770],
        'daman'              => [27.6060, 85.0870],
        'kurintar'           => [27.8700, 84.6200],
        'gorkha'             => [28.0000, 84.6333],
        'baglung'            => [28.2710, 83.5890],
        'beni'               => [28.3500, 83.5667],
    ];

    /** Approximate average road speed (km/h) used for the time estimate. */
    private const AVG_SPEED = 35.0;

    /** Road winding factor applied to straight-line distance. */
    private const ROAD_FACTOR = 1.28;

    /** Look up coordinates for a place name (case-insensitive, partial match). */
    public static function coordinates(string $place): ?array
    {
        $needle = strtolower(trim($place));
        if ($needle === '') {
            return null;
        }
        if (isset(self::PLACES[$needle])) {
            return self::PLACES[$needle];
        }
        foreach (self::PLACES as $name => $coords) {
            if (str_contains($needle, $name) || str_contains($name, $needle)) {
                return $coords;
            }
        }
        return null;
    }

    /** All known place names, sorted, for the route form dropdowns. */
    public static function knownPlaces(): array
    {
        $names = array_keys(self::PLACES);
        $names = array_unique(array_map('ucwords', $names));
        sort($names);
        return $names;
    }

    /** Great-circle distance in km between two coordinate pairs. */
    public static function haversine(array $a, array $b): float
    {
        $earthRadius = 6371.0;
        $latFrom = deg2rad($a[0]);
        $latTo   = deg2rad($b[0]);
        $latDiff = deg2rad($b[0] - $a[0]);
        $lngDiff = deg2rad($b[1] - $a[1]);

        $h = sin($latDiff / 2) ** 2 + cos($latFrom) * cos($latTo) * sin($lngDiff / 2) ** 2;
        return 2 * $earthRadius * asin(min(1.0, sqrt($h)));
    }

    /**
     * Build an ordered route plan.
     *
     * @param string $start       start place
     * @param string $end         destination place
     * @param array  $stops       ordered list of intermediate stops
     * @return array{
     *   ordered: array<int,array{name:string,resolved:bool}>,
     *   legs: array<int,array{from:string,to:string,distance_km:float,time_minutes:int,resolved:bool}>,
     *   total_distance_km: float,
     *   total_minutes: int,
     *   total_time: string,
     *   estimated_cost: float,
     *   is_estimate: bool
     * }
     */
    public static function plan(string $start, string $end, array $stops): array
    {
        // Assemble ordered waypoints: start -> stops -> end, dropping blanks.
        $waypoints = [];
        foreach (array_merge([$start], $stops, [$end]) as $point) {
            $point = trim((string) $point);
            if ($point !== '') {
                $waypoints[] = $point;
            }
        }

        $ordered = [];
        foreach ($waypoints as $name) {
            $ordered[] = ['name' => $name, 'resolved' => self::coordinates($name) !== null];
        }

        $legs = [];
        $totalDistance = 0.0;
        for ($i = 0; $i < count($waypoints) - 1; $i++) {
            $from = $waypoints[$i];
            $to   = $waypoints[$i + 1];
            $fromCoords = self::coordinates($from);
            $toCoords   = self::coordinates($to);

            if ($fromCoords !== null && $toCoords !== null) {
                $distance = self::haversine($fromCoords, $toCoords) * self::ROAD_FACTOR;
                $minutes = (int) round(($distance / self::AVG_SPEED) * 60);
                $resolved = true;
            } else {
                $distance = 0.0;
                $minutes = 0;
                $resolved = false;
            }

            $totalDistance += $distance;
            $legs[] = [
                'from'          => $from,
                'to'            => $to,
                'distance_km'   => round($distance, 1),
                'time_minutes'  => $minutes,
                'resolved'      => $resolved,
            ];
        }

        $totalMinutes = array_sum(array_column($legs, 'time_minutes'));

        return [
            'ordered'           => $ordered,
            'legs'              => $legs,
            'total_distance_km' => round($totalDistance, 1),
            'total_minutes'     => $totalMinutes,
            'total_time'        => self::formatMinutes($totalMinutes),
            // rough cost model: NPR 55 per km for private vehicle / mixed transport
            'estimated_cost'    => round($totalDistance * 55, 2),
            'is_estimate'       => true,
        ];
    }

    public static function formatMinutes(int $minutes): string
    {
        if ($minutes <= 0) {
            return '—';
        }
        $hours = intdiv($minutes, 60);
        $mins = $minutes % 60;
        if ($hours === 0) {
            return $mins . ' min';
        }
        return $hours . ' h' . ($mins > 0 ? ' ' . $mins . ' min' : '');
    }

    /** Save a route. Returns the new id. */
    public function save(?int $userId, string $name, string $start, string $end, array $stops, float $distanceKm, string $travelTime, float $estimatedCost, string $notes): int
    {
        return $this->db->insert(
            'INSERT INTO routes (user_id, name, start_point, end_point, stops, distance_km, travel_time, estimated_cost, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$userId, $name, $start, $end, implode(',', $stops), $distanceKm, $travelTime, $estimatedCost, $notes]
        );
    }

    public function forUser(int $userId): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM routes WHERE user_id = ? ORDER BY created_at DESC',
            [$userId]
        );
    }

    public function stops(int $routeId): array
    {
        $row = $this->db->fetch('SELECT stops FROM routes WHERE id = ?', [$routeId]);
        return $row ? list_to_array($row['stops']) : [];
    }

    public function deleteRoute(int $id): bool
    {
        return $this->db->execute('DELETE FROM routes WHERE id = ?', [$id]) > 0;
    }

    public function countForUser(int $userId): int
    {
        return (int) $this->db->fetchColumn('SELECT COUNT(*) FROM routes WHERE user_id = ?', [$userId]);
    }

    public function paginate(int $limit = 20, int $offset = 0): array
    {
        return $this->db->fetchAll(
            'SELECT r.*, u.name AS owner_name
             FROM routes r
             LEFT JOIN users u ON u.id = r.user_id
             ORDER BY r.created_at DESC
             LIMIT ? OFFSET ?',
            [$limit, $offset]
        );
    }

    public function countAll(): int
    {
        return (int) $this->db->fetchColumn('SELECT COUNT(*) FROM routes');
    }
}
