<?php

namespace App\Models;

use Database\Factories\ReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'user_id',
    'category_id',
    'report_number',
    'title',
    'description',
    'address',
    'latitude',
    'longitude',
    'photo_path',
    'status',
    'urgency',
    'urgency_reason',
    'ai_analysis_status',
    'ai_analysis_message',
    'ai_classification',
    'ai_duplicate_report_id',
    'ai_agency_recommendation',
    'assigned_agency',
    'ai_priority_score',
    'ai_priority_reason',
    'verified_at',
    'rejected_reason',
])]
class Report extends Model
{
    /** @use HasFactory<ReportFactory> */
    use HasFactory;

    public const STATUSES = [
        'pending' => 'Menunggu',
        'dispatched' => 'Disposisi',
        'coordinating' => 'Koordinasi',
        'in_progress' => 'Proses',
        'completed' => 'Selesai',
        'rejected' => 'Ditolak',
    ];

    public const URGENCIES = [
        'low' => 'Rendah',
        'medium' => 'Sedang',
        'high' => 'Tinggi',
        'critical' => 'Kritis',
    ];

    public function discussions(): HasMany {
        return $this->hasMany(ReportDiscussion::class)->latest();
    }

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'verified_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Report $report): void {
            if (! $report->report_number) {
                $report->report_number = 'LAP-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function possibleDuplicate(): BelongsTo
    {
        return $this->belongsTo(self::class, 'ai_duplicate_report_id');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(ReportStatusHistory::class)->latest();
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AdminAuditLog::class)->latest();
    }
}
