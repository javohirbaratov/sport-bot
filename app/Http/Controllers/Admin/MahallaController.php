<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Mahalla;
use App\Models\Region;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use OpenSpout\Reader\XLSX\Reader;
use Throwable;

class MahallaController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'region' => $request->integer('region') ?: null,
            'search' => trim((string) $request->string('search')) ?: null,
        ];

        return Inertia::render('mahallas/index', [
            'mahallas' => Mahalla::query()
                ->with('region:id,name')
                ->withCount(['participants' => fn ($q) => $q->whereNotNull('registered_at')])
                ->when($filters['region'], fn ($q, $v) => $q->where('region_id', $v))
                ->when($filters['search'], fn ($q, $v) => $q->whereRaw('lower(name) like ?', ['%'.mb_strtolower($v).'%']))
                ->orderBy('region_id')->orderBy('name')
                ->paginate(50)
                ->withQueryString()
                ->through(fn (Mahalla $m) => [
                    'id' => $m->id,
                    'name' => $m->name,
                    'region_id' => $m->region_id,
                    'region' => $m->region->name,
                    'is_active' => $m->is_active,
                    'participants_count' => $m->participants_count,
                ]),
            'regions' => Region::query()->ordered()->withCount('mahallas')->get(['id', 'name']),
            'filters' => $filters,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Mahalla::query()->create($this->validated($request));

        return back()->with('success', "Mahalla qo'shildi.");
    }

    public function update(Request $request, Mahalla $mahalla): RedirectResponse
    {
        $mahalla->update($this->validated($request, $mahalla));
        // Statistika uchun saqlangan nom ham yangilanadi
        $mahalla->participants()->update(['mahalla_name' => $mahalla->name]);

        return back()->with('success', 'Mahalla saqlandi.');
    }

    public function destroy(Mahalla $mahalla): RedirectResponse
    {
        if ($mahalla->participants()->exists()) {
            return back()->with('error', "Bu mahallada ishtirokchilar bor. O'chirish o'rniga uni nofaol qiling.");
        }

        $mahalla->delete();

        return back()->with('success', "Mahalla o'chirildi.");
    }

    /**
     * Excel'dan yuklash: 1-ustun — tuman/shahar nomi, 2-ustun — mahalla nomi.
     * Mavjud mahallalar takrorlanmaydi; topilmagan hududlar xabarda ko'rsatiladi.
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx', 'max:10240']], [], ['file' => 'fayl']);

        $regions = Region::query()->get(['id', 'name'])->keyBy(fn (Region $r) => self::key($r->name));
        $existing = Mahalla::query()->get(['region_id', 'name'])->map(fn ($m) => $m->region_id.'|'.self::key($m->name))->flip();
        $added = 0;
        $skipped = 0;
        $unknown = [];

        try {
            $reader = new Reader;
            $reader->open($request->file('file')->getRealPath());

            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $cells = $row->toArray();
                    $regionName = trim((string) ($cells[0] ?? ''));
                    $name = trim(preg_replace('/\s+/u', ' ', (string) ($cells[1] ?? '')));

                    if ($regionName === '' || $name === '' || mb_strlen($name) > 150) {
                        continue;
                    }

                    $region = $regions->get(self::key($regionName));
                    if ($region === null) {
                        $unknown[$regionName] = true;

                        continue;
                    }

                    $k = $region->id.'|'.self::key($name);
                    if ($existing->has($k)) {
                        $skipped++;

                        continue;
                    }

                    Mahalla::query()->create(['region_id' => $region->id, 'name' => $name]);
                    $existing[$k] = true;
                    $added++;
                }
                break; // faqat birinchi varaq
            }

            $reader->close();
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', "Faylni o'qib bo'lmadi. U .xlsx formatida va 2 ustunli (tuman | mahalla) bo'lishi kerak.");
        }

        ActivityLog::record('user', $request->user()->id, 'mahallas_imported', null, ['added' => $added, 'skipped' => $skipped]);

        $message = "Yuklandi: {$added} ta yangi mahalla, {$skipped} tasi avvaldan bor edi.";
        // Sarlavha qatori ("Tuman") topilmagan hudud sifatida ko'rsatilmaydi
        $unknown = array_filter(array_keys($unknown), fn ($n) => ! preg_match('/^(tuman|hudud|shahar|туман)/iu', $n));
        if ($unknown) {
            $message .= ' Topilmagan hududlar: '.implode(', ', array_slice($unknown, 0, 5)).'.';
        }

        return back()->with($unknown ? 'error' : 'success', $message);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Mahalla $mahalla = null): array
    {
        return $request->validate([
            'region_id' => ['required', 'integer', 'exists:regions,id'],
            'name' => [
                'required', 'string', 'max:150',
                Rule::unique('mahallas', 'name')->where('region_id', $request->integer('region_id'))->ignore($mahalla),
            ],
            'is_active' => ['required', 'boolean'],
        ], [], ['region_id' => 'hudud', 'name' => 'nomi']);
    }

    private static function key(string $value): string
    {
        return (string) preg_replace("/[\\s'‘’ʻʼ`\\-.\"«»“”]+/u", '', mb_strtolower($value));
    }
}
