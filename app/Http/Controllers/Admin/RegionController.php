<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Region;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RegionController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('regions/index', [
            'regions' => Region::query()->ordered()->withCount(['participants' => fn ($q) => $q->whereNotNull('registered_at')])->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Region::query()->create($this->validated($request));

        return back()->with('success', "Hudud qo'shildi.");
    }

    public function update(Request $request, Region $region): RedirectResponse
    {
        $region->update($this->validated($request, $region));

        return back()->with('success', 'Hudud saqlandi.');
    }

    public function destroy(Region $region): RedirectResponse
    {
        if ($region->participants()->exists()) {
            return back()->with('error', "Bu hududda ishtirokchilar bor. O'chirish o'rniga uni nofaol qiling.");
        }

        $region->delete();

        return back()->with('success', "Hudud o'chirildi.");
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Region $region = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('regions', 'name')->ignore($region)],
            'type' => ['required', Rule::in(['city', 'district'])],
            'position' => ['required', 'integer', 'min:0', 'max:1000'],
            'is_active' => ['required', 'boolean'],
        ], [], ['name' => 'nomi', 'type' => 'turi', 'position' => 'tartib raqami']);
    }
}
