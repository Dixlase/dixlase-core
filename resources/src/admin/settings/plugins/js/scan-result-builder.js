/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc.
 * Website: https://exc-d.com
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 *
 * スキャン結果HTML共通ビルダー
 * audit.js と two-stage-modal.js で共有する
 */

/**
 * Escape a value for interpolation into HTML.
 *
 * This file builds HTML strings that its callers assign to innerHTML, so it
 * follows one rule, and the rule is meant to be readable at each call site:
 *
 * - A label out of `config` is interpolated as it is. Those strings come from
 *   this repository's lang files, and some of them carry markup on purpose
 *   (a `<br>`, a `<span>` around a warning).
 * - Everything that arrives in `scanData` / `audit` is escaped, including the
 *   strings the server composed out of it. That data describes an extension --
 *   a path the CSP scanner reports, a key id, a permission name, a count --
 *   and it is text. This file is where it would otherwise become markup.
 * - Where a label is looked up by a key that came from the scan data, only
 *   the fallback is escaped: `labels[status] || escapeHtml(status)`.
 *
 * What is left interpolated raw is therefore this module's own constants (the
 * style maps) and the HTML the section builders return. ScanResultEscapingTest
 * checks every interpolation in this file against that list (#1222).
 *
 * @param {*} value
 * @returns {string}
 */
export function escapeHtml(value) {
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

/**
 * 署名ステータスのスタイルマップ
 */
const SIGNATURE_STYLES = {
    'official': { bg: 'bg-blue-50 dark:bg-blue-900/20', text: 'text-blue-700 dark:text-blue-300', icon: 'fa-shield-alt' },
    'verified': { bg: 'bg-green-50 dark:bg-green-900/20', text: 'text-green-700 dark:text-green-300', icon: 'fa-check-circle' },
    'partner': { bg: 'bg-indigo-50 dark:bg-indigo-900/20', text: 'text-indigo-700 dark:text-indigo-300', icon: 'fa-handshake' },
    // 'valid' = 署名検証成功（CoreSignatureVerifier が返すステータス）
    'valid': { bg: 'bg-green-50 dark:bg-green-900/20', text: 'text-green-700 dark:text-green-300', icon: 'fa-check-circle' },
    'signed': { bg: 'bg-green-50 dark:bg-green-900/20', text: 'text-green-700 dark:text-green-300', icon: 'fa-check' },
    'invalid': { bg: 'bg-red-50 dark:bg-red-900/20', text: 'text-red-700 dark:text-red-300', icon: 'fa-times-circle' },
    'unsigned': { bg: 'bg-amber-50 dark:bg-amber-900/20', text: 'text-amber-700 dark:text-amber-300', icon: 'fa-exclamation-triangle' },
    'pending': { bg: 'bg-gray-50 dark:bg-gray-900/20', text: 'text-gray-700 dark:text-gray-300', icon: 'fa-clock' },
    'pending_verification': { bg: 'bg-gray-50 dark:bg-gray-900/20', text: 'text-gray-700 dark:text-gray-300', icon: 'fa-clock' },
};

/**
 * 健全性ステータスのスタイルマップ
 */
const HEALTH_STATUS_STYLES = {
    'healthy': { bg: 'bg-green-50 dark:bg-green-900/20', border: 'border-green-200 dark:border-green-800', text: 'text-green-700 dark:text-green-300', icon: 'fa-check-circle' },
    'advisory': { bg: 'bg-yellow-50 dark:bg-yellow-900/20', border: 'border-yellow-200 dark:border-yellow-800', text: 'text-yellow-700 dark:text-yellow-300', icon: 'fa-exclamation-circle' },
    'needs_attention': { bg: 'bg-orange-50 dark:bg-orange-900/20', border: 'border-orange-200 dark:border-orange-800', text: 'text-orange-700 dark:text-orange-300', icon: 'fa-exclamation-triangle' },
    'not_verified': { bg: 'bg-gray-50 dark:bg-gray-900/20', border: 'border-gray-200 dark:border-gray-800', text: 'text-gray-700 dark:text-gray-300', icon: 'fa-question-circle' },
};

/**
 * 統合スキャン結果HTMLを生成
 * 署名・権限整合性・CSPを1つのボックスにまとめ、総合評価は別ボックスで表示
 *
 * @param {object} scanData - APIレスポンス全体（audit, healthScore, healthStatus等を含む）
 * @param {object} config - 設定オブジェクト（getAuditConfig()の戻り値）
 * @returns {string} 生成されたHTML文字列
 */
export function buildUnifiedScanResultHtml(scanData, config) {
    const audit = scanData.audit || {};
    const signatureLabels = config.signatureLabels || {};
    const auditMessages = config.messages || {};

    let html = '';

    // 「スキャン結果」見出し
    html += `
        <p class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
            <i class="fas fa-clipboard-check mr-1"></i>
            ${auditMessages.resultTitle || ''}
        </p>
    `;

    // 1. 健全性スコア（最上部・大きく表示）
    html += buildHealthBadgeHtml(scanData, audit, config);

    // 2-3. 統合ボックス: 署名 → 権限整合性
    html += '<div class="rounded-lg border border-gray-200 dark:border-gray-700 mb-3 mt-3 overflow-hidden">';
    html += buildSignatureSection(audit, signatureLabels, config);
    html += '<div class="border-t border-gray-200 dark:border-gray-700"></div>';
    html += buildPermissionsSection(audit, auditMessages, config);
    html += '</div>';

    // 4. CSP モード互換性バロメータ
    if (scanData.cspBarometerItems && scanData.cspBarometerItems.length > 0) {
        html += `
            <div class="mb-3">
                <p class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                    <i class="fas fa-shield-alt mr-1"></i>
                    ${config.cspCompatibilityLabel || 'CSP モード互換性'}
                </p>
                ${buildBarometerHtml(scanData.cspBarometerItems)}
            </div>
        `;
    }

    // 5. 拡張機能互換性バロメータ
    if (scanData.presetBarometerItems && scanData.presetBarometerItems.length > 0) {
        html += `
            <div class="mb-3">
                <p class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                    <i class="fas fa-layer-group mr-1"></i>
                    ${config.presetCompatibilityLabel || '拡張機能互換性'}
                </p>
                ${buildBarometerHtml(scanData.presetBarometerItems)}
            </div>
        `;
    }

    // 6. 権限カテゴリ（最後）
    const categoriesHtml = buildCategoriesSection(scanData.categories, config);
    if (categoriesHtml) {
        html += categoriesHtml;
    }

    // 統計情報（最下部）
    html += `
        <div class="text-xs text-gray-500 dark:text-gray-400 mt-3">
            ${config.statsLabel || ''}: ${escapeHtml(audit.total_checked || 0)} /
            ${config.matchesLabel || ''}: ${escapeHtml(audit.matches_count || 0)} /
            ${config.mismatchesLabel || ''}: ${(audit.mismatches || []).length}
        </div>
    `;

    return html;
}

/**
 * バロメータHTMLを生成（Blade の x-ui-barometer と同じ構造）
 */
function buildBarometerHtml(items) {
    if (! items || items.length === 0) return '';

    let html = '<div class="barometer">';
    items.forEach((item, index) => {
        const status = item.status || 'unknown';
        const tier = item.tier || 'default';
        const isFirst = index === 0;
        const isLast = index === items.length - 1;

        let statusClass;
        if (status === 'unknown') {
            statusClass = 'barometer__segment--unknown';
        } else if (status === 'ng') {
            statusClass = 'barometer__segment--ng';
        } else {
            statusClass = `barometer__segment--${escapeHtml(tier)}`;
        }

        const positionClass = isFirst ? 'barometer__segment--first' : (isLast ? 'barometer__segment--last' : '');

        html += `<div class="barometer__segment ${statusClass} ${positionClass}">`;
        html += `<span class="barometer__label">${escapeHtml(item.label || '')}</span>`;
        html += '</div>';
    });
    html += '</div>';
    return html;
}

/**
 * 署名サブセクションのHTMLを生成
 */
function buildSignatureSection(audit, labels, config) {
    const status = audit.signature_status || 'unsigned';
    // The key the signature verified against, as the presenter resolved it
    // (the name core's pinned list gives it, or the key id). Not the
    // sidecar's claimed signer name, which nothing vouches for (#1098).
    const signingKey = audit.signature_key || '';
    const style = SIGNATURE_STYLES[status] || SIGNATURE_STYLES['unsigned'];
    const statusLabel = labels[status] || escapeHtml(status);

    let html = `<div class="p-3 ${style.bg}">`;

    // セクションヘッダー
    html += `
        <p class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">
            <i class="fas fa-file-signature mr-1"></i>
            ${config.signatureSectionLabel || ''}
        </p>
    `;

    // ステータス表示
    html += `
        <div class="flex items-center gap-2 ${style.text}">
            <i class="fas ${style.icon}"></i>
            <span class="font-semibold text-sm">${labels.title || ''}: ${statusLabel}</span>
        </div>
    `;

    if (signingKey) {
        // Scan data, so escaped -- see the rule on escapeHtml() above.
        html += `<p class="text-xs mt-1 ${style.text}">${labels.signingKey || ''}: ${escapeHtml(signingKey)}</p>`;
    }

    if (status === 'unsigned' && labels.unsignedInfo) {
        html += `<p class="text-xs mt-1 ${style.text}"><i class="fas fa-info-circle mr-1"></i>${labels.unsignedInfo}</p>`;
    } else if (status === 'invalid' && labels.invalidWarning) {
        html += `<p class="text-xs mt-1 ${style.text}"><i class="fas fa-exclamation-triangle mr-1"></i>${labels.invalidWarning}</p>`;
    }

    html += '</div>';
    return html;
}

/**
 * 権限整合性サブセクションのHTMLを生成
 */
function buildPermissionsSection(audit, auditMessages, config) {
    const hasIssues = audit.has_mismatches && audit.mismatches && audit.mismatches.length > 0;
    const attentionReasons = audit.formatted_attention_reasons || [];

    // 問題の深刻度に応じた背景色
    let bgClass = 'bg-green-50 dark:bg-green-900/20';
    if (hasIssues) {
        bgClass = 'bg-red-50 dark:bg-red-900/20';
    } else if (attentionReasons.length > 0) {
        bgClass = 'bg-yellow-50 dark:bg-yellow-900/20';
    }

    let html = `<div class="p-3 ${bgClass}">`;

    // セクションヘッダー
    html += `
        <p class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">
            <i class="fas fa-balance-scale mr-1"></i>
            ${config.permissionConsistencyTitle || ''}
        </p>
    `;

    if (hasIssues || attentionReasons.length > 0) {
        // 不一致の詳細
        if (hasIssues) {
            html += `
                <p class="text-sm font-semibold text-red-800 dark:text-red-200 mb-2">
                    <i class="fas fa-code-branch mr-1"></i>
                    ${auditMessages.mismatchFound || ''}
                </p>
                <ul class="text-sm text-red-700 dark:text-red-300 space-y-1 ml-5 list-disc">
                    ${audit.mismatches.slice(0, 10).map(m => `
                        <li>
                            <code class="bg-red-100 dark:bg-red-800 px-1 rounded">${escapeHtml(m.permission)}</code>
                            - ${m.type === 'undeclared_usage' ? (auditMessages.undeclaredUsage || '') : (auditMessages.unusedDeclaration || '')}
                        </li>
                    `).join('')}
                </ul>
                ${audit.mismatches.length > 10 ? `<p class="text-xs text-red-600 dark:text-red-400 mt-2">...+${audit.mismatches.length - 10}</p>` : ''}
            `;
        }

        // attention reasons（統合表示）
        if (attentionReasons.length > 0) {
            if (hasIssues) {
                html += '<div class="mt-2 pt-2 border-t border-red-200 dark:border-red-700"></div>';
            }
            html += `
                <p class="text-sm font-semibold text-yellow-800 dark:text-yellow-200 mb-2">
                    <i class="fas fa-exclamation-triangle mr-1"></i>
                    ${config.attentionReasonsTitle || ''}
                </p>
                <ul class="text-sm space-y-1 ml-5 list-disc">
                    ${attentionReasons.map(r => `
                        <li class="${escapeHtml(r.color || 'text-yellow-700 dark:text-yellow-300')}">
                            <i class="${escapeHtml(r.icon || 'fas fa-info-circle')} mr-1"></i>
                            ${escapeHtml(r.text || '')}
                            ${r.score ? `<span class="inline-flex items-center ml-1 px-1.5 py-0.5 rounded text-xs font-medium bg-yellow-200 dark:bg-yellow-800 text-yellow-800 dark:text-yellow-200">+${escapeHtml(r.score)}</span>` : ''}
                        </li>
                    `).join('')}
                </ul>
            `;
        }
    } else {
        html += `
            <p class="text-sm text-green-700 dark:text-green-300">
                <i class="fas fa-check-circle mr-1"></i>
                ${auditMessages.noIssues || ''}
            </p>
        `;
    }

    html += '</div>';
    return html;
}

/**
 * CSPサブセクションのHTMLを生成
 *
 * @returns {string} HTMLまたは空文字列（CSPステータスがunknownの場合）
 */
function buildCspSection(audit, labels) {
    const cspStatus = audit.csp_status || 'unknown';
    if (cspStatus === 'unknown' || cspStatus === 'not_checked') return '';

    // compatible / csp_ready はスキャナーの値（compliant に正規化済みだが念のためフォールバック）
    const isCompliant = cspStatus === 'compliant' || cspStatus === 'compatible' || cspStatus === 'csp_ready';
    const style = isCompliant
        ? { bg: 'bg-green-50 dark:bg-green-900/20', text: 'text-green-700 dark:text-green-300', icon: 'fa-check-circle' }
        : { bg: 'bg-amber-50 dark:bg-amber-900/20', text: 'text-amber-700 dark:text-amber-300', icon: 'fa-exclamation-triangle' };

    let html = `<div class="p-3 ${style.bg}">`;

    // セクションヘッダー
    html += `
        <p class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">
            <i class="fas fa-shield-alt mr-1"></i>
            ${labels.sectionLabel || labels.title || ''}
        </p>
    `;

    html += `
        <div class="flex items-center gap-2 ${style.text}">
            <i class="fas ${style.icon}"></i>
            <span class="font-semibold text-sm">${labels.title || ''}: ${isCompliant ? (labels.compliant || '') : (labels.notCompliant || '')}</span>
        </div>
    `;

    if (!isCompliant) {
        // サマリー表示
        const summary = audit.csp_summary || {};
        const summaryItems = [];
        if (summary.inline_scripts > 0) summaryItems.push(`${labels.inlineScripts || 'Inline Scripts'}: ${escapeHtml(summary.inline_scripts)}`);
        if (summary.inline_styles > 0) summaryItems.push(`${labels.inlineStyles || 'Inline Styles'}: ${escapeHtml(summary.inline_styles)}`);
        if (summary.event_handlers > 0) summaryItems.push(`${labels.eventHandlers || 'Event Handlers'}: ${escapeHtml(summary.event_handlers)}`);
        if (summary.javascript_urls > 0) summaryItems.push(`${labels.javascriptUrls || 'JavaScript URLs'}: ${escapeHtml(summary.javascript_urls)}`);

        if (summaryItems.length > 0) {
            html += `<p class="text-xs mt-1 ${style.text}"><i class="fas fa-info-circle mr-1"></i>${summaryItems.join(' / ')}</p>`;
        }

        // 違反詳細（最大10件）
        const violations = audit.csp_violations || [];
        if (violations.length > 0) {
            const severityStyles = {
                'critical': 'text-red-700 dark:text-red-300',
                'warning': 'text-amber-700 dark:text-amber-300',
                'info': 'text-blue-700 dark:text-blue-300',
            };
            const typeLabels = labels.violationTypes || {};
            html += '<ul class="text-xs mt-2 space-y-1 ml-5 list-disc">';
            violations.slice(0, 10).forEach(v => {
                const typeLabel = typeLabels[v.type] || escapeHtml(v.type);
                const sevStyle = severityStyles[v.severity] || style.text;
                html += `<li class="${sevStyle}"><code class="bg-amber-100 dark:bg-amber-800 px-1 rounded">${escapeHtml(v.file)}:${escapeHtml(v.line)}</code> - ${typeLabel}</li>`;
            });
            html += '</ul>';
            if (violations.length > 10) {
                html += `<p class="text-xs ${style.text} mt-1 ml-5">...+${violations.length - 10}</p>`;
            }
        }
    }

    html += '</div>';
    return html;
}

/**
 * 権限カテゴリセクションのHTMLを生成
 *
 * @param {object|null} categories - カテゴリ別権限オブジェクト（例: { database: ['own_tables'], system: ['register_shortcodes'] }）
 * @param {object} config - 設定オブジェクト
 * @returns {string} HTMLまたは空文字列（カテゴリがない場合）
 */
function buildCategoriesSection(categories, config) {
    if (!categories || Object.keys(categories).length === 0) return '';

    const categoryLabels = config.categoryLabels || {};
    const permissionLabels = config.permissionLabels || {};

    let html = `
        <p class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2 mt-3">
            <i class="fas fa-key mr-1"></i>
            ${config.permissionCategoriesTitle || ''}
        </p>
        <div class="space-y-2">
    `;

    for (const [category, permissions] of Object.entries(categories)) {
        const catLabel = categoryLabels[category] || escapeHtml(category);
        const permBadges = (permissions || []).map(perm => {
            const permLabel = permissionLabels[perm] || escapeHtml(perm);
            return `<span class="inline-block bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 px-2 py-1 rounded text-xs">${permLabel}</span>`;
        }).join('');

        html += `
            <div class="border-b border-gray-200 dark:border-gray-700 pb-2 last:border-0">
                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">${catLabel}:</span>
                <div class="mt-1 flex flex-wrap gap-1">${permBadges}</div>
            </div>
        `;
    }

    html += '</div>';
    return html;
}

/**
 * 総合評価バッジのHTMLを生成（別ボックス）
 */
export function buildHealthBadgeHtml(scanData, audit, config) {
    const healthScore = scanData.healthScore;
    const healthStatus = scanData.healthStatus || 'not_verified';
    const healthStatusLabels = config.healthStatusLabels || {};
    const signatureLabels = config.signatureLabels || {};

    const style = HEALTH_STATUS_STYLES[healthStatus] || HEALTH_STATUS_STYLES['not_verified'];
    const statusLabel = healthStatusLabels[healthStatus] || escapeHtml(healthStatus);

    // スコア表示テキスト
    const scoreText = healthScore !== null && healthScore !== undefined
        ? (config.healthScoreDisplay || '').replace(':score', escapeHtml(healthScore))
        : '';

    // 減点項目の表示（APIから返されたhealthIssuesを使用）
    const healthIssues = scanData.healthIssues || [];
    const issueTypeLabels = config.healthIssueTypeLabels || {};
    let deductionHtml = '';

    if (healthIssues.length > 0) {
        deductionHtml = healthIssues.map(issue => {
            const label = issueTypeLabels[issue.type] || escapeHtml(issue.description || issue.type);
            const points = Math.abs(issue.deduction || 0);
            return `<p class="text-xs mt-1 ${style.text}"><i class="fas fa-minus-circle mr-1"></i>${label} <span class="font-medium">(-${points})</span></p>`;
        }).join('');
    }

    return `
        <p class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2 mt-3">
            <i class="fas fa-chart-bar mr-1"></i>
            ${config.totalEvaluationLabel || ''}
        </p>
        <div class="p-3 rounded-lg ${style.bg} border ${style.border}">
            <div class="flex items-center gap-2 ${style.text}">
                <i class="fas ${style.icon}"></i>
                <span class="font-semibold">${config.healthBadgeLabel || ''}: ${statusLabel}</span>
                ${scoreText ? `<span class="text-xs ml-1">${scoreText}</span>` : ''}
            </div>
            ${deductionHtml}
        </div>
    `;
}

/**
 * Simple mode: health conclusion + deductions only
 */
export function buildSimpleScanResultHtml(scanData, config) {
    return buildHealthBadgeHtml(scanData, scanData.audit || {}, config);
}
