<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;

trait LogsActivity
{
    protected static function bootLogsActivity(): void
    {
        static::created(function (Model $model): void {
            if (! $model->shouldRecordActivityEvent('created')) {
                return;
            }

            $model->recordActivityEvent('created');
        });

        static::updated(function (Model $model): void {
            if (! $model->shouldRecordActivityEvent('updated')) {
                return;
            }

            $changes = Arr::except($model->getChanges(), $model->activityLogIgnoredAttributes());
            if ($changes === []) {
                return;
            }

            $model->recordActivityEvent('updated');
        });

        static::deleted(function (Model $model): void {
            if (! $model->shouldRecordActivityEvent('deleted')) {
                return;
            }

            $model->recordActivityEvent('deleted');
        });
    }

    protected function shouldRecordActivityEvent(string $event): bool
    {
        if (! method_exists($this, 'shouldLogEvent')) {
            return true;
        }

        return (bool) $this->shouldLogEvent($event);
    }

    protected function recordActivityEvent(string $event): void
    {
        $causer = Auth::user();
        $properties = $this->activityLogProperties($event);

        if (method_exists($this, 'transformActivityLogProperties')) {
            $properties = $this->transformActivityLogProperties($properties, $event);
        }

        ActivityLog::query()->create([
            'event' => $event,
            'description' => class_basename(static::class) . ' ' . $event,
            'subject_type' => static::class,
            'subject_id' => $this->getKey(),
            'causer_type' => $causer ? get_class($causer) : null,
            'causer_id' => $causer?->getKey(),
            'shop_id' => $this->resolveActivityLogShopId($event),
            'properties' => $properties,
            'ip_address' => app()->bound('request') ? request()->ip() : null,
            'created_at' => now(),
        ]);
    }

    protected function activityLogProperties(string $event): array
    {
        $ignored = $this->activityLogIgnoredAttributes();
        $current = Arr::except($this->getAttributes(), $ignored);
        $original = Arr::except($this->getOriginal(), $ignored);
        $changes = Arr::except($this->getChanges(), $ignored);

        return match ($event) {
            'created' => [
                'attributes' => $current,
            ],
            'updated' => [
                'old' => Arr::only($original, array_keys($changes)),
                'attributes' => $changes,
            ],
            'deleted' => [
                'attributes' => $original,
            ],
            default => [],
        };
    }

    protected function activityLogIgnoredAttributes(): array
    {
        return ['updated_at'];
    }

    protected function resolveActivityLogShopId(string $event): ?int
    {
        if (method_exists($this, 'getTable') && $this->getTable() === 'shops') {
            // Keep FK valid: once a shop is deleted, activity log must not point to a missing shop row.
            if ($event === 'deleted') {
                return null;
            }

            $id = $this->getAttribute('id') ?? $this->getOriginal('id');

            return is_numeric($id) ? (int) $id : null;
        }

        $shopId = $event === 'deleted'
            ? ($this->getOriginal('shop_id') ?? $this->getAttribute('shop_id'))
            : ($this->getAttribute('shop_id') ?? $this->getOriginal('shop_id'));

        return is_numeric($shopId) ? (int) $shopId : null;
    }
}
