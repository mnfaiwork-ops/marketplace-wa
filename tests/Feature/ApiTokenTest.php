<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTokenTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function mcp(string $token, string $method, array $params = [], int $id = 1)
    {
        return $this->withToken($token)->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => $id, 'method' => $method, 'params' => (object) $params]);
    }

    public function test_admin_creates_a_token_shown_once_and_stored_as_hash(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin)->get('/admin/api')->assertOk()->assertSee('Belum ada token');

        $res = $this->actingAs($admin)->post('/admin/api/token', ['name' => 'Claude Fai', 'kind' => 'mcp', 'scopes' => ['analytics:read'], 'days' => 90]);
        $plain = session('issued')['plain'];
        $res->assertRedirect();
        $this->assertStringStartsWith('mwa_mcp_', $plain);

        $token = ApiToken::sole();
        $this->assertSame(hash('sha256', $plain), $token->token_hash);
        $this->assertSame(substr($plain, -4), $token->hint);
        $this->assertTrue($token->expires_at->isSameDay(now()->addDays(90)));

        $this->actingAs($admin)->get('/admin/api')->assertOk()->assertSee($plain);
        $this->actingAs($admin)->get('/admin/api')->assertOk()->assertSee('Claude Fai')->assertDontSee($plain);
    }

    public function test_rest_token_cannot_get_write_access(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/admin/api/token', ['name' => 'App', 'kind' => 'api', 'scopes' => ['catalog:write'], 'days' => 30])
            ->assertSessionHasErrors('scopes');
        $this->assertSame(0, ApiToken::count());
    }

    public function test_rest_api_checks_token_kind_and_scope(): void
    {
        [, $api] = ApiToken::issue('App', 'api', ['catalog:read'], 30, null);
        [, $mcp] = ApiToken::issue('Claude', 'mcp', ['catalog:read'], 30, null);

        $this->getJson('/api/v1/paket')->assertUnauthorized()->assertHeader('WWW-Authenticate', 'Bearer');
        $this->withToken($mcp)->getJson('/api/v1/paket')->assertUnauthorized();
        $this->withToken($api)->getJson('/api/v1/paket')->assertOk()->assertJsonPath('brand', config('brand.key'))->assertJsonStructure(['data' => [['slug', 'name', 'price', 'url']]]);
        $this->withToken($api)->getJson('/api/v1/promo')->assertOk();
        $this->withToken($api)->getJson('/api/v1/analitik')->assertForbidden();
        $this->assertNotNull(ApiToken::where('kind', 'api')->value('last_used_at'));
    }

    public function test_analytics_endpoints_return_data(): void
    {
        [, $api] = ApiToken::issue('App', 'api', ['analytics:read'], null, null);

        $this->withToken($api)->getJson('/api/v1/analitik?hari=30')->assertOk()->assertJsonPath('days', 30)->assertJsonStructure(['funnel', 'devices']);
        $this->withToken($api)->getJson('/api/v1/ringkasan')->assertOk()->assertJsonPath('brand', config('brand.key'));
    }

    public function test_revoked_and_expired_tokens_are_refused(): void
    {
        [$revoked, $a] = ApiToken::issue('A', 'api', ['catalog:read'], 30, null);
        [$expired, $b] = ApiToken::issue('B', 'api', ['catalog:read'], 30, null);
        $this->actingAs(User::factory()->create())->post("/admin/api/token/{$revoked->id}/cabut")->assertRedirect();
        $expired->update(['expires_at' => now()->subMinute()]);

        $this->withToken($a)->getJson('/api/v1/paket')->assertUnauthorized();
        $this->withToken($b)->getJson('/api/v1/paket')->assertUnauthorized();
        $this->assertSame(['revoked', 'expired'], [$revoked->fresh()->status(), $expired->fresh()->status()]);
    }

    public function test_mcp_lists_and_runs_only_tools_in_scope(): void
    {
        [, $read] = ApiToken::issue('Claude', 'mcp', ['analytics:read'], 30, null);
        [, $api] = ApiToken::issue('App', 'api', ['analytics:read'], 30, null);

        $this->mcp($api, 'tools/list')->assertUnauthorized();

        $tools = collect($this->mcp($read, 'tools/list')->assertOk()->json('result.tools'))->pluck('name');
        $this->assertEqualsCanonicalizing(['get-click-stats', 'get-analytics'], $tools->all());

        $this->mcp($read, 'tools/call', ['name' => 'get-analytics', 'arguments' => ['days' => 30]])
            ->assertOk()->assertJsonPath('result.isError', false)->assertSee('funnel');
        $this->mcp($read, 'tools/call', ['name' => 'set-featured', 'arguments' => ['slug' => 'spot-and-sun', 'pinned' => true]])
            ->assertJsonPath('error.code', -32602);
        $this->assertFalse((bool) \App\Models\Bundle::where('slug', 'spot-and-sun')->value('pinned'));
    }

    public function test_mcp_write_scope_can_change_the_catalog(): void
    {
        [, $write] = ApiToken::issue('Claude', 'mcp', ['catalog:read', 'catalog:write'], 30, null);

        $this->mcp($write, 'tools/call', ['name' => 'set-featured', 'arguments' => ['slug' => 'spot-and-sun', 'pinned' => true]])->assertOk();
        $this->assertTrue((bool) \App\Models\Bundle::where('slug', 'spot-and-sun')->value('pinned'));
    }
}
