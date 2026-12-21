<?php

namespace App\Console\Commands;

use App\Support\Strings\Catalogue;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

#[Signature('apx:strings {--json : Write the strings to lang/strings.json, the template for a new language} {--pseudo : Write the fake language lang/en_XA.json} {--remove-pseudo : Delete it again}')]
#[Description('List the interface text, or write a template or a fake language to check it (NFR-09)')]
class Strings extends Command
{
    public function handle(): int
    {
        $pseudo = lang_path(Catalogue::PSEUDO.'.json');
        if ($this->option('remove-pseudo')) {
            File::delete($pseudo);
            $this->info('Removed '.Catalogue::PSEUDO.'.');

            return self::SUCCESS;
        }

        $keys = Catalogue::keys();
        if ($this->option('pseudo')) {
            File::ensureDirectoryExists(lang_path());
            File::put($pseudo, json_encode(array_combine($keys, array_map(Catalogue::pseudo(...), $keys)), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            $this->info(count($keys).' strings written to lang/'.Catalogue::PSEUDO.'.json. Serve the site with APP_LOCALE='.Catalogue::PSEUDO.': text still in plain English is not translatable yet.');

            return self::SUCCESS;
        }
        if ($this->option('json')) {
            File::ensureDirectoryExists(lang_path());
            File::put(lang_path('strings.json'), json_encode(array_combine($keys, array_fill(0, count($keys), '')), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            $this->info(count($keys).' strings written to lang/strings.json. Copy it to lang/{locale}.json and fill in the translations.');

            return self::SUCCESS;
        }

        foreach ($keys as $key) {
            $this->line($key);
        }
        $this->info(count($keys).' strings.');

        return self::SUCCESS;
    }
}
