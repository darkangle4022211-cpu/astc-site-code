<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Simple IP-based rate limiter persisted in MongoDB.
 */
class RateLimiter
{
    private string $bucket;
    private int $max;
    private int $window; // seconds

    public function __construct(string $bucket, int $max = 20, int $window = 60)
    {
        $this->bucket = $bucket;
        $this->max = $max;
        $this->window = $window;
    }

    public function attempt(string $key, int $weight = 1): bool
    {
        $db = Database::instance();
        $filter = ['bucket' => $this->bucket, 'key' => $key];
        $now = time();
        $doc = $db->findOne('rate_limits', $filter);
        if (!$doc) {
            $db->insert('rate_limits', $filter + ['hits' => $weight, 'resetAt' => new \MongoDB\BSON\UTCDateTime(($now + $this->window) * 1000)]);
            return true;
        }
        $resetMs = $doc['resetAt'] ?? null;
        if ($resetMs instanceof \DateTimeInterface) {
            $reset = $resetMs->getTimestamp();
        } elseif (is_numeric($resetMs)) {
            $reset = (int)($resetMs > 1e11 ? $resetMs / 1000 : $resetMs);
        } elseif (is_string($resetMs) && strtotime($resetMs) !== false) {
            $reset = strtotime($resetMs);
        } else {
            $reset = $now;
        }
        if ($reset <= $now) {
            $db->update('rate_limits', $filter, ['$set' => ['hits' => $weight, 'resetAt' => new \MongoDB\BSON\UTCDateTime(($now + $this->window) * 1000)]]);
            return true;
        }
        $hits = (int)($doc['hits'] ?? 0) + $weight;
        if ($hits > $this->max) {
            return false;
        }
        $db->update('rate_limits', $filter, ['$inc' => ['hits' => $weight]]);
        return true;
    }

    public function remaining(string $key): int
    {
        $doc = Database::instance()->findOne('rate_limits', ['bucket' => $this->bucket, 'key' => $key]);
        if (!$doc) {
            return $this->max;
        }
        return max(0, $this->max - (int)($doc['hits'] ?? 0));
    }

    /**
     * Clean up expired buckets. Call periodically.
     */
    public static function cleanup(): void
    {
        $db = Database::instance();
        $db->delete('rate_limits', [
            'resetAt' => ['$lt' => new \MongoDB\BSON\UTCDateTime(time() * 1000)],
        ]);
    }
}
