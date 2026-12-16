<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

class GenerateVapidKeysCommand extends Command
{
    protected $signature = 'jagesambas:generate-vapid-keys {--write : Tulis langsung kunci VAPID ke file .env lokal}';

    protected $description = 'Membuat pasangan kunci VAPID untuk Web Push Notification PWA JageSambas.';

    public function handle(): int
    {
        $keys = VAPID::createVapidKeys();
        $pub = $keys['publicKey'];
        $priv = $keys['privateKey'];

        $this->info('Kunci VAPID berhasil dibuat:');
        $this->line("VAPID_PUBLIC_KEY={$pub}");
        $this->line("VAPID_PRIVATE_KEY={$priv}");

        if ($this->option('write')) {
            $envPath = base_path('.env');
            if (! is_file($envPath)) {
                $this->warn('.env tidak ditemukan; lewati penulisan otomatis.');

                return self::SUCCESS;
            }

            $content = (string) file_get_contents($envPath);
            $content = $this->upsertEnv($content, 'VAPID_PUBLIC_KEY', $pub);
            $content = $this->upsertEnv($content, 'VAPID_PRIVATE_KEY', $priv);
            if (! str_contains($content, 'VAPID_SUBJECT=')) {
                $content = rtrim($content) . "\nVAPID_SUBJECT=mailto:pusdalops@jagesambas.go.id\n";
            }
            file_put_contents($envPath, $content);
            $this->info('Kunci VAPID berhasil disimpan ke .env lokal.');
        }

        return self::SUCCESS;
    }

    private function upsertEnv(string $content, string $key, string $value): string
    {
        $pattern = '/^' . preg_quote($key, '/') . '=.*$/m';
        $line = "{$key}={$value}";
        if (preg_match($pattern, $content)) {
            return (string) preg_replace($pattern, $line, $content, 1);
        }

        return rtrim($content) . "\n{$line}\n";
    }
}
