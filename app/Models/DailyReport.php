<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyReport extends Model
{
    protected $fillable = ['report_date', 'file_path', 'totals', 'sent_at'];

    protected function casts(): array
    {
        return ['report_date' => 'date', 'totals' => 'array', 'sent_at' => 'datetime'];
    }
}
