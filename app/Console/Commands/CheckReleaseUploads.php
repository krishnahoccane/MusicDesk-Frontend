<?php

namespace App\Console\Commands;

use App\Licensing\PluginKeys;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Diagnoses why uploading a release package (Admin → Releases) might fail with a 500 on a new host,
 * e.g. Hostinger: missing PHP extensions, small upload / time / memory limits, non-writable storage,
 * or a missing signing key. Run `php artisan releases:check` on the server.
 */
class CheckReleaseUploads extends Command
{
    protected $signature = 'releases:check';

    protected $description = 'Check this server can accept and sign LabelDesk release uploads';

    public function handle(): int
    {
        $ok = true;
        $this->line('PHP '.PHP_VERSION.' · '.php_sapi_name());

        $this->line("\n<comment>PHP extensions (signing needs sodium + zip)</comment>");
        foreach (['sodium' => true, 'zip' => true, 'fileinfo' => true, 'gd' => false, 'openssl' => true] as $ext => $required) {
            $has = extension_loaded($ext);
            $ok = $ok && ($has || ! $required);
            $this->line(sprintf('  %s %-9s %s', $has ? '✓' : ($required ? '✗' : '–'), $ext, $has ? 'loaded' : ($required ? 'MISSING (required)' : 'not loaded (optional)')));
        }

        $this->line("\n<comment>Upload limits (a LabelDesk package is ~30–60 MB)</comment>");
        $uploadMax = $this->bytes(ini_get('upload_max_filesize'));
        $postMax = $this->bytes(ini_get('post_max_size'));
        $memory = $this->bytes(ini_get('memory_limit'));
        $need = 64 * 1024 * 1024;
        foreach ([
            ['upload_max_filesize', $uploadMax, $need],
            ['post_max_size', $postMax, $need + 8 * 1024 * 1024],
            ['memory_limit', $memory, 256 * 1024 * 1024],
        ] as [$name, $value, $want]) {
            $good = $value === 0 || $value >= $want;   // 0 = unlimited (memory_limit -1)
            $ok = $ok && $good;
            $this->line(sprintf('  %s %-20s %s%s', $good ? '✓' : '✗', $name, ini_get($name), $good ? '' : '  → raise to at least '.$this->human($want)));
        }
        $time = (int) ini_get('max_execution_time');
        $this->line(sprintf('  %s %-20s %s', ($time === 0 || $time >= 120) ? '✓' : '✗', 'max_execution_time', $time === 0 ? '0 (unlimited)' : $time.'s'.($time < 120 ? '  → raise to 120+' : '')));

        $this->line("\n<comment>Storage (packages are built and stored under storage/app/private)</comment>");
        try {
            Storage::disk('local')->put('releases/.probe', 'ok');
            Storage::disk('local')->delete('releases/.probe');
            $this->line('  ✓ storage/app/private/releases is writable');
        } catch (\Throwable $e) {
            $ok = false;
            $this->line('  ✗ cannot write to storage/app/private: '.$e->getMessage());
        }

        $this->line("\n<comment>Signing key (needed to sign unsigned uploads; pre-signed builds don’t need it)</comment>");
        if (! extension_loaded('sodium')) {
            $this->line('  – skipped (sodium missing)');
        } elseif (PluginKeys::canSign()) {
            try {
                $secret = PluginKeys::secretKey('');
                sodium_memzero($secret);
                $this->line('  ✓ plugin signing key present and matches the public key');
            } catch (\Throwable $e) {
                $ok = false;
                $this->line('  ✗ signing key problem: '.$e->getMessage());
            }
        } else {
            $this->line('  – no signing key file (PLUGIN_SIGNING_KEY_PATH). Only pre-signed ZIPs can be uploaded.');
        }

        $this->newLine();
        if ($ok) {
            $this->info('All good. This server can accept and sign release uploads.');

            return self::SUCCESS;
        }
        $this->error('Some checks failed (✗ above). Fix those, then upload again. On Hostinger: hPanel → Advanced → PHP Configuration (extensions + options).');

        return self::FAILURE;
    }

    private function bytes(string $v): int
    {
        $v = trim($v);
        if ($v === '' || $v === '-1') {
            return 0;
        }
        $n = (int) $v;
        return match (strtolower(substr($v, -1))) {
            'g' => $n * 1024 * 1024 * 1024,
            'm' => $n * 1024 * 1024,
            'k' => $n * 1024,
            default => $n,
        };
    }

    private function human(int $b): string
    {
        return $b >= 1024 * 1024 ? round($b / 1024 / 1024).'M' : $b.'B';
    }
}
