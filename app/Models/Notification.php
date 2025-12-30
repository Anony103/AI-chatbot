<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class Notification extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'type',
        'message',
        'is_read',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
        ];
    }

    /**
     * Get the user that owns the notification.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope a query to only include unread notifications.
     */
    public function scopeUnread(Builder $query): Builder
    {
        return $query->where('is_read', false);
    }

    /**
     * Scope a query to only include read notifications.
     */
    public function scopeRead(Builder $query): Builder
    {
        return $query->where('is_read', true);
    }

    /**
     * Scope a query to only include notifications of a specific type.
     */
    public function scopeType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    /**
     * Mark notification as read.
     */
    public function markAsRead(): bool
    {
        $this->is_read = true;
        return $this->save();
    }

    /**
     * Mark notification as unread.
     */
    public function markAsUnread(): bool
    {
        $this->is_read = false;
        return $this->save();
    }

    /**
     * Check if notification is read.
     */
    public function isRead(): bool
    {
        return $this->is_read;
    }

    /**
     * Get icon for notification type.
     */
    public function getIconAttribute(): string
    {
        return match($this->type) {
            'budget_alert' => '⚠️',
            'goal_reminder' => '🎯',
            'goal_completed' => '🎉',
            'expense_warning' => '💸',
            'savings_tip' => '💡',
            default => '🔔',
        };
    }

    /**
     * Get color class for notification type.
     */
    public function getColorClassAttribute(): string
    {
        return match($this->type) {
            'budget_alert' => 'text-red-600 bg-red-50',
            'goal_reminder' => 'text-blue-600 bg-blue-50',
            'goal_completed' => 'text-green-600 bg-green-50',
            'expense_warning' => 'text-yellow-600 bg-yellow-50',
            'savings_tip' => 'text-purple-600 bg-purple-50',
            default => 'text-gray-600 bg-gray-50',
        };
    }
}