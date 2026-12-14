<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SportRequest;
use App\Models\Sport;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SportController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('sports/index', [
            'sports' => Sport::query()->ordered()
                ->withCount(['tasks', 'participants'])
                ->get(),
        ]);
    }

    public function store(SportRequest $request): RedirectResponse
    {
        Sport::query()->create($request->validated());

        return back()->with('success', "Sport turi qo'shildi.");
    }

    public function update(SportRequest $request, Sport $sport): RedirectResponse
    {
        $sport->update($request->validated());

        return back()->with('success', 'Sport turi saqlandi.');
    }

    public function destroy(Sport $sport): RedirectResponse
    {
        if ($sport->tasks()->exists() || $sport->participants()->exists()) {
            return back()->with('error', "Bu sport turida topshiriq yoki ishtirokchilar bor. O'chirish o'rniga uni nofaol qiling.");
        }

        $sport->delete();

        return back()->with('success', "Sport turi o'chirildi.");
    }
}
