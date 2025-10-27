<?php

namespace App\Models;

use App\Casts\Encrypted;
use App\Traits\HasUuid;
use Database\Factories\CDNCredentialFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CDNCredential extends Model
{
    /** @use HasFactory<CDNCredentialFactory> */
    use HasFactory, HasUuid;

    protected $table = 'cdn_credentials';
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'cdn_id',
        'user_id',
        'api_key',
        'api_secret',
        'additional_config',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'api_key',
        'api_secret',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'api_key' => Encrypted::class,
            'api_secret' => Encrypted::class,
            'additional_config' => 'array',
        ];
    }

    /**
     * Get the CDN that owns the credentials.
     */
    public function cdn(): BelongsTo
    {
        return $this->belongsTo(CDN::class, 'cdn_id');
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
