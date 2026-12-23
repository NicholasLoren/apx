<?php

namespace App\Support\Settings;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use InvalidArgumentException;
use Throwable;

/**
 * Reads and saves platform settings. All values are loaded in one cached
 * query; saving clears the cache. Before the table exists (a fresh install,
 * mid-migration) the defaults from Catalogue apply.
 */
class Settings
{
    private const CACHE = 'apx.settings';

    /** @var array<string, mixed>|null */
    private ?array $values = null;

    public function get(string $key, mixed $fallback = null): mixed
    {
        $values = $this->all();

        return array_key_exists($key, $values) ? $values[$key] : $fallback;
    }

    /** @return array<string, mixed> every setting, saved value or default */
    public function all(): array
    {
        return $this->values ??= $this->load();
    }

    /** @return array<string, mixed> the settings of one group, without the group prefix */
    public function group(string $group): array
    {
        $out = [];
        foreach (Catalogue::group($group) as $key => $field) {
            $out[substr($key, strlen($group) + 1)] = $this->get($key);
        }

        return $out;
    }

    /** Save values that have already been validated. Returns the keys that changed. */
    public function save(array $values, ?User $by = null): array
    {
        $changed = [];
        foreach ($values as $key => $value) {
            $field = Catalogue::field($key) ?? throw new InvalidArgumentException("Unknown setting [$key].");
            if ($field->type === 'image') {
                continue; // pictures are saved with saveImage()
            }
            if ($field->type === 'secret') {
                // An empty field keeps the saved secret; forgetSecret() removes it.
                if ($value === null || $value === '' || $value === $this->get($key)) {
                    continue;
                }
                Setting::updateOrCreate(['key' => $key], ['value' => Crypt::encryptString((string) $value), 'updated_by' => $by?->id]);
                $changed[] = $key;

                continue;
            }
            $value = $field->cast($value);
            if ($value === $this->get($key)) {
                continue;
            }
            Setting::updateOrCreate(['key' => $key], ['value' => $value, 'updated_by' => $by?->id]);
            $changed[] = $key;
        }
        $this->forget();

        return $changed;
    }

    /** Remove a saved password or key. Returns whether there was one. */
    public function forgetSecret(string $key, ?User $by = null): bool
    {
        $had = filled($this->get($key));
        if ($had) {
            Setting::where('key', $key)->update(['value' => null, 'updated_by' => $by?->id]);
            $this->forget();
        }

        return $had;
    }

    /** Store a picture setting from a file on disk (already checked and converted). */
    public function saveImage(string $key, string $path, string $fileName, ?User $by = null): void
    {
        $setting = Setting::updateOrCreate(['key' => $key], ['updated_by' => $by?->id]);
        $setting->addMedia($path)->usingFileName($fileName)
            ->withCustomProperties(['icon' => $key === 'branding.favicon'])->toMediaCollection('file');
        $setting->update(['value' => $setting->getFirstMedia('file')->getUrl()]);
        $this->forget();
    }

    public function removeImage(string $key, ?User $by = null): void
    {
        if ($setting = Setting::byKey($key)) {
            $setting->clearMediaCollection('file');
            $setting->update(['value' => null, 'updated_by' => $by?->id]);
        }
        $this->forget();
    }

    /** Put back the defaults of one group (pictures included). Returns the keys that changed. */
    public function reset(string $group, ?User $by = null): array
    {
        $keys = array_keys(Catalogue::group($group));
        $changed = Setting::whereIn('key', $keys)->pluck('key')->all();
        Setting::whereIn('key', $keys)->get()->each(function (Setting $s) {
            $s->clearMediaCollection('file');
            $s->delete();
        });
        $this->forget();

        return $changed;
    }

    /** A picture setting's file in another size (the favicon's icon32 …). */
    public function imageUrl(string $key, string $conversion = ''): ?string
    {
        if (! $this->get($key)) {
            return null;
        }
        if ($conversion === '') {
            return $this->get($key);
        }

        return Cache::rememberForever(self::CACHE.'.'.$key.'.'.$conversion,
            fn () => Setting::byKey($key)?->getFirstMedia('file')?->getUrl($conversion));
    }

    /** Drop the cached values after a change, and apply the new ones to config for the rest of this request. */
    public function forget(): void
    {
        $this->values = null;
        Cache::forget(self::CACHE);
        $this->applyToConfig();
        foreach (Catalogue::fields() as $key => $field) {
            if ($field->type === 'image') {
                foreach (['icon32', 'icon180', 'icon192', 'icon512'] as $c) {
                    Cache::forget(self::CACHE.'.'.$key.'.'.$c);
                }
            }
        }
    }

    /** Copy settings that override config values (app.name, exports.now …) into config. */
    public function applyToConfig(): void
    {
        foreach (Catalogue::fields() as $key => $field) {
            if ($field->config) {
                config([$field->config => $this->get($key)]);
            }
        }
        $this->applyMail();
        $this->applyStorage();
        $limit = max(array_map(fn ($k) => (int) $this->get("uploads.$k"), ['photo_mb', 'video_mb', 'document_mb', 'model_mb', 'avatar_mb']));
        // Every form upload is size-capped and virus-scanned here, before any component sees it (NFR-05).
        config(['livewire.temporary_file_upload.rules' => ['required', 'file', 'max:'.($limit * 1024), 'clean']]);
    }

    /**
     * Settings → Email delivery. "The server's settings" leaves config/mail.php (.env) alone,
     * so a fresh install and the tests send as before. Mailers already made keep their old
     * connection, so they are forgotten (a queue worker applies this before each job).
     */
    private function applyMail(): void
    {
        $driver = $this->get('mail.driver');
        if ($driver === 'smtp' && filled($this->get('mail.host'))) {
            config([
                'mail.default' => 'smtp',
                'mail.mailers.smtp.host' => $this->get('mail.host'),
                'mail.mailers.smtp.port' => (int) $this->get('mail.port'),
                'mail.mailers.smtp.scheme' => $this->get('mail.scheme') ?: null,
                'mail.mailers.smtp.username' => $this->get('mail.username') ?: null,
                'mail.mailers.smtp.password' => $this->get('mail.password') ?: null,
                'mail.mailers.smtp.url' => null,
            ]);
        } elseif ($driver === 'log') {
            config(['mail.default' => 'log']);
        }
        if ($driver !== 'server' && filled($this->get('mail.from_address'))) {
            config(['mail.from.address' => $this->get('mail.from_address')]);
        }
        if (app()->resolved('mail.manager')) {
            app('mail.manager')->forgetMailers();
        }
    }

    /** Settings → File storage (P0-16): fills the two bucket disks, whether or not new files go there yet. */
    private function applyStorage(): void
    {
        if (blank($this->get('storage.bucket')) || blank($this->get('storage.key'))) {
            return;
        }
        $shared = [
            'key' => $this->get('storage.key'), 'secret' => $this->get('storage.secret') ?: null,
            'region' => $this->get('storage.region') ?: 'auto', 'bucket' => $this->get('storage.bucket'),
            'endpoint' => $this->get('storage.endpoint') ?: null, 'use_path_style_endpoint' => (bool) $this->get('storage.path_style'),
        ];
        config([
            'filesystems.disks.bucket-private' => $shared + config('filesystems.disks.bucket-private'),
            'filesystems.disks.bucket-public' => $shared + [
                'url' => $this->get('storage.public_url') ? rtrim($this->get('storage.public_url'), '/').'/public' : null,
                'visibility' => $this->get('storage.public_acl') ? 'public' : 'private',
            ] + config('filesystems.disks.bucket-public'),
        ]);
        if ($this->get('storage.driver') === 'bucket') {
            config(['media-library.disk_name' => 'bucket-public']); // collections that do not name a disk, such as listing photos
        }
        if (app()->resolved('filesystem')) {
            app('filesystem')->forgetDisk(['bucket-private', 'bucket-public']);
        }
    }

    private function load(): array
    {
        $defaults = Catalogue::defaults();
        try {
            $saved = Cache::rememberForever(self::CACHE, fn () => Setting::pluck('value', 'key')->all());
        } catch (Throwable) {
            return $defaults; // no table yet
        }
        foreach ($saved as $key => $value) {
            if ($field = Catalogue::field($key)) {
                $defaults[$key] = match ($field->type) {
                    'image' => $value,
                    'secret' => self::decrypt($value),
                    default => $field->cast($value),
                };
            }
        }

        return $defaults;
    }

    /** A saved secret, or null if there is none or the app key has changed since. */
    private static function decrypt(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }
        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            return null;
        }
    }
}
