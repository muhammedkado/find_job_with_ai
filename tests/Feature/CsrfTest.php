<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * The wizard sends the <meta name="csrf-token"> value as X-CSRF-TOKEN and no
 * longer relies on the XSRF-TOKEN cookie, because other *.mkado.dev apps set an
 * XSRF-TOKEN cookie on the parent domain. These tests pin down that CSRF
 * protection stays on and that a foreign XSRF-TOKEN cannot break a request
 * that carries the right meta token.
 */
class CsrfTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // VerifyCsrfToken skips its check while running unit tests. Pretend we
        // are not, so these tests exercise the real check.
        $this->app['env'] = 'local';

        // Only the meta tag matters here, not the built assets.
        $this->withoutVite();
    }

    private function sessionToken(): string
    {
        $this->startSession();

        return session()->token();
    }

    public function test_home_page_renders_the_csrf_meta_tag(): void
    {
        $token = $this->sessionToken();

        $this->get('/')
            ->assertOk()
            ->assertSee('<meta name="csrf-token" content="' . $token . '">', false);
    }

    public function test_post_without_a_token_is_rejected(): void
    {
        $this->sessionToken();

        $this->postJson('/wizard/upload-cv', ['sample' => true])
            ->assertStatus(419);
    }

    public function test_post_with_the_meta_token_header_succeeds(): void
    {
        $token = $this->sessionToken();

        $this->withHeader('X-CSRF-TOKEN', $token)
            ->postJson('/wizard/upload-cv', ['sample' => true])
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_a_foreign_xsrf_token_does_not_override_the_meta_token(): void
    {
        $token = $this->sessionToken();

        // What a browser sends when another *.mkado.dev app set XSRF-TOKEN on
        // the parent domain: a foreign cookie and (if anything still read it)
        // a foreign X-XSRF-TOKEN header.
        $this->withUnencryptedCookie('XSRF-TOKEN', 'foreign-token-from-another-app')
            ->withHeaders([
                'X-CSRF-TOKEN' => $token,
                'X-XSRF-TOKEN' => 'foreign-token-from-another-app',
            ])
            ->postJson('/wizard/upload-cv', ['sample' => true])
            ->assertOk();
    }

    public function test_a_wrong_meta_token_is_still_rejected(): void
    {
        $this->sessionToken();

        $this->withHeader('X-CSRF-TOKEN', 'not-the-session-token')
            ->postJson('/wizard/upload-cv', ['sample' => true])
            ->assertStatus(419)
            ->assertJsonPath('message', 'CSRF token mismatch.');
    }
}
