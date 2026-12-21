<?php

namespace App\Models;

use App\Models\Concerns\GeneratesCode;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Demand extends Model
{
    use GeneratesCode, HasFactory;

    protected $fillable = [
        'code',
        'project_id',
        'site_id',
        'date',
        'amount',
        'approved_amount',
        'wallet_amount',
        'payment_mode',
        'description',
        'status',
        'created_by_user_id',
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
            'amount' => 'decimal:2',
            'approved_amount' => 'decimal:2',
            'wallet_amount' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(DemandItem::class);
    }

    public function utilizations(): HasMany
    {
        return $this->hasMany(Utilization::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }

    public function generateCode(): string
    {
        return 'DEM-'.str_pad((string) $this->id, 3, '0', STR_PAD_LEFT);
    }

    protected function siteName(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->site?->name);
    }

    protected function projectName(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->project?->name ?? $this->site?->project?->name);
    }

    protected function amountFormatted(): Attribute
    {
        return Attribute::get(fn (): string => 'PKR '.number_format((float) $this->amount));
    }

    protected function approvedAmountFormatted(): Attribute
    {
        return Attribute::get(fn (): string => $this->approved_amount === null
            ? '—'
            : 'PKR '.number_format((float) $this->approved_amount));
    }

    protected function walletFormatted(): Attribute
    {
        return Attribute::get(fn (): string => 'PKR '.number_format((float) $this->wallet_amount));
    }

    protected function utilizedAmount(): Attribute
    {
        return Attribute::get(function (): float {
            $utilizations = $this->relationLoaded('utilizations')
                ? $this->utilizations->where('status', 'approved')
                : $this->utilizations()->where('status', 'approved')->get(['total_amount']);

            return (float) $utilizations->sum('total_amount');
        });
    }

    protected function balance(): Attribute
    {
        return Attribute::get(fn (): float => max(0.0, (float) ($this->approved_amount ?? 0) - $this->utilized_amount));
    }

    protected function balanceFormatted(): Attribute
    {
        return Attribute::get(fn (): string => $this->approved_amount === null
            ? '—'
            : 'PKR '.number_format($this->balance));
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

    protected function createdBy(): Attribute
    {
        return Attribute::get(fn (): string => $this->creator?->name ?? 'System');
    }

    protected function approvedBy(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->approver?->name);
    }
}
