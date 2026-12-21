<?php

namespace App\Models;

use App\Support\Lists\Lists;
use App\Support\Strings\Translatable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An offering in the services catalogue (FR-10, FR-11), edited in Dashboard →
 * Services. It belongs to one of two families and to a category (FR-14, the
 * `service-categories` dropdown list), lists its activities and
 * packages (FR-12) in order, and links the minerals and standards it covers.
 * The booking form on its page preselects `consultation_service`.
 */
#[Fillable(['family', 'category', 'slug', 'title', 'summary', 'body', 'icon', 'consultation_service', 'standards', 'sort', 'published', 'updated_by'])]
class Service extends Model
{
    /** The two families (FR-10): slug => [name, one-line description]. Each has its own page at /services/{family}. */
    #[Translatable]
    public const FAMILIES = [
        'core' => ['Core services', 'Geology, modelling, processing and field work by registered geologists and engineers.'],
        'governance' => ['Corporate and governance', 'Traceability, compliance, ESG, financing and policy for companies, investors and development partners.'],
    ];

    /** Icons staff can pick for an offering (Lucide names). */
    public const ICONS = [
        'mountain' => 'Mountain', 'layers' => 'Layers', 'flask-conical' => 'Flask', 'map-pin' => 'Map pin',
        'route' => 'Route', 'file-check' => 'Document with tick', 'leaf' => 'Leaf', 'hard-hat' => 'Hard hat',
        'coins' => 'Coins', 'graduation-cap' => 'Graduation cap', 'landmark' => 'Landmark', 'scale' => 'Scales',
        'pickaxe' => 'Pickaxe', 'factory' => 'Factory', 'shield-check' => 'Shield', 'briefcase' => 'Briefcase',
    ];

    /** Addresses under /services that are not offerings: the family pages and the PM and sourcing pages (FR-90, FR-100). */
    public const RESERVED_SLUGS = ['core', 'governance', 'project-management', 'expert-sourcing'];

    protected function casts(): array
    {
        return ['standards' => 'array', 'published' => 'boolean'];
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('published', true);
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort')->orderBy('title');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(ServiceActivity::class)->orderBy('sort')->orderBy('id');
    }

    public function packages(): HasMany
    {
        return $this->hasMany(ServicePackage::class)->orderBy('sort')->orderBy('id');
    }

    public function minerals(): BelongsToMany
    {
        return $this->belongsToMany(Mineral::class)->orderBy('sort')->orderBy('name');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** The category's name, or null when it has none or the category was removed. */
    public function categoryName(): ?string
    {
        return Lists::name('service-categories', $this->category);
    }

    public function familyName(): string
    {
        return __(self::FAMILIES[$this->family][0] ?? ucfirst($this->family));
    }

    /** The body as paragraphs, split on blank lines. @return list<string> */
    public function paragraphs(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R\s*\R/', (string) $this->body))));
    }
}
