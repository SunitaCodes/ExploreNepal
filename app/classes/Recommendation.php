<?php

/**
 * Recommendation - hybrid recommender (content-based + collaborative filtering).
 *
 * This class is completely independent from the presentation layer: it takes a
 * user id, queries the database through the other models and returns ranked
 * destination recommendations with scores and human-readable explanations.
 *
 * ---------------------------------------------------------------------------
 * ALGORITHM
 * ---------------------------------------------------------------------------
 * 1. CONTENT-BASED FILTERING
 *    The user's saved preferences (interests, activities, budget, duration)
 *    are turned into a feature profile which is compared against each
 *    destination's attributes. Six weighted features are combined:
 *
 *      category match   0.30   destination category is one of the interests
 *      activity match   0.25   Jaccard similarity of activity sets
 *      region match     0.15   destination region is one of the interests
 *      budget match     0.15   1.0 exact / 0.5 neighbouring / 0 otherwise
 *      duration match   0.10   1 - normalised difference in trip length
 *      difficulty match 0.05   1 - normalised difference in difficulty rank
 *
 *    The result is a content score in [0, 1].
 *
 * 2. COLLABORATIVE FILTERING (user-based)
 *    A user x destination matrix is built from ratings and interactions.
 *    For every other user we compute the cosine similarity of the shared
 *    rating vectors, then take the top neighbours and predict a score:
 *
 *                  SUM( sim(u,n) * (score(n,i) - mean(n)) )
 *      pred(u,i) = -------------------------------------------  + mean(u)
 *                        SUM( |sim(u,n)| )
 *
 *    Cosine similarity  sim(a,b) = dot(a,b) / (||a|| * ||b||)  is computed
 *    over the destinations both users have rated/interacted with.
 *
 * 3. HYBRID COMBINATION
 *      hybrid = wc * contentScore + wf * collabScore
 *    The weights wc / wf are configurable in app/config/config.php
 *    (REC_CONTENT_WEIGHT / REC_COLLAB_WEIGHT) and are re-normalised when one
 *    of the two signals is unavailable.
 *
 * 4. FALLBACK
 *    A brand new user (no ratings, no favourites, no interactions, no saved
 *    preferences) falls back to a pure content-based / popularity ranking so
 *    the page is never empty.
 */

declare(strict_types=1);

class Recommendation
{
    private Database $db;
    private Destination $destinations;
    private Preference $preferences;
    private Interaction $interactions;
    private Favorite $favorites;

    private float $contentWeight;
    private float $collabWeight;
    private int $topN;
    private int $minOverlap;

    /** Feature weights for the content-based score (must sum to 1.0). */
    private const FEATURE_WEIGHTS = [
        'category'   => 0.30,
        'activity'   => 0.25,
        'region'     => 0.15,
        'budget'     => 0.15,
        'duration'   => 0.10,
        'difficulty' => 0.05,
    ];

    public function __construct(?Database $db = null, ?array $config = null)
    {
        $this->db = $db ?? Database::getInstance();
        $config ??= app_config('recommendation', []);
        $this->contentWeight = (float) ($config['content_weight'] ?? 0.6);
        $this->collabWeight  = (float) ($config['collab_weight'] ?? 0.4);
        $this->topN          = (int) ($config['top_n'] ?? 9);
        $this->minOverlap    = (int) ($config['min_neighbour_overlap'] ?? 1);

        $this->destinations = new Destination($this->db);
        $this->preferences  = new Preference($this->db);
        $this->interactions = new Interaction($this->db);
        $this->favorites    = new Favorite($this->db);
    }

    /**
     * Produce ranked recommendations for a user.
     *
     * @param int|null $userId  null = guest (popularity fallback)
     * @param int|null $limit   number of recommendations to return
     * @return array<int,array{destination:array,score:float,normalized:int,content_score:float,collab_score:float,explanation:string,source:string}>
     */
    public function recommend(?int $userId, ?int $limit = null): array
    {
        $limit ??= $this->topN;
        $destinations = $this->destinations->all();

        // Nothing to recommend - return an empty list and let the view show an
        // empty state.
        if ($destinations === []) {
            return [];
        }

        // Guests get a popularity-based fallback list.
        if ($userId === null) {
            return $this->fallback($destinations, $limit, 'Sign in to get personalised recommendations');
        }

        $preference   = $this->preferences->forUser($userId);
        $hasProfile   = $this->preferences->exists($userId)
            && ($preference['interests'] !== '' || $preference['activities'] !== '');

        $matrix       = $this->interactions->combinedMatrix();
        $collabScores = $this->collaborativeScores($userId, $matrix);
        $hasCollab    = $collabScores !== [] && $this->hasUserSignal($userId, $matrix);

        $contentScores = $this->contentScores($preference, $destinations);

        // If neither signal exists, use the popularity fallback.
        if (!$hasProfile && !$hasCollab) {
            return $this->fallback($destinations, $limit, 'Popular destinations, rated highly by other travellers');
        }

        // Re-normalise the weights when one signal is missing.
        $wc = $this->contentWeight;
        $wf = $this->collabWeight;
        if (!$hasCollab) {
            $wc = 1.0;
            $wf = 0.0;
        } elseif (!$hasProfile) {
            $wc = 0.0;
            $wf = 1.0;
        }
        $sum = $wc + $wf;
        $wc /= $sum;
        $wf /= $sum;

        // Normalise the collaborative predictions to [0, 1] using the max.
        $maxCollab = $collabScores ? max($collabScores) : 0.0;

        // Bonus for destinations the user already favourited (slight boost so
        // their interests resurface) is intentionally NOT applied: favourites
        // are part of the collaborative matrix instead.

        $results = [];
        foreach ($destinations as $destination) {
            $id = (int) $destination['id'];
            $content = $contentScores[$id] ?? 0.0;
            $collab  = ($maxCollab > 0 && isset($collabScores[$id]))
                ? min(1.0, $collabScores[$id] / $maxCollab)
                : 0.0;

            $hybrid = $wc * $content + $wf * $collab;

            $results[] = [
                'destination'   => $destination,
                'hybrid'        => $hybrid,
                'content_score' => round($content, 4),
                'collab_score'  => round($collab, 4),
                'raw_collab'    => $collabScores[$id] ?? 0.0,
                'explanation'   => $this->explain($destination, $preference, $content, $collab, $hasProfile, $hasCollab),
                'source'        => $hasProfile && $hasCollab ? 'hybrid'
                    : ($hasProfile ? 'content-based' : 'collaborative'),
            ];
        }

        // Sort by hybrid score (descending); break ties with popularity.
        usort($results, static function ($a, $b) {
            if (abs($a['hybrid'] - $b['hybrid']) < 1e-9) {
                return ($b['destination']['rating_count'] <=> $a['destination']['rating_count']);
            }
            return $b['hybrid'] <=> $a['hybrid'];
        });

        $results = array_slice($results, 0, $limit);

        // Normalise the displayed score to 0-100 relative to the best match.
        $best = $results[0]['hybrid'] ?? 0.0;
        foreach ($results as &$row) {
            $row['normalized'] = $best > 0 ? (int) round(($row['hybrid'] / $best) * 100) : 0;
            unset($row['hybrid'], $row['raw_collab']);
        }
        unset($row);

        return $results;
    }

    /** Popularity fallback used for guests / users with no signal at all. */
    private function fallback(array $destinations, int $limit, string $reason): array
    {
        usort($destinations, static function ($a, $b) {
            $scoreA = ((float) $a['rating_avg'] * 2) + (int) $a['rating_count'] + ((int) $a['favorite_count'] * 0.5);
            $scoreB = ((float) $b['rating_avg'] * 2) + (int) $b['rating_count'] + ((int) $b['favorite_count'] * 0.5);
            return $scoreB <=> $scoreA;
        });

        $destinations = array_slice($destinations, 0, $limit);
        $results = [];
        $max = 0.0;
        foreach ($destinations as $d) {
            $max = max($max, ((float) $d['rating_avg'] * 20) + (int) $d['rating_count']);
        }
        foreach ($destinations as $d) {
            $raw = ((float) $d['rating_avg'] * 20) + (int) $d['rating_count'];
            $results[] = [
                'destination'   => $d,
                'normalized'    => $max > 0 ? (int) round(($raw / $max) * 100) : 0,
                'content_score' => 0.0,
                'collab_score'  => 0.0,
                'explanation'   => $reason . '. Highly rated by travellers with '
                    . (int) $d['rating_count'] . ' review(s).',
                'source'        => 'popularity',
            ];
        }
        return $results;
    }

    // -----------------------------------------------------------------------
    // Content-based filtering
    // -----------------------------------------------------------------------

    /** @return array<int,float> destination id => content score in [0,1] */
    public function contentScores(array $preference, array $destinations): array
    {
        $interests  = array_map('strtolower', list_to_array($preference['interests'] ?? ''));
        $activities = array_map('strtolower', list_to_array($preference['activities'] ?? ''));
        $budget     = strtolower($preference['budget'] ?? 'medium');
        $duration   = max(1, (int) ($preference['duration'] ?? 5));
        $difficulty = $this->preferredDifficulty($interests, $activities);

        $scores = [];
        foreach ($destinations as $destination) {
            $scores[(int) $destination['id']] = $this->contentScore(
                $destination,
                $interests,
                $activities,
                $budget,
                $duration,
                $difficulty
            );
        }
        return $scores;
    }

    private function contentScore(array $d, array $interests, array $activities, string $budget, int $duration, int $difficulty): float
    {
        $features = [];
        $w = self::FEATURE_WEIGHTS;

        // Category match
        $features['category'] = in_array(strtolower($d['category']), $interests, true) ? 1.0 : 0.0;

        // Activity overlap (Jaccard index)
        $dActivities = array_map('strtolower', list_to_array($d['activities']));
        $features['activity'] = $this->jaccard($activities, $dActivities);

        // Region match
        $features['region'] = in_array(strtolower($d['region']), $interests, true) ? 1.0 : 0.0;

        // Budget match
        $features['budget'] = $this->budgetSimilarity($budget, strtolower($d['budget_level']));

        // Duration match
        $dDuration = max(1, (int) $d['duration_days']);
        $features['duration'] = max(0.0, 1 - (abs($dDuration - $duration) / max($dDuration, $duration)));

        // Difficulty match
        $rank = ['easy' => 0, 'moderate' => 1, 'challenging' => 2];
        $diff = abs(($rank[strtolower($d['difficulty'])] ?? 1) - $difficulty) / 2;
        $features['difficulty'] = max(0.0, 1 - $diff);

        $score = 0.0;
        foreach ($features as $name => $value) {
            $score += $w[$name] * $value;
        }
        return max(0.0, min(1.0, $score));
    }

    /** Jaccard similarity of two string sets (case-insensitive). */
    private function jaccard(array $a, array $b): float
    {
        $a = array_unique($a);
        $b = array_unique($b);
        if ($a === [] || $b === []) {
            return 0.0;
        }
        $intersect = count(array_intersect($a, $b));
        $union = count(array_unique(array_merge($a, $b)));
        return $union === 0 ? 0.0 : $intersect / $union;
    }

    private function budgetSimilarity(string $userBudget, string $destBudget): float
    {
        $rank = ['low' => 0, 'medium' => 1, 'high' => 2];
        $u = $rank[$userBudget] ?? 1;
        $d = $rank[$destBudget] ?? 1;
        $distance = abs($u - $d);
        return match ($distance) {
            0 => 1.0,
            1 => 0.5,
            default => 0.0,
        };
    }

    /** Derive a preferred difficulty rank (0 easy, 1 moderate, 2 challenging). */
    private function preferredDifficulty(array $interests, array $activities): int
    {
        $haystack = implode(' ', array_merge($interests, $activities));
        if (preg_match('/trek|hike|mountaineer|climb|adventur|expedition/', $haystack)) {
            return 2;
        }
        if (preg_match('/safari|cycling|rafting|paragliding|walk|nature/', $haystack)) {
            return 1;
        }
        return 0;
    }

    // -----------------------------------------------------------------------
    // Collaborative filtering
    // -----------------------------------------------------------------------

    /** Does the user have any rating / interaction / favourite signal? */
    private function hasUserSignal(int $userId, array $matrix): bool
    {
        if (isset($matrix[$userId]) && $matrix[$userId] !== []) {
            return true;
        }
        return $this->favorites->countForUser($userId) > 0;
    }

    /**
     * Predict a collaborative score for every destination for $userId.
     *
     * @param array<int,array<int,float>> $matrix user => destination => score
     * @return array<int,float> destination id => predicted score
     */
    public function collaborativeScores(int $userId, array $matrix): array
    {
        if (!isset($matrix[$userId]) || $matrix[$userId] === []) {
            return [];
        }

        $target = $matrix[$userId];
        $targetMean = array_sum($target) / count($target);

        // Compute similarity against every other user.
        $neighbours = [];
        foreach ($matrix as $otherId => $otherRatings) {
            if ($otherId === $userId) {
                continue;
            }
            $sim = $this->cosineSimilarity($target, $otherRatings, $this->minOverlap);
            if ($sim > 0.0) {
                $neighbours[$otherId] = ['sim' => $sim, 'ratings' => $otherRatings];
            }
        }

        if ($neighbours === []) {
            return [];
        }

        // Use the most similar neighbours only.
        uasort($neighbours, static fn($a, $b) => $b['sim'] <=> $a['sim']);
        $neighbours = array_slice($neighbours, 0, 20, true);

        // Predict a score for each destination the neighbours have rated.
        $predictions = [];
        foreach ($neighbours as $info) {
            $neighbourRatings = $info['ratings'];
            $neighbourMean = array_sum($neighbourRatings) / count($neighbourRatings);
            foreach ($neighbourRatings as $destinationId => $score) {
                // Skip destinations the target user already knows about.
                if (isset($target[$destinationId])) {
                    continue;
                }
                $predictions[$destinationId]['num'] = ($predictions[$destinationId]['num'] ?? 0.0)
                    + $info['sim'] * ($score - $neighbourMean);
                $predictions[$destinationId]['den'] = ($predictions[$destinationId]['den'] ?? 0.0)
                    + abs($info['sim']);
            }
        }

        $scores = [];
        foreach ($predictions as $destinationId => $parts) {
            if ($parts['den'] <= 0) {
                continue;
            }
            $predicted = $targetMean + ($parts['num'] / $parts['den']);
            $scores[(int) $destinationId] = max(0.0, $predicted);
        }
        return $scores;
    }

    /**
     * Cosine similarity between two users' rating vectors, computed over the
     * destinations they both rated. Returns 0 when the overlap is too small.
     */
    public function cosineSimilarity(array $a, array $b, int $minOverlap = 1): float
    {
        $shared = array_intersect_key($a, $b);
        if (count($shared) < $minOverlap) {
            return 0.0;
        }

        $dot = 0.0;
        $normA = 0.0;
        $normB = 0.0;

        // Dot product / norms over the shared dimensions, using the full vector
        // norms so that users with more ratings are not unfairly rewarded.
        foreach ($shared as $key => $value) {
            $dot += $value * $b[$key];
        }
        foreach ($a as $value) {
            $normA += $value ** 2;
        }
        foreach ($b as $value) {
            $normB += $value ** 2;
        }

        if ($normA <= 0 || $normB <= 0) {
            return 0.0;
        }
        return $dot / (sqrt($normA) * sqrt($normB));
    }

    /**
     * Users most similar to the given user (used on the recommendations page to
     * explain the collaborative part).
     *
     * @return array<int,array{user_id:int,similarity:float,shared:int}>
     */
    public function similarUsers(int $userId, int $limit = 5): array
    {
        $matrix = $this->interactions->combinedMatrix();
        if (!isset($matrix[$userId])) {
            return [];
        }
        $target = $matrix[$userId];
        $result = [];
        foreach ($matrix as $otherId => $ratings) {
            if ($otherId === $userId) {
                continue;
            }
            $shared = count(array_intersect_key($target, $ratings));
            $sim = $this->cosineSimilarity($target, $ratings);
            if ($sim > 0) {
                $result[] = ['user_id' => $otherId, 'similarity' => round($sim, 3), 'shared' => $shared];
            }
        }
        usort($result, static fn($a, $b) => $b['similarity'] <=> $a['similarity']);
        return array_slice($result, 0, $limit);
    }

    // -----------------------------------------------------------------------
    // Explanations
    // -----------------------------------------------------------------------

    private function explain(array $d, array $preference, float $content, float $collab, bool $hasProfile, bool $hasCollab): string
    {
        $reasons = [];

        $interests = array_map('strtolower', list_to_array($preference['interests'] ?? ''));
        if (in_array(strtolower($d['category']), $interests, true)) {
            $reasons[] = 'matches your interest in ' . $d['category'] . ' travel';
        }
        if (in_array(strtolower($d['region']), $interests, true)) {
            $reasons[] = 'is in the ' . $d['region'] . ' region you like';
        }

        $userActivities = array_map('strtolower', list_to_array($preference['activities'] ?? ''));
        $overlap = array_intersect($userActivities, array_map('strtolower', list_to_array($d['activities'])));
        if ($overlap !== []) {
            $reasons[] = 'offers ' . implode(', ', array_slice($overlap, 0, 3));
        }

        if ($hasCollab && $collab > 0.05) {
            $reasons[] = 'is popular with travellers who share your taste (similarity-based)';
        }

        if ($reasons === []) {
            if ($hasProfile) {
                return 'Close to your saved preferences on budget and trip length.';
            }
            return 'Highly rated by other ExploreNepal travellers.';
        }

        return 'This destination ' . implode(' and ', array_slice($reasons, 0, 3)) . '.';
    }

    /** Weights actually in use (for display on the recommendations page). */
    public function weights(): array
    {
        return [
            'content' => $this->contentWeight,
            'collaborative' => $this->collabWeight,
        ];
    }
}
