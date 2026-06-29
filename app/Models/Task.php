<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Task extends Model
{
    protected $fillable = [
        'task_group_id', 'title', 'content', 'completed',
        'due_date', 'priority', 'position', 'is_archived',
    ];

    protected function casts(): array
    {
        return [
            'completed' => 'boolean',
            'is_archived' => 'boolean',
            'due_date' => 'date',
        ];
    }

    public function taskGroup(): BelongsTo
    {
        return $this->belongsTo(TaskGroup::class);
    }
}
