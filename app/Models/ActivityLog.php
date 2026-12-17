<?php

namespace App\Models;

use App\Support\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/** Append-only audit trail. Always filter by company_id or subject when reading. */
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['before' => 'array', 'after' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(Model $subject, string $action, ?array $before = null, ?array $after = null): void
    {
        static::create([
            'company_id' => $subject instanceof Company ? $subject->id : ($subject->company_id ?? app(Tenant::class)->id()),
            'user_id' => Auth::id(),
            'subject_type' => strtolower(class_basename($subject)),
            'subject_id' => $subject->getKey(),
            'action' => $action,
            'before' => $before,
            'after' => $after,
        ]);
    }

    /** Record only the attributes that the last save() changed. */
    public static function recordChanges(Model $subject, string $action, array $original): void
    {
        $after = collect($subject->getChanges())->except('updated_at')->all();
        if ($after) {
            static::record($subject, $action, array_intersect_key($original, $after), $after);
        }
    }
}
