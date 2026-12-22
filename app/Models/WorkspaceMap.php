<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkspaceMap extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'workspace_id',
        'title',
        'map_type',
        'nodes_json',
        'edges_json',
        'notulen_id',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'nodes_json' => 'array',
        'edges_json' => 'array',
    ];

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class, 'workspace_id');
    }
}

