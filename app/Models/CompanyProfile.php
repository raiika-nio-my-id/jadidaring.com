<?php

namespace App\Models;

use App\Enums\ProfileStatus;
use App\Services\TenantPath;
use Database\Factories\CompanyProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

#[Fillable(['user_id', 'subdomain', 'name', 'html', 'status', 'expires_at', 'hide_footer', 'sort_order', 'is_pinned', 'is_game', 'hidden_from_listing'])]
class CompanyProfile extends Model
{
    /** @use HasFactory<CompanyProfileFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ProfileStatus::class,
            'expires_at' => 'date',
            'hide_footer' => 'boolean',
            'is_pinned' => 'boolean',
            'is_game' => 'boolean',
            'hidden_from_listing' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scores(): HasMany
    {
        return $this->hasMany(GameScore::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(GameRoom::class);
    }

    public function aliases(): HasMany
    {
        return $this->hasMany(CompanyProfileAlias::class);
    }

    public function isPublished(): bool
    {
        return $this->status === ProfileStatus::Published;
    }

    public function isExpired(): bool
    {
        return $this->expires_at instanceof Carbon
            && $this->expires_at->endOfDay()->isPast();
    }

    public function isLive(): bool
    {
        return $this->isPublished() && ! $this->isExpired();
    }

    public static function publicUrlFor(string $subdomain): string
    {
        return TenantPath::publicUrl($subdomain);
    }

    public function publicUrl(): string
    {
        if ($this->is_game) {
            return TenantPath::gamePublicUrl($this->subdomain);
        }

        return static::publicUrlFor($this->subdomain);
    }

    /**
     * Public host and path, without a scheme. Safe to show in the admin.
     */
    public function publicLabel(): string
    {
        $parts = parse_url($this->publicUrl());
        $host = is_array($parts) ? (string) ($parts['host'] ?? '') : '';
        $path = is_array($parts) ? (string) ($parts['path'] ?? '') : '';

        if ($path === '' || $path === '/') {
            return $host;
        }

        return $host.rtrim($path, '/');
    }

    /**
     * @param  Builder<CompanyProfile>  $query
     * @return Builder<CompanyProfile>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ProfileStatus::Published);
    }

    /**
     * @param  Builder<CompanyProfile>  $query
     * @return Builder<CompanyProfile>
     */
    public function scopeLive(Builder $query): Builder
    {
        $hidden = self::hiddenSlugs();
        if ($hidden !== []) {
            $query->whereNotIn($this->qualifyColumn('subdomain'), $hidden);
        }

        return $query->published()
            ->where(function (Builder $query): void {
                $query->whereNull('expires_at')
                    ->orWhereDate('expires_at', '>=', now()->toDateString());
            });
    }

    /** @return list<string> subdomains hidden from the public site (config singlepage.hidden_games); never live. */
    public static function hiddenSlugs(): array
    {
        return array_values((array) config('singlepage.hidden_games', []));
    }

    public static function isHidden(string $subdomain): bool
    {
        return in_array(strtolower(trim($subdomain)), self::hiddenSlugs(), true);
    }

    /**
     * Profiles explicitly tagged for the GameHub catalog.
     *
     * Only rows stored as true are included. New rows default to false.
     *
     * @param  Builder<CompanyProfile>  $query
     * @return Builder<CompanyProfile>
     */
    public function scopeGames(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('is_game'), true);
    }

    /**
     * Games an admin has not hidden from the /game and home listings (the game page itself stays playable).
     *
     * @param  Builder<CompanyProfile>  $query
     * @return Builder<CompanyProfile>
     */
    public function scopeListed(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('hidden_from_listing'), false);
    }
}
