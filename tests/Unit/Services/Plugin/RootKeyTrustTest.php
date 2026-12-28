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
use App\Services\Plugin\AuthorityPublicKeyResolver;
use App\Services\Plugin\CoreSignatureVerifier;
use App\Services\Plugin\KeyRevocationService;
use App\Services\Plugin\SigningKeyTrust;
use App\Support\Signing\CanonicalJson;
use App\Support\Signing\KeyCertificate;
use App\Support\Signing\RevocationList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Signing keys trusted through a pinned root key, and withdrawn through the
 * signed revocation list (#1369). Every key here is a throwaway pair made in
 * the test; the fixture extension lives under storage/framework/testing.
 */
class RootKeyTrustTest extends TestCase
{
    use RefreshDatabase;

    private const ROOT = 'dixlase-root-test';

    private const KEY = 'dixlase-authority-test';

    private string $rootSecret;

    private string $signingSecret;

    private string $signingPublic;

    private string $sandbox;

    protected function setUp(): void
    {
        parent::setUp();

        [$this->rootSecret, $rootPublic] = $this->pair();
        [$this->signingSecret, $this->signingPublic] = $this->pair();

        config([
            'core-integrity.pinned_public_keys' => [],
            'core-integrity.pinned_root_keys' => [
                self::ROOT => ['key' => $rootPublic, 'tiers' => ['official']],
            ],
            'dixlase-authority.url' => 'https://authority.test',
        ]);

        $this->sandbox = storage_path('framework/testing/root-key-'.uniqid('', true));
        File::ensureDirectoryExists($this->sandbox.'/views');
        File::put($this->sandbox.'/views/index.blade.php', "<p>hello</p>\n");
        File::put($this->sandbox.'/theme.json', json_encode(['name' => 'Signed', 'slug' => 'signed', 'version' => '1.0.0']));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->sandbox);

        parent::tearDown();
    }

    public function test_a_certificate_from_a_pinned_root_makes_an_unpinned_key_official(): void
    {
        $this->cache($this->certificate());

        $result = $this->verifySigned();

        $this->assertTrue($result->isValid());
        $this->assertSame('official', $result->type);
        $this->assertSame('Dixlase Test', $result->keyLabel);
    }

    public function test_without_a_certificate_the_key_verifies_with_no_tier(): void
    {
        $this->cache(null);

        $result = $this->verifySigned();

        $this->assertTrue($result->isValid());
        $this->assertNull($result->type);
        $this->assertNull($result->keyLabel);
    }

    public function test_a_certificate_from_an_unpinned_root_grants_nothing(): void
    {
        [$otherRoot] = $this->pair();
        $this->cache($this->certificate(rootSecret: $otherRoot));

        $this->assertNull($this->verifySigned()->type);
    }

    public function test_a_certificate_naming_a_tier_its_root_may_not_grant_grants_nothing(): void
    {
        $this->cache($this->certificate(['tier' => 'partner']));

        $this->assertNull($this->verifySigned()->type);
    }

    public function test_a_certificate_for_another_key_id_grants_nothing(): void
    {
        $this->cache($this->certificate(['key_id' => 'someone-else']));

        $this->assertNull($this->verifySigned()->type);
    }

    public function test_a_certificate_for_another_public_key_grants_nothing(): void
    {
        [, $otherPublic] = $this->pair();
        $this->cache($this->certificate(['public_key' => $otherPublic]));

        $this->assertNull($this->verifySigned()->type);
    }

    public function test_a_changed_certificate_grants_nothing(): void
    {
        $certificate = $this->certificate();
        $certificate['label'] = 'Someone Else';
        $this->cache($certificate);

        $this->assertNull($this->verifySigned()->type);
    }

    public function test_a_certificate_past_not_after_still_verifies(): void
    {
        $this->cache($this->certificate(['not_after' => '2020-12-31']));

        $this->assertSame('official', $this->verifySigned()->type);
    }

    public function test_a_revoked_key_is_invalid(): void
    {
        $this->cache($this->certificate());
        $this->storeList($this->revocations(1, [self::KEY]));

        $result = $this->verifySigned();

        $this->assertFalse($result->isValid());
        $this->assertSame(__('services/plugin/core_signature_verifier.signing_key_revoked'), $result->message);
    }

    public function test_a_revoked_pinned_key_is_invalid(): void
    {
        config(['core-integrity.pinned_public_keys' => [self::KEY => $this->signingPublic]]);
        $this->storeList($this->revocations(1, [self::KEY]));

        $this->assertFalse($this->verifySigned()->isValid());
    }

    public function test_a_stored_list_that_does_not_verify_is_ignored(): void
    {
        $list = $this->revocations(1, [self::KEY]);
        $list['revoked'][] = ['key_id' => 'added-later'];
        $this->storeList($list);
        $this->cache(null);

        $this->assertTrue($this->verifySigned()->isValid());
        $this->assertNull(app(KeyRevocationService::class)->current());
    }

    public function test_refresh_stores_a_signed_list(): void
    {
        Http::fake(['https://authority.test/api/v1/authority/revocations' => Http::response($this->revocations(2, [self::KEY]))]);

        $service = app(KeyRevocationService::class);

        $this->assertSame(KeyRevocationService::REFRESH_STORED, $service->refresh());
        $this->assertTrue($service->isRevoked(self::KEY));
        $this->assertTrue((new KeyRevocationService())->isRevoked(self::KEY));
    }

    public function test_refresh_refuses_an_older_list(): void
    {
        $this->storeList($this->revocations(5, [self::KEY]));
        Http::fake(['*' => Http::response($this->revocations(4, []))]);

        $service = new KeyRevocationService();

        $this->assertSame(KeyRevocationService::REFRESH_REFUSED, $service->refresh());
        $this->assertSame(5, $service->current()?->serial);
        $this->assertTrue($service->isRevoked(self::KEY));
    }

    public function test_refresh_reports_the_same_serial_as_unchanged(): void
    {
        $this->storeList($this->revocations(3, []));
        Http::fake(['*' => Http::response($this->revocations(3, []))]);

        $this->assertSame(KeyRevocationService::REFRESH_UNCHANGED, (new KeyRevocationService())->refresh());
        $this->assertSame(1, AuthorityRevocationList::count());
    }

    public function test_refresh_refuses_a_list_from_an_unpinned_root(): void
    {
        [$otherRoot] = $this->pair();
        Http::fake(['*' => Http::response($this->revocations(1, [self::KEY], $otherRoot))]);

        $service = new KeyRevocationService();

        $this->assertSame(KeyRevocationService::REFRESH_REFUSED, $service->refresh());
        $this->assertFalse($service->isRevoked(self::KEY));
    }

    public function test_refresh_keeps_the_list_in_force_when_the_service_is_unreachable(): void
    {
        $this->storeList($this->revocations(1, [self::KEY]));
        Http::fake(['*' => Http::response(null, 503)]);

        $service = new KeyRevocationService();

        $this->assertSame(KeyRevocationService::REFRESH_UNAVAILABLE, $service->refresh());
        $this->assertTrue($service->isRevoked(self::KEY));
    }

    public function test_the_command_reports_the_list_in_force(): void
    {
        Http::fake(['*' => Http::response($this->revocations(1, [self::KEY]))]);

        $this->artisan('dls:signing:revocations')
            ->expectsOutputToContain('In force: serial 1, 1 revoked key(s): '.self::KEY)
            ->assertSuccessful();
    }

    public function test_the_resolver_stores_the_certificate(): void
    {
        Http::fake(['*' => Http::response([
            'key_id' => self::KEY,
            'public_key' => $this->signingPublic,
            'certificate' => $this->certificate(),
        ])]);

        $trusted = (new SigningKeyTrust(new AuthorityPublicKeyResolver(), new KeyRevocationService()))->resolve(self::KEY);

        $this->assertSame('certified', $trusted->source);
        $this->assertSame('official', $trusted->tier);
        $this->assertNotNull(AuthorityPublicKey::where('key_id', self::KEY)->value('certificate'));
    }

    public function test_a_certified_key_replaces_a_different_cached_key(): void
    {
        [, $oldPublic] = $this->pair();
        AuthorityPublicKey::create(['key_id' => self::KEY, 'public_key' => $oldPublic, 'fetched_at' => now()->subDays(2)]);
        Http::fake(['*' => Http::response([
            'key_id' => self::KEY,
            'public_key' => $this->signingPublic,
            'certificate' => $this->certificate(),
        ])]);

        $key = (new AuthorityPublicKeyResolver())->resolve(self::KEY);

        $this->assertSame($this->signingPublic, $key?->public_key);
    }

    public function test_an_uncertified_key_does_not_replace_a_different_cached_key(): void
    {
        [, $oldPublic] = $this->pair();
        AuthorityPublicKey::create(['key_id' => self::KEY, 'public_key' => $oldPublic, 'fetched_at' => now()->subDays(2)]);
        Http::fake(['*' => Http::response(['key_id' => self::KEY, 'public_key' => $this->signingPublic])]);

        $key = (new AuthorityPublicKeyResolver())->resolve(self::KEY);

        $this->assertSame($oldPublic, $key?->public_key);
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
     * @param  array<string, mixed>  $override  fields to change before signing
     * @return array<string, mixed>
     */
    private function certificate(array $override = [], ?string $rootSecret = null): array
    {
        $document = array_merge([
            'type' => KeyCertificate::TYPE,
            'version' => KeyCertificate::VERSION,
            'key_id' => self::KEY,
            'public_key' => $this->signingPublic,
            'algorithm' => 'ed25519',
            'tier' => 'official',
            'label' => 'Dixlase Test',
            'issued_at' => '2026-12-28',
            'not_after' => '2099-12-31',
            'root_key_id' => self::ROOT,
        ], $override);

        $document['signature'] = base64_encode(sodium_crypto_sign_detached(CanonicalJson::encode($document), $rootSecret ?? $this->rootSecret));

        return $document;
    }

    /**
     * @param  list<string>  $keyIds
     * @return array<string, mixed>
     */
    private function revocations(int $serial, array $keyIds, ?string $rootSecret = null): array
    {
        $document = [
            'type' => RevocationList::TYPE,
            'version' => RevocationList::VERSION,
            'serial' => $serial,
            'issued_at' => '2026-12-28',
            'revoked' => array_map(fn (string $id) => ['key_id' => $id, 'revoked_at' => '2026-12-28', 'reason' => 'test'], $keyIds),
            'root_key_id' => self::ROOT,
        ];

        $document['signature'] = base64_encode(sodium_crypto_sign_detached(CanonicalJson::encode($document), $rootSecret ?? $this->rootSecret));

        return $document;
    }

    /**
     * @param  array<string, mixed>  $document
     */
    private function storeList(array $document): void
    {
        AuthorityRevocationList::create([
            'serial' => $document['serial'],
            'document' => json_encode($document),
            'fetched_at' => now(),
        ]);
    }

    /**
     * A fresh cache row for the signing key, so the resolver asks nothing.
     *
     * @param  array<string, mixed>|null  $certificate
     */
    private function cache(?array $certificate): void
    {
        Http::fake(['*' => Http::response(null, 500)]);

        AuthorityPublicKey::create([
            'key_id' => self::KEY,
            'public_key' => $this->signingPublic,
            'certificate' => $certificate === null ? null : json_encode($certificate),
            'fetched_at' => now(),
        ]);
    }

    /**
     * Sign the fixture with the signing key, then verify it the way core does.
     */
    private function verifySigned(): \App\DTO\Plugin\SignatureVerificationResult
    {
        $verifier = new class(new AuthorityPublicKeyResolver()) extends CoreSignatureVerifier
        {
            /** @return array<string, string> */
            public function hashes(string $path): array
            {
                return $this->collectFileHashes($path, 'theme.json');
            }
        };

        $manifest = json_decode(File::get($this->sandbox.'/theme.json'), true);
        $manifest['files'] = $verifier->hashes($this->sandbox);
        $manifest['signing'] = ['key_id' => self::KEY];

        $data = $manifest;
        unset($data['signing']);
        ksort($data);
        ksort($data['files']);
        $signature = sodium_crypto_sign_detached(json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), $this->signingSecret);

        File::put($this->sandbox.'/theme.json', json_encode($manifest));
        File::put($this->sandbox.'/signature.sig', json_encode(['key_id' => self::KEY, 'signature' => base64_encode($signature)]));

        return (new CoreSignatureVerifier(new AuthorityPublicKeyResolver()))->verifyDirectory($this->sandbox, 'theme.json');
    }
}
