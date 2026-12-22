<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkspaceDoc extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'workspace_id',
        'title',
        'content',
        'category',
        'notulen_id',
        'created_by',
        'updated_by',
    ];

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class, 'workspace_id');
    }
}

