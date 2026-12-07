<?php

namespace App\Http\Controllers;

use App\Models\CatalogFertilizer;
use Illuminate\Http\Request;

class FertilizerController extends Controller
{
    public function index(Request $request)
    {
        $fertilizers = $request->user()->fertilizers()->withCount('plants')->latest()->paginate(12);

        return view('fertilizers.index', compact('fertilizers'));
    }

    public function create()
    {
        $catalogFertilizer = request()->filled('catalog_fertilizer') ? CatalogFertilizer::find(request('catalog_fertilizer')) : null;

        return view('fertilizers.create', compact('catalogFertilizer'));
    }

    public function store(Request $request)
    {
        $request->user()->fertilizers()->create($this->validated($request));

        return redirect()->route('fertilizers.index')->with('success', __('کود ثبت شد.'));
    }

    public function edit(Request $request, int $fertilizer)
    {
        $fertilizer = $request->user()->fertilizers()->findOrFail($fertilizer);

        return view('fertilizers.edit', compact('fertilizer'));
    }

    public function update(Request $request, int $fertilizer)
    {
        $fertilizer = $request->user()->fertilizers()->findOrFail($fertilizer);
        $fertilizer->update($this->validated($request));

        return redirect()->route('fertilizers.index')->with('success', __('اطلاعات کود به‌روز شد.'));
    }

    public function destroy(Request $request, int $fertilizer)
    {
        $fertilizer = $request->user()->fertilizers()->findOrFail($fertilizer);
        $fertilizer->delete();

        return redirect()->route('fertilizers.index')->with('success', __('کود حذف شد.'));
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'composition' => ['nullable', 'string', 'max:500'],
            'application_notes' => ['nullable', 'string', 'max:5000'],
            'safety_notes' => ['nullable', 'string', 'max:5000'],
        ]);
    }
}
