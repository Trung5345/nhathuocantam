<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Consultation extends Model
{
    protected $fillable = ['user_id', 'subject', 'message', 'attachment'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ConsultationAssignment::class);
    }

    public static function releaseAssignments(int $assignee, int $actor, string $reason, ?int $consultationId = null): int
    {
        $items = self::where('assigned_to', $assignee)
            ->when($consultationId !== null, fn ($query) => $query->whereKey($consultationId))
            ->whereIn('workflow_status', ['processing', 'information_needed'])
            ->orderBy('id')->lockForUpdate()->get();

        foreach ($items as $item) {
            $item->forceFill([
                'assigned_to' => null,
                'workflow_status' => $item->workflow_status === 'processing' ? 'pending' : $item->workflow_status,
            ])->save();

            $item->assignments()->create([
                'actor_id' => $actor,
                'pharmacist_id' => $assignee,
                'action' => $actor === $assignee ? 'released' : 'role_changed',
                'reason' => $reason,
            ]);
        }

        return $items->count();
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function statusLabel(): string
    {
        return match ($this->workflow_status) {
            'answered' => 'Đã phản hồi',
            'processing' => 'Đang xử lý',
            'information_needed' => 'Chờ bổ sung',
            default => 'Chờ dược sĩ',
        };
    }

    public function canRequestInformation(int $pharmacistId): bool
    {
        return $this->assigned_to === $pharmacistId
            && ($this->workflow_status === 'processing'
                || ($this->workflow_status === 'answered' && $this->reviewed_by === $pharmacistId));
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ConsultationMessage::class);
    }
}
