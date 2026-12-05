<?php

namespace App\Console\Commands;

use App\Services\StaticBlogImporter;
use Illuminate\Console\Command;

class ImportStaticBlogs extends Command
{
    protected $signature = 'blogs:import-static';

    protected $description = 'Import the preserved static blog pages (legacy-static-backup/blogs) into the blogs table';

    public function handle(StaticBlogImporter $importer): int
    {
        $result = $importer->import();

        $this->info("Imported/updated {$result['imported']} blogs ({$result['skipped']} skipped).");
        if ($result['featured']) {
            $this->line("Featured blog from the old listing: {$result['featured']}");
        }

        return self::SUCCESS;
    }
}
