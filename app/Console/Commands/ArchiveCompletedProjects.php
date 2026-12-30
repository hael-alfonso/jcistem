<?php

namespace App\Console\Commands;

use App\Services\ProjectArchiveService;
use Illuminate\Console\Command;

class ArchiveCompletedProjects extends Command
{
    protected $signature = 'projects:archive-completed';
    protected $description = 'Archive completed projects after seven days and cancelled projects after three days when no appeal is pending';

    public function handle(): int
    {
        $archived = ProjectArchiveService::archiveDue();
        $this->info("Archived {$archived} closed project(s).");
        return self::SUCCESS;
    }
}
