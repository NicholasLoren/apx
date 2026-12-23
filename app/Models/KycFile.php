<?php

namespace App\Models;

use App\Support\Files\Disks;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A KYC file, encrypted with the app key before it touches the private disk (this server, or the
 * private bucket, P0-16)
 * (FR-112). Only KycFileController decrypts it, for someone with kyc.view,
 * and every opening is audited.
 */
class KycFile extends Model
{
    protected $fillable = ['kind', 'path', 'disk', 'mime', 'size'];

    public function check(): BelongsTo
    {
        return $this->belongsTo(KycCheck::class, 'kyc_check_id');
    }

    public static function store(KycCheck $check, string $kind, UploadedFile $file): self
    {
        $path = 'kyc/'.$check->user_id.'/'.Str::random(40).'.bin';
        $disk = Disks::private();
        Storage::disk($disk)->put($path, Crypt::encryptString(base64_encode($file->get())));

        return $check->files()->create(['kind' => $kind, 'path' => $path, 'disk' => $disk, 'mime' => $file->getMimeType() ?: 'application/octet-stream', 'size' => $file->getSize()]);
    }

    public function contents(): string
    {
        return base64_decode(Crypt::decryptString(Storage::disk($this->disk ?: 'local')->get($this->path)));
    }

    public function wipe(): void
    {
        Storage::disk($this->disk ?: 'local')->delete($this->path);
        $this->delete();
    }

    protected static function booted(): void
    {
        static::deleting(fn (KycFile $f) => Storage::disk($f->disk ?: 'local')->delete($f->path));
    }
}
