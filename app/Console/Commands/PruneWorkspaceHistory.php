<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Project;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneWorkspaceHistory extends Command
{
    protected $signature = 'workspace:prune-history';
    protected $description = 'Remove expired notifications and low-value workspace activity noise';

    public function handle(): int
    {
        $removed = DB::transaction(function (): array {
            $readNotifications = Notification::whereNotNull('read_at')
                ->where('read_at', '<', now()->subDays(90))
                ->delete();

            $staleRoutineNotifications = Notification::whereNull('read_at')
                ->where('requires_open', false)
                ->where('created_at', '<', now()->subDays(180))
                ->delete();

            // Drop notices that point to removed projects or predate a project's reset.
            // A recycled mockup project id must not inherit old notices from its prior record.
            $orphanedProjectNotifications = 0;
            if (Project::withTrashed()->exists()) {
                Notification::where('url', 'like', '/projects/%')->select(['id', 'url', 'created_at'])
                    ->chunkById(500, function ($notifications) use (&$orphanedProjectNotifications): void {
                        $staleIds = $notifications->filter(function (Notification $notification): bool {
                            if (!preg_match('~^/projects/(\d+)(?:/|#|\?|$)~', (string) $notification->url, $matches)) return false;
                            $project = Project::withTrashed()->find((int) $matches[1]);
                            return !$project || $project->trashed() || $notification->created_at->lt($project->updated_at);
                        })->pluck('id');

                        if ($staleIds->isNotEmpty()) {
                            $orphanedProjectNotifications += Notification::whereKey($staleIds)->delete();
                        }
                    });

                $orphanedProjectNotifications += Notification::whereNull('url')
                    ->whereIn('title', Project::onlyTrashed()->select('title'))
                    ->delete();
            }

            // Legacy page-open entries add volume without recording a meaningful action.
            $pageViews = AuditLog::where('action', 'workspace_page_opened')->delete();

            // Keep generic unclassified submissions for a year; domain audit records are retained.
            $oldGenericActions = AuditLog::where('action', 'workspace_request_submitted')
                ->where('created_at', '<', now()->subYear())
                ->delete();

            return [$readNotifications, $staleRoutineNotifications, $orphanedProjectNotifications, $pageViews, $oldGenericActions];
        });

        [$read, $routineUnread, $orphaned, $pageViews, $genericActions] = $removed;
        $this->info("Removed {$read} read notification(s), {$routineUnread} stale routine notification(s), {$orphaned} notification(s) for removed projects, {$pageViews} legacy page-view log(s), and {$genericActions} old generic activity record(s).");

        return self::SUCCESS;
    }
}
