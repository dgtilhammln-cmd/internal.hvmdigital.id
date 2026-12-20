<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkspaceTaskComment extends Model
{
    protected $fillable = [
        'task_id',
        'team_id',
        'author_name',
        'body',
    ];

    public function task(): BelongsTo
    {
        return $this->belongsTo(WorkspaceTask::class, 'task_id');
    }
}
