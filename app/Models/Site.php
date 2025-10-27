<?php

namespace App\Models;

use Database\Factories\SiteFactory;
use App\Traits\HasUuid;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class Site extends Model
{
    /** @use HasFactory<SiteFactory> */
    use HasFactory, HasUuid;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'server_id',
        'cdn_id',
        'name',
        'domain',
        'wp_version',
        'status',
        'description',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => 'string',
        ];
    }

    /**
     * Get the user that owns the site.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the server hosting this site.
     */
    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class, 'server_id');
    }

    /**
     * Get the CDN for this site.
     */
    public function cdn(): BelongsTo
    {
        return $this->belongsTo(CDN::class, 'cdn_id');
    }

    /**
     * Get the WordPress credentials for this site.
     */
    public function wpCredentials(): HasMany
    {
        return $this->hasMany(WpCredential::class);
    }

    /**
     * Get the admin URLs for this site.
     */
    public function adminUrls(): HasMany
    {
        return $this->hasMany(AdminUrl::class);
    }

    /**
     * Scope a query to only include sites for the authenticated user.
     */
    public function scopeForUser(Builder $query, string $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope a query to filter by status.
     */
    public function scopeStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    /**
     * Scope a query to filter by domain.
     */
    public function scopeDomain(Builder $query, string $domain): Builder
    {
        return $query->where('domain', 'LIKE', "%{$domain}%");
    }
}
