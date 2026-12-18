<?php

namespace App\Exports;

use App\Http\Presenters\ParticipantPresenter;
use App\Models\Participant;
use App\Models\Stage;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Ishtirokchilar va natijalar Excel (.xlsx) eksporti (TZ 5-bo'lim).
 * Shaxsiy ustunlar faqat bosh admin uchun qo'shiladi.
 */
class ParticipantsExport
{
    public function __construct(private Builder $query, private User $viewer) {}

    public function download(string $filename): StreamedResponse
    {
        return response()->streamDownload(function () {
            $writer = new Writer;
            $writer->openToFile('php://output');

            $stages = Stage::query()->orderBy('number')->get(['id', 'number']);
            $personal = $this->viewer->canSeePersonalData();

            $header = ['ID', ...($personal ? ['Familiya', 'Ism', 'Otasining ismi', 'Telefon', 'Manzil'] : []),
                'Tug\'ilgan yil', 'Jinsi', 'Hudud', 'Mahalla', 'Maktab', 'Sinf', 'Yosh guruhi', 'Futbol to\'garagi',
                ...($personal ? ['Nogironlik'] : [])];
            foreach ($stages as $stage) {
                $header[] = "{$stage->number}-bosqich ball";
            }
            $header[] = 'Jami ball';
            $header[] = 'Ro\'yxatdan o\'tgan';

            $writer->addRow(Row::fromValuesWithStyle($header, (new Style)->withFontBold(true)));

            $this->query->with(['submissions' => fn ($q) => $q->where('status', 'scored')->with('task:id,stage_id')])
                ->chunk(500, function ($participants) use ($writer, $stages, $personal) {
                    foreach ($participants as $p) {
                        /** @var Participant $p */
                        $row = ParticipantPresenter::row($p, $this->viewer);
                        $values = [$p->displayId()];
                        if ($personal) {
                            array_push($values, $p->last_name, $p->first_name, $p->patronymic, $row['phone'], $p->address);
                        }
                        array_push($values, $p->birth_year, $row['gender_label'], $row['region'], $row['mahalla'], $p->school, $p->grade,
                            $row['age_group_label'], $p->attends_football_club ? ($p->football_club ?: 'Ha') : 'Yo\'q');
                        if ($personal) {
                            $values[] = $p->has_disability ? ($p->disability_type ?: 'Ha') : 'Yo\'q';
                        }

                        foreach ($stages as $stage) {
                            $values[] = round((float) $p->submissions->filter(fn ($s) => $s->task->stage_id === $stage->id)->sum('final_score'), 2);
                        }
                        $values[] = (float) $p->total_score;
                        $values[] = $p->registered_at?->format('d.m.Y H:i');

                        $writer->addRow(Row::fromValues($values));
                    }
                });

            $writer->close();
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
