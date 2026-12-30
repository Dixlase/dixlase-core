<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc.
 * https://exc-d.com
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

namespace Tests\Unit\Services\Media;

use App\Services\Media\SvgSanitizerService;
use Tests\TestCase;

/**
 * The sanitiser must preserve `<style>` elements when they only carry SVG
 * presentation properties (fill, stroke, opacity, …) so that Illustrator-style
 * class-based colouring survives upload. Anything outside that safe surface —
 * script schemes, at-rules, expression(), external url() — must still be
 * stripped or reject the whole element.
 */
class SvgSanitizerServiceTest extends TestCase
{
    private SvgSanitizerService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new SvgSanitizerService();
    }

    private function wrap(string $inner): string
    {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10">'.$inner.'</svg>';
    }

    public function test_illustrator_class_based_fill_is_preserved(): void
    {
        $svg = $this->wrap(
            '<defs><style>.st0 { fill: #fff; }</style></defs>'.
            '<path class="st0" d="M0,0h10v10H0z"/>'
        );

        $out = $this->service->sanitize($svg);

        $this->assertStringContainsString('<style', $out);
        $this->assertStringContainsString('.st0', $out);
        $this->assertStringContainsString('fill: #fff', $out);
    }

    public function test_multiple_safe_declarations_survive(): void
    {
        $svg = $this->wrap(
            '<defs><style>.a { fill: red; stroke: blue; stroke-width: 2; opacity: 0.5; }</style></defs>'
        );

        $out = $this->service->sanitize($svg);

        $this->assertStringContainsString('fill: red', $out);
        $this->assertStringContainsString('stroke: blue', $out);
        $this->assertStringContainsString('stroke-width: 2', $out);
        $this->assertStringContainsString('opacity: 0.5', $out);
    }

    public function test_unknown_properties_are_stripped(): void
    {
        $svg = $this->wrap(
            '<defs><style>.a { fill: red; background: url(evil.png); position: absolute; }</style></defs>'
        );

        $out = $this->service->sanitize($svg);

        $this->assertStringContainsString('fill: red', $out);
        $this->assertStringNotContainsString('background', $out);
        $this->assertStringNotContainsString('position', $out);
    }

    public function test_at_import_is_dropped(): void
    {
        $svg = $this->wrap(
            '<defs><style>@import url("https://evil.example.com/x.css"); .a { fill: red; }</style></defs>'
        );

        $out = $this->service->sanitize($svg);

        $this->assertStringNotContainsString('@import', $out);
        $this->assertStringNotContainsString('evil.example.com', $out);
        $this->assertStringContainsString('fill: red', $out);
    }

    public function test_at_font_face_is_dropped(): void
    {
        $svg = $this->wrap(
            '<defs><style>'.
            '@font-face { font-family: "X"; src: url("https://evil.example.com/x.woff"); }'.
            '.a { fill: red; }'.
            '</style></defs>'
        );

        $out = $this->service->sanitize($svg);

        $this->assertStringNotContainsString('@font-face', $out);
        $this->assertStringNotContainsString('evil.example.com', $out);
        $this->assertStringContainsString('fill: red', $out);
    }

    public function test_expression_call_is_dropped(): void
    {
        $svg = $this->wrap(
            '<defs><style>.a { fill: expression(alert(1)); }</style></defs>'
        );

        $out = $this->service->sanitize($svg);

        $this->assertStringNotContainsString('expression', $out);
        // The declaration is dropped; the resulting <style> is empty and the
        // element itself must be removed to avoid an empty stub.
        $this->assertStringNotContainsString('<style', $out);
    }

    public function test_javascript_scheme_is_dropped(): void
    {
        $svg = $this->wrap(
            '<defs><style>.a { fill: url("javascript:alert(1)"); }</style></defs>'
        );

        $out = $this->service->sanitize($svg);

        $this->assertStringNotContainsString('javascript', $out);
        $this->assertStringNotContainsString('<style', $out);
    }

    public function test_local_url_fragment_reference_is_kept(): void
    {
        // fill: url(#gradient1) is idiomatic — used to reference in-document
        // gradients / masks / patterns. Must survive.
        $svg = $this->wrap(
            '<defs>'.
            '<linearGradient id="g1"><stop offset="0" stop-color="red"/></linearGradient>'.
            '<style>.a { fill: url(#g1); }</style>'.
            '</defs>'.
            '<path class="a" d="M0,0h10v10H0z"/>'
        );

        $out = $this->service->sanitize($svg);

        $this->assertStringContainsString('url(#g1)', $out);
    }

    public function test_external_url_reference_is_dropped(): void
    {
        $svg = $this->wrap(
            '<defs><style>.a { fill: url("https://evil.example.com/x.png"); }</style></defs>'
        );

        $out = $this->service->sanitize($svg);

        $this->assertStringNotContainsString('evil.example.com', $out);
        $this->assertStringNotContainsString('<style', $out);
    }

    public function test_selector_containing_angle_brackets_is_rejected(): void
    {
        // Malformed selector that could smuggle markup back into the CSS text.
        $svg = $this->wrap(
            '<defs><style>a</style><script>alert(1)</script> { fill: red; }</style></defs>'
        );

        $out = $this->service->sanitize($svg);

        $this->assertStringNotContainsString('<script', $out);
        $this->assertStringNotContainsString('alert', $out);
    }

    public function test_event_handler_on_style_element_is_removed(): void
    {
        $svg = $this->wrap(
            '<defs><style onload="alert(1)">.a { fill: red; }</style></defs>'
        );

        $out = $this->service->sanitize($svg);

        $this->assertStringNotContainsString('onload', $out);
        $this->assertStringNotContainsString('alert', $out);
        $this->assertStringContainsString('fill: red', $out);
    }

    public function test_is_safe_returns_true_for_clean_style(): void
    {
        $svg = $this->wrap('<defs><style>.st0 { fill: #fff; }</style></defs>');

        $this->assertTrue($this->service->isSafe($svg));
    }

    public function test_is_safe_returns_false_for_style_with_at_import(): void
    {
        $svg = $this->wrap('<defs><style>@import url("x.css"); .a { fill: red; }</style></defs>');

        $this->assertFalse($this->service->isSafe($svg));
    }

    public function test_is_safe_returns_false_for_style_with_expression(): void
    {
        $svg = $this->wrap('<defs><style>.a { fill: expression(alert(1)); }</style></defs>');

        $this->assertFalse($this->service->isSafe($svg));
    }

    public function test_css_comment_cannot_hide_at_rule(): void
    {
        // A parser that only strips the outer @-rule but doesn't handle comments
        // could be tricked. Ensure the comment is peeled first.
        $svg = $this->wrap(
            '<defs><style>/* @keep */ @import url("x.css"); .a { fill: red; }</style></defs>'
        );

        $out = $this->service->sanitize($svg);

        $this->assertStringNotContainsString('@import', $out);
        $this->assertStringNotContainsString('@keep', $out);
    }

    // ---------------------------------------------------------------------
    // Fast-path: clean SVGs must round-trip byte-for-byte so that
    // Illustrator / Figma / Inkscape exports don't come back "silently
    // rewritten" (quote style / attribute order / whitespace / XML decl
    // changes from the DOMDocument serialiser).
    // ---------------------------------------------------------------------

    public function test_clean_minimal_svg_is_returned_byte_identical(): void
    {
        // Single quotes on purpose — the sanitiser would normalise them to
        // double quotes if it went through the serialiser.
        $svg = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 10 10'><path d='M0 0h10v10H0z'/></svg>";

        $this->assertSame($svg, $this->service->sanitize($svg));
    }

    public function test_clean_illustrator_style_svg_is_returned_byte_identical(): void
    {
        // Style tag + CDATA + comment + attribute order that the DOM
        // serialiser would rearrange. All safe → must survive verbatim.
        $svg = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">
    <!-- brand mark -->
    <defs>
        <style><![CDATA[
            .st0 { fill: #fff; stroke: #000; stroke-width: 2; }
        ]]></style>
    </defs>
    <path class="st0" d="M10,10h80v80H10z"/>
</svg>
XML;

        $this->assertSame($svg, $this->service->sanitize($svg));
    }

    public function test_svg_with_script_is_not_byte_identical(): void
    {
        $svg = $this->wrap('<script>alert(1)</script><path d="M0 0"/>');

        $out = $this->service->sanitize($svg);

        $this->assertNotSame($svg, $out);
        $this->assertStringNotContainsString('script', $out);
    }

    public function test_svg_with_external_href_is_not_byte_identical(): void
    {
        // Sanitize strips the external xlink:href from removeExternalReferences;
        // isSafe must catch this too so the fast-path does not accidentally
        // let it through unmodified.
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 10 10"><image xlink:href="http://attacker.example.com/x.png" width="10" height="10"/></svg>';

        $out = $this->service->sanitize($svg);

        $this->assertNotSame($svg, $out);
        $this->assertStringNotContainsString('attacker.example.com', $out);
    }

    public function test_svg_with_unknown_element_is_not_byte_identical(): void
    {
        // Elements outside the allowlist (e.g. HTML tags leaked into the SVG
        // namespace) are stripped by sanitize — isSafe must agree, so the
        // fast-path does not let them through.
        $svg = $this->wrap('<div>hi</div><path d="M0 0"/>');

        $out = $this->service->sanitize($svg);

        $this->assertNotSame($svg, $out);
        $this->assertStringNotContainsString('<div', $out);
    }

    /**
     * Elements whose SVG name is camelCase were compared in lowercase against
     * the list and dropped, although the list contains them.
     */
    private function camelCaseElements(): string
    {
        return '<defs>'.
            '<linearGradient id="lg"><stop offset="0" stop-color="#4D82EE"/></linearGradient>'.
            '<radialGradient id="rg"><stop offset="1" stop-color="#1daf7e"/></radialGradient>'.
            '<clipPath id="cp"><rect width="5" height="5"/></clipPath>'.
            '<filter id="blur"><feGaussianBlur stdDeviation="2"/></filter>'.
            '<path id="curve" d="M0,5h10"/>'.
            '</defs>'.
            '<rect width="10" height="10" fill="url(#lg)" clip-path="url(#cp)" filter="url(#blur)"/>'.
            '<text><textPath href="#curve">label</textPath></text>';
    }

    public function test_svg_with_camel_case_elements_is_returned_byte_identical(): void
    {
        $svg = $this->wrap($this->camelCaseElements());

        $this->assertTrue($this->service->isSafe($svg));
        $this->assertSame($svg, $this->service->sanitize($svg));
    }

    public function test_camel_case_elements_survive_when_something_else_is_removed(): void
    {
        $out = $this->service->sanitize($this->wrap(
            $this->camelCaseElements().'<script>alert(1)</script>'
        ));

        $this->assertStringNotContainsString('<script', $out);
        foreach (['linearGradient', 'radialGradient', 'clipPath', 'feGaussianBlur', 'textPath'] as $element) {
            $this->assertStringContainsString('<'.$element, $out);
        }
    }

    public function test_camel_case_forbidden_elements_are_removed_in_any_case(): void
    {
        foreach (['foreignObject', 'foreignobject', 'animateMotion', 'animateTransform', 'SCRIPT'] as $element) {
            $svg = $this->wrap('<rect width="1" height="1"/><'.$element.'>x</'.$element.'>');

            $this->assertFalse($this->service->isSafe($svg), $element);
            $this->assertStringNotContainsStringIgnoringCase('<'.$element, $this->service->sanitize($svg));
        }
    }

    public function test_fe_image_is_kept_without_an_external_reference(): void
    {
        foreach (['href="https://evil.example.com/x.png"', 'href="//evil.example.com/x.png"', 'xlink:href="https://evil.example.com/x.png"', 'href="data:text/html,x"'] as $reference) {
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink">'.
                '<filter id="f"><feImage '.$reference.'/></filter></svg>';

            $this->assertFalse($this->service->isSafe($svg), $reference);

            $out = $this->service->sanitize($svg);
            $this->assertStringContainsString('<feImage', $out);
            $this->assertStringNotContainsString('href=', $out);
        }
    }

    public function test_sanitize_file_does_not_rewrite_a_clean_file_in_place(): void
    {
        $svg = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 10 10'><path d='M0 0h10v10H0z'/></svg>";
        $path = tempnam(sys_get_temp_dir(), 'svg-clean-').'.svg';
        file_put_contents($path, $svg);
        $mtimeBefore = filemtime($path);

        // Ensure any write would actually change mtime.
        sleep(1);

        $ok = $this->service->sanitizeFile($path);
        $mtimeAfter = filemtime($path);

        $this->assertTrue($ok);
        $this->assertSame($svg, file_get_contents($path));
        $this->assertSame($mtimeBefore, $mtimeAfter, 'clean SVG must not be rewritten in place');

        unlink($path);
    }

    // --- XXE: entity declarations (backlog svg-sanitize-strictness-levels §2) ---

    public function test_doctype_with_external_entity_is_rejected(): void
    {
        // The exact shape from the #281 review: an external entity pointing at
        // a local file, referenced from a text node. With LIBXML_NOENT this
        // used to bake the file's contents into the stored SVG.
        $svg = '<?xml version="1.0"?>'
            .'<!DOCTYPE svg [<!ENTITY x SYSTEM "file:///etc/hostname">]>'
            .'<svg xmlns="http://www.w3.org/2000/svg"><text>&x;</text></svg>';

        $this->assertSame('', $this->service->sanitize($svg));
        $this->assertFalse($this->service->isSafe($svg));
    }

    public function test_internal_entity_is_never_expanded_into_output(): void
    {
        $svg = '<?xml version="1.0"?>'
            .'<!DOCTYPE svg [<!ENTITY m "XXE_LEAK_MARKER_12345">]>'
            .'<svg xmlns="http://www.w3.org/2000/svg"><text>&m;</text></svg>';

        $out = $this->service->sanitize($svg);

        $this->assertSame('', $out);
        $this->assertStringNotContainsString('XXE_LEAK_MARKER_12345', $out);
    }

    public function test_public_doctype_without_internal_subset_is_still_accepted(): void
    {
        // What Illustrator / Inkscape emit: a public DOCTYPE, no internal
        // subset, no entities. Must keep working after the guard.
        $svg = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<!DOCTYPE svg PUBLIC "-//W3C//DTD SVG 1.1//EN" "http://www.w3.org/Graphics/SVG/1.1/DTD/svg11.dtd">'
            .'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><rect width="10" height="10"/></svg>';

        $this->assertTrue($this->service->isSafe($svg));
        $this->assertStringContainsString('<rect', $this->service->sanitize($svg));
    }

    public function test_contains_entity_declaration_detects_the_declaration_not_the_doctype(): void
    {
        $this->assertTrue(SvgSanitizerService::containsEntityDeclaration('<!DOCTYPE svg [<!ENTITY a "b">]><svg/>'));
        $this->assertTrue(SvgSanitizerService::containsEntityDeclaration("<!doctype svg [\n <!entity a 'b'> ]><svg/>"), 'case-insensitive');
        $this->assertTrue(SvgSanitizerService::containsEntityDeclaration('<svg/><!ENTITY late "x">'), 'declaration anywhere');
        $this->assertTrue(SvgSanitizerService::containsEntityDeclaration('<!DOCTYPE svg SYSTEM "x.dtd" [ ]><svg/>'), 'empty internal subset still opens one');

        $this->assertFalse(SvgSanitizerService::containsEntityDeclaration('<!DOCTYPE svg PUBLIC "-//W3C//DTD SVG 1.1//EN" "http://www.w3.org/Graphics/SVG/1.1/DTD/svg11.dtd"><svg/>'));
        $this->assertFalse(SvgSanitizerService::containsEntityDeclaration($this->wrap('<rect width="1" height="1"/>')));
        $this->assertFalse(SvgSanitizerService::containsEntityDeclaration($this->wrap('<text>&amp;entity; [not a doctype]</text>')), 'brackets in content are fine');
    }
}
