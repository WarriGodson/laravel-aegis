<?php

declare(strict_types=1);

namespace Aegis\\Tests\Feature;

use Orchestra\Testbench\TestCase;
use Aegis\\Middleware\SanitizeInput;
use Illuminate\Http\Request;

class SanitizeInputTest extends TestCase
{
    protected function getEnvironmentSetUp($app)
    {
        $app['config']->set('aegis.enabled', true);
        $app['config']->set('aegis.sanitize_input.enabled', true);
        $app['config']->set('aegis.sanitize_input.exclude_keys', ['password']);
        $app['config']->set('aegis.sanitize_input.strict_mode', false);
    }

    public function test_it_sanitizes_xss_input()
    {
        $middleware = new SanitizeInput();
        $request = Request::create('/', 'POST', [
            'name' => '<script>alert("xss")</script>John',
            'email' => 'test@example.com',
        ]);

        $middleware->handle($request, function ($req) {
            $this->assertStringNotContainsString('<script>', $req->input('name'));
            $this->assertStringContainsString('John', $req->input('name'));
            return response('OK');
        });
    }

    public function test_it_preserves_excluded_keys()
    {
        $middleware = new SanitizeInput();
        $request = Request::create('/', 'POST', [
            'password' => '<strong>MyP@ssw0rd!</strong>',
            'name' => '<strong>John</strong>',
        ]);

        $middleware->handle($request, function ($req) {
            // Password should NOT be sanitized
            $this->assertEquals('<strong>MyP@ssw0rd!</strong>', $req->input('password'));
            
            // Name should be partially sanitized (strong tags allowed)
            $this->assertStringContainsString('John', $req->input('name'));
            
            return response('OK');
        });
    }

    public function test_it_sanitizes_nested_arrays()
    {
        $middleware = new SanitizeInput();
        $request = Request::create('/', 'POST', [
            'user' => [
                'name' => '<script>alert("xss")</script>John',
                'profile' => [
                    'bio' => 'Hello <script>bad</script> World',
                ],
            ],
        ]);

        $middleware->handle($request, function ($req) {
            $user = $req->input('user');
            $this->assertStringNotContainsString('<script>', $user['name']);
            $this->assertStringNotContainsString('<script>', $user['profile']['bio']);
            
            return response('OK');
        });
    }
}

