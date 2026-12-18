<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * FR-42: the Help article on listing files states the upload limits, read
 * live from Settings → Uploads. Only changed if the team has not edited it.
 */
return new class extends Migration
{
    private const OLD = "- **Photos**: JPEG, PNG or WebP. You can crop and adjust each one as you add it. The first photo is the cover.\n- **Video**: one MP4.\n- **3D model**: one .glb file, shown in a viewer visitors can turn.\n- **Reports**: PDF, such as assay certificates or a geologist's report.\n\nThe listing form shows the current limits on size, number and minimum photo dimensions.\n";

    private const NEW = "- **Photos**: JPEG, PNG or WebP, up to {uploads.photos_max} per listing, each up to {uploads.photo_mb} MB and at least {uploads.photo_min_width} \u00d7 {uploads.photo_min_height} pixels. You can crop and adjust each one as you add it. The first photo is the cover.\n- **Video**: one MP4, up to {uploads.video_mb} MB.\n- **3D model**: one .glb file (binary glTF 2.0, textures included) up to {uploads.model_mb} MB, shown in a viewer visitors can turn.\n- **Reports**: PDF, such as assay certificates or a geologist's report, up to {uploads.document_mb} MB each (add up to 5 at a time).\n\nLarger files are refused when you add them, with the reason. A profile photo can be up to {uploads.avatar_mb} MB.\n";

    public function up(): void
    {
        $page = DB::table('pages')->where('slug', 'listing-media')->first();
        if ($page && str_contains((string) $page->body, self::OLD)) {
            DB::table('pages')->where('id', $page->id)->update(['body' => str_replace(self::OLD, self::NEW, $page->body)]);
        }
    }

    public function down(): void
    {
        $page = DB::table('pages')->where('slug', 'listing-media')->first();
        if ($page && str_contains((string) $page->body, self::NEW)) {
            DB::table('pages')->where('id', $page->id)->update(['body' => str_replace(self::NEW, self::OLD, $page->body)]);
        }
    }
};
