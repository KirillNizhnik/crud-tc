<?php

namespace App\Models;

use Database\Factories\ServerFactory;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class Server extends Model
{
    /** @use HasFactory<ServerFactory> */
    use HasFactory, HasUuid;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'name',
        'ip_address',
        'hostname',
        'description',
    ];

    /**
     * Get the user that owns the server.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the sites hosted on this server.
     */
    public function sites(): HasMany
    {
        return $this->hasMany(Site::class, 'server_id');
    }

    /**
     * Get the credentials for this server.
     */
    public function credentials(): HasMany
    {
        return $this->hasMany(ServerCredential::class, 'server_id');
    }

    /**
     * Scope a query to only include servers for the authenticated user.
     */
    public function scopeForUser(Builder $query, string $userId): Builder
    {
        return $query->where('user_id', $userId);
    }
}
