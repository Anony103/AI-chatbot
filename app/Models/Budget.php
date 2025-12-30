<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class Budget extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'category',
        'amount',
        'period',
        'start_date',
        'end_date',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    /**
     * Get the user that owns the budget.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope a query to only include active budgets.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('end_date', '>=', now());
    }

    /**
     * Scope a query to only include expired budgets.
     */
    public function scopeExpired(Builder $query): Builder
    {
        return $query->where('end_date', '<', now());
    }

    /**
     * Scope a query to only include monthly budgets.
     */
    public function scopeMonthly(Builder $query): Builder
    {
        return $query->where('period', 'monthly');
    }

    /**
     * Scope a query to only include weekly budgets.
     */
    public function scopeWeekly(Builder $query): Builder
    {
        return $query->where('period', 'weekly');
    }

    /**
     * Get the total amount spent in this budget.
     */
    public function getSpentAmount(): float
    {
        return Transaction::where('user_id', $this->user_id)
            ->where('category', $this->category)
            ->where('type', 'expense')
            ->whereBetween('transaction_date', [$this->start_date, $this->end_date])
            ->sum('amount');
    }

    /**
     * Get the remaining amount in this budget.
     */
    public function getRemainingAmount(): float
    {
        return $this->amount - $this->getSpentAmount();
    }

    /**
     * Get the percentage of budget used.
     */
    public function getPercentageUsed(): float
    {
        if ($this->amount == 0) return 0;
        return ($this->getSpentAmount() / $this->amount) * 100;
    }

    /**
     * Check if budget is exceeded.
     */
    public function isExceeded(): bool
    {
        return $this->getSpentAmount() > $this->amount;
    }

    /**
     * Check if budget is near limit (>80%).
     */
    public function isNearLimit(): bool
    {
        return $this->getPercentageUsed() > 80 && !$this->isExceeded();
    }

    /**
     * Check if budget is active.
     */
    public function isActive(): bool
    {
        return $this->end_date >= now();
    }

    /**
     * Get formatted spent amount.
     */
    public function getFormattedSpentAttribute(): string
    {
        return '₦' . number_format($this->getSpentAmount(), 2);
    }

    /**
     * Get formatted budget amount.
     */
    public function getFormattedAmountAttribute(): string
    {
        return '₦' . number_format($this->amount, 2);
    }

    /**
     * Get formatted remaining amount.
     */
    public function getFormattedRemainingAttribute(): string
    {
        return '₦' . number_format(abs($this->getRemainingAmount()), 2);
    }
}
