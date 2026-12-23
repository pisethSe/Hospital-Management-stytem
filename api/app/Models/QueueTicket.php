<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QueueTicket extends Model
{
    protected $fillable = [
        'patient_id', 'doctor_id', 'queue_number', 'category', 'status',
        'priority', 'priority_level', 'queue_date', 'called_at', 'started_at', 'completed_at', 'counter_no',
    ];

    protected function casts(): array
    {
        return [
            'queue_date' => 'date',
            'called_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public static function generateQueueNumber(): string
    {
        $today = Carbon::today()->toDateString();
        $count = self::whereDate('queue_date', $today)->count();
        $number = $count + 1;

        return 'Q-'.Carbon::today()->format('md').'-'.str_pad($number, 3, '0', STR_PAD_LEFT);
    }
}
