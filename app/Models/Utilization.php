<?php

namespace App\Models;

use App\Models\Concerns\GeneratesCode;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Utilization extends Model
{
    use GeneratesCode, HasFactory;

    protected $fillable = [
        'code',
        'demand_id',
        'project_id',
        'site_id',
        'user_id',
        'total_amount',
        'date',
        'description',
        'status',
        'approved_by_user_id',
        'approved_at',
        'review_remarks',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'total_amount' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    public function demand(): BelongsTo
    {
        return $this->belongsTo(Demand::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(UtilizationItem::class);
    }

    public function generateCode(): string
    {
        return 'UTL-'.str_pad((string) $this->id, 3, '0', STR_PAD_LEFT);
    }

    protected function demandCode(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->demand?->code);
    }

    protected function siteName(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->site?->name);
    }

    protected function projectName(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->project?->name ?? $this->site?->project?->name);
    }

    protected function totalAmountFormatted(): Attribute
    {
        return Attribute::get(fn (): string => 'PKR '.number_format((float) $this->total_amount));
    }

    protected function itemsCount(): Attribute
    {
        return Attribute::get(function (): int {
            if (array_key_exists('items_count', $this->attributes)) {
                return (int) $this->attributes['items_count'];
            }

            return $this->relationLoaded('items') ? $this->items->count() : $this->items()->count();
        });
    }

    protected function submittedBy(): Attribute
    {
        return Attribute::get(fn (): string => $this->user?->name ?? 'System');
    }

    protected function approvedBy(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->approver?->name);
    }
}
