<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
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

namespace App\Models;

use App\Enums\OperationRiskLevel;
use App\Services\Security\IntegrityKeyring;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Audit log model
 *
 * Records who / when / from where / on what / did what
 */
class AuditLog extends Model
{
    protected $table = 'audit_logs';

    protected $fillable = [
        'occurred_at',
        'severity',
        'outcome',
        'site_id',
        'category',
        'action',
        'actor_type',
        'actor_id',
        'actor_name',
        'impersonated_by_id',
        'target_type',
        'target_id',
        'target_label',
        'ip_address',
        'user_agent',
        'request_id',
        'session_id',
        'plugin_name',
        'plugin_version',
        'actor_source',
        'is_ai_generated',
        'context',
        'schema_version',
        'record_hash',
        'previous_hash',
        'chain_sequence',
        'hash_algorithm',
        'verification_status',
        'last_verified_at',
        'redacted_at',
        'redaction_id',
    ];

    protected $casts = [
        'occurred_at' => 'datetime',
        'context' => 'array',
        'is_ai_generated' => 'boolean',
        'schema_version' => 'integer',
        'chain_sequence' => 'integer',
        'hash_key_version' => 'integer',
        'last_verified_at' => 'datetime',
        'redacted_at' => 'datetime',
    ];

    // ========================================
    // Hash chain verification status constants
    // ========================================
    public const VERIFICATION_VALID = 'valid';

    public const VERIFICATION_INVALID = 'invalid';

    public const VERIFICATION_SKIPPED = 'skipped';

    /**
     * Changed on purpose by a recorded personal-data erasure. The row's own
     * hash no longer verifies, but its place in the chain still does.
     */
    public const VERIFICATION_REDACTED = 'redacted';

    // Hash algorithm of a row hashed before keying (hash_key_version 0)
    public const HASH_ALGORITHM = 'sha256';

    // Hash algorithm of a row hashed with an integrity key (#665)
    public const HASH_ALGORITHM_KEYED = 'hmac-sha256';

    // previous_hash for the first record
    public const GENESIS_HASH = 'genesis';

    /**
     * Unchained rows linked by one write before its own row. When more are
     * waiting, the new row is left unchained too and `dls:audit:integrity build`
     * links them all in order.
     */
    public const CHAIN_CATCH_UP_LIMIT = 100;

    /**
     * Table whose single row serialises writers of the hash chain
     */
    public const CHAIN_LOCK_TABLE = 'audit_log_chain_lock';

    /**
     * Whether the chain lock table exists, checked once per process
     */
    private static ?bool $chainLockAvailable = null;

    /**
     * Whether the keyed chain's column and epoch table exist, checked once
     * per process
     */
    private static ?bool $keyedChainAvailable = null;

    // ========================================
    // Severity constants
    // ========================================
    public const SEVERITY_DEBUG = 'debug';

    public const SEVERITY_INFO = 'info';

    public const SEVERITY_NOTICE = 'notice';

    public const SEVERITY_WARNING = 'warning';

    public const SEVERITY_ERROR = 'error';

    public const SEVERITY_CRITICAL = 'critical';

    public const SEVERITY_ALERT = 'alert';

    public const SEVERITY_EMERGENCY = 'emergency';

    // ========================================
    // Outcome constants
    // ========================================
    public const OUTCOME_SUCCESS = 'success';

    public const OUTCOME_FAILURE = 'failure';

    public const OUTCOME_DENIED = 'denied';

    public const OUTCOME_PENDING = 'pending';

    public const OUTCOME_UNKNOWN = 'unknown';

    // ========================================
    // Category constants
    // ========================================
    public const CATEGORY_AUTH = 'auth';

    public const CATEGORY_ACCOUNT = 'account';

    public const CATEGORY_DEVICE = 'device';

    public const CATEGORY_SECURITY = 'security';

    public const CATEGORY_SESSION = 'session';

    public const CATEGORY_EXTENSION = 'extension';

    public const CATEGORY_CONTENT = 'content';

    public const CATEGORY_SYSTEM = 'system';

    public const CATEGORY_PLUGIN = 'plugin';

    public const CATEGORY_AI = 'ai';

    // ========================================
    // Action constants - Authentication related
    // ========================================
    public const ACTION_LOGIN = 'login';

    public const ACTION_LOGOUT = 'logout';

    public const ACTION_LOGIN_FAILED = 'login_failed';

    public const ACTION_LOGIN_IDENTIFIER_CHECK = 'login_identifier_check';

    public const ACTION_LOGIN_IDENTIFIER_NOT_FOUND = 'login_identifier_not_found';

    public const ACTION_PASSKEY_AUTH_SUCCESS = 'passkey_auth_success';

    public const ACTION_PASSKEY_AUTH_FAILED = 'passkey_auth_failed';

    public const ACTION_NEW_DEVICE_LOGIN = 'new_device_login';

    public const ACTION_PASSWORD_CHANGED = 'password_changed';

    public const ACTION_PASSWORD_RESET = 'password_reset';

    public const ACTION_EMAIL_CHANGED = 'email_changed';

    public const ACTION_EMAIL_VERIFICATION_RESET = 'email_verification_reset';

    // ========================================
    // Action constants - Two-FA related
    // ========================================
    public const ACTION_TWO_FA_ENABLED = 'two_fa_enabled';

    public const ACTION_TWO_FA_DISABLED = 'two_fa_disabled';

    public const ACTION_TWO_FA_CODE_SENT = 'two_fa_code_sent';

    public const ACTION_TWO_FA_CODE_VERIFIED = 'two_fa_code_verified';

    public const ACTION_TWO_FA_CODE_FAILED = 'two_fa_code_failed';

    public const ACTION_RECOVERY_CODE_USED = 'recovery_code_used';

    public const ACTION_PASSKEY_REGISTERED = 'passkey_registered';

    public const ACTION_PASSKEY_REVOKED = 'passkey_revoked';

    public const ACTION_RECOVERY_CODES_GENERATED = 'recovery_codes_generated';

    public const ACTION_RECOVERY_CODES_REVOKED = 'recovery_codes_revoked';

    // ========================================
    // Action constants - Device related
    // ========================================
    public const ACTION_DEVICE_TRUSTED = 'device_trusted';

    public const ACTION_DEVICE_BLOCKED = 'device_blocked';

    public const ACTION_DEVICE_REMOVED = 'device_removed';

    // ========================================
    // Action constants - Security related
    // ========================================
    public const ACTION_IP_BLOCKED = 'ip_blocked';

    public const ACTION_IP_ALLOWED = 'ip_allowed';

    public const ACTION_LOCKOUT_TRIGGERED = 'lockout_triggered';

    public const ACTION_LOCKOUT_RELEASED = 'lockout_released';

    public const ACTION_STEP_UP_AUTH_REQUIRED = 'step_up_auth_required';

    public const ACTION_STEP_UP_AUTH_COMPLETED = 'step_up_auth_completed';

    public const ACTION_STEP_UP_AUTH_FAILED = 'step_up_auth_failed';

    // ========================================
    // Action constants - Session related
    // ========================================
    public const ACTION_SESSION_CREATED = 'session_created';

    public const ACTION_SESSION_DESTROYED = 'session_destroyed';

    public const ACTION_FORCED_LOGOUT = 'forced_logout';

    // ========================================
    // Action constants - Extension related
    // ========================================
    public const ACTION_PLUGIN_INSTALLED = 'plugin_installed';

    public const ACTION_PLUGIN_ENABLED = 'plugin_enabled';

    public const ACTION_PLUGIN_DISABLED = 'plugin_disabled';

    public const ACTION_PLUGIN_UNINSTALLED = 'plugin_uninstalled';

    public const ACTION_PLUGIN_DELETED = 'plugin_deleted';

    /**
     * A plugin's service provider threw while registering or booting, so the
     * plugin was skipped for that request and the site kept running
     */
    public const ACTION_PLUGIN_BOOT_FAILED = 'plugin_boot_failed';

    public const ACTION_PLUGIN_UPDATED = 'plugin_updated';

    public const ACTION_PLUGIN_UPDATE_FAILED = 'plugin_update_failed';

    public const ACTION_PLUGIN_ROLLED_BACK = 'plugin_rolled_back';

    public const ACTION_PLUGIN_ROLLBACK_FAILED = 'plugin_rollback_failed';

    // Step commands run on their own, outside an install, update or
    // rollback that records itself (dls:plugin:migrate, :migrate:rollback,
    // :migrate:refresh, :seed)
    public const ACTION_PLUGIN_MIGRATED = 'plugin_migrated';

    public const ACTION_PLUGIN_MIGRATIONS_ROLLED_BACK = 'plugin_migrations_rolled_back';

    public const ACTION_PLUGIN_SEEDED = 'plugin_seeded';

    // The recorded version was reconciled with the manifest on disk: the
    // files moved without going through an install or an update.
    public const ACTION_PLUGIN_VERSION_RECONCILED = 'plugin_version_reconciled';

    // Actions for supply chain attack defense
    public const ACTION_PLUGIN_SIGNING_KEY_CHANGED = 'plugin_signing_key_changed';

    public const ACTION_PLUGIN_AUTHOR_ID_CHANGED = 'plugin_author_id_changed';

    public const ACTION_PLUGIN_FILE_INTEGRITY_FAILED = 'plugin_file_integrity_failed';

    public const ACTION_PLUGIN_EXTERNAL_CALL_BLOCKED = 'plugin_external_call_blocked';

    // Signature trust-management actions (plugin / theme / core)
    public const ACTION_SIGNATURE_REMOVED = 'signature_removed';

    public const ACTION_SIGNATURE_WAIVED = 'signature_waived';

    public const ACTION_SIGNATURE_WAIVER_REVOKED = 'signature_waiver_revoked';

    public const ACTION_THEME_INSTALLED = 'theme_installed';

    public const ACTION_THEME_ENABLED = 'theme_enabled';

    public const ACTION_THEME_DISABLED = 'theme_disabled';

    public const ACTION_THEME_UNINSTALLED = 'theme_uninstalled';

    public const ACTION_THEME_DELETED = 'theme_deleted';

    public const ACTION_THEME_UPDATED = 'theme_updated';

    public const ACTION_THEME_UPDATE_FAILED = 'theme_update_failed';

    public const ACTION_THEME_ROLLED_BACK = 'theme_rolled_back';

    public const ACTION_THEME_ROLLBACK_FAILED = 'theme_rollback_failed';

    // Theme step commands, as for plugins, plus dls:theme:build (npm scripts)
    public const ACTION_THEME_MIGRATED = 'theme_migrated';

    public const ACTION_THEME_MIGRATIONS_ROLLED_BACK = 'theme_migrations_rolled_back';

    public const ACTION_THEME_SEEDED = 'theme_seeded';

    public const ACTION_THEME_BUILT = 'theme_built';

    public const ACTION_THEME_VERSION_RECONCILED = 'theme_version_reconciled';

    // Theme supply-chain attack defense actions (mirror plugin equivalents)
    public const ACTION_THEME_SIGNING_KEY_CHANGED = 'theme_signing_key_changed';

    public const ACTION_THEME_AUTHOR_ID_CHANGED = 'theme_author_id_changed';

    public const ACTION_THEME_FILE_INTEGRITY_FAILED = 'theme_file_integrity_failed';

    // ========================================
    // Action constants - Backup related
    // ========================================
    public const ACTION_BACKUP_CREATED = 'backup_created';

    public const ACTION_BACKUP_FAILED = 'backup_failed';

    public const ACTION_BACKUP_DELETED = 'backup_deleted';

    public const ACTION_BACKUP_RESTORED = 'backup_restored';

    public const ACTION_BACKUP_RESTORE_FAILED = 'backup_restore_failed';

    public const ACTION_BACKUP_ROLLED_BACK = 'backup_rolled_back';

    /** A restore was refused because the archive's signature did not verify (#635) */
    public const ACTION_BACKUP_SIGNATURE_REJECTED = 'backup_signature_rejected';

    /** A restore went ahead although the archive's signature did not verify (#635) */
    public const ACTION_BACKUP_SIGNATURE_OVERRIDDEN = 'backup_signature_overridden';

    // ========================================
    // Action constants - schema maintenance related
    // ========================================
    public const ACTION_SCHEMA_RETIRED = 'schema_retired';

    // ========================================
    // Action constants - core update related
    // ========================================
    public const ACTION_CORE_UPDATED = 'core_updated';

    public const ACTION_CORE_UPDATE_FAILED = 'core_update_failed';

    public const ACTION_CORE_ROLLED_BACK = 'core_rolled_back';

    public const ACTION_CORE_ROLLBACK_FAILED = 'core_rollback_failed';

    /**
     * The install itself.
     *
     * Written once, by InstallFinalizer, which both install paths pass
     * through. A site installed before this existed has no such row and
     * never will: the event is in the past and cannot be reconstructed.
     */
    public const ACTION_CORE_INSTALLED = 'core_installed';

    // ========================================
    // Action constants - settings related
    // ========================================
    public const ACTION_SETTINGS_UPDATED = 'settings_updated';

    public const ACTION_MEMBER_CREATED = 'member_created';

    public const ACTION_MEMBER_UPDATED = 'member_updated';

    public const ACTION_MEMBER_DELETED = 'member_deleted';

    public const ACTION_ROLE_CHANGED = 'role_changed';

    // ========================================
    // Action constants - API key related
    // ========================================
    public const ACTION_API_KEY_CREATED = 'api_key_created';

    public const ACTION_API_KEY_REVOKED = 'api_key_revoked';

    public const ACTION_API_KEY_REGENERATED = 'api_key_regenerated';

    public const ACTION_API_KEYS_REVOKED_ALL = 'api_keys_revoked_all';

    // ========================================
    // Action constants - integrity key (#665)
    // ========================================
    public const ACTION_INTEGRITY_KEY_CREATED = 'integrity_key_created';

    public const ACTION_INTEGRITY_KEY_ROTATED = 'integrity_key_rotated';

    /** The core file-integrity baseline was replaced on purpose (#803) */
    public const ACTION_INTEGRITY_BASELINE_REGENERATED = 'integrity_baseline_regenerated';

    /** Audit log rows deleted by retention (#1048) */
    public const ACTION_AUDIT_LOG_CLEANUP = 'audit_log.cleanup';

    // ========================================
    // Action constants - Privacy related
    // ========================================
    public const ACTION_PRIVACY_DATA_ERASED = 'privacy_data_erased';

    // ========================================
    // Action constants - AI operation related
    // ========================================
    public const ACTION_AI_CONTENT_GENERATED = 'ai_content_generated';

    public const ACTION_AI_CONTENT_MODIFIED = 'ai_content_modified';

    public const ACTION_AI_SUGGESTION_APPLIED = 'ai_suggestion_applied';

    public const ACTION_AI_BULK_OPERATION = 'ai_bulk_operation';

    /** A call to an AI model through the core gateway (App\Contracts\Ai\AiGatewayInterface) */
    public const ACTION_AI_INVOKED = 'ai_invoked';

    // ========================================
    // Action constants - AI/Bot attack detection
    // ========================================
    public const ACTION_BOT_LOGIN_DETECTED = 'bot_login_detected';

    public const ACTION_BOT_SCRAPING_DETECTED = 'bot_scraping_detected';

    public const ACTION_AI_RATE_LIMIT_HIT = 'ai_rate_limit_hit';

    // ========================================
    // Actor Source constants
    // ========================================
    public const ACTOR_SOURCE_WEB = 'web';

    public const ACTOR_SOURCE_API = 'api';

    public const ACTOR_SOURCE_CLI = 'cli';

    public const ACTOR_SOURCE_SCHEDULER = 'scheduler';

    public const ACTOR_SOURCE_AI_PLUGIN = 'ai_plugin';

    public const ACTOR_SOURCE_WEBHOOK = 'webhook';

    public const ACTOR_SOURCE_QUEUE = 'queue';

    // ========================================
    // Authentication factor constants
    //
    // What actually authenticated the member on the login row. Every path
    // ends in the same `login` action, so without this the log cannot tell a
    // password-only session from one that went through a second factor.
    //
    // The password values name the factor that *completed* the login; the
    // password step is implied by both of them, because neither route is
    // reachable without it.
    // ========================================
    public const AUTH_FACTOR_PASSWORD = 'password';

    public const AUTH_FACTOR_PASSKEY = 'passkey';

    public const AUTH_FACTOR_PASSWORD_EMAIL_CODE = 'password+email_code';

    public const AUTH_FACTOR_PASSWORD_RECOVERY_CODE = 'password+recovery_code';

    // ========================================
    // Relations
    // ========================================

    /**
     * Actor (Polymorphic)
     */
    public function actor(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Target (Polymorphic)
     */
    public function target(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Site this event belongs to.
     *
     * Nullable: system / network-wide events leave site_id null. The
     * BelongsToSite global scope is intentionally not applied so admin
     * dashboards can show network-wide and site-scoped events together.
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    // ========================================
    // Unified Log API
    // ========================================

    /**
     * Record audit log (Main API)
     *
     * @param  array  $data  Log data
     */
    public static function log(array $data): self
    {
        // Auto-retrieve request context
        $request = request();

        // Generate request_id if not present
        $requestId = $data['request_id'] ?? $request->header('X-Request-ID') ?? (string) Str::uuid();

        // Process actor. A model in `actor` wins; the column-named keys are the
        // fallback for callers whose actor or target is not an Eloquent model.
        $actorType = $data['actor_type'] ?? null;
        $actorId = self::morphId($data['actor_id'] ?? null);
        $actorName = $data['actor_name'] ?? null;

        if (isset($data['actor']) && $data['actor'] instanceof Model) {
            $actorType = get_class($data['actor']);
            $actorId = $data['actor']->getKey();
            $actorName = $actorName ?? $data['actor']->display_name ?? $data['actor']->account_name ?? $data['actor']->name ?? $data['actor']->email ?? null;
        }

        // Process target
        $targetType = $data['target_type'] ?? null;
        $targetId = self::morphId($data['target_id'] ?? null);
        $targetLabel = $data['target_label'] ?? null;

        if (isset($data['target']) && $data['target'] instanceof Model) {
            $targetType = get_class($data['target']);
            $targetId = $data['target']->getKey();
            $targetLabel = $targetLabel ?? $data['target']->display_name ?? $data['target']->account_name ?? $data['target']->name ?? $data['target']->title ?? null;
        }

        return self::createChained([
            'occurred_at' => $data['occurred_at'] ?? now(),
            'severity' => $data['severity'] ?? self::SEVERITY_INFO,
            'outcome' => $data['outcome'] ?? self::OUTCOME_SUCCESS,
            'category' => $data['category'],
            'action' => $data['action'],
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'actor_name' => $actorName,
            'impersonated_by_id' => $data['impersonated_by_id'] ?? null,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'target_label' => $targetLabel,
            'ip_address' => $data['ip_address'] ?? $request->ip(),
            'user_agent' => $data['user_agent'] ?? $request->userAgent(),
            'request_id' => $requestId,
            'session_id' => $data['session_id'] ?? session()->getId(),
            'plugin_name' => $data['plugin_name'] ?? $data['plugin'] ?? null,
            'plugin_version' => $data['plugin_version'] ?? null,
            'actor_source' => $data['actor_source'] ?? null,
            'is_ai_generated' => $data['is_ai_generated'] ?? false,
            'context' => $data['context'] ?? null,
            'schema_version' => 1,
        ]);
    }

    /**
     * Normalise an `actor_id` / `target_id` passed without a model.
     *
     * Both columns are unsigned integers. A non-numeric id would make the
     * insert fail and lose the whole row, so it is dropped instead; the
     * label still names the subject.
     */
    private static function morphId(mixed $id): ?int
    {
        if (is_int($id)) {
            return $id;
        }

        if (is_string($id) && ctype_digit($id)) {
            return (int) $id;
        }

        return null;
    }

    /**
     * Record authentication log
     */
    public static function logAuth(string $action, array $data = []): self
    {
        return self::log(array_merge($data, [
            'category' => self::CATEGORY_AUTH,
            'action' => $action,
        ]));
    }

    /**
     * Record security log
     */
    public static function logSecurity(string $action, array $data = []): self
    {
        return self::log(array_merge($data, [
            'category' => self::CATEGORY_SECURITY,
            'action' => $action,
            'severity' => $data['severity'] ?? self::SEVERITY_WARNING,
        ]));
    }

    /**
     * Record extension log
     */
    public static function logExtension(string $action, array $data = []): self
    {
        return self::log(array_merge($data, [
            'category' => self::CATEGORY_EXTENSION,
            'action' => $action,
            'severity' => $data['severity'] ?? self::SEVERITY_NOTICE,
        ]));
    }

    /**
     * Record account log
     */
    public static function logAccount(string $action, array $data = []): self
    {
        return self::log(array_merge($data, [
            'category' => self::CATEGORY_ACCOUNT,
            'action' => $action,
        ]));
    }

    /**
     * Record system log
     */
    public static function logSystem(string $action, array $data = []): self
    {
        return self::log(array_merge($data, [
            'category' => self::CATEGORY_SYSTEM,
            'action' => $action,
        ]));
    }

    // ========================================
    // Scopes
    // ========================================

    /**
     * Filter by actor
     */
    public function scopeForActor($query, Model $actor)
    {
        return $query->where('actor_type', get_class($actor))
            ->where('actor_id', $actor->getKey());
    }

    /**
     * Filter by target
     */
    public function scopeForTarget($query, Model $target)
    {
        return $query->where('target_type', get_class($target))
            ->where('target_id', $target->getKey());
    }

    /**
     * Filter by category
     */
    public function scopeInCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    /**
     * Filter by action
     */
    public function scopeWithAction($query, string $action)
    {
        return $query->where('action', $action);
    }

    /**
     * Filter by severity
     */
    public function scopeWithSeverity($query, string $severity)
    {
        return $query->where('severity', $severity);
    }

    /**
     * Filter by result
     */
    public function scopeWithOutcome($query, string $outcome)
    {
        return $query->where('outcome', $outcome);
    }

    /**
     * Filter by plugin
     */
    public function scopeForPlugin($query, string $pluginName)
    {
        return $query->where('plugin_name', $pluginName);
    }

    /**
     * Filter by request ID (get related logs within a single request)
     */
    public function scopeForRequest($query, string $requestId)
    {
        return $query->where('request_id', $requestId);
    }

    /**
     * Filter by period
     */
    public function scopeOccurredBetween($query, $start, $end)
    {
        return $query->whereBetween('occurred_at', [$start, $end]);
    }

    /**
     * Get recent logs
     */
    public function scopeRecent($query, int $hours = 24)
    {
        return $query->where('occurred_at', '>=', now()->subHours($hours));
    }

    /**
     * Severity of warning or higher
     */
    public function scopeWarningOrAbove($query)
    {
        return $query->whereIn('severity', [
            self::SEVERITY_WARNING,
            self::SEVERITY_ERROR,
            self::SEVERITY_CRITICAL,
            self::SEVERITY_ALERT,
            self::SEVERITY_EMERGENCY,
        ]);
    }

    /**
     * Failed events
     */
    public function scopeFailed($query)
    {
        return $query->whereIn('outcome', [
            self::OUTCOME_FAILURE,
            self::OUTCOME_DENIED,
        ]);
    }

    /**
     * AI generated operations only
     */
    public function scopeAiGenerated($query)
    {
        return $query->where('is_ai_generated', true);
    }

    /**
     * Filter by actor source channel
     */
    public function scopeFromSource($query, string $source)
    {
        return $query->where('actor_source', $source);
    }

    /**
     * Bot/AI attack related operations
     */
    public function scopeBotRelated($query)
    {
        return $query->whereIn('action', [
            self::ACTION_BOT_LOGIN_DETECTED,
            self::ACTION_BOT_SCRAPING_DETECTED,
            self::ACTION_AI_RATE_LIMIT_HIT,
        ]);
    }

    // ========================================
    // Helper methods
    // ========================================

    /**
     * Infer default category from action
     */
    public static function getCategoryForAction(string $action): string
    {
        $authActions = [
            self::ACTION_LOGIN, self::ACTION_LOGOUT, self::ACTION_LOGIN_FAILED,
            self::ACTION_LOGIN_IDENTIFIER_CHECK, self::ACTION_PASSKEY_AUTH_SUCCESS,
            self::ACTION_PASSKEY_AUTH_FAILED, self::ACTION_NEW_DEVICE_LOGIN,
            self::ACTION_TWO_FA_CODE_SENT, self::ACTION_TWO_FA_CODE_VERIFIED,
            self::ACTION_TWO_FA_CODE_FAILED,
        ];

        $accountActions = [
            self::ACTION_PASSWORD_CHANGED, self::ACTION_PASSWORD_RESET,
            self::ACTION_EMAIL_CHANGED, self::ACTION_EMAIL_VERIFICATION_RESET,
            self::ACTION_TWO_FA_ENABLED,
            self::ACTION_TWO_FA_DISABLED, self::ACTION_RECOVERY_CODE_USED,
            self::ACTION_PASSKEY_REGISTERED, self::ACTION_PASSKEY_REVOKED,
            self::ACTION_RECOVERY_CODES_GENERATED, self::ACTION_RECOVERY_CODES_REVOKED,
            self::ACTION_MEMBER_CREATED, self::ACTION_MEMBER_UPDATED,
            self::ACTION_MEMBER_DELETED, self::ACTION_ROLE_CHANGED,
        ];

        $deviceActions = [
            self::ACTION_DEVICE_TRUSTED, self::ACTION_DEVICE_BLOCKED,
            self::ACTION_DEVICE_REMOVED,
        ];

        $securityActions = [
            self::ACTION_LOGIN_IDENTIFIER_NOT_FOUND, self::ACTION_IP_BLOCKED,
            self::ACTION_IP_ALLOWED, self::ACTION_LOCKOUT_TRIGGERED,
            self::ACTION_LOCKOUT_RELEASED, self::ACTION_STEP_UP_AUTH_REQUIRED,
            self::ACTION_STEP_UP_AUTH_COMPLETED, self::ACTION_STEP_UP_AUTH_FAILED,
            self::ACTION_BOT_LOGIN_DETECTED, self::ACTION_BOT_SCRAPING_DETECTED,
            self::ACTION_AI_RATE_LIMIT_HIT,
            self::ACTION_INTEGRITY_KEY_CREATED, self::ACTION_INTEGRITY_KEY_ROTATED,
            self::ACTION_INTEGRITY_BASELINE_REGENERATED,
        ];

        $sessionActions = [
            self::ACTION_SESSION_CREATED, self::ACTION_SESSION_DESTROYED,
            self::ACTION_FORCED_LOGOUT,
        ];

        $extensionActions = [
            self::ACTION_PLUGIN_INSTALLED, self::ACTION_PLUGIN_ENABLED,
            self::ACTION_PLUGIN_DISABLED, self::ACTION_PLUGIN_UNINSTALLED,
            self::ACTION_PLUGIN_DELETED, self::ACTION_THEME_DELETED,
            self::ACTION_PLUGIN_UPDATED, self::ACTION_THEME_INSTALLED,
            self::ACTION_THEME_ENABLED, self::ACTION_THEME_DISABLED,
            self::ACTION_THEME_UNINSTALLED, self::ACTION_THEME_UPDATED,
            self::ACTION_PLUGIN_UPDATE_FAILED, self::ACTION_PLUGIN_ROLLED_BACK,
            self::ACTION_PLUGIN_ROLLBACK_FAILED, self::ACTION_THEME_UPDATE_FAILED,
            self::ACTION_THEME_ROLLED_BACK, self::ACTION_THEME_ROLLBACK_FAILED,
            self::ACTION_PLUGIN_MIGRATED, self::ACTION_PLUGIN_MIGRATIONS_ROLLED_BACK,
            self::ACTION_PLUGIN_SEEDED, self::ACTION_THEME_MIGRATED,
            self::ACTION_THEME_MIGRATIONS_ROLLED_BACK, self::ACTION_THEME_SEEDED,
            self::ACTION_THEME_BUILT,
        ];

        if (in_array($action, $authActions)) {
            return self::CATEGORY_AUTH;
        }
        if (in_array($action, $accountActions)) {
            return self::CATEGORY_ACCOUNT;
        }
        if (in_array($action, $deviceActions)) {
            return self::CATEGORY_DEVICE;
        }
        if (in_array($action, $securityActions)) {
            return self::CATEGORY_SECURITY;
        }
        if (in_array($action, $sessionActions)) {
            return self::CATEGORY_SESSION;
        }
        if (in_array($action, $extensionActions)) {
            return self::CATEGORY_EXTENSION;
        }

        $aiActions = [
            self::ACTION_AI_CONTENT_GENERATED, self::ACTION_AI_CONTENT_MODIFIED,
            self::ACTION_AI_SUGGESTION_APPLIED, self::ACTION_AI_BULK_OPERATION,
            self::ACTION_AI_INVOKED,
        ];

        if (in_array($action, $aiActions)) {
            return self::CATEGORY_AI;
        }

        return self::CATEGORY_SYSTEM;
    }

    /**
     * Get default severity from action
     */
    public static function getDefaultSeverity(string $action): string
    {
        $criticalActions = [
            self::ACTION_LOCKOUT_TRIGGERED,
        ];

        $warningActions = [
            self::ACTION_LOGIN_FAILED, self::ACTION_LOGIN_IDENTIFIER_NOT_FOUND,
            self::ACTION_PASSKEY_AUTH_FAILED, self::ACTION_NEW_DEVICE_LOGIN,
            self::ACTION_PASSWORD_CHANGED, self::ACTION_EMAIL_CHANGED,
            self::ACTION_TWO_FA_DISABLED, self::ACTION_IP_BLOCKED,
            self::ACTION_FORCED_LOGOUT, self::ACTION_SESSION_DESTROYED,
            self::ACTION_EMAIL_VERIFICATION_RESET,
            self::ACTION_API_KEYS_REVOKED_ALL, self::ACTION_DEVICE_BLOCKED,
            self::ACTION_MEMBER_DELETED, self::ACTION_RECOVERY_CODES_REVOKED,
            self::ACTION_BOT_LOGIN_DETECTED, self::ACTION_BOT_SCRAPING_DETECTED,
            self::ACTION_AI_RATE_LIMIT_HIT, self::ACTION_AI_BULK_OPERATION,
            self::ACTION_BACKUP_FAILED, self::ACTION_BACKUP_RESTORED,
            self::ACTION_BACKUP_RESTORE_FAILED, self::ACTION_BACKUP_ROLLED_BACK,
            self::ACTION_BACKUP_SIGNATURE_REJECTED, self::ACTION_BACKUP_SIGNATURE_OVERRIDDEN,
            self::ACTION_INTEGRITY_KEY_ROTATED, self::ACTION_INTEGRITY_BASELINE_REGENERATED,
            self::ACTION_STEP_UP_AUTH_FAILED,
        ];

        $noticeActions = [
            self::ACTION_PASSKEY_AUTH_SUCCESS, self::ACTION_TWO_FA_ENABLED,
            self::ACTION_RECOVERY_CODE_USED, self::ACTION_PASSKEY_REGISTERED,
            self::ACTION_PASSKEY_REVOKED, self::ACTION_RECOVERY_CODES_GENERATED,
            self::ACTION_PLUGIN_INSTALLED,
            self::ACTION_PLUGIN_ENABLED, self::ACTION_PLUGIN_DISABLED,
            self::ACTION_THEME_INSTALLED, self::ACTION_THEME_ENABLED,
            self::ACTION_STEP_UP_AUTH_REQUIRED, self::ACTION_SETTINGS_UPDATED,
            self::ACTION_MEMBER_CREATED, self::ACTION_ROLE_CHANGED,
            self::ACTION_BACKUP_CREATED, self::ACTION_BACKUP_DELETED,
            self::ACTION_INTEGRITY_KEY_CREATED,
        ];

        if (in_array($action, $criticalActions)) {
            return self::SEVERITY_CRITICAL;
        }
        if (in_array($action, $warningActions)) {
            return self::SEVERITY_WARNING;
        }
        if (in_array($action, $noticeActions)) {
            return self::SEVERITY_NOTICE;
        }

        return self::SEVERITY_INFO;
    }

    /**
     * Get CSS class for severity
     */
    public function getSeverityColorClass(): string
    {
        return match ($this->severity) {
            self::SEVERITY_EMERGENCY, self::SEVERITY_ALERT => 'text-red-800 bg-red-100',
            self::SEVERITY_CRITICAL, self::SEVERITY_ERROR => 'text-red-600 bg-red-50',
            self::SEVERITY_WARNING => 'text-yellow-600 bg-yellow-50',
            self::SEVERITY_NOTICE => 'text-blue-600 bg-blue-50',
            self::SEVERITY_INFO => 'text-gray-600 bg-gray-50',
            default => 'text-gray-500 bg-gray-50',
        };
    }

    /**
     * Get CSS class for result
     */
    public function getOutcomeColorClass(): string
    {
        return match ($this->outcome) {
            self::OUTCOME_SUCCESS => 'text-green-600 bg-green-50',
            self::OUTCOME_FAILURE => 'text-red-600 bg-red-50',
            self::OUTCOME_DENIED => 'text-orange-600 bg-orange-50',
            self::OUTCOME_PENDING => 'text-yellow-600 bg-yellow-50',
            default => 'text-gray-600 bg-gray-50',
        };
    }

    // ========================================
    // Operation risk level determination (beta version, foundation for forced re-authentication)
    // ========================================

    /**
     * Get risk level from action
     */
    public static function getRiskLevelForAction(string $action): OperationRiskLevel
    {
        // Critical: system settings, security settings, API key operations
        $criticalActions = [
            self::ACTION_SETTINGS_UPDATED,      // Settings changes (including security settings)
            self::ACTION_IP_BLOCKED,            // IP block
            self::ACTION_IP_ALLOWED,            // IP allow
            self::ACTION_LOCKOUT_RELEASED,      // Unlock lockout
            self::ACTION_PLUGIN_INSTALLED,      // Plugin installation
            self::ACTION_PLUGIN_UNINSTALLED,    // Plugin uninstallation
            self::ACTION_PLUGIN_DELETED,        // Plugin files deleted
            self::ACTION_THEME_INSTALLED,       // Theme installation
            self::ACTION_THEME_UNINSTALLED,     // Theme uninstallation
            self::ACTION_THEME_DELETED,         // Theme files deleted
            self::ACTION_API_KEY_CREATED,       // API key created
            self::ACTION_API_KEY_REVOKED,       // API key revoked
            self::ACTION_API_KEY_REGENERATED,   // API key regenerated
            self::ACTION_API_KEYS_REVOKED_ALL,  // Every API key of the site revoked
            self::ACTION_PRIVACY_DATA_ERASED,   // Personal data erased
        ];

        // High: Deletion, critical settings changes, AI batch operations
        $highActions = [
            self::ACTION_MEMBER_DELETED,        // Member deletion
            self::ACTION_FORCED_LOGOUT,         // Force logout
            self::ACTION_SESSION_DESTROYED,     // One session revoked by an administrator
            self::ACTION_EMAIL_VERIFICATION_RESET, // Verification reset, every session ended
            self::ACTION_TWO_FA_DISABLED,          // 2FA disabled
            self::ACTION_DEVICE_BLOCKED,        // Device blocked
            self::ACTION_DEVICE_REMOVED,        // Device deleted
            self::ACTION_PASSKEY_REVOKED,       // Passkey disabled
            self::ACTION_RECOVERY_CODES_REVOKED, // Recovery codes revoked
            self::ACTION_PLUGIN_DISABLED,       // Plugin disabled
            self::ACTION_THEME_DISABLED,        // Theme disabled
            self::ACTION_PLUGIN_MIGRATIONS_ROLLED_BACK, // Plugin tables reverted (data can be dropped)
            self::ACTION_THEME_MIGRATIONS_ROLLED_BACK,  // Theme tables reverted (data can be dropped)
            self::ACTION_ROLE_CHANGED,          // Permission changed
            self::ACTION_AI_BULK_OPERATION,     // AI bulk operation
            self::ACTION_INTEGRITY_KEY_CREATED, // Integrity key created
            self::ACTION_INTEGRITY_KEY_ROTATED, // Integrity key rotated
            self::ACTION_INTEGRITY_BASELINE_REGENERATED, // Integrity baseline replaced
        ];

        // Medium: Edit, update
        $mediumActions = [
            self::ACTION_PASSWORD_CHANGED,      // Password changed
            self::ACTION_EMAIL_CHANGED,         // Email address changed
            self::ACTION_TWO_FA_ENABLED,           // 2FA enabled
            self::ACTION_DEVICE_TRUSTED,        // Device trusted
            self::ACTION_PASSKEY_REGISTERED,    // Passkey registered
            self::ACTION_RECOVERY_CODES_GENERATED, // Recovery codes issued
            self::ACTION_MEMBER_CREATED,        // Member created
            self::ACTION_MEMBER_UPDATED,        // Member update
            self::ACTION_PLUGIN_ENABLED,        // Plugin activation
            self::ACTION_PLUGIN_UPDATED,        // Plugin update
            self::ACTION_THEME_ENABLED,         // Theme activation
            self::ACTION_THEME_UPDATED,         // Theme update
            self::ACTION_PLUGIN_ROLLED_BACK,    // Plugin rollback
            self::ACTION_THEME_ROLLED_BACK,     // Theme rollback
            self::ACTION_PLUGIN_MIGRATED,       // Plugin migrations run
            self::ACTION_PLUGIN_SEEDED,         // Plugin seeder run
            self::ACTION_THEME_MIGRATED,        // Theme migrations run
            self::ACTION_THEME_SEEDED,          // Theme seeder run
            self::ACTION_THEME_BUILT,           // Theme npm build run
        ];

        if (in_array($action, $criticalActions)) {
            return OperationRiskLevel::Critical;
        }
        if (in_array($action, $highActions)) {
            return OperationRiskLevel::High;
        }
        if (in_array($action, $mediumActions)) {
            return OperationRiskLevel::Medium;
        }

        return OperationRiskLevel::Low;
    }

    /**
     * Get the risk level of this log
     */
    public function getRiskLevel(): OperationRiskLevel
    {
        return self::getRiskLevelForAction($this->action);
    }

    /**
     * Whether this log is a dangerous operation
     */
    public function isDangerousOperation(): bool
    {
        return $this->getRiskLevel()->isDangerous();
    }

    /**
     * Whether this log is a critical operation
     */
    public function isCriticalOperation(): bool
    {
        return $this->getRiskLevel()->isCritical();
    }

    /**
     * Whether this log requires re-authentication (planned for beta)
     */
    public function requiresStepUpAuth(): bool
    {
        return $this->getRiskLevel()->requiresStepUpAuth();
    }

    /**
     * Get CSS class for risk level
     */
    public function getRiskLevelColorClass(): string
    {
        return $this->getRiskLevel()->colorClass();
    }

    /**
     * Get badge class for risk level
     */
    public function getRiskLevelBadgeClass(): string
    {
        return $this->getRiskLevel()->badgeClass();
    }

    // ========================================
    // Scope (for risk level)
    // ========================================

    /**
     * Get only dangerous operations
     */
    public function scopeDangerousOperations($query)
    {
        // Extract dangerous operations from defined actions
        $allActions = [
            self::ACTION_LOGIN, self::ACTION_LOGOUT, self::ACTION_LOGIN_FAILED,
            self::ACTION_NEW_DEVICE_LOGIN, self::ACTION_PASSWORD_CHANGED,
            self::ACTION_PASSWORD_RESET, self::ACTION_EMAIL_CHANGED,
            self::ACTION_TWO_FA_ENABLED, self::ACTION_TWO_FA_DISABLED,
            self::ACTION_TWO_FA_CODE_SENT, self::ACTION_TWO_FA_CODE_VERIFIED,
            self::ACTION_TWO_FA_CODE_FAILED, self::ACTION_RECOVERY_CODE_USED,
            self::ACTION_PASSKEY_REGISTERED, self::ACTION_PASSKEY_REVOKED,
            self::ACTION_RECOVERY_CODES_GENERATED, self::ACTION_RECOVERY_CODES_REVOKED,
            self::ACTION_DEVICE_TRUSTED, self::ACTION_DEVICE_BLOCKED,
            self::ACTION_DEVICE_REMOVED, self::ACTION_IP_BLOCKED,
            self::ACTION_IP_ALLOWED, self::ACTION_LOCKOUT_TRIGGERED,
            self::ACTION_LOCKOUT_RELEASED, self::ACTION_STEP_UP_AUTH_REQUIRED,
            self::ACTION_STEP_UP_AUTH_COMPLETED, self::ACTION_SESSION_CREATED,
            self::ACTION_SESSION_DESTROYED, self::ACTION_FORCED_LOGOUT,
            self::ACTION_EMAIL_VERIFICATION_RESET,
            self::ACTION_PLUGIN_INSTALLED, self::ACTION_PLUGIN_ENABLED,
            self::ACTION_PLUGIN_DISABLED, self::ACTION_PLUGIN_UNINSTALLED,
            self::ACTION_PLUGIN_DELETED, self::ACTION_THEME_DELETED,
            self::ACTION_PLUGIN_UPDATED, self::ACTION_THEME_INSTALLED,
            self::ACTION_THEME_ENABLED, self::ACTION_THEME_DISABLED,
            self::ACTION_THEME_UNINSTALLED, self::ACTION_THEME_UPDATED,
            self::ACTION_PLUGIN_MIGRATED, self::ACTION_PLUGIN_MIGRATIONS_ROLLED_BACK,
            self::ACTION_PLUGIN_SEEDED, self::ACTION_THEME_MIGRATED,
            self::ACTION_THEME_MIGRATIONS_ROLLED_BACK, self::ACTION_THEME_SEEDED,
            self::ACTION_THEME_BUILT,
            self::ACTION_SETTINGS_UPDATED, self::ACTION_MEMBER_CREATED,
            self::ACTION_MEMBER_UPDATED, self::ACTION_MEMBER_DELETED,
            self::ACTION_ROLE_CHANGED,
            self::ACTION_INTEGRITY_KEY_CREATED, self::ACTION_INTEGRITY_KEY_ROTATED,
            self::ACTION_INTEGRITY_BASELINE_REGENERATED,
        ];

        $dangerous = array_filter($allActions, function ($action) {
            return self::getRiskLevelForAction($action)->isDangerous();
        });

        return $query->whereIn('action', $dangerous);
    }

    /**
     * Get only critical operations
     */
    public function scopeCriticalOperations($query)
    {
        $allActions = [
            self::ACTION_SETTINGS_UPDATED, self::ACTION_IP_BLOCKED,
            self::ACTION_IP_ALLOWED, self::ACTION_LOCKOUT_RELEASED,
            self::ACTION_PLUGIN_INSTALLED, self::ACTION_PLUGIN_UNINSTALLED,
            self::ACTION_THEME_INSTALLED, self::ACTION_THEME_UNINSTALLED,
            self::ACTION_PLUGIN_DELETED, self::ACTION_THEME_DELETED,
        ];

        return $query->whereIn('action', $allActions);
    }

    /**
     * Get operations above specified risk level
     */
    public function scopeWithMinRiskLevel($query, OperationRiskLevel $minLevel)
    {
        $allActions = [
            self::ACTION_LOGIN, self::ACTION_LOGOUT, self::ACTION_LOGIN_FAILED,
            self::ACTION_NEW_DEVICE_LOGIN, self::ACTION_PASSWORD_CHANGED,
            self::ACTION_PASSWORD_RESET, self::ACTION_EMAIL_CHANGED,
            self::ACTION_TWO_FA_ENABLED, self::ACTION_TWO_FA_DISABLED,
            self::ACTION_TWO_FA_CODE_SENT, self::ACTION_TWO_FA_CODE_VERIFIED,
            self::ACTION_TWO_FA_CODE_FAILED, self::ACTION_RECOVERY_CODE_USED,
            self::ACTION_PASSKEY_REGISTERED, self::ACTION_PASSKEY_REVOKED,
            self::ACTION_RECOVERY_CODES_GENERATED, self::ACTION_RECOVERY_CODES_REVOKED,
            self::ACTION_DEVICE_TRUSTED, self::ACTION_DEVICE_BLOCKED,
            self::ACTION_DEVICE_REMOVED, self::ACTION_IP_BLOCKED,
            self::ACTION_IP_ALLOWED, self::ACTION_LOCKOUT_TRIGGERED,
            self::ACTION_LOCKOUT_RELEASED, self::ACTION_STEP_UP_AUTH_REQUIRED,
            self::ACTION_STEP_UP_AUTH_COMPLETED, self::ACTION_SESSION_CREATED,
            self::ACTION_SESSION_DESTROYED, self::ACTION_FORCED_LOGOUT,
            self::ACTION_EMAIL_VERIFICATION_RESET,
            self::ACTION_PLUGIN_INSTALLED, self::ACTION_PLUGIN_ENABLED,
            self::ACTION_PLUGIN_DISABLED, self::ACTION_PLUGIN_UNINSTALLED,
            self::ACTION_PLUGIN_DELETED, self::ACTION_THEME_DELETED,
            self::ACTION_PLUGIN_UPDATED, self::ACTION_THEME_INSTALLED,
            self::ACTION_THEME_ENABLED, self::ACTION_THEME_DISABLED,
            self::ACTION_THEME_UNINSTALLED, self::ACTION_THEME_UPDATED,
            self::ACTION_PLUGIN_MIGRATED, self::ACTION_PLUGIN_MIGRATIONS_ROLLED_BACK,
            self::ACTION_PLUGIN_SEEDED, self::ACTION_THEME_MIGRATED,
            self::ACTION_THEME_MIGRATIONS_ROLLED_BACK, self::ACTION_THEME_SEEDED,
            self::ACTION_THEME_BUILT,
            self::ACTION_SETTINGS_UPDATED, self::ACTION_MEMBER_CREATED,
            self::ACTION_MEMBER_UPDATED, self::ACTION_MEMBER_DELETED,
            self::ACTION_ROLE_CHANGED,
            self::ACTION_INTEGRITY_KEY_CREATED, self::ACTION_INTEGRITY_KEY_ROTATED,
            self::ACTION_INTEGRITY_BASELINE_REGENERATED,
        ];

        $filtered = array_filter($allActions, function ($action) use ($minLevel) {
            return self::getRiskLevelForAction($action)->value >= $minLevel->value;
        });

        return $query->whereIn('action', $filtered);
    }

    // ========================================
    // Hash chain functionality
    // ========================================

    /**
     * Calculate hash of this record
     *
     * A row of key version 0 is a plain SHA-256, as every row was before
     * keying (#665); any other version is an HMAC-SHA256 with that
     * version's chain key. The version itself is not hashed: changing it
     * only selects a key the hash does not match.
     *
     * @param  string|null  $previousHash  Hash of previous record
     * @param  int|null  $keyVersion  Key version to hash with (null = the row's own)
     * @return string 64 hex characters
     *
     * @throws \RuntimeException When the key of that version is not configured
     */
    public function calculateHash(?string $previousHash = null, ?int $keyVersion = null): string
    {
        $previousHash = $previousHash ?? $this->previous_hash ?? self::GENESIS_HASH;
        $keyVersion ??= (int) ($this->hash_key_version ?? IntegrityKeyring::UNKEYED_VERSION);

        // Build data for hash calculation
        $data = implode('|', [
            $this->id,
            $this->occurred_at?->toIso8601String() ?? '',
            $this->severity ?? '',
            $this->outcome ?? '',
            $this->category ?? '',
            $this->action ?? '',
            $this->actor_type ?? '',
            $this->actor_id ?? '',
            $this->target_type ?? '',
            $this->target_id ?? '',
            $this->ip_address ?? '',
            json_encode($this->context ?? []),
            $previousHash,
        ]);

        if ($keyVersion === IntegrityKeyring::UNKEYED_VERSION) {
            return hash(self::HASH_ALGORITHM, $data);
        }

        $key = app(IntegrityKeyring::class)->key(IntegrityKeyring::PURPOSE_AUDIT_CHAIN, $keyVersion);
        if ($key === null) {
            throw new \RuntimeException('Integrity key version '.$keyVersion.' is not configured');
        }

        return hash_hmac('sha256', $data, $key);
    }

    /**
     * Set up hash chain and save record
     *
     * Links this row after the last chained row below it, under the chain
     * lock. Rows written through log() are already chained; this is for a
     * row created some other way.
     */
    public function saveWithHashChain(): bool
    {
        return DB::transaction(function () {
            self::acquireChainLock();

            $previousLog = self::where('id', '<', $this->id)
                ->whereNotNull('record_hash')
                ->orderBy('id', 'desc')
                ->lockForUpdate()
                ->first();

            return $this->linkAfter($previousLog);
        });
    }

    /**
     * Insert a row and link it into the hash chain in one transaction.
     *
     * The chain is verified in id order, so the insert itself happens under
     * the chain lock: a writer that is still waiting for the lock has not
     * taken an id yet. Older unchained rows are linked first. When linking
     * fails the row is still written, unchained, and `dls:audit:integrity build`
     * links it later; an audit row is never dropped to keep the chain tidy.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected static function createChained(array $attributes): self
    {
        if (! self::chainLockAvailable()) {
            return self::create($attributes);
        }

        try {
            return DB::transaction(function () use ($attributes) {
                self::acquireChainLock();

                ['head' => $head, 'complete' => $complete] = self::linkPendingLocked(self::CHAIN_CATCH_UP_LIMIT);

                $log = self::create($attributes);

                if ($complete) {
                    // Hash what was stored, not the in-memory values: the
                    // context and timestamps must read back exactly as
                    // verification will read them.
                    $log->refresh();
                    $log->linkAfter($head);
                }

                return $log;
            });
        } catch (\Throwable $e) {
            Log::warning('Audit log row could not be linked into the hash chain on write; dls:audit:integrity build will link it', [
                'action' => $attributes['action'] ?? null,
                'error' => $e->getMessage(),
            ]);

            return self::create($attributes);
        }
    }

    /**
     * Link waiting rows into the chain, oldest first, under the chain lock.
     *
     * Only rows above the current chain head are linked, so the chain stays
     * in id order. A row below the head cannot be placed without breaking
     * the chain and is left unchained; `build` reports it as remaining.
     *
     * @return array{head: self|null, linked: int, complete: bool}
     */
    public static function linkPending(int $limit = 1000): array
    {
        return DB::transaction(function () use ($limit) {
            self::acquireChainLock();

            return self::linkPendingLocked($limit);
        });
    }

    /**
     * @return array{head: self|null, linked: int, complete: bool}
     */
    private static function linkPendingLocked(int $limit): array
    {
        // Locking reads: they see rows committed by the writer that held
        // the lock before us, even inside an older transaction snapshot.
        $head = self::whereNotNull('record_hash')
            ->orderBy('id', 'desc')
            ->lockForUpdate()
            ->first();

        $pending = self::whereNull('record_hash')
            ->where('id', '>', $head->id ?? 0)
            ->orderBy('id')
            ->limit($limit + 1)
            ->lockForUpdate()
            ->get();

        $linked = 0;

        foreach ($pending->take($limit) as $log) {
            $log->linkAfter($head);
            $head = $log;
            $linked++;
        }

        return [
            'head' => $head,
            'linked' => $linked,
            'complete' => $pending->count() <= $limit,
        ];
    }

    /**
     * Run a callback in a transaction holding the chain lock, after linking
     * the rows that are still waiting.
     *
     * For work that has to see the chain stand still, such as retention
     * cutting rows off its start (#1048): no row is written or linked
     * until the callback returns.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function underChainLock(callable $callback): mixed
    {
        return DB::transaction(function () use ($callback) {
            self::acquireChainLock();
            self::linkPendingLocked(self::CHAIN_CATCH_UP_LIMIT);

            return $callback();
        });
    }

    /**
     * Take the chain lock for the rest of the current transaction.
     *
     * An update rather than a locking read, so SQLite takes its write lock
     * here as well. The counter always changes, so the update reports the
     * row even where the driver counts only changed rows.
     */
    private static function acquireChainLock(): void
    {
        // Before the migration has run there is nothing to lock; the hourly
        // build then links rows the way it did before, one process at a time.
        if (! self::chainLockAvailable()) {
            return;
        }

        $locked = DB::table(self::CHAIN_LOCK_TABLE)->where('id', 1)->increment('generation');

        if ($locked === 0) {
            DB::table(self::CHAIN_LOCK_TABLE)->insertOrIgnore(['id' => 1, 'generation' => 0]);
            DB::table(self::CHAIN_LOCK_TABLE)->where('id', 1)->increment('generation');
        }
    }

    /**
     * Whether the chain lock table exists yet.
     *
     * Before its migration has run, rows are written unchained, as they
     * were before linking moved to the write path.
     */
    private static function chainLockAvailable(): bool
    {
        return self::$chainLockAvailable ??= Schema::hasTable(self::CHAIN_LOCK_TABLE);
    }

    /**
     * Whether the keyed chain's schema exists (#665), checked once per
     * process. Before its migration has run, rows are hashed unkeyed.
     */
    private static function keyedChainAvailable(): bool
    {
        return self::$keyedChainAvailable ??= Schema::hasColumn('audit_logs', 'hash_key_version')
            && Schema::hasTable('audit_log_key_epochs');
    }

    /**
     * Forget whether the chain lock table and the keyed chain's schema
     * exist (after migrating in tests).
     */
    public static function forgetChainLockAvailability(): void
    {
        self::$chainLockAvailable = null;
        self::$keyedChainAvailable = null;
    }

    /**
     * Link this row after the given chain head and save it.
     *
     * The row is hashed with the current integrity key when one is
     * configured; the first row a key version hashes records that
     * version's epoch.
     */
    private function linkAfter(?self $previous): bool
    {
        $keyring = app(IntegrityKeyring::class);
        $keyVersion = self::keyedChainAvailable() ? $keyring->currentVersion() : null;

        $this->previous_hash = $previous?->record_hash ?? self::GENESIS_HASH;
        $this->chain_sequence = $previous ? ($previous->chain_sequence + 1) : 1;

        if ($keyVersion === null) {
            $this->record_hash = $this->calculateHash($this->previous_hash, IntegrityKeyring::UNKEYED_VERSION);
            $this->hash_algorithm = self::HASH_ALGORITHM;
            if (self::keyedChainAvailable()) {
                $this->hash_key_version = IntegrityKeyring::UNKEYED_VERSION;
            }

            return $this->save();
        }

        $this->hash_key_version = $keyVersion;
        $this->record_hash = $this->calculateHash($this->previous_hash, $keyVersion);
        $this->hash_algorithm = self::HASH_ALGORITHM_KEYED;

        if (! $this->save()) {
            return false;
        }

        AuditLogKeyEpoch::recordStart($keyVersion, (int) $this->id, $keyring);

        return true;
    }

    /**
     * Key version that hashed this row (0 = unkeyed).
     */
    public function hashKeyVersion(): int
    {
        return (int) ($this->hash_key_version ?? IntegrityKeyring::UNKEYED_VERSION);
    }

    /**
     * Verify hash of this record
     *
     * False as well when the row's key version is not configured.
     */
    public function verifyHash(): bool
    {
        if (empty($this->record_hash)) {
            return false;
        }

        try {
            $expectedHash = $this->calculateHash($this->previous_hash);
        } catch (\RuntimeException) {
            return false;
        }

        return hash_equals($expectedHash, $this->record_hash);
    }

    /**
     * Verify chain link of this record (consistency with previous record)
     */
    public function verifyChainLink(): bool
    {
        // If this is the first record
        if ($this->previous_hash === self::GENESIS_HASH) {
            return $this->chain_sequence === 1;
        }

        // Get previous record
        $previousLog = self::where('record_hash', $this->previous_hash)->first();

        if (! $previousLog) {
            return false;
        }

        // Check sequence continuity
        return $previousLog->chain_sequence === ($this->chain_sequence - 1);
    }

    /**
     * Update verification status
     */
    public function markAsVerified(bool $isValid): void
    {
        $this->update([
            'verification_status' => $isValid ? self::VERIFICATION_VALID : self::VERIFICATION_INVALID,
            'last_verified_at' => now(),
        ]);
    }

    /**
     * Record that verification accepted the row as redacted
     */
    public function markAsRedacted(): void
    {
        $this->update([
            'verification_status' => self::VERIFICATION_REDACTED,
            'last_verified_at' => now(),
        ]);
    }

    /**
     * Whether a personal-data erasure has redacted this row
     */
    public function isRedacted(): bool
    {
        return $this->redacted_at !== null;
    }

    /**
     * Whether hash chain is valid
     */
    public function hasValidHashChain(): bool
    {
        return ! empty($this->record_hash) && ! empty($this->previous_hash);
    }

    /**
     * Whether verified
     */
    public function isVerified(): bool
    {
        return $this->verification_status === self::VERIFICATION_VALID;
    }

    /**
     * Whether tampering was detected
     */
    public function isTampered(): bool
    {
        return $this->verification_status === self::VERIFICATION_INVALID;
    }

    // ========================================
    // Scope (for hash chain)
    // ========================================

    /**
     * Records with hash chain set
     */
    public function scopeWithHashChain($query)
    {
        return $query->whereNotNull('record_hash');
    }

    /**
     * Records without hash chain set
     */
    public function scopeWithoutHashChain($query)
    {
        return $query->whereNull('record_hash');
    }

    /**
     * Verified records
     */
    public function scopeVerified($query)
    {
        return $query->where('verification_status', self::VERIFICATION_VALID);
    }

    /**
     * Records with tampering detected
     */
    public function scopeTampered($query)
    {
        return $query->where('verification_status', self::VERIFICATION_INVALID);
    }

    /**
     * Unverified records
     */
    public function scopeUnverified($query)
    {
        return $query->whereNull('verification_status');
    }

    // ========================================
    // Static helper (for hash chain)
    // ========================================

    /**
     * Get the latest hash
     */
    public static function getLatestHash(): ?string
    {
        return self::whereNotNull('record_hash')
            ->orderBy('id', 'desc')
            ->value('record_hash');
    }

    /**
     * Get the latest sequence number
     */
    public static function getLatestSequence(): int
    {
        return (int) self::whereNotNull('chain_sequence')
            ->orderBy('id', 'desc')
            ->value('chain_sequence') ?? 0;
    }
}
