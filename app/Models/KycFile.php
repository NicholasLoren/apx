<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A KYC file, encrypted with the app key before it touches the private disk
 * (FR-112). Only KycFileController decrypts it, for someone with kyc.view,
 * and every opening is audited.
 */
class KycFile extends Model
{
    public const DISK = 'local';

    protected $fillable = ['kind', 'path', 'mime', 'size'];

    public function check(): BelongsTo
    {
        return $this->belongsTo(KycCheck::class, 'kyc_check_id');
    }

    public static function store(KycCheck $check, string $kind, UploadedFile $file): self
    {
        $path = 'kyc/'.$check->user_id.'/'.Str::random(40).'.bin';
        Storage::disk(self::DISK)->put($path, Crypt::encryptString(base64_encode($file->get())));

        return $check->files()->create(['kind' => $kind, 'path' => $path, 'mime' => $file->getMimeType() ?: 'application/octet-stream', 'size' => $file->getSize()]);
    }

    public function contents(): string
    {
        return base64_decode(Crypt::decryptString(Storage::disk(self::DISK)->get($this->path)));
    }

    public function wipe(): void
    {
        Storage::disk(self::DISK)->delete($this->path);
        $this->delete();
    }

    protected static function booted(): void
    {
        static::deleting(fn (KycFile $f) => Storage::disk(self::DISK)->delete($f->path));
    }
}
