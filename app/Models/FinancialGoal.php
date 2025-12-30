<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class FinancialGoal extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'title',
        'description',
        'target_amount',
        'current_amount',
        'target_date',
        'status',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'target_amount' => 'decimal:2',
            'current_amount' => 'decimal:2',
            'target_date' => 'date',
        ];
    }

    /**
     * Get the user that owns the financial goal.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope a query to only include active goals.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope a query to only include completed goals.
     */
    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope a query to only include cancelled goals.
     */
    public function scopeCancelled(Builder $query): Builder
    {
        return $query->where('status', 'cancelled');
    }

    /**
     * Get the progress percentage.
     */
    public function getProgressPercentage(): float
    {
        if ($this->target_amount == 0) return 0;
        return min(($this->current_amount / $this->target_amount) * 100, 100);
    }

    /**
     * Get the remaining amount to reach goal.
     */
    public function getRemainingAmount(): float
    {
        return max($this->target_amount - $this->current_amount, 0);
    }

    /**
     * Get days remaining until target date.
     */
    public function getDaysRemaining(): int
    {
        return max(now()->diffInDays($this->target_date, false), 0);
    }

    /**
     * Check if goal is completed.
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed' || $this->current_amount >= $this->target_amount;
    }

    /**
     * Check if goal is overdue.
     */
    public function isOverdue(): bool
    {
        return $this->target_date < now() && !$this->isCompleted();
    }

    /**
     * Check if goal is on track.
     */
    public function isOnTrack(): bool
    {
        if ($this->isCompleted()) return true;
        
        $totalDays = now()->diffInDays($this->created_at->addDays(1));
        $expectedProgress = $totalDays > 0 
            ? ($totalDays / now()->diffInDays($this->target_date)) * 100 
            : 0;
        
        return $this->getProgressPercentage() >= $expectedProgress;
    }

    /**
     * Get formatted current amount.
     */
    public function getFormattedCurrentAttribute(): string
    {
        return '₦' . number_format($this->current_amount, 2);
    }

    /**
     * Get formatted target amount.
     */
    public function getFormattedTargetAttribute(): string
    {
        return '₦' . number_format($this->target_amount, 2);
    }

    /**
     * Get formatted remaining amount.
     */
    public function getFormattedRemainingAttribute(): string
    {
        return '₦' . number_format($this->getRemainingAmount(), 2);
    }

    /**
     * Update goal progress.
     */
    public function updateProgress(float $amount): bool
    {
        $this->current_amount = $amount;
        
        // Auto-complete goal if target reached
        if ($this->current_amount >= $this->target_amount) {
            $this->status = 'completed';
        }
        
        return $this->save();
    }

    /**
     * Add amount to goal progress.
     */
    public function addProgress(float $amount): bool
    {
        return $this->updateProgress($this->current_amount + $amount);
    }
}