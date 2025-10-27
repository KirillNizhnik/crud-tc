<?php

namespace App\Models;

use Database\Factories\CDNFactory;
use App\Traits\HasUuid;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class CDN extends Model
{
    /** @use HasFactory<CDNFactory> */
    use HasFactory, HasUuid;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'name',
        'provider',
        'zone_id',
        'description',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'cdns';

    /**
     * Get the user that owns the CDN.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the sites using this CDN.
     */
    public function sites(): HasMany
    {
        return $this->hasMany(Site::class, 'cdn_id');
    }

    /**
     * Get the credentials for this CDN.
     */
    public function credentials(): HasMany
    {
        return $this->hasMany(CDNCredential::class, 'cdn_id');
    }

    /**
     * Scope a query to only include CDNs for the authenticated user.
     */
    public function scopeForUser(Builder $query, string $userId): Builder
    {
        return $query->where('user_id', $userId);
    }
}
