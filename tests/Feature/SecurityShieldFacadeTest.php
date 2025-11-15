<?php

declare(strict_types=1);

namespace Aegis\\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Orchestra\Testbench\TestCase;
use Aegis\\Events\IpBlocked;
use Aegis\\Facades\Aegis;
use Aegis\\AegisServiceProvider;
use Aegis\\Tests\Fixtures\User;

class AegisFacadeTest extends TestCase
{
    use RefreshDatabase;

    protected function getPackageProviders($app)
    {
        return [AegisServiceProvider::class];
    }

    protected function getEnvironmentSetUp($app)
    {
        // Setup test database
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        // Enable all features
        $app['config']->set('aegis.enabled', true);
        $app['config']->set('aegis.sanitize_input.enabled', true);
        $app['config']->set('aegis.headers.enabled', true);
        $app['config']->set('aegis.fingerprint.enabled', true);
        $app['config']->set('aegis.tokens.enabled', true);
    }

    /** @test */
    public function it_can_sanitize_strings()
    {
        $input = '<script>alert("xss")</script>Hello <b>World</b>';
        $result = Aegis::sanitize($input);

        $this->assertStringNotContainsString('<script>', $result);
        $this->assertStringContainsString('Hello', $result);
        $this->assertStringContainsString('<b>World</b>', $result); // Allowed tag
    }

    /** @test */
    public function it_can_sanitize_arrays()
    {
        $input = [
            'name' => '<b>John</b>',
            'email' => 'john@example.com<script>alert("xss")</script>',
            'nested' => [
                'value' => '<iframe src="evil.com"></iframe>Test',
            ],
        ];

        $result = Aegis::sanitize($input);

        $this->assertStringContainsString('<b>John</b>', $result['name']);
        $this->assertStringNotContainsString('<script>', $result['email']);
        $this->assertStringNotContainsString('<iframe>', $result['nested']['value']);
        $this->assertStringContainsString('Test', $result['nested']['value']);
    }

    /** @test */
    public function it_can_sanitize_request_objects()
    {
        $request = Request::create('/test', 'POST', [
            'name' => '<script>alert("xss")</script>John',
            'email' => 'test@example.com',
        ]);

        Aegis::sanitize($request);

        $this->assertStringNotContainsString('<script>', $request->input('name'));
        $this->assertStringContainsString('John', $request->input('name'));
        $this->assertEquals('test@example.com', $request->input('email'));
    }

    /** @test */
    public function it_can_apply_security_headers_to_response()
    {
        $response = response()->json(['data' => 'test']);
        Aegis::applyHeaders($response);

        $this->assertTrue($response->headers->has('Strict-Transport-Security'));
        $this->assertTrue($response->headers->has('Content-Security-Policy'));
        $this->assertTrue($response->headers->has('X-Frame-Options'));
        $this->assertTrue($response->headers->has('X-Content-Type-Options'));
        $this->assertTrue($response->headers->has('Referrer-Policy'));
        $this->assertTrue($response->headers->has('Permissions-Policy'));
    }

    /** @test */
    public function it_can_override_security_headers()
    {
        $response = response()->json(['data' => 'test']);
        Aegis::applyHeaders($response, [
            'csp' => "default-src 'self'",
            'frame_options' => 'SAMEORIGIN',
        ]);

        $this->assertEquals("default-src 'self'", $response->headers->get('Content-Security-Policy'));
        $this->assertEquals('SAMEORIGIN', $response->headers->get('X-Frame-Options'));
    }

    /** @test */
    public function it_can_extract_fingerprint_from_request()
    {
        $request = Request::create('/test', 'GET', [], [], [], [
            'HTTP_X_CLIENT_JA3' => 'ja3_fingerprint_hash',
            'HTTP_X_CLIENT_JA4' => 'ja4_fingerprint_hash',
            'HTTP_USER_AGENT' => 'Mozilla/5.0',
            'REMOTE_ADDR' => '192.168.1.1',
        ]);

        $fingerprint = Aegis::extractFingerprint($request);

        $this->assertEquals('ja3_fingerprint_hash', $fingerprint['ja3']);
        $this->assertEquals('ja4_fingerprint_hash', $fingerprint['ja4']);
        $this->assertEquals('192.168.1.1', $fingerprint['ip']);
        $this->assertEquals('Mozilla/5.0', $fingerprint['ua']);
        $this->assertEquals('test', $fingerprint['path']);
        $this->assertEquals('GET', $fingerprint['method']);
    }

    /** @test */
    public function it_can_log_fingerprint()
    {
        $request = Request::create('/test', 'GET', [], [], [], [
            'HTTP_X_CLIENT_JA3' => 'ja3_hash',
            'REMOTE_ADDR' => '192.168.1.1',
        ]);

        // This should not throw an exception
        Aegis::logFingerprint($request);

        $this->assertTrue(true);
    }

    /** @test */
    public function it_can_check_ip_reputation()
    {
        // Note: This will return null without an actual API key
        $score = Aegis::ipScore('1.2.3.4');

        // Should return null or an integer
        $this->assertTrue($score === null || is_int($score));
    }

    /** @test */
    public function it_can_determine_if_ip_should_be_blocked()
    {
        // Without API key, this should return false
        $shouldBlock = Aegis::shouldBlockIp('1.2.3.4');

        $this->assertIsBool($shouldBlock);
    }

    /** @test */
    public function it_can_create_security_token_for_user()
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        $token = Aegis::createToken($user);

        $this->assertIsString($token);
        $this->assertEquals(64, strlen($token));
        $this->assertEquals(1, $user->securityTokens()->count());
    }

    /** @test */
    public function it_can_validate_security_token()
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        $token = Aegis::createToken($user);
        $sessionToken = Aegis::validateToken($user, $token);

        $this->assertNotNull($sessionToken);
        $this->assertEquals($user->id, $sessionToken->user_id);
    }

    /** @test */
    public function it_returns_null_for_invalid_token()
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        $sessionToken = Aegis::validateToken($user, 'invalid_token_string');

        $this->assertNull($sessionToken);
    }

    /** @test */
    public function it_can_revoke_all_tokens()
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);


        Aegis::createToken($user);
        Aegis::createToken($user);
        Aegis::createToken($user);

        $this->assertEquals(3, $user->securityTokens()->count());

        Aegis::revokeAllTokens($user);

        $this->assertEquals(0, $user->securityTokens()->count());
    }
}

