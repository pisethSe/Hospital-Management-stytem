<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;

trait Auditable
{
    protected static function bootAuditable(): void
    {
        static::created(function ($model) {
            static::logAudit($model, 'created', null, $model->toArray());
        });

        static::updated(function ($model) {
            $new = Arr::except($model->getChanges(), $model->getHidden());
            $old = Arr::only($model->getOriginal(), array_keys($new));
            static::logAudit($model, 'updated', $old, $new);
        });

        static::deleted(function ($model) {
            static::logAudit($model, 'deleted', $model->toArray(), null);
        });
    }

    protected static function logAudit($model, $action, $old, $new): void
    {
        if (! Auth::check()) {
            return;
        }

        AuditLog::create([
            'user_id' => Auth::id(),
            'auditable_type' => get_class($model),
            'auditable_id' => $model->id,
            'action' => $action,
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
