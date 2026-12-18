<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * T-40: wording the owner asked for, and the privacy notice and Help article
 * that describe the consultation form (FR-63). The seeders only fill empty
 * installs, so existing ones change here. Only text still as first seeded is
 * replaced: anything staff rewrote stands.
 */
return new class extends Migration
{
    /** service slug => [old summary, new summary] */
    private const SUMMARIES = [
        'asm-formalisation-and-support' => [
            'Help for artisanal and small-scale miners to get licensed, work safely, sell legally and get better prices.',
            'Help for artisanal and small-scale miners to get licensed, work safely, sell legally and reach reliable markets.',
        ],
        'policy-advisory-and-capacity-building' => [
            'Research, policy advice and training for government, development partners and industry bodies.',
            'Research, policy advice and training for development partners and industry bodies.',
        ],
        'supply-chain-traceability' => [
            'Know where every consignment comes from: mine-to-export tracking that buyers and smelters accept.',
            'Advice, record keeping and audit preparation for miners and traders who need to show buyers where minerals come from.',
        ],
    ];

    /** page slug => [old passage, new passage] */
    private const PASSAGES = [
        'privacy' => [
            '| Name, work email, the service you chose and your project details |',
            '| Name, work email, the service and professional you chose, your project details, the time you would like, and whether to meet online or in person (with the district) |',
        ],
        'book-a-consultation' => [
            "3. Describe the project: the mineral, the district and what you want to achieve.\n",
            "3. Choose the kind of professional you need, if you know.\n4. Describe the project: the mineral, the district and what you want to achieve.\n5. Pick a date and time, and whether to meet online or in person. This is a request: your time is fixed once we confirm it.\n",
        ],
    ];

    public function up(): void
    {
        foreach (self::SUMMARIES as $slug => [$old, $new]) {
            DB::table('services')->where('slug', $slug)->where('summary', $old)->update(['summary' => $new]);
        }
        DB::table('service_activities')->where('title', 'Access to legal buyers and fair pricing')
            ->whereIn('service_id', DB::table('services')->where('slug', 'asm-formalisation-and-support')->select('id'))
            ->update(['title' => 'Access to legal buyers and reliable markets']);

        foreach (self::PASSAGES as $slug => [$old, $new]) {
            foreach (DB::table('pages')->where('slug', $slug)->get(['id', 'body', 'draft']) as $page) {
                $draft = $page->draft ? json_decode($page->draft, true) : null;
                if (isset($draft['body'])) {
                    $draft['body'] = str_replace($old, $new, $draft['body']); // or publishing the draft would undo this
                }
                DB::table('pages')->where('id', $page->id)->update([
                    'body' => str_replace($old, $new, $page->body),
                    'draft' => $draft === null ? $page->draft : json_encode($draft),
                ]);
            }
        }
    }

    /** Wording only: rolling back the code should not bring the old claims back. */
    public function down(): void
    {
        //
    }
};
