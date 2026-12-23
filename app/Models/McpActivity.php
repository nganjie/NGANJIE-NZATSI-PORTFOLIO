<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One change made by an AI through the MCP server.
 */
#[Fillable(['user_id', 'client', 'tool', 'summary', 'subject_type', 'subject_id', 'subject_label', 'before', 'after', 'undone_at'])]
class McpActivity extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'before' => 'array',
            'after' => 'array',
            'undone_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isUndoable(): bool
    {
        return $this->undone_at === null && $this->subject_type !== null && ($this->before !== null || $this->after !== null);
    }

    public function action(): string
    {
        return match (true) {
            $this->before === null && $this->after !== null => 'create',
            $this->before !== null && $this->after === null => 'delete',
            default => 'update',
        };
    }
}
