<?php

namespace Tests\Feature\Security;

use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Support\HelpdeskFactory;
use Tests\TestCase;

/**
 * Production traffic arrives through Cloudflare Tunnel (the cloudflared
 * container on the private Docker network). Laravel must take the visitor's
 * IP and https from the forwarded headers of that proxy — and ignore the same
 * headers from anyone on the public internet.
 */
class TrustedProxyTest extends TestCase
{
    use RefreshDatabase;
    use HelpdeskFactory;

    private const CLOUDFLARED = '172.18.0.5';   // a Docker network address
    private const VISITOR = '36.85.110.20';     // an Indonesian public IP

    protected function setUp(): void
    {
        parent::setUp();
        // Echo what Laravel thinks the request looks like
        Route::get('/_proxy-probe', fn () => [
            'ip' => request()->ip(),
            'secure' => request()->isSecure(),
            'url' => url('/login'),
        ])->middleware('web');
    }

    private function viaTunnel(string $from)
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $from])
            ->withHeaders([
                'X-Forwarded-For' => self::VISITOR,
                'X-Forwarded-Proto' => 'https',
                'X-Forwarded-Host' => 'bantudesa.example',
                'X-Forwarded-Port' => '443',
            ]);
    }

    public function test_visitor_ip_and_https_come_from_the_tunnel(): void
    {
        $this->viaTunnel(self::CLOUDFLARED)->get('/_proxy-probe')->assertExactJson([
            'ip' => self::VISITOR,
            'secure' => true,
            'url' => 'https://bantudesa.example/login',
        ]);
    }

    public function test_forwarded_headers_from_the_internet_are_ignored(): void
    {
        $response = $this->viaTunnel('203.0.113.9')->get('/_proxy-probe');

        $this->assertSame('203.0.113.9', $response->json('ip'));
        $this->assertFalse($response->json('secure'));
    }

    public function test_audit_log_records_the_visitors_ip_not_the_tunnels(): void
    {
        $admin = $this->admin();
        $ticket = $this->ticket();

        $this->actingAs($admin)->viaTunnel(self::CLOUDFLARED)
            ->post(route('admin.tickets.approve', $ticket));

        $this->assertSame(self::VISITOR, AuditLog::where('action', 'ticket.approved')->sole()->ip_address);
    }

    public function test_login_rate_limit_is_per_visitor_not_shared_by_everyone(): void
    {
        $this->villager(['email' => 'made@example.com']);
        $attempt = fn (string $visitor) => $this->withServerVariables(['REMOTE_ADDR' => self::CLOUDFLARED])
            ->withHeaders(['X-Forwarded-For' => $visitor])
            ->post(route('login'), ['credential' => 'made@example.com', 'password' => 'salah']);

        foreach (range(1, 5) as $_) {
            $attempt('36.85.110.20');
        }
        $attempt('36.85.110.20')->assertStatus(429);

        // A different villager behind the same tunnel is not locked out
        $this->assertNotSame(429, $attempt('114.10.20.30')->getStatusCode());
    }
}
