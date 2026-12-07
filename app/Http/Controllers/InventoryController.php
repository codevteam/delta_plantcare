<?php

namespace App\Http\Controllers;

use App\Models\CatalogFertilizer;
use App\Models\Fertilizer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $category = $request->string('category')->toString();
        $items = $request->user()->fertilizers()->when(in_array($category, ['fertilizer', 'soil'], true), fn ($query) => $query->where('category', $category))->latest()->paginate(12)->withQueryString();

        return view('inventory.index', compact('items', 'category'));
    }

    public function create(Request $request)
    {
        $category = in_array($request->input('category'), ['fertilizer', 'soil'], true) ? $request->input('category') : 'fertilizer';
        $catalogFertilizer = $category === 'fertilizer' && $request->filled('catalog_fertilizer') ? CatalogFertilizer::find($request->input('catalog_fertilizer')) : null;

        return view('inventory.create', compact('category', 'catalogFertilizer'));
    }

    public function store(Request $request)
    {
        $request->user()->fertilizers()->create($this->validated($request));

        return redirect()->route('inventory.index')->with('success', __('آیتم انباری ثبت شد.'));
    }

    public function edit(Request $request, int $fertilizer)
    {
        $item = $request->user()->fertilizers()->findOrFail($fertilizer);

        return view('inventory.edit', compact('item'));
    }

    public function update(Request $request, int $fertilizer)
    {
        $item = $request->user()->fertilizers()->findOrFail($fertilizer);
        $item->update($this->validated($request));

        return redirect()->route('inventory.index')->with('success', __('آیتم انباری به‌روز شد.'));
    }

    public function updateStockStatus(Request $request, int $fertilizer)
    {
        $data = $request->validate(['is_depleted' => ['required', 'boolean']]);
        $item = $request->user()->fertilizers()->findOrFail($fertilizer);
        $item->forceFill([
            'is_depleted' => $data['is_depleted'],
            'sync_version' => $item->sync_version + 1,
            'client_updated_at' => now(),
        ])->save();

        return back()->with('success', $data['is_depleted'] ? __('inventory.depleted_saved') : __('inventory.available_saved'));
    }

    public function destroy(Request $request, int $fertilizer)
    {
        $request->user()->fertilizers()->findOrFail($fertilizer)->delete();

        return redirect()->route('inventory.index')->with('success', __('آیتم انباری حذف شد.'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'category' => ['required', Rule::in(['fertilizer', 'soil'])],
            'name' => ['required', 'string', 'max:120'],
            'item_type' => ['nullable', 'string', 'max:120'],
            'composition' => ['nullable', 'string', 'max:1000'],
            'ph' => ['nullable', 'string', 'max:30'],
            'drainage' => ['nullable', 'string', 'max:120'],
            'application_notes' => ['nullable', 'string', 'max:5000'],
            'safety_notes' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'is_depleted' => ['sometimes', 'boolean'],
        ]);

        if ($data['category'] === 'soil') {
            $data['application_notes'] = null;
            $data['safety_notes'] = null;
        }

        return $data;
    }
}
