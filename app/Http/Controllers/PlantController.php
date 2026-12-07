<?php

namespace App\Http\Controllers;

use App\Models\CareRule;
use App\Models\CatalogPlant;
use App\Models\Plant;
use App\Services\CatalogPlantDefaults;
use App\Services\UserCalendarDate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PlantController extends Controller
{
    public function index(Request $request)
    {
        $plants = $request->user()->plants()
            ->withCount(['careRules as active_care_rules_count' => fn ($query) => $query->where('is_active', true)])
            ->when($request->filled('search'), fn ($query) => $query->where('name', 'like', '%'.$request->string('search').'%'))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $warningEnabled = $request->user()->settings?->care_plan_warning_enabled ?? true;

        return view('plants.index', compact('plants', 'warningEnabled'));
    }

    public function create()
    {
        $fertilizers = request()->user()->fertilizers()->orderBy('name')->get();
        $catalogPlant = request()->filled('catalog_plant') ? CatalogPlant::find(request('catalog_plant')) : null;

        return view('plants.create', compact('fertilizers', 'catalogPlant'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['user_id'] = $request->user()->id;
        $data['image_path'] = $request->hasFile('image') ? $request->file('image')->store('plants', 'public') : null;

        $plant = Plant::create($data);
        $this->syncFertilizers($request, $plant);

        return redirect()->route('plants.index')->with('success', __('گیاه ثبت شد.'));
    }

    public function show(Request $request, int $plant)
    {
        $settings = $request->user()->settings;
        $timezone = $settings?->timezone ?: config('app.timezone');
        CareRule::where('user_id', $request->user()->id)->whereNotNull('end_date')->whereDate('end_date', '<', now($timezone)->startOfDay()->toDateString())->get()->each->delete();
        $plant = $request->user()->plants()->with(['fertilizers', 'careRules.fertilizer'])->findOrFail($plant);
        $catalogPlant = CatalogPlant::where('name', $plant->name)->first();
        if ($catalogPlant && $plant->careRules->isEmpty()) {
            app(CatalogPlantDefaults::class)->ensure($request->user(), $plant, $catalogPlant);
            $plant->load(['fertilizers', 'careRules.fertilizer']);
        }
        $startDate = now($timezone)->toDateString();
        $endDate = now($timezone)->addDays(max(1, (int) ($settings?->schedule_horizon_days ?: 365)) - 1)->toDateString();
        $calendarType = $settings?->calendar_type ?: 'solar_hijri';
        $calendarDate = app(UserCalendarDate::class);
        $startDateDisplay = $calendarDate->format(now($timezone)->startOfDay(), $calendarType, $timezone);
        $endDateDisplay = $calendarDate->format(now($timezone)->addDays(max(1, (int) ($settings?->schedule_horizon_days ?: 365)) - 1)->startOfDay(), $calendarType, $timezone);

        return view('plants.show', compact('plant', 'startDate', 'endDate', 'startDateDisplay', 'endDateDisplay', 'calendarType'));
    }

    public function edit(Request $request, int $plant)
    {
        $plant = $request->user()->plants()->findOrFail($plant);
        $fertilizers = $request->user()->fertilizers()->orderBy('name')->get();

        return view('plants.edit', compact('plant', 'fertilizers'));
    }

    public function update(Request $request, int $plant)
    {
        $plant = $request->user()->plants()->findOrFail($plant);
        $data = $this->validated($request, $plant->id);

        if ($request->hasFile('image')) {
            if ($plant->image_path) {
                Storage::disk('public')->delete($plant->image_path);
            }
            $data['image_path'] = $request->file('image')->store('plants', 'public');
        }

        $plant->update($data);
        $this->syncFertilizers($request, $plant);

        return redirect()->route('plants.show', $plant)->with('success', __('اطلاعات گیاه به‌روز شد.'));
    }

    public function destroy(Request $request, int $plant)
    {
        $plant = $request->user()->plants()->findOrFail($plant);
        $plant->tombstoneWithDependents();

        return redirect()->route('plants.index')->with('success', __('گیاه حذف شد.'));
    }

    private function validated(Request $request, ?int $plantId = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'scientific_name' => ['nullable', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['sometimes', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
    }

    private function syncFertilizers(Request $request, Plant $plant): void
    {
        $ids = collect($request->input('fertilizer_ids', []))->map(fn ($id) => (int) $id)->filter()->values();
        $fertilizers = $request->user()->fertilizers()->whereIn('id', $ids)->get();
        $notes = $request->input('fertilizer_notes', []);
        $payload = [];
        foreach ($fertilizers as $fertilizer) {
            $payload[$fertilizer->id] = ['usage_notes' => $notes[$fertilizer->id] ?? null];
        }
        $plant->fertilizers()->sync($payload);
    }
}
