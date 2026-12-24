<?php

namespace App\Console\Commands;

use App\Models\Comment;
use Illuminate\Console\Command;

class PurgeDeletedComments extends Command
{
    protected $signature = 'comments:purge-deleted';
    protected $description = 'Hapus permanen komentar yang sudah dihapus lebih dari satu hari.';

    public function handle(): int
    {
        $count = Comment::onlyTrashed()->where('deleted_at', '<', now()->subDay())->forceDelete();
        $this->info("{$count} komentar dihapus permanen.");
        return self::SUCCESS;
    }
}
