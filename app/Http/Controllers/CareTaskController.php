<?php

namespace App\Http\Controllers;

use App\Models\UserSetting;
use App\Services\CareTaskGenerator;
use App\Services\TaskSyncService;
use App\Services\UserCalendarDate;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class CareTaskController extends Controller
{
    public function index(Request $request, CareTaskGenerator $generator, UserCalendarDate $calendarDate)
    {
        $this->tombstoneOrphanTasks($request);
        $settings = UserSetting::where('user_id', $request->user()->id)->first();
        $timezone = $settings?->timezone ?: 'Asia/Tehran';
        $calendar = in_array($request->input('calendar'), ['solar_hijri', 'lunar_hijri', 'gregorian'], true)
            ? $request->input('calendar')
            : ($settings?->calendar_type ?: 'solar_hijri');
        $date = now($timezone)->startOfDay();
        $requestedDate = $request->input('date');
        if (is_string($requestedDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $requestedDate)) {
            try {
                $selectedDate = CarbonImmutable::createFromFormat('!Y-m-d', $requestedDate, $timezone);
                if ($selectedDate && $selectedDate->toDateString() === $requestedDate) {
                    $date = $selectedDate;
                }
            } catch (\Throwable) {
                // Ignore malformed deep-link dates and keep the workspace's current date.
            }
        }
        $horizon = min(1095, max(1, (int) ($settings?->schedule_horizon_days ?: 365)));
        $generator->generate($request->user(), $date, $horizon);
        $taskId = filter_var($request->input('task_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $tasksQuery = $request->user()->careTasks()->with(['plant', 'fertilizer'])->whereHas('plant');
        if ($taskId !== false && $taskId !== null) {
            $tasksQuery->whereKey($taskId);
        } else {
            $tasksQuery->whereDate('due_date', $date->toDateString());
        }
        $tasks = $tasksQuery->orderBy('status')->get();
        $tasks->each(function ($task): void {
            if ($task->fertilizer && in_array($task->task_type, ['fertilizing', 'repotting'], true)) {
                $resourceNote = __('مورد مرتبط:').' '.$task->fertilizer->name;
                $task->notes = trim($resourceNote.' '.(string) $task->notes);
            }
        });
        $tasksToday = $tasks->count();
        $completedToday = $tasks->where('status', 'completed')->count();
        $upcomingCount = $request->user()->careTasks()->whereHas('plant')->whereBetween('due_date', [$date->toDateString(), $date->addDays(6)->toDateString()])->where('status', '!=', 'completed')->count();

        $calendarType = $calendar;
        $dateDisplay = $calendarDate->format($date, $calendar, $timezone);
        $postponeDateDisplay = $calendarDate->format($date->addDay(), $calendar, $timezone);

        return view('dashboard.index', compact('tasks', 'date', 'horizon', 'tasksToday', 'completedToday', 'upcomingCount', 'calendarType', 'dateDisplay', 'postponeDateDisplay'));
    }

    public function calendar(Request $request)
    {
        $settings = UserSetting::where('user_id', $request->user()->id)->first();
        $calendarType = $settings?->calendar_type ?: 'solar_hijri';
        $weekStart = $settings?->week_start ?: 'saturday';
        $timezone = $settings?->timezone ?: 'Asia/Tehran';

        return view('calendar', compact('calendarType', 'weekStart', 'timezone'));
    }

    public function events(Request $request, CareTaskGenerator $generator, UserCalendarDate $calendarDate)
    {
        $this->tombstoneOrphanTasks($request);
        $settings = UserSetting::where('user_id', $request->user()->id)->first();
        $timezone = $settings?->timezone ?: 'Asia/Tehran';
        $calendar = $settings?->calendar_type ?: 'solar_hijri';
        $start = CarbonImmutable::parse($request->input('start', now($timezone)->startOfMonth()), $timezone)->startOfDay();
        $end = CarbonImmutable::parse($request->input('end', $start->addMonth()), $timezone)->startOfDay();
        $generator->generate($request->user(), $start, min(1095, max(1, $start->diffInDays($end))));
        $tasks = $request->user()->careTasks()->with('plant')->whereHas('plant')->whereBetween('due_date', [$start->toDateString(), $end->toDateString()])->get();

        return response()->json($tasks->map(fn ($task) => [
            'id' => $task->id,
            'task_id' => $task->id,
            'client_uuid' => $task->client_uuid,
            'title' => $task->plant->name.' · '.(trans()->has('dashboard.task_types.'.$task->task_type) ? __('dashboard.task_types.'.$task->task_type) : $task->task_type).($task->fertilizer ? ' · '.$task->fertilizer->name : ''),
            'description' => trim((string) $task->notes),
            'plant_image_path' => $task->plant->image_path,
            'start' => $task->due_date->toDateString(),
            'due_date' => $task->due_date->toDateString(),
            'displayStart' => $calendarDate->format($task->due_date, $calendar, $timezone),
            'calendar' => $calendar,
            'allDay' => true,
            'status' => $task->status,
            'classNames' => ['task-'.$task->task_type, 'task-'.$task->status],
            'extendedProps' => ['status' => $task->status, 'plant' => $task->plant->name, 'task_id' => $task->id, 'client_uuid' => $task->client_uuid],
        ])->values());
    }

    private function tombstoneOrphanTasks(Request $request): void
    {
        $user = $request->user();
        $user->careTasks()->whereDoesntHave('plant')->get()->each->delete();
        $user->careRules()->whereDoesntHave('plant')->get()->each->delete();
    }

    public function complete(Request $request, int $task, TaskSyncService $sync)
    {
        $careTask = $request->user()->careTasks()->findOrFail($task);
        $sync->apply($request->user(), ['id' => $careTask->id, 'status' => 'completed', 'updated_at' => $request->input('client_updated_at', now()->toISOString()), 'completed_at' => now()->toISOString()]);

        return back()->with('success', __('کار به‌عنوان انجام‌شده ثبت شد.'));
    }

    public function postpone(Request $request, int $task, UserCalendarDate $calendarDate)
    {
        $careTask = $request->user()->careTasks()->findOrFail($task);
        $settings = UserSetting::where('user_id', $request->user()->id)->first();
        $data = $request->validate([
            'postpone_date' => ['required', 'regex:/^\d{4}-\d{1,2}-\d{1,2}$/'],
            'postpone_reason' => ['nullable', 'string', 'max:1000'],
        ]);
        try {
            $newDate = $calendarDate->parse($data['postpone_date'], $request->input('calendar', $settings?->calendar_type ?: 'solar_hijri'), $settings?->timezone ?: 'Asia/Tehran')->toDateString();
        } catch (\Throwable) {
            return back()->withErrors(['postpone_date' => __('تاریخ تعویق معتبر نیست.')])->withInput();
        }
        if ($newDate <= $careTask->due_date->toDateString()) {
            return back()->withErrors(['postpone_date' => __('تاریخ تعویق باید بعد از موعد فعلی باشد.')])->withInput();
        }
        $reason = trim((string) ($data['postpone_reason'] ?? ''));
        $careTask->update([
            'due_date' => $newDate,
            'status' => 'postponed',
            'notes' => trim($careTask->notes.' '.($reason ? __('علت تعویق:').' '.$reason : __('این کار به تاریخ دیگری منتقل شد.'))),
            'generation_key' => $careTask->generation_key.':postponed:'.$careTask->id,
            'sync_version' => $careTask->sync_version + 1,
        ]);

        return back()->with('success', __('کار به تاریخ جدید منتقل شد.'));
    }

    public function reject(Request $request, int $task)
    {
        $careTask = $request->user()->careTasks()->findOrFail($task);
        $settings = UserSetting::where('user_id', $request->user()->id)->first();
        if ($careTask->due_date->toDateString() < now($settings?->timezone ?: 'Asia/Tehran')->toDateString()) {
            return back()->withErrors(['task' => __('کارهای گذشته قابل رد کردن نیستند.')]);
        }
        $data = $request->validate(['reject_reason' => ['nullable', 'string', 'max:1000']]);
        $reason = trim((string) ($data['reject_reason'] ?? ''));
        $careTask->update([
            'status' => 'rejected',
            'completed_at' => null,
            'notes' => trim($careTask->notes.' '.($reason ? __('علت رد:').' '.$reason : __('این کار رد شد.'))),
            'sync_version' => $careTask->sync_version + 1,
        ]);

        return back()->with('success', __('کار رد شد.'));
    }

    public function restore(Request $request, int $task)
    {
        $careTask = $request->user()->careTasks()->findOrFail($task);
        $settings = UserSetting::where('user_id', $request->user()->id)->first();
        $today = now($settings?->timezone ?: 'Asia/Tehran')->toDateString();

        if ($careTask->due_date->toDateString() < $today) {
            return back()->withErrors(['task' => __('کارهای گذشته قابل بازگردانی نیستند.')]);
        }

        $careTask->update([
            'status' => 'pending',
            'completed_at' => null,
            'sync_version' => $careTask->sync_version + 1,
        ]);

        return back()->with('success', __('کار به برنامه بازگردانده شد.'));
    }
}
