<?php

namespace App\Console\Commands;

use App\Models\Blog;
use Illuminate\Console\Command;

class PublishScheduledBlogsCommand extends Command
{
    protected $signature = 'blogs:publish-scheduled';

    protected $description = 'Transition scheduled blogs whose publication timestamp has arrived to status=published.';

    public function handle(): int
    {
        $dueBlogs = Blog::where('status', 'scheduled')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->get();

        $count = 0;
        foreach ($dueBlogs as $blog) {
            $blog->update(['status' => 'published']);
            $count++;
        }

        $this->info("Published {$count} scheduled blog(s).");

        return self::SUCCESS;
    }
}
