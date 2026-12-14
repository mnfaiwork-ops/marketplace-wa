<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Bearer token for the read-only REST API or the MCP endpoint. Only the SHA-256 hash is stored. */
class ApiToken extends Model
{
    public const KINDS = ['api' => 'REST API', 'mcp' => 'MCP'];

    public const SCOPES = ['analytics:read' => 'Baca analitik', 'catalog:read' => 'Baca paket dan promo', 'catalog:write' => 'Ubah katalog'];

    /** Writing to the catalog is only offered through MCP. */
    public const MCP_ONLY = ['catalog:write'];

    protected $guarded = [];

    protected $hidden = ['token_hash'];

    protected $casts = ['scopes' => 'array', 'expires_at' => 'datetime', 'last_used_at' => 'datetime', 'revoked_at' => 'datetime'];

    /** @return array{0: self, 1: string} the saved row and the plain token, shown once */
    public static function issue(string $name, string $kind, array $scopes, ?int $days, ?int $userId): array
    {
        $plain = 'mwa_'.$kind.'_'.Str::random(40);
        $token = static::create([
            'name' => $name,
            'kind' => $kind,
            'token_hash' => hash('sha256', $plain),
            'hint' => substr($plain, -4),
            'scopes' => array_values($scopes),
            'created_by' => $userId,
            'expires_at' => $days ? now()->addDays($days) : null,
        ]);

        return [$token, $plain];
    }

    public static function findActive(?string $plain, string $kind): ?self
    {
        if (! $plain) {
            return null;
        }
        $token = static::where('token_hash', hash('sha256', $plain))->where('kind', $kind)->first();

        return $token && $token->status() === 'active' ? $token : null;
    }

    public function status(): string
    {
        return match (true) {
            $this->revoked_at !== null => 'revoked',
            $this->expires_at !== null && $this->expires_at->isPast() => 'expired',
            default => 'active',
        };
    }

    /** One write per minute is enough to show "last used" in admin. */
    public function touchUsed(): void
    {
        if (! $this->last_used_at || $this->last_used_at->lt(now()->subMinute())) {
            $this->forceFill(['last_used_at' => now()])->saveQuietly();
        }
    }

    public function allows(string $scope): bool
    {
        return in_array($scope, $this->scopes ?? [], true);
    }
}
