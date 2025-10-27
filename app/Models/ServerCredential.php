<?php

namespace App\Models;

use Database\Factories\ServerCredentialFactory;
use App\Traits\HasUuid;

use App\Casts\Encrypted;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class ServerCredential extends Model
{
    /** @use HasFactory<ServerCredentialFactory> */
    use HasFactory, HasUuid;

    protected $table = 'server_credentials';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'server_id',
        'user_id',
        'type',
        'username',
        'password',
        'port',
        'private_key',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'private_key',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => Encrypted::class,
            'private_key' => Encrypted::class,
            'port' => 'integer',
        ];
    }

    /**
     * Get the server that owns the credentials.
     */
    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class, 'server_id');
    }

    /**
     * Get the user that owns the credentials.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope a query to only include credentials for the authenticated user.
     */
    public function scopeForUser(Builder $query, string $userId): Builder
    {
        return $query->where('user_id', $userId);
    }
}
