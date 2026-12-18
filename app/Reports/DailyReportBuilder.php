<?php

namespace App\Reports;

use App\Models\DailyReport;
use App\Support\AgeGroup;
use App\Support\Settings;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use SergiX44\Nutgram\Nutgram;
use SergiX44\Nutgram\Telegram\Types\Internal\InputFile;
use Throwable;

/**
 * Kunlik hisobot: tuman va mahalla kesimida, 4 yosh guruhi bo'yicha ro'yxatdan
 * o'tgan o'quvchilar soni. Excel fayl arxivga saqlanadi va (sozlangan bo'lsa)
 * Telegram chatga yuboriladi. Shaxsiy ma'lumot yo'q — faqat sonlar.
 */
class DailyReportBuilder
{
    public function build(CarbonInterface $day): DailyReport
    {
        $stats = RegistrationStats::build($day, withEmptyMahallas: true);
        $relative = 'reports/hisobot-'.$day->format('Y-m-d').'.xlsx';
        $disk = Storage::disk('local');
        $disk->makeDirectory('reports');

        $this->writeExcel($disk->path($relative), $stats, $day);

        $report = DailyReport::query()->whereDate('report_date', $day->toDateString())->first() ?? new DailyReport(['report_date' => $day->toDateString()]);
        $report->fill(['file_path' => $relative, 'totals' => $stats['totals']])->save();

        return $report;
    }

    /** Hisobotni Telegram chatga yuboradi; chat sozlanmagan bo'lsa false. */
    public function send(DailyReport $report): bool
    {
        $chatId = trim((string) Settings::get('report_chat_id'));
        if ($chatId === '') {
            return false;
        }

        try {
            /** @var Nutgram $bot */
            $bot = app(Nutgram::class);
            $bot->sendDocument(
                document: InputFile::make(fopen(Storage::disk('local')->path($report->file_path), 'r'), basename($report->file_path)),
                chat_id: $chatId,
                caption: $this->caption($report),
                parse_mode: 'HTML',
            );
            $report->update(['sent_at' => now()]);

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    public function caption(DailyReport $report): string
    {
        $t = $report->totals;
        $lines = [
            '📊 <b>Kunlik hisobot — '.$report->report_date->format('d.m.Y').'</b>',
            '',
            "Jami ro'yxatdan o'tgan: <b>{$t['total']}</b>",
            "Bugun: <b>+{$t['today']}</b>",
            "O'g'il bolalar: {$t['male']}, qiz bolalar: {$t['female']}",
            '',
        ];
        foreach ($t['groups'] as $group => $count) {
            $lines[] = AgeGroup::label((int) $group).": {$count}";
        }

        return implode("\n", $lines);
    }

    /** @param  array{totals: array<string, mixed>, regions: list<array<string, mixed>>}  $stats */
    private function writeExcel(string $path, array $stats, CarbonInterface $day): void
    {
        $bold = (new Style)->withFontBold(true);
        $groups = array_keys(AgeGroup::GROUPS);
        $header = ['Tuman / shahar', 'Mahalla', ...array_map(fn ($g) => AgeGroup::label($g), $groups), "O'g'il", 'Qiz', 'Jami', 'Bugun'];
        $line = fn (string $region, string $mahalla, array $b) => [
            $region, $mahalla, ...array_map(fn ($g) => $b['groups'][$g] ?? 0, $groups), $b['male'], $b['female'], $b['total'], $b['today'],
        ];

        $writer = new Writer;
        $writer->openToFile($path);

        // 1-varaq: tumanlar kesimida
        $writer->getCurrentSheet()->setName('Tumanlar');
        $writer->addRow(Row::fromValuesWithStyle(['Hisobot sanasi: '.$day->format('d.m.Y').' ('.now()->format('H:i').' holatiga)'], $bold));
        $writer->addRow(Row::fromValuesWithStyle(array_values(array_diff_key($header, [1 => true])), $bold));
        foreach ($stats['regions'] as $region) {
            $row = $line($region['name'], '', $region);
            unset($row[1]);
            $writer->addRow(Row::fromValues(array_values($row)));
        }
        $total = $line('JAMI', '', $stats['totals']);
        unset($total[1]);
        $writer->addRow(Row::fromValuesWithStyle(array_values($total), $bold));

        // 2-varaq: mahallalar kesimida
        $writer->addNewSheetAndMakeItCurrent()->setName('Mahallalar');
        $writer->addRow(Row::fromValuesWithStyle($header, $bold));
        foreach ($stats['regions'] as $region) {
            foreach ($region['mahallas'] as $mahalla) {
                $writer->addRow(Row::fromValues($line($region['name'], $mahalla['name'], $mahalla)));
            }
            $writer->addRow(Row::fromValuesWithStyle($line($region['name'].' — jami', '', $region), $bold));
        }

        $writer->close();
    }
}
