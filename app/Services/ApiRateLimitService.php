<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
 * @api Stable API available for plugins/themes
 *
 * Dixlase is dual-licensed. You may use this file under either:
 *
 *   (a) the GNU Affero General Public License version 3, as
 *       published by the Free Software Foundation, together with the
 *       Dixlase Plugin and Theme Exception (see
 *       LICENSE-EXCEPTIONS for full exception terms); or
 *
 *   (b) a commercial license agreement obtained from exc-D inc.
 *       (see LICENSE-COMMERCIAL, or contact info@dixlase.org).
 *
 * Unless you have entered into a commercial license agreement, this
 * file is governed by the AGPL terms below.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, version 3 of the License.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

namespace App\Services;

use App\Models\ApiKey;
use App\Models\ApiRequestLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * API Rate Limit Service
 *
 * Used as the foundation for API rate limiting functionality in beta version
 */
class ApiRateLimitService
{
    /**
     * Requests a minute for a key that has no limit of its own, when the
     * "Default Rate Limit" setting cannot be read.
     */
    public const FALLBACK_RATE_LIMIT = 60;

    /**
     * Default rate limit (per minute) set with setDefaultRateLimit(). Null
     * means the "Default Rate Limit" setting (`api_rate_limit`) decides.
     */
    protected ?int $defaultRateLimit = null;

    /**
     * Default per-IP rate limit (per minute)
     */
    protected int $defaultIpRateLimit = 100;

    /**
     * Rate limit window (seconds)
     */
    protected int $windowSeconds = 60;

    /**
     * Request attribute the throttle middleware stores its result under, so
     * the request log records the count the request was admitted with.
     */
    public const REQUEST_ATTRIBUTE = 'api_rate_limit';

    /**
     * Count one request against the API key's limit and report the result.
     *
     * The count lives in Laravel's cache-backed RateLimiter, so admitting a
     * request no longer counts ApiRequestLog rows. A refused request is not
     * counted, which keeps a caller that keeps retrying from extending its
     * own window.
     */
    public function attemptRateLimit(ApiKey $apiKey): array
    {
        return $this->attempt($this->apiKeyLimiterKey($apiKey), $this->apiKeyLimit($apiKey));
    }

    /**
     * Count one request against the per-IP limit and report the result.
     */
    public function attemptIpRateLimit(string $ipAddress, ?int $limit = null): array
    {
        return $this->attempt($this->ipLimiterKey($ipAddress), $limit ?? $this->defaultIpRateLimit);
    }

    /**
     * Report the API key's current count without counting a request.
     */
    public function checkRateLimit(ApiKey $apiKey): array
    {
        return $this->report($this->apiKeyLimiterKey($apiKey), $this->apiKeyLimit($apiKey));
    }

    /**
     * Report the IP address's current count without counting a request.
     */
    public function checkIpRateLimit(string $ipAddress, ?int $limit = null): array
    {
        return $this->report($this->ipLimiterKey($ipAddress), $limit ?? $this->defaultIpRateLimit);
    }

    /**
     * Count a request against a limiter key unless the limit is reached.
     */
    protected function attempt(string $key, int $limit): array
    {
        if (RateLimiter::tooManyAttempts($key, $limit)) {
            return $this->report($key, $limit, true);
        }

        RateLimiter::hit($key, $this->windowSeconds);

        return $this->report($key, $limit, false);
    }

    /**
     * Build the rate limit result for a limiter key.
     *
     * @param  bool|null  $limited  Whether the request was refused; null
     *                              means "would the next request be refused"
     */
    protected function report(string $key, int $limit, ?bool $limited = null): array
    {
        $currentCount = (int) RateLimiter::attempts($key);
        $availableIn = $currentCount > 0 ? RateLimiter::availableIn($key) : $this->windowSeconds;

        return [
            'is_limited' => $limited ?? $currentCount >= $limit,
            'limit' => $limit,
            'remaining' => max(0, $limit - $currentCount),
            'current' => $currentCount,
            'reset_at' => Carbon::now()->addSeconds($availableIn),
            'retry_after' => $availableIn,
            'window_seconds' => $this->windowSeconds,
        ];
    }

    /**
     * Requests a minute for a key without a limit of its own.
     *
     * The "Default Rate Limit" setting on the API management screen, unless
     * setDefaultRateLimit() set one. A setting that cannot be read (no
     * database yet, a broken row) falls back to FALLBACK_RATE_LIMIT rather
     * than failing the request.
     */
    public function defaultRateLimit(): int
    {
        if ($this->defaultRateLimit !== null) {
            return $this->defaultRateLimit;
        }

        try {
            $value = app(\App\Contracts\Repositories\ApiSettingRepositoryInterface::class)
                ->get('api_rate_limit', self::FALLBACK_RATE_LIMIT);
        } catch (\Throwable) {
            return self::FALLBACK_RATE_LIMIT;
        }

        $limit = filter_var($value, FILTER_VALIDATE_INT);

        return is_int($limit) && $limit >= 1 ? $limit : self::FALLBACK_RATE_LIMIT;
    }

    protected function apiKeyLimit(ApiKey $apiKey): int
    {
        return $apiKey->rate_limit ?? $this->defaultRateLimit();
    }

    protected function apiKeyLimiterKey(ApiKey $apiKey): string
    {
        return 'api-rate-limit|key|'.$apiKey->id.'|'.$this->windowSeconds;
    }

    protected function ipLimiterKey(string $ipAddress): string
    {
        return 'api-rate-limit|ip|'.$ipAddress.'|'.$this->windowSeconds;
    }

    /**
     * Check per-endpoint rate limit
     */
    public function checkEndpointRateLimit(
        string $endpoint,
        ?int $apiKeyId = null,
        ?int $limit = null
    ): array {
        $limit = $limit ?? $this->defaultRateLimit();
        $currentCount = ApiRequestLog::getRequestCountByEndpoint($endpoint, $apiKeyId, $this->windowSeconds);
        $remaining = max(0, $limit - $currentCount);
        $isLimited = $currentCount >= $limit;

        return [
            'is_limited' => $isLimited,
            'limit' => $limit,
            'remaining' => $remaining,
            'current' => $currentCount,
            'reset_at' => Carbon::now()->addSeconds($this->windowSeconds),
        ];
    }

    /**
     * Record API request
     */
    public function logRequest(
        Request $request,
        ?ApiKey $apiKey = null,
        int $responseCode = 200,
        ?int $responseTimeMs = null,
        ?int $responseSize = null,
        ?string $errorCode = null,
        ?string $errorMessage = null
    ): ApiRequestLog {
        $rateLimitInfo = $request->attributes->get(self::REQUEST_ATTRIBUTE);
        if (! is_array($rateLimitInfo)) {
            $rateLimitInfo = $apiKey
                ? $this->checkRateLimit($apiKey)
                : $this->checkIpRateLimit((string) $request->ip());
        }

        return ApiRequestLog::logRequest([
            'api_key_id' => $apiKey?->id,
            'api_key_prefix' => $apiKey?->key_prefix,
            'method' => $request->method(),
            'endpoint' => $this->extractEndpoint($request),
            'path' => $request->path(),
            'query_params' => $request->query() ?: null,
            'request_size' => strlen($request->getContent()),
            'response_code' => $responseCode,
            'response_size' => $responseSize,
            'response_time_ms' => $responseTimeMs,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'rate_limited' => $rateLimitInfo['is_limited'],
            'current_rate' => $rateLimitInfo['current'],
            'error_code' => $errorCode,
            'error_message' => $errorMessage,
        ]);
    }

    /**
     * Extract endpoint (normalize parameters)
     */
    protected function extractEndpoint(Request $request): string
    {
        $path = $request->path();

        // Replace numeric IDs with {id}
        $endpoint = preg_replace('/\/\d+/', '/{id}', $path);

        // Replace UUIDs with {uuid}
        $endpoint = preg_replace(
            '/\/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/i',
            '/{uuid}',
            $endpoint
        );

        return '/'.ltrim($endpoint, '/');
    }

    /**
     * Generate rate limit headers
     */
    public function getRateLimitHeaders(array $rateLimitInfo): array
    {
        return [
            'X-RateLimit-Limit' => $rateLimitInfo['limit'],
            'X-RateLimit-Remaining' => $rateLimitInfo['remaining'],
            'X-RateLimit-Reset' => $rateLimitInfo['reset_at']->timestamp,
        ];
    }

    /**
     * Generate response data when rate limit is exceeded
     */
    public function getRateLimitExceededResponse(array $rateLimitInfo): array
    {
        return [
            'error' => 'rate_limit_exceeded',
            'message' => 'Too many requests. Please try again later.',
            'retry_after' => $rateLimitInfo['retry_after'] ?? $this->windowSeconds,
            'limit' => $rateLimitInfo['limit'],
            'current' => $rateLimitInfo['current'],
        ];
    }

    /**
     * Get usage statistics for API key
     */
    public function getApiKeyStats(int $apiKeyId, int $days = 7): array
    {
        return ApiRequestLog::getUsageStats($apiKeyId, $days);
    }

    /**
     * Get overall API usage statistics
     */
    public function getOverallStats(int $days = 7): array
    {
        $cutoffDate = Carbon::now()->subDays($days);

        $logs = ApiRequestLog::where('requested_at', '>=', $cutoffDate)->get();

        return [
            'period_days' => $days,
            'total_requests' => $logs->count(),
            'successful_requests' => $logs->whereBetween('response_code', [200, 299])->count(),
            'error_requests' => $logs->where('response_code', '>=', 400)->count(),
            'rate_limited_requests' => $logs->where('rate_limited', true)->count(),
            'average_response_time_ms' => round($logs->avg('response_time_ms'), 2),
            'unique_api_keys' => $logs->pluck('api_key_id')->filter()->unique()->count(),
            'unique_ips' => $logs->pluck('ip_address')->unique()->count(),
            'top_endpoints' => $logs->pluck('endpoint')
                ->countBy()
                ->sortDesc()
                ->take(10)
                ->toArray(),
            'error_rate' => $logs->count() > 0
                ? round($logs->where('response_code', '>=', 400)->count() / $logs->count() * 100, 2)
                : 0,
        ];
    }

    /**
     * Update rate limit settings
     */
    public function setDefaultRateLimit(int $limit): self
    {
        $this->defaultRateLimit = $limit;

        return $this;
    }

    /**
     * Update per-IP rate limit settings
     */
    public function setDefaultIpRateLimit(int $limit): self
    {
        $this->defaultIpRateLimit = $limit;

        return $this;
    }

    /**
     * Update window size
     */
    public function setWindowSeconds(int $seconds): self
    {
        $this->windowSeconds = $seconds;

        return $this;
    }

    /**
     * Clean up old logs
     */
    public function cleanupOldLogs(int $daysOld = 30): int
    {
        return ApiRequestLog::cleanupOldLogs($daysOld);
    }
}
