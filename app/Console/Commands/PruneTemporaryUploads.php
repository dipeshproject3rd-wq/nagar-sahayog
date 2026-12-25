<?php

namespace App\Console\Commands;

use App\Services\Photos\TemporaryUploadStore;
use Illuminate\Console\Command;

class PruneTemporaryUploads extends Command
{
    protected $signature = 'nagar:prune-temp-uploads';

    protected $description = 'Delete photo uploads that were never turned into a complaint';

    public function handle(TemporaryUploadStore $uploads): int
    {
        $removed = $uploads->pruneExpired();
        $this->components->info("Removed {$removed} abandoned upload folder(s).");

        return self::SUCCESS;
    }
}
