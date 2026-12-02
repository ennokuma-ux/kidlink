<?php

namespace App\Models;

use App\Modules\Notifications\Enums\AnnouncementAudience;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    use HasFactory;

    /**
     * Labels an announcement can carry, in order of severity. Each entry is
     * the stored value => the English label; views pick the colours from
     * tagStyle() so the badge looks the same on every screen.
     */
    public const TAGS = [
        'urgent' => 'Urgent',
        'emergency' => 'Emergency',
    ];

    protected $fillable = [
        'author_id',
        'title',
        'body',
        'tag',
        'is_pinned',
        'pinned_at',
        'archived_at',
        'archived_by',
        'audience',
        'section_id',
    ];

    protected $attributes = ['audience' => AnnouncementAudience::Everyone->value];

    protected $casts = [
        'audience' => AnnouncementAudience::class,
        'archived_at' => 'datetime',
        'pinned_at' => 'datetime',
        'is_pinned' => 'boolean',
    ];

    public function author(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function archiver(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'archived_by');
    }

    public function poll(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(AnnouncementPoll::class);
    }

    public function comments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AnnouncementComment::class)->orderBy('created_at')->orderBy('id');
    }

    /**
     * Announcements are broadcast, so the newest always leads. The id tiebreak
     * keeps the order stable when several land in the same second.
     */
    public function scopeNewestFirst($query)
    {
        return $query->orderBy('created_at', 'desc')->orderBy('id', 'desc');
    }

    /**
     * The order of the board: pinned posts first (most recently pinned on
     * top), then everything else newest first.
     */
    public function scopeBoardOrder($query)
    {
        return $query->orderBy('is_pinned', 'desc')
            ->orderBy('pinned_at', 'desc')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc');
    }

    public function scopeActive($query)
    {
        return $query->whereNull('archived_at');
    }

    public function scopeArchived($query)
    {
        return $query->whereNotNull('archived_at');
    }

    public function tagLabel(): ?string
    {
        return $this->tag && isset(self::TAGS[$this->tag]) ? __(self::TAGS[$this->tag]) : null;
    }

    /**
     * Tailwind classes for the tag badge and the card accent.
     *
     * @return array{badge: string, card: string}|null
     */
    public function tagStyle(): ?array
    {
        return match ($this->tag) {
            'emergency' => [
                'badge' => 'bg-[#ff595e] text-white',
                'card' => 'border-[#ff595e] bg-[#fff5f4]',
            ],
            'urgent' => [
                'badge' => 'bg-[#ffca3a] text-[#3d2a00]',
                'card' => 'border-[#ffd97a] bg-[#fffbf0]',
            ],
            default => null,
        };
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

}
