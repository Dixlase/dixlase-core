<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc.
 * https://exc-d.com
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
 */

namespace Tests\Unit\View;

use Tests\TestCase;

/**
 * The scan-result builder's interpolations follow one rule (#1222).
 *
 * The builder returns HTML strings that its callers assign to innerHTML. A
 * label out of `config` is interpolated as it is, because those strings are
 * authored in this repository's lang files and some of them carry markup on
 * purpose. Everything out of the scan data is escaped, because it describes an
 * extension and is text.
 *
 * The rule cannot be enforced at runtime: a template literal has already been
 * built by the time anything could inspect it. So it is enforced over the
 * source, by checking every `${` in the two files against the list below. A
 * new interpolation fails until it is classified, which is the point -- the
 * one escaped value in this builder stayed the only one for several releases
 * precisely because nothing asked the question.
 */
class ScanResultEscapingTest extends TestCase
{
    private const BUILDER = 'src/admin/settings/plugins/js/scan-result-builder.js';

    private const MODAL = 'src/admin/settings/plugins/js/two-stage-modal.js';

    /**
     * What may follow `${` in the builder.
     *
     * @return array<string, array<int, string>>
     */
    private function builderAllowList(): array
    {
        return [
            // Escaped: every value that came out of the scan data.
            'escaped' => ['escapeHtml('],

            // Translations, straight out of the JSON config block. These may
            // contain markup, so escaping them would break the display.
            'translations' => [
                'config.',
                'labels.',
                'auditMessages.',
                "m.type === 'undeclared_usage' ?",
                'isCompliant ?',
            ],

            // A label looked up by a scan-data key, where the fallback is the
            // key itself and is escaped at the lookup.
            'label or escaped fallback' => [
                'statusLabel}',
                'typeLabel}',
                'catLabel}',
                'permLabel}',
                'label}',
                'scoreText}',
                'scoreText ?',
            ],

            // This module's own constants: the style maps and the class names
            // computed from them. No scan data reaches these.
            'module constants' => [
                'style.',
                'statusClass',
                'positionClass',
                'bgClass',
                'sevStyle',
            ],

            // HTML this module built itself, so it is markup by construction.
            'composed markup' => [
                'buildBarometerHtml(',
                'summaryItems.join(',
                'audit.mismatches.slice(',
                'attentionReasons.map(',
                'permBadges}',
                'deductionHtml}',
            ],

            // Numbers by construction: an array length, or arithmetic on one.
            // `points` is Math.abs() of a scan value, which returns a number.
            'numbers' => [
                '(audit.mismatches || []).length}',
                'audit.mismatches.length > 10 ?',
                'audit.mismatches.length - 10}',
                'violations.length - 10}',
                'points}',
            ],

            // Conditions whose branches are literals or are themselves
            // interpolations, and so are checked in their own right.
            'conditions' => ['r.score ?'],
        ];
    }

    /**
     * What may follow `${` in the two-stage modal.
     *
     * @return array<string, array<int, string>>
     */
    private function modalAllowList(): array
    {
        return [
            'escaped' => ['escapeHtml('],
            'translations' => ['ts.', '(ts.stage2BlockedMessage'],
            'composed markup' => ['scanResultHeading}', 'scanResultSubheading}'],
        ];
    }

    /**
     * @param  array<string, array<int, string>>  $allowList
     * @return array<int, string>
     */
    private function unclassifiedInterpolations(string $source, array $allowList): array
    {
        $allowed = array_merge(...array_values($allowList));
        $unclassified = [];
        $offset = 0;

        while (($at = strpos($source, '${', $offset)) !== false) {
            $offset = $at + 2;
            $fragment = substr($source, $offset, 60);

            foreach ($allowed as $prefix) {
                if (str_starts_with($fragment, $prefix)) {
                    continue 2;
                }
            }

            $unclassified[] = '${'.str_replace("\n", '\n', substr($fragment, 0, 40));
        }

        return $unclassified;
    }

    public function test_every_interpolation_in_the_builder_is_classified(): void
    {
        $source = file_get_contents(resource_path(self::BUILDER));
        $unclassified = $this->unclassifiedInterpolations($source, $this->builderAllowList());

        $this->assertSame(
            [],
            $unclassified,
            self::BUILDER." interpolates values this test's allow list does not "
            ."cover:\n  ".implode("\n  ", $unclassified)."\n\n"
            .'Decide which it is. A value out of scanData / audit is escaped with '
            .'escapeHtml(); a label out of config is not, because lang strings may '
            .'carry markup. Then add it to the matching group (#1222).'
        );
    }

    public function test_every_interpolation_in_the_two_stage_modal_is_classified(): void
    {
        $source = file_get_contents(resource_path(self::MODAL));
        $unclassified = $this->unclassifiedInterpolations($source, $this->modalAllowList());

        $this->assertSame(
            [],
            $unclassified,
            self::MODAL." interpolates values this test's allow list does not "
            ."cover:\n  ".implode("\n  ", $unclassified)."\n\n"
            .'The modal assigns its own strings to innerHTML as well as the builder\'s '
            .'output, so the same rule applies to them (#1222).'
        );
    }

    /**
     * The values an extension's own files decide, named one by one.
     *
     * The test above fails when an interpolation is added. These names say
     * which ones must never go back to being interpolated raw, so a later
     * edit cannot quietly reclassify one of them as a trusted label.
     *
     * @return array<int, string>
     */
    private function extensionSuppliedValues(): array
    {
        return [
            'signingKey',      // the key id out of the manifest
            'v.file',          // a path the CSP scanner reports
            'v.line',
            'm.permission',    // a permission name in the mismatch list
            'item.label',      // a barometer label
            'r.text',          // an attention reason the server composed
            'summary.inline_scripts',
            'summary.inline_styles',
            'summary.event_handlers',
            'summary.javascript_urls',
        ];
    }

    public function test_the_builder_escapes_every_extension_supplied_value(): void
    {
        $source = file_get_contents(resource_path(self::BUILDER));

        foreach ($this->extensionSuppliedValues() as $value) {
            $this->assertFalse(
                str_contains($source, '${'.$value),
                $value.' is interpolated into HTML as it is. It comes out of the '
                .'scan data, so it is text and goes through escapeHtml() (#1222).'
            );
            $this->assertTrue(
                str_contains($source, 'escapeHtml('.$value),
                $value.' should be escaped where it is interpolated (#1222).'
            );
        }
    }

    public function test_a_label_lookup_escapes_its_scan_data_fallback(): void
    {
        $source = file_get_contents(resource_path(self::BUILDER));

        // `labels[key] || key`: the translation is markup, the fallback is the
        // raw key out of the scan data.
        foreach (['status', 'healthStatus', 'category', 'perm', 'v.type'] as $key) {
            $this->assertTrue(
                str_contains($source, '|| escapeHtml('.$key.')'),
                'The label lookup for '.$key.' falls back to the scan-data key, '
                .'which is escaped rather than trusted (#1222).'
            );
        }
    }

    public function test_the_modal_escapes_the_extension_name(): void
    {
        $source = file_get_contents(resource_path(self::MODAL));

        $this->assertFalse(
            str_contains($source, '${currentAction.pluginName}'),
            'The extension name comes from its own manifest and this file assigns '
            .'the result to innerHTML, so the name is escaped (#1222).'
        );
        $this->assertTrue(
            str_contains($source, 'escapeHtml(currentAction.pluginName)'),
            'The extension name should be escaped where it is interpolated (#1222).'
        );
    }

    public function test_the_builder_exports_the_escaper(): void
    {
        $source = file_get_contents(resource_path(self::BUILDER));

        // The modal imports it rather than keeping a second copy: two escapers
        // drift, and only one of them gets fixed.
        $this->assertTrue(
            str_contains($source, 'export function escapeHtml('),
            'The builder should export its escaper for the modal to import.'
        );

        $modal = file_get_contents(resource_path(self::MODAL));
        $this->assertTrue(
            str_contains($modal, 'escapeHtml }'),
            'The modal should import escapeHtml from the builder.'
        );
        $this->assertFalse(
            str_contains($modal, 'function escapeHtml('),
            'The modal declares an escaper of its own. Two of them drift, and '
            .'only one gets fixed -- import the builder\'s instead (#1222).'
        );
    }
}
