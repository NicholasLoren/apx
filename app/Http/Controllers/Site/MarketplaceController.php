<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\Listing;
use App\Models\Profile;
use App\Support\Auditor;
use App\Support\HomeContent;
use App\Support\Marketplace\Inquiries;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Marketplace pages (FR-40 to FR-45). Browse is the Livewire `marketplace.browse`.
 * Approved listings are public; the owner and staff can preview any other state.
 * The sample listings show until the first real listing is approved.
 */
class MarketplaceController extends Controller
{
    public function index(): View
    {
        return view('pages.marketplace.index');
    }

    public function show(string $slug): View
    {
        $listing = Listing::with('type', 'district', 'minerals', 'intentRows', 'media', 'owner')->where('slug', $slug)->first();

        if ($listing) {
            $preview = ! $listing->isPublic();
            abort_if($preview && ! auth()->user()?->mayOn('listings.view', $listing, 'owner_id'), 404);

            return view('pages.marketplace.listing', [
                'listing' => $listing,
                'preview' => $preview,
                'related' => Listing::published()->with('type', 'district', 'media')
                    ->where('listing_type_id', $listing->listing_type_id)->whereKeyNot($listing->id)
                    ->latest('published_at')->limit(4)->get(),
            ]);
        }

        abort_if(Listing::published()->exists(), 404);
        $sample = HomeContent::listing($slug) ?? abort(404);

        return view('pages.marketplace.show', [
            'listing' => $sample,
            'mineral' => HomeContent::mineral($sample['mineral']),
            'related' => array_values(array_filter(HomeContent::listings(), fn ($l) => $l['slug'] !== $slug && $l['type'] === $sample['type'])),
        ]);
    }

    /**
     * A listing's PDF report (FR-42). Reports live on the private disk. The owner
     * and staff always get them; on a public listing anyone gets an ordinary
     * report, and a sensitive one needs a signed-in visitor who accepts the terms.
     */
    public function document(Request $request, string $slug, string $uuid, Auditor $auditor): Response|View
    {
        $listing = Listing::where('slug', $slug)->firstOrFail();
        $media = $listing->getMedia('documents')->firstWhere('uuid', $uuid) ?? abort(404);
        $user = $request->user();
        $privileged = (bool) $user?->mayOn('listings.view', $listing, 'owner_id');
        abort_unless($privileged || $listing->isPublic(), 404);

        if (! $privileged && $media->getCustomProperty('sensitive')) {
            if (! $user) {
                return redirect()->guest(route('login'));
            }
            if (! $request->isMethod('post') || ! $request->boolean('accept')) {
                return view('pages.marketplace.document-terms', ['listing' => $listing, 'media' => $media]);
            }
            $auditor->record('listing.document_downloaded', $listing, ['file' => $media->name]);
        }

        return Storage::disk($media->disk)->download($media->getPathRelativeToRoot(), $media->name.'.pdf', [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** The link a guest gets by email (FR-44): confirms the address, then the seller sees the enquiry. */
    public function confirmInquiry(Inquiry $inquiry, Inquiries $inquiries): RedirectResponse
    {
        $subject = $inquiry->subject;
        abort_unless($subject instanceof Listing || $subject instanceof Profile, 404);
        $inquiries->deliver($inquiry);

        $fallback = $subject instanceof Profile ? route('experts') : route('marketplace.index');

        return $subject->isPublic()
            ? redirect()->to($inquiry->publicUrl())->with('status', 'Thanks, your '.($inquiry->isHire() ? 'request' : 'enquiry').' is with '.$inquiry->recipientLabel().'. They reply to '.$inquiry->email.'.')
            : redirect()->to($fallback)->with('status', 'Thanks, your enquiry is confirmed.');
    }
}
