@extends('layouts.app')
@section('content')
@php
    $calendarLabels = [
        'previous' => __('calendar.previous'), 'today' => __('calendar.today'), 'next' => __('calendar.next'),
        'week' => __('calendar.week'), 'month' => __('calendar.month'), 'day' => __('calendar.day'),
        'loading' => __('calendar.loading'), 'empty' => __('calendar.empty'), 'error' => __('calendar.error'), 'retry' => __('calendar.retry'),
        'pending' => __('calendar.pending'), 'active' => __('calendar.active'), 'overdue' => __('calendar.overdue'),
        'completed' => __('calendar.completed'), 'postponed' => __('calendar.postponed'), 'rejected' => __('calendar.rejected'),
        'complete_action' => __('calendar.complete_action'), 'restore_action' => __('calendar.restore_action'), 'postpone_action' => __('calendar.postpone_action'),
        'postpone_date' => __('calendar.postpone_date'), 'postpone_note' => __('calendar.postpone_note'), 'save_action' => __('calendar.save_action'),
        'reject_action' => __('calendar.reject_action'), 'reject_note' => __('calendar.reject_note'), 'reject_confirm' => __('calendar.reject_confirm'),
        'cause_reject' => __('calendar.cause_reject'), 'cause_postpone' => __('calendar.cause_postpone'), 'plant_image' => __('calendar.plant_image'),
    ];
@endphp
<div class="space-y-6" data-local-app-page="calendar">
    <div><h1 class="mt-1 text-3xl font-bold text-emerald-800">{{ __('تقویم') }}</h1><p class="mt-2 text-stone-500">{{ __('برنامه‌های ثبت‌شده را در یک نگاه ببینید و برای هر روز وارد فهرست کارها شوید.') }}</p></div>
    <section class="rounded-xl border border-stone-200 bg-white p-4 shadow-sm">
        <div class="mb-4 grid grid-cols-4 gap-2 text-xs text-stone-700" data-task-status-accordion>
            <button type="button" data-task-status-accordion-item="active" aria-expanded="false" class="rounded-lg bg-emerald-50 p-3 text-start hover:ring-2 hover:ring-emerald-300 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                <span class="flex items-center gap-1 whitespace-nowrap"><span data-task-status-legend="active" class="h-2.5 w-2.5 shrink-0 rounded-full bg-emerald-500" aria-hidden="true"></span><strong class="text-emerald-900">{{ __('calendar.active') }}</strong></span>
                <span data-task-status-details class="mt-2 hidden text-emerald-800">{{ __('calendar.active_hint') }}</span>
            </button>
            <button type="button" data-task-status-accordion-item="overdue" aria-expanded="false" class="rounded-lg bg-rose-50 p-3 text-start hover:ring-2 hover:ring-rose-300 focus:outline-none focus:ring-2 focus:ring-rose-500">
                <span class="flex items-center gap-1 whitespace-nowrap"><span data-task-status-legend="overdue" class="h-2.5 w-2.5 shrink-0 rounded-full bg-rose-500" aria-hidden="true"></span><strong class="text-rose-900">{{ __('calendar.overdue') }}</strong></span>
                <span data-task-status-details class="mt-2 hidden text-rose-800">{{ __('calendar.overdue_hint') }}</span>
            </button>
            <button type="button" data-task-status-accordion-item="postponed" aria-expanded="false" class="rounded-lg bg-amber-50 p-3 text-start hover:ring-2 hover:ring-amber-300 focus:outline-none focus:ring-2 focus:ring-amber-500">
                <span class="flex items-center gap-1 whitespace-nowrap"><span data-task-status-legend="postponed" class="h-2.5 w-2.5 shrink-0 rounded-full bg-amber-400" aria-hidden="true"></span><strong class="text-amber-900">{{ __('calendar.postponed') }}</strong></span>
                <span data-task-status-details class="mt-2 hidden text-amber-800">{{ __('calendar.postponed_hint') }}</span>
            </button>
            <button type="button" data-task-status-accordion-item="completed" aria-expanded="false" class="rounded-lg bg-stone-100 p-3 text-start hover:ring-2 hover:ring-stone-300 focus:outline-none focus:ring-2 focus:ring-stone-500">
                <span class="flex items-center gap-1 whitespace-nowrap"><span data-task-status-legend="completed" class="h-2.5 w-2.5 shrink-0 rounded-full bg-stone-400" aria-hidden="true"></span><strong class="text-stone-900">{{ __('calendar.completed') }}</strong></span>
                <span data-task-status-details class="mt-2 hidden text-stone-700">{{ __('calendar.completed_hint') }}</span>
            </button>
        </div>
        <div data-fullcalendar data-events-url="{{ route('api.v1.calendar.events') }}" data-dashboard-url="{{ route('dashboard') }}" data-timezone="{{ $timezone }}" data-calendar-type="{{ $calendarType }}" data-week-start="{{ $weekStart }}" data-guest-calendar="{{ ($guestLocal ?? false) ? 'true' : 'false' }}" data-labels='{{ json_encode($calendarLabels, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS) }}'><div data-calendar-fallback class="rounded-lg border border-dashed border-stone-300 bg-stone-50 p-8 text-center"><p class="font-semibold">{{ __('تقویم') }}</p><p class="mt-2 text-sm text-stone-500">{{ __('در حال بارگذاری تقویم…') }}</p></div></div>
    </section>
</div>
@endsection
