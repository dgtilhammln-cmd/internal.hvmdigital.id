<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Workspace extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'slug',
        'name',
        'description',
        'type',
        'client_id',
        'cloud_folder_id',
        'status',
        'created_by',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id', 'client_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(WorkspaceTask::class, 'workspace_id');
    }

    public function maps(): HasMany
    {
        return $this->hasMany(WorkspaceMap::class, 'workspace_id');
    }

    public function docs(): HasMany
    {
        return $this->hasMany(WorkspaceDoc::class, 'workspace_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(WorkspaceActivity::class, 'workspace_id')->orderByDesc('id');
    }
}

