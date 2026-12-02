<?php

namespace App\Models;

use App\Enums\BannerAudience;
use App\Enums\BannerDeviceTarget;
use App\Enums\BannerGenderScope;
use App\Enums\BannerLinkType;
use App\Enums\BannerStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Banner extends Model
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes; // M2-25: deleted banners go to the admin trash bin (images are removed only at purge)

    /** Placements that support Global / selected-marketers targeting. */
    public const MARKETER_PLACEMENTS = ['marketers_list_hero', 'marketers_list_strip', 'marketer_profile_slider'];

    /**
     * Not a storefront placement: banners filed here are only shown where a page-builder block picks
     * them by id (`full_banner`), never through a placement lookup (PlacementAdService).
     */
    public const PAGE_BUILDER_PLACEMENT = 'page_builder';

    protected $casts = [
        'status' => BannerStatus::class,
        'link_type' => BannerLinkType::class,
        'device_target' => BannerDeviceTarget::class,
        'audience' => BannerAudience::class,
        'is_global' => 'boolean',
        'gender_scope' => BannerGenderScope::class,
    ];

    protected $fillable = [
        'country_id',
        'name',
        'placement_code',
        'product_id',
        'media_id',
        'mobile_media_id',
        'title_en',
        'title_ar',
        'subtitle_en',
        'subtitle_ar',
        'cta_label_en',
        'cta_label_ar',
        'cta_url',
        'link_type',
        'link_reference_id',
        'starts_at',
        'ends_at',
        'status',
        'device_target',
        'audience',
        'priority',
        'is_global',
        'gender_scope',
        'impressions_count',
        'clicks_count',
        'created_by_admin_id',
        'updated_by_admin_id',
    ];

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function createdByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by_admin_id');
    }

    public function updatedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'updated_by_admin_id');
    }

    public function files(): MorphMany
    {
        return $this->morphMany(File::class, 'model');
    }

    public function isMarketerPlacement(): bool
    {
        return in_array($this->placement_code, self::MARKETER_PLACEMENTS, true);
    }

    public function marketers(): BelongsToMany
    {
        return $this->belongsToMany(Marketer::class, 'banner_marketer')->withTimestamps();
    }

    /**
     * Currently live banners: active status, inside the schedule window and valid for the country.
     */
    public function scopeLive(Builder $query, ?string $countryId = null): Builder
    {
        $now = now();

        return $query
            ->where('status', BannerStatus::Active->value)
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>=', $now)
            ->where(fn (Builder $q) => $q->whereNull('country_id')->orWhere('country_id', $countryId));
    }

    /**
     * Banners for the marketers list page: global ones (a null gender keeps every global banner;
     * 'male' / 'female' keep banners scoped to that gender or to 'all') plus banners selected for marketers
     * of that gender (linked to the marketer's details page when the CTA URL is empty).
     */
    public function scopeForMarketerList(Builder $query, ?string $gender = null): Builder
    {
        return $query->where(function (Builder $q) use ($gender) {
            $q->where(function (Builder $global) use ($gender) {
                $global->where('is_global', true);

                if ($gender !== null) {
                    $global->whereIn('gender_scope', [BannerGenderScope::All->value, $gender]);
                }
            })->orWhere(function (Builder $own) use ($gender) {
                // Banners made for specific marketers also feature on the list and link to their page.
                $own->where('is_global', false)->whereHas('marketers', function (Builder $m) use ($gender) {
                    if ($gender !== null) {
                        $m->whereHas('marketerProfile', fn (Builder $p) => $p->where('gender', $gender));
                    }
                });
            });
        });
    }

    /**
     * Banners shown inside a marketer's details page: global banners whose gender scope matches
     * the marketer (gender-less marketers only get 'all'), plus non-global banners selected for them.
     */
    public function scopeForMarketerProfile(Builder $query, Marketer $marketer): Builder
    {
        $gender = $marketer->relationLoaded('marketerProfile')
            ? $marketer->marketerProfile?->gender
            : $marketer->marketerProfile()->value('gender');
        $gender = $gender instanceof \BackedEnum ? $gender->value : $gender;

        return $query->where(function (Builder $q) use ($marketer, $gender) {
            $q->where(function (Builder $g) use ($gender) {
                $g->where('is_global', true)
                    ->whereIn('gender_scope', array_filter([BannerGenderScope::All->value, $gender]));
            })->orWhere(function (Builder $s) use ($marketer) {
                $s->where('is_global', false)
                    ->whereHas('marketers', fn (Builder $m) => $m->whereKey($marketer->getKey()));
            });
        });
    }
}
