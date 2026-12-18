<?php

namespace App\Models;

use App\Models\Concerns\GeneratesCode;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class SiteRequest extends Model
{
    use GeneratesCode, HasFactory;

    protected $fillable = [
        'code',
        'site_id',
        'category',
        'title',
        'description',
        'priority',
        'status',
        'requested_by_user_id',
        'reviewed_by_user_id',
        'review_remarks',
        'reviewed_at',
        'submitted_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    public function mediaAttachments(): HasMany
    {
        return $this->hasMany(MediaAttachment::class, 'site_request_id');
    }

    public function generateCode(): string
    {
        return 'REQ-'.str_pad((string) $this->id, 3, '0', STR_PAD_LEFT);
    }

    protected function siteName(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->site?->name);
    }

    protected function requestedBy(): Attribute
    {
        return Attribute::get(fn (): string => $this->requester?->name ?? 'System');
    }

    protected function submittedAt(): Attribute
    {
        return Attribute::get(function ($value): ?string {
            $raw = $value ?? $this->getRawOriginal('created_at');

            return $raw === null ? null : Carbon::parse($raw)->format('Y-m-d H:i');
        });
    }

    protected function reviewerName(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->reviewer?->name);
    }

    protected function attachments(): Attribute
    {
        return Attribute::get(function (): array {
            $media = $this->relationLoaded('mediaAttachments')
                ? $this->mediaAttachments
                : $this->mediaAttachments()->get(['filename']);

            return $media->pluck('filename')->all();
        });
    }
}
