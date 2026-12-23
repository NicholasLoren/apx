<?php

namespace App\Models;

use App\Support\Content\Markdown;
use App\Support\Strings\Translatable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A CMS page (FR-122): a site page, a legal notice, or a Help Center article
 * (FR-03). Visitors see the live columns once `published_at` is set; edits
 * wait in `draft` until someone with `pages.publish` publishes them. Site
 * and legal pages have fixed addresses and cannot be deleted or unpublished.
 */
#[Fillable(['kind', 'slug', 'section', 'title', 'summary', 'body', 'draft', 'under_review', 'sort', 'published_at', 'updated_by'])]
class Page extends Model
{
    use SoftDeletes;

    #[Translatable]
    public const KINDS = ['page' => 'Site pages', 'legal' => 'Legal', 'help' => 'Help Center'];

    /** Help Center topics (FR-03), in the order the Help Center shows them. */
    #[Translatable]
    public const SECTIONS = [
        'getting-started' => 'Accounts and getting started',
        'buying' => 'Buying and enquiries',
        'exchange' => 'Orders on the exchange',
        'listing' => 'Listing and selling',
        'network' => 'Experts, suppliers and hiring',
        'consultations' => 'Consultations and services',
        'kyc' => 'Identity checks (KYC)',
        'payments' => 'Payments',
        'team' => 'For the APXTRACT team',
    ];

    /** Help sections only team members see: how staff tools work. */
    public const TEAM_SECTIONS = ['team'];

    /** Pages with their own address: slug => route name. */
    public const SYSTEM = [
        'about' => 'about', 'standards' => 'standards', 'privacy' => 'privacy', 'cookies' => 'cookies', 'terms' => 'terms',
        'project-management' => 'services.show', 'expert-sourcing' => 'services.show',
    ];

    /** The Solutions pages (FR-90, FR-100): their text sits beside a booking form at /services/{slug}. */
    public const SOLUTIONS = ['project-management', 'expert-sourcing'];

    protected function casts(): array
    {
        return ['draft' => 'array', 'under_review' => 'boolean', 'published_at' => 'datetime'];
    }

    public function scopePublished(Builder $query): void
    {
        $query->whereNotNull('published_at');
    }

    /**
     * Help articles about a part of the platform an admin turns on: slug => the setting that
     * turns it on. While it is off, only the team sees the article, so guides never describe
     * something people cannot use.
     */
    public const FEATURE_ARTICLES = [
        'identity-checks' => 'kyc.open',
        'paying-for-services' => 'invoices.enabled',
        'protected-payment' => 'payments.exchange_enabled',
        'payouts' => 'payments.exchange_enabled',
        'fees-and-commission' => 'commission.enabled',
    ];

    /** Help articles a person may read: team guides only for team members; feature guides once the feature is on. */
    public function scopeVisibleTo(Builder $query, ?User $user): void
    {
        if ($user?->isTeamMember()) {
            return;
        }
        $query->where(fn ($q) => $q->whereNull('section')->orWhereNotIn('section', self::TEAM_SECTIONS));
        $off = array_keys(array_filter(self::FEATURE_ARTICLES, fn ($key) => ! setting($key)));
        if ($off) {
            $query->whereNotIn('slug', $off);
        }
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isSystem(): bool
    {
        return $this->kind !== 'help';
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null;
    }

    public function hasDraft(): bool
    {
        return $this->draft !== null;
    }

    /** The public address, whether or not it is live yet. */
    public function url(): string
    {
        return match (true) {
            $this->kind === 'help' => route('help.show', $this->slug),
            in_array($this->slug, self::SOLUTIONS, true) => route('services.show', $this->slug),
            default => route(self::SYSTEM[$this->slug] ?? 'home'),
        };
    }

    public function html(): string
    {
        return Markdown::render($this->body);
    }

    public function sectionName(): ?string
    {
        return $this->section && isset(self::SECTIONS[$this->section]) ? __(self::SECTIONS[$this->section]) : null;
    }

    /** The fields a draft holds. */
    public const DRAFTED = ['title', 'summary', 'section', 'body', 'under_review'];

    /** What visitors see now. @return array{title: string, summary: string, section: ?string, body: string, under_review: bool} */
    public function live(): array
    {
        return ['title' => $this->title, 'summary' => $this->summary, 'section' => $this->section, 'body' => $this->body, 'under_review' => (bool) $this->under_review];
    }

    /** The text being worked on: the draft if there is one, else what is live. */
    public function working(): array
    {
        return $this->draft ? $this->draft + $this->live() : $this->live();
    }
}
