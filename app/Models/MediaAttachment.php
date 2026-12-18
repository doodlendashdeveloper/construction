<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class MediaAttachment extends Model
{
    use HasFactory;

    protected $fillable = [
        'site_id',
        'site_stage_id',
        'daily_log_id',
        'site_request_id',
        'user_id',
        'filename',
        'mime_type',
        'media_type',
        'size_bytes',
        'data',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'created_at' => 'datetime:Y-m-d H:i',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function siteStage(): BelongsTo
    {
        return $this->belongsTo(SiteStage::class);
    }

    public function dailyLog(): BelongsTo
    {
        return $this->belongsTo(DailyLog::class);
    }

    public function siteRequest(): BelongsTo
    {
        return $this->belongsTo(SiteRequest::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function siteName(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->site?->name);
    }

    protected function logTitle(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->dailyLog?->title ?? $this->siteRequest?->title ?? '—');
    }

    protected function uploadedBy(): Attribute
    {
        return Attribute::get(fn (): string => $this->user?->name ?? 'System');
    }

    protected function size(): Attribute
    {
        return Attribute::get(function (): string {
            $bytes = (int) $this->size_bytes;

            if ($bytes >= 1048576) {
                return number_format($bytes / 1048576, 1).' MB';
            }

            if ($bytes >= 1024) {
                return number_format($bytes / 1024, 1).' KB';
            }

            return $bytes.' B';
        });
    }

    protected function uploadedAt(): Attribute
    {
        return Attribute::get(fn ($value): ?string => $value === null ? null : Carbon::parse($value)->format('Y-m-d H:i'));
    }

    protected function thumb(): Attribute
    {
        return Attribute::get(function (): ?string {
            if ($this->media_type !== 'photo' || empty($this->data)) {
                return null;
            }

            $base64 = str_starts_with($this->data, 'data:') ? $this->data : 'data:'.$this->mime_type.';base64,'.$this->data;

            return $base64;
        });
    }
}
