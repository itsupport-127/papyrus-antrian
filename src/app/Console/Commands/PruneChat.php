<?php

namespace App\Console\Commands;

use App\Models\ChatMessage;
use Illuminate\Console\Command;

class PruneChat extends Command
{
    protected $signature = 'chat:prune {--days=30 : Hapus pesan yang lebih lama dari sekian hari}';

    protected $description = 'Hapus riwayat chat staf yang sudah lama supaya database tetap ringan.';

    public function handle(): int
    {
        $n = ChatMessage::where('created_at', '<', now()->subDays((int) $this->option('days')))->delete();
        $this->info("{$n} pesan lama dihapus.");

        return self::SUCCESS;
    }
}
