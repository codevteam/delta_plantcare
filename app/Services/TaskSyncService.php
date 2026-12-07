<?php

namespace App\Services;

use App\Models\CareTask;
use App\Models\User;
use Carbon\CarbonImmutable;

class TaskSyncService
{
    public function apply(User $user, array $change): array
    {
        $task = $user->careTasks()->find($change['id'] ?? 0);
        if (! $task) {
            return ['id' => (int) ($change['id'] ?? 0), 'accepted' => false, 'reason' => 'not_found'];
        }

        $incomingAt = CarbonImmutable::parse($change['updated_at'] ?? now()->toISOString());
        if ($task->updated_at && $incomingAt->lessThan($task->updated_at)) {
            return ['id' => $task->id, 'accepted' => false, 'reason' => 'stale', 'task' => $this->payload($task)];
        }

        $status = $change['status'] ?? $task->status;
        if (($change['operation'] ?? null) === 'restore') {
            $today = now($user->settings?->timezone ?: 'Asia/Tehran')->toDateString();
            if ($task->due_date->toDateString() < $today) {
                return ['id' => $task->id, 'accepted' => false, 'reason' => 'past_task'];
            }
            $status = 'pending';
        }
        $completedAt = trim((string) ($change['completed_at'] ?? ''));
        $task->update([
            'status' => $status,
            'due_date' => filled($change['due_date'] ?? null) ? $change['due_date'] : $task->due_date,
            'notes' => array_key_exists('notes', $change) ? ($change['notes'] !== '' ? $change['notes'] : null) : $task->notes,
            'completed_at' => $status === 'completed' ? ($completedAt !== '' ? $completedAt : ($task->completed_at ?: now())) : null,
            'sync_version' => $task->sync_version + 1,
        ]);

        return ['id' => $task->id, 'accepted' => true, 'task' => $this->payload($task->fresh())];
    }

    public function payload(CareTask $task): array
    {
        return [
            'id' => $task->id, 'plant_id' => $task->plant_id, 'task_type' => $task->task_type,
            'due_date' => $task->due_date?->toDateString(), 'status' => $task->status,
            'completed_at' => $task->completed_at?->toISOString(), 'notes' => $task->notes,
            'sync_version' => $task->sync_version, 'deleted_at' => $task->deleted_at?->toISOString(),
            'updated_at' => $task->client_updated_at?->toISOString(),
        ];
    }
}
