<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AdminActivityLog extends Model
{
    protected $fillable = [
        'user_id',
        'actor_name',
        'actor_role',
        'action',
        'module',
        'target_type',
        'target_id',
        'target_label',
        'description',
        'metadata',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function record(
        string $action,
        string $module,
        string $description,
        ?string $targetType = null,
        ?int $targetId = null,
        ?string $targetLabel = null,
        array $metadata = [],
        ?User $actor = null
    ): ?self {
        $actor = $actor ?? Auth::user();
        if (!$actor || !$actor->isAdmin()) {
            return null;
        }

        return self::create([
            'user_id' => $actor->id,
            'actor_name' => $actor->name,
            'actor_role' => $actor->role,
            'action' => $action,
            'module' => $module,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'target_label' => $targetLabel,
            'description' => $description,
            'metadata' => empty($metadata) ? null : $metadata,
            'ip_address' => request()?->ip(),
        ]);
    }
}
