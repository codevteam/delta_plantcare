<?php

namespace App\Http\Controllers;

use App\Services\CareTaskGenerator;
use App\Services\UserCalendarDate;
use App\Http\Controllers\InventoryController;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\UserSetting;
use Carbon\CarbonImmutable;

class AppPageController extends Controller
{
    public function dashboard(Request $request, CareTaskController $tasks, CareTaskGenerator $generator, UserCalendarDate $calendarDate)
    {
        if ($request->user()) {
            return $tasks->index($request, $generator, $calendarDate);
        }

        return $this->guestTasks($request, $calendarDate);
    }

    public function calendar(Request $request, CareTaskController $tasks)
    {
        if ($request->user()) {
            return $tasks->calendar($request);
        }

        return view('calendar', [
            'calendarType' => 'solar_hijri',
            'weekStart' => 'saturday',
            'timezone' => 'Asia/Tehran',
            'guestLocal' => true,
        ]);
    }

    public function plants(Request $request, PlantController $plants)
    {
        if ($request->user()) {
            return $plants->index($request);
        }

        return view('plants.index', ['plants' => new LengthAwarePaginator([], 0, 12), 'guestLocal' => true]);
    }

    public function localPlant(string $clientUuid)
    {
        return view('plants.local-edit', compact('clientUuid'));
    }

    public function localPlantCare(string $clientUuid)
    {
        return view('plants.local-care', compact('clientUuid'));
    }

    public function fertilizers(Request $request, FertilizerController $fertilizers)
    {
        if ($request->user()) {
            return $fertilizers->index($request);
        }

        return view('fertilizers.index', ['fertilizers' => new LengthAwarePaginator([], 0, 12), 'guestLocal' => true]);
    }

    public function inventory(Request $request, InventoryController $inventory)
    {
        if ($request->user()) {
            return $inventory->index($request);
        }

        return view('inventory.index', ['items' => new LengthAwarePaginator([], 0, 12), 'category' => $request->input('category', '')]);
    }

    public function inventoryCreate(Request $request, InventoryController $inventory)
    {
        if ($request->user()) return $inventory->create($request);

        return view('inventory.local-create', ['category' => $request->input('category', 'fertilizer')]);
    }

    public function localFertilizer(string $clientUuid)
    {
        return view('fertilizers.local-edit', compact('clientUuid'));
    }

    public function settings(Request $request, SettingsController $settings)
    {
        if ($request->user()) {
            return $settings->edit($request);
        }

        return $settings->guestEdit($request);
    }

    private function page(string $page, string $title, string $description, string $emptyTitle, string $emptyDescription): array
    {
        return compact('page', 'title', 'description', 'emptyTitle', 'emptyDescription');
    }

    private function guestTasks(Request $request, UserCalendarDate $calendarDate)
    {
        $settings = new UserSetting(['calendar_type' => 'solar_hijri', 'timezone' => 'Asia/Tehran', 'schedule_horizon_days' => 365]);
        $calendarType = $settings->calendar_type;
        $date = CarbonImmutable::now($settings->timezone)->startOfDay();
        $dateDisplay = $calendarDate->format($date, $calendarType, $settings->timezone);
        $postponeDateDisplay = $calendarDate->format($date->addDay(), $calendarType, $settings->timezone);
        $tasks = collect();
        $tasksToday = 0;
        $completedToday = 0;
        $upcomingCount = 0;
        $horizon = 365;

        return view('dashboard.index', compact('tasks', 'date', 'horizon', 'tasksToday', 'completedToday', 'upcomingCount', 'calendarType', 'dateDisplay', 'postponeDateDisplay') + ['guestLocal' => true]);
    }
}
