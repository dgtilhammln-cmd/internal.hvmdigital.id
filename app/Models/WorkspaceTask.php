<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkspaceTask extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'workspace_id',
        'title',
        'description',
        'status',
        'priority',
        'service_label',
        'assignee_team_id',
        'due_date',
        'position_order',
        'checklist_json',
        'cloud_file_ids',
        'notulen_id',
        'map_node_id',
        'created_by',
    ];

    protected $casts = [
        'checklist_json' => 'array',
        'cloud_file_ids' => 'array',
        'due_date'       => 'date:Y-m-d',
    ];

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class, 'workspace_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(WorkspaceTaskComment::class, 'task_id')->orderBy('id');
    }
}

