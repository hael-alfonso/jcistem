<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Services\ChapterService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Local-only replacement of active project records with the JCI Carmona demo set.
 * Existing projects are soft-deleted so linked finance and audit history remain recoverable.
 */
class JciCarmonaMockupResetSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Project mockup replacement is restricted to local/testing environments.');
        }

        DB::transaction(function (): void {
            Project::query()->orderBy('id')->get()->each(function (Project $project): void {
                $before = $project->toArray();
                $project->delete();
                ChapterService::audit(
                    'project_removed_for_mockup_reset',
                    $project,
                    $before,
                    'Active project hidden while replacing the local workspace with labeled JCI Carmona mockups. Finance and audit history preserved.',
                    true
                );
            });

            $this->call(JciCarmonaProjectSeeder::class);
            $this->call(JciCarmonaTaskSeeder::class);
            $this->call(JciCarmonaBudgetSeeder::class);
            $this->call(JciCarmonaContentSeeder::class);

            $activeProjects = Project::query()->get();
            $expected = count(JciCarmonaProjectSeeder::PROJECTS);
            if ($activeProjects->count() !== $expected || $activeProjects->pluck('status')->unique()->count() !== $expected) {
                throw new RuntimeException('The mockup reset did not produce one active project for each unique workflow status.');
            }
        });
    }
}
