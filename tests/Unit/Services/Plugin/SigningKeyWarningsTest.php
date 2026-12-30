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

namespace Tests\Unit\Services\Plugin;

use App\Models\AuthorityPublicKey;
use App\Models\AuthorityRevocationList;
use App\Services\Plugin\SigningKeyWarnings;
use App\Support\Signing\CanonicalJson;
use App\Support\Signing\KeyCertificate;
use App\Support\Signing\RevocationList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The admin warnings about the signing-key trust chain (#1389): a
 * certificate past its not_after, and a revocation list not fetched for 30
 * days. Every key here is a throwaway pair made in the test.
 */
class SigningKeyWarningsTest extends TestCase
{
    use RefreshDatabase;

    private const ROOT = 'dixlase-root-test';

    private const KEY = 'dixlase-authority-test';

    private string $rootSecret;

    private string $signingPublic;

    protected function setUp(): void
    {
        parent::setUp();

        [$this->rootSecret, $rootPublic] = $this->pair();
        [, $this->signingPublic] = $this->pair();

        config([
            'core-integrity.pinned_public_keys' => [],
            'core-integrity.pinned_root_keys' => [
                self::ROOT => ['key' => $rootPublic, 'tiers' => ['official']],
            ],
        ]);
    }

    public function test_nothing_is_reported_when_no_list_was_ever_fetched_and_no_certificate_is_cached(): void
    {
        $this->assertSame([], $this->warnings()->all());
    }

    public function test_a_list_fetched_recently_is_not_reported_however_old_its_issue_date(): void
    {
        $this->storeList(1, now()->subDays(29));

        $this->assertSame([], $this->warnings()->staleRevocations());
    }

    public function test_a_list_not_fetched_for_more_than_30_days_is_reported_with_the_fetch_date(): void
    {
        $this->storeList(1, now()->subDays(31));

        $this->assertSame([[
            'type' => SigningKeyWarnings::REVOCATIONS_STALE,
            'key_id' => null,
            'date' => now()->subDays(31)->toDateString(),
        ]], $this->warnings()->staleRevocations());
    }

    public function test_a_certificate_past_its_not_after_is_reported_with_the_key_and_the_date(): void
    {
        $this->cache($this->certificate(['not_after' => '2020-01-31']));

        $this->assertSame([[
            'type' => SigningKeyWarnings::CERTIFICATE_EXPIRED,
            'key_id' => self::KEY,
            'date' => '2020-01-31',
        ]], $this->warnings()->expiredCertificates());
    }

    public function test_a_certificate_still_in_date_or_without_not_after_is_not_reported(): void
    {
        $this->cache($this->certificate(['not_after' => '2099-12-31']));
        $this->assertSame([], $this->warnings()->expiredCertificates());

        AuthorityPublicKey::query()->delete();
        $certificate = $this->certificate();
        unset($certificate['not_after']);
        $this->cache($this->sign($certificate));
        $this->assertSame([], $this->warnings()->expiredCertificates());
    }

    public function test_an_expired_certificate_that_does_not_verify_is_not_reported(): void
    {
        $tampered = $this->certificate(['not_after' => '2020-01-31']);
        $tampered['label'] = 'Someone Else';
        $this->cache($tampered);

        $this->assertSame([], $this->warnings()->expiredCertificates());
    }

    public function test_an_expired_certificate_of_a_pinned_or_revoked_key_is_not_reported(): void
    {
        $this->cache($this->certificate(['not_after' => '2020-01-31']));

        config(['core-integrity.pinned_public_keys' => [self::KEY => $this->signingPublic]]);
        $this->assertSame([], $this->warnings()->expiredCertificates());

        config(['core-integrity.pinned_public_keys' => []]);
        $this->storeList(1, now(), [self::KEY]);
        $this->assertSame([], $this->warnings()->expiredCertificates());
    }

    public function test_the_component_renders_each_warning_and_nothing_without_one(): void
    {
        $this->assertSame('', trim((string) $this->blade('<x-security.signing-key-warnings />')));

        $this->storeList(1, now()->subDays(40));
        $this->cache($this->certificate(['not_after' => '2020-01-31']));

        $this->blade('<x-security.signing-key-warnings />')
            ->assertSee(__('components/security/signing-key-warnings.title'))
            ->assertSee(self::KEY)
            ->assertSee('2020-01-31')
            ->assertSee(now()->subDays(40)->toDateString());
    }

    private function warnings(): SigningKeyWarnings
    {
        return app(SigningKeyWarnings::class);
    }

    /**
     * @return array{0: string, 1: string} secret key (binary), public key ("base64:...")
     */
    private function pair(): array
    {
        $pair = sodium_crypto_sign_keypair();

        return [sodium_crypto_sign_secretkey($pair), 'base64:'.base64_encode(sodium_crypto_sign_publickey($pair))];
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function certificate(array $override = []): array
    {
        return $this->sign(array_merge([
            'type' => KeyCertificate::TYPE,
            'version' => KeyCertificate::VERSION,
            'key_id' => self::KEY,
            'public_key' => $this->signingPublic,
            'algorithm' => 'ed25519',
            'tier' => 'official',
            'label' => 'Dixlase Test',
            'issued_at' => '2019-12-28',
            'not_after' => '2099-12-31',
            'root_key_id' => self::ROOT,
        ], $override));
    }

    /**
     * @param  array<string, mixed>  $document
     * @return array<string, mixed>
     */
    private function sign(array $document): array
    {
        unset($document['signature']);
        $document['signature'] = base64_encode(sodium_crypto_sign_detached(CanonicalJson::encode($document), $this->rootSecret));

        return $document;
    }

    /**
     * @param  array<string, mixed>  $certificate
     */
    private function cache(array $certificate): void
    {
        AuthorityPublicKey::create([
            'key_id' => self::KEY,
            'public_key' => $this->signingPublic,
            'certificate' => json_encode($certificate),
            'fetched_at' => now(),
        ]);
    }

    /**
     * @param  list<string>  $revoked
     */
    private function storeList(int $serial, \DateTimeInterface $fetchedAt, array $revoked = []): void
    {
        $document = $this->sign([
            'type' => RevocationList::TYPE,
            'version' => RevocationList::VERSION,
            'serial' => $serial,
            'issued_at' => '2019-12-28',
            'revoked' => array_map(fn (string $id) => ['key_id' => $id, 'revoked_at' => '2019-12-28', 'reason' => 'test'], $revoked),
            'root_key_id' => self::ROOT,
        ]);

        AuthorityRevocationList::create([
            'serial' => $serial,
            'document' => json_encode($document),
            'fetched_at' => $fetchedAt,
        ]);
    }
}
