<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class Role extends Model
{
    protected $fillable = ['name', 'level'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public static function nameForId(?int $roleId): ?string
    {
        if (! $roleId) {
            return null;
        }

        $map = Cache::remember('roles.id_to_name', 3600, function (): array {
            return self::query()->pluck('name', 'id')->all();
        });

        if (isset($map[$roleId])) {
            return $map[$roleId];
        }

        // Cache miss for a newly seeded/inserted role: refresh once.
        Cache::forget('roles.id_to_name');
        $fresh = self::query()->pluck('name', 'id')->all();
        Cache::put('roles.id_to_name', $fresh, 3600);

        return $fresh[$roleId] ?? null;
    }
}
