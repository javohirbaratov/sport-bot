<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('platform-settings', ['settings' => Settings::all()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'score_min' => ['required', 'integer', 'min:0', 'max:99'],
            'score_max' => ['required', 'integer', 'gt:score_min', 'max:100'],
            'judges_per_submission' => ['required', 'integer', 'min:1', 'max:20'],
            'contact_usernames' => ['present', 'array', 'max:10'],
            'contact_usernames.*' => ['string', 'regex:/^@?[A-Za-z0-9_]{5,32}$/'],
            'appeal_text' => ['required', 'string', 'max:1000'],
            'welcome_text' => ['required', 'string', 'max:2000'],
            'report_time' => ['required', 'date_format:H:i'],
            'report_chat_id' => ['nullable', 'string', 'regex:/^(-?\d{5,20}|@[A-Za-z0-9_]{5,32})$/'],
        ], [
            'report_chat_id.regex' => "Chat ID raqam (masalan -1001234567890) yoki @kanal_nomi bo'lishi kerak.",
            'contact_usernames.*.regex' => "Telegram username noto'g'ri: 5–32 ta lotin harfi, raqam yoki _.",
            'score_max.gt' => "Maksimal ball minimal baldan katta bo'lishi kerak.",
        ], [
            'score_min' => 'minimal ball', 'score_max' => 'maksimal ball',
            'judges_per_submission' => 'hakamlar soni', 'appeal_text' => 'apellyatsiya matni', 'welcome_text' => 'kirish matni',
            'report_time' => 'hisobot vaqti', 'report_chat_id' => 'hisobot chati',
        ]);

        $data['report_chat_id'] = trim((string) ($data['report_chat_id'] ?? ''));
        $data['contact_usernames'] = array_values(array_map(fn ($u) => ltrim($u, '@'), $data['contact_usernames']));
        Settings::put($data);
        ActivityLog::record('user', $request->user()->id, 'settings_updated', null, $data);

        return back()->with('success', 'Sozlamalar saqlandi.');
    }
}
