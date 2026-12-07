<?php

namespace App\Http\Controllers;

use App\Models\CatalogFertilizer;
use App\Models\CatalogPlant;
use App\Models\CatalogSoil;
use App\Services\CatalogPlantDefaults;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function index()
    {
        return view('catalog.index', [
            'plantCount' => CatalogPlant::count(),
            'fertilizerCount' => CatalogFertilizer::count(),
            'growingMediumCount' => CatalogSoil::count(),
        ]);
    }


    public function plants(Request $request)
    {
        $plants = CatalogPlant::when($request->filled('search'), fn ($query) => $query->where('name', 'like', '%'.$request->string('search').'%'))->orderBy('name')->paginate(24)->withQueryString();

        return view('catalog-plants', compact('plants'));
    }

    public function plantsPage(Request $request)
    {
        $plants = CatalogPlant::when($request->filled('search'), fn ($query) => $query->where('name', 'like', '%'.$request->string('search').'%'))->orderBy('name')->paginate(24)->withQueryString();

        return response()->json(['html' => view('catalog-plant-items', compact('plants'))->render(), 'next_url' => $plants->nextPageUrl()]);
    }

    public function plantOptions(Request $request)
    {
        $plants = CatalogPlant::when($request->filled('search'), fn ($query) => $query->where('name', 'like', '%'.$request->string('search').'%'))
            ->orderBy('name')
            ->limit(30)
            ->get();
        $fertilizerName = fn (CatalogPlant $plant) => str_contains($plant->name, 'کاکتوس') ? 'کود مخصوص کاکتوس' : 'کود NPK 10-10-10';
        $fertilizers = CatalogFertilizer::whereIn('name', $plants->map($fertilizerName)->unique())->get()->keyBy('name');
        $start = now(config('app.timezone'))->startOfDay();
        $end = $start->copy()->addDays(90);

        return response()->json($plants->map(function (CatalogPlant $plant) use ($fertilizerName, $fertilizers, $start, $end) {
            $fertilizer = $fertilizers->get($fertilizerName($plant));

            return [
                'id' => $plant->id,
                'name' => $plant->name,
                'scientific_name' => $plant->scientific_name,
                'notes' => $plant->notes,
                'watering_interval_days' => $plant->watering_interval_days,
                'watering_interval_warm' => $plant->watering_interval_warm,
                'watering_interval_cold' => $plant->watering_interval_cold,
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'fertilizer' => $fertilizer?->only(['name', 'composition', 'application_notes', 'safety_notes']),
            ];
        })->values());
    }

    public function plant(CatalogPlant $catalogPlant)
    {
        return view('catalog-plant-show', ['plant' => $catalogPlant]);
    }

    public function fertilizers(Request $request)
    {
        $fertilizers = CatalogFertilizer::when($request->filled('search'), fn ($query) => $query->where(function ($query) use ($request) {
            $query->where('name', 'like', '%'.$request->string('search').'%')->orWhere('composition', 'like', '%'.$request->string('search').'%');
        }))->orderBy('name')->paginate(24)->withQueryString();

        return view('catalog-fertilizers', compact('fertilizers'));
    }

    public function fertilizersPage(Request $request)
    {
        $fertilizers = CatalogFertilizer::when($request->filled('search'), fn ($query) => $query->where(function ($query) use ($request) {
            $query->where('name', 'like', '%'.$request->string('search').'%')->orWhere('composition', 'like', '%'.$request->string('search').'%');
        }))->orderBy('name')->paginate(24)->withQueryString();

        return response()->json(['html' => view('catalog-fertilizer-items', compact('fertilizers'))->render(), 'next_url' => $fertilizers->nextPageUrl()]);
    }

    public function fertilizer(CatalogFertilizer $catalogFertilizer)
    {
        return view('catalog-fertilizer-show', ['fertilizer' => $catalogFertilizer]);
    }

    public function soils(Request $request)
    {
        $soils = CatalogSoil::when($request->filled('search'), fn ($query) => $query->where(function ($query) use ($request) {
            $query->where('name', 'like', '%'.$request->string('search').'%')->orWhere('composition', 'like', '%'.$request->string('search').'%');
        }))->orderBy('name')->paginate(24)->withQueryString();

        return view('catalog-soils', compact('soils'));
    }

    public function soil(CatalogSoil $catalogSoil)
    {
        return view('catalog-soil-show', ['soil' => $catalogSoil]);
    }

    public function addPlant(Request $request, CatalogPlant $catalogPlant)
    {
        $plant = $request->user()->plants()->firstOrCreate(['name' => $catalogPlant->name], ['scientific_name' => $catalogPlant->scientific_name, 'notes' => $catalogPlant->notes]);
        app(CatalogPlantDefaults::class)->ensure($request->user(), $plant, $catalogPlant);

        return back()->with('success', __('گیاه از کتابخانه به گلخانه شما اضافه شد.'));
    }

    public function addFertilizer(Request $request, CatalogFertilizer $catalogFertilizer)
    {
        $request->user()->fertilizers()->firstOrCreate(['name' => $catalogFertilizer->name], $catalogFertilizer->only(['composition', 'application_notes', 'safety_notes']));

        return back()->with('success', __('کود از کتابخانه به گلخانه شما اضافه شد.'));
    }

    public function addSoil(Request $request, CatalogSoil $catalogSoil)
    {
        $request->user()->fertilizers()->firstOrCreate(['name' => $catalogSoil->name, 'category' => 'soil'], $catalogSoil->only(['item_type', 'composition', 'ph', 'drainage', 'notes']));

        return back()->with('success', __('بستر کشت از مرکز منابع به انباری شما اضافه شد.'));
    }
}
