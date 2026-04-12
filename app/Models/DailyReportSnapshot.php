<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyReportSnapshot extends Model
{
    protected $fillable = [
        'report_date',
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'report_date' => 'date',
            'payload' => 'array',
        ];
    }
}
