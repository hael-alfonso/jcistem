<?php

namespace Tests\Feature;

use App\Models\{Project, Task, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectTaskVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_navigation_keeps_task_filters_and_scopes_counts_to_my_assignments(): void
    {
        $member = User::factory()->create(['role' => 'member', 'status' => 'active']);
        $other = User::factory()->create(['role' => 'member', 'status' => 'active']);
        $project = Project::create(['created_by' => $member->id, 'title' => 'Roster project', 'status' => 'Ongoing']);
        foreach (['Blocked', 'Completed'] as $status) {
            Task::create(['project_id' => $project->id, 'title' => 'Roster '.$status, 'status' => $status,
                'assignees' => [$member->id], 'deadline' => today()]);
        }
        Task::create(['project_id' => $project->id, 'title' => 'Roster assigned elsewhere', 'status' => 'To Do',
            'assignees' => [$other->id], 'deadline' => today()]);

        $response = $this->actingAs($member)->get(route('tasks', [
            'mine' => 1, 'project' => $project->id, 'q' => 'Roster', 'status' => 'Blocked',
        ]))->assertOk()->assertViewHas('taskTotal', 2)
            ->assertViewHas('doneTasks', 1)
            ->assertViewHas('tasks', fn ($tasks) => $tasks->total() === 1 && $tasks->first()->status === 'Blocked')
            ->assertSee('Roster Blocked')->assertDontSee('Roster assigned elsewhere')
            ->assertSee('name="status" value="Blocked"', false);

        $dom = new \DOMDocument;
        @$dom->loadHTML($response->getContent());
        $links = (new \DOMXPath($dom))->query('//nav[@aria-label="Filter tasks by status"]/a');
        $this->assertCount(5, $links);
        foreach ($links as $link) {
            parse_str(parse_url($link->getAttribute('href'), PHP_URL_QUERY), $query);
            $this->assertSame('1', $query['mine']);
            $this->assertSame((string) $project->id, $query['project']);
            $this->assertSame('Roster', $query['q']);
            $this->assertArrayNotHasKey('page', $query);
        }
    }

    public function test_project_and_task_pages_show_complete_information_and_link_to_the_exact_task(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-10-03 12:00:00', config('app.timezone')));
        $member = User::factory()->create(['name' => 'Jordan Cruz', 'role' => 'member', 'status' => 'active']);
        $objective = 'Support the neighborhood through a coordinated volunteer program with clear roles and a final community report.';
        $description = 'Prepare the full volunteer roster, confirm every assignment, and publish the final schedule for the community event.';
        $project = Project::create([
            'created_by' => $member->id,
            'chair_id' => $member->id,
            'title' => 'Community volunteer program',
            'area' => 'Community Impact',
            'status' => 'Plan Locked', 'plan_locked_at' => now(),
            'starts_on' => '2026-10-01',
            'ends_on' => '2026-10-20',
            'concept' => ['objective' => $objective],
        ]);
        \App\Models\BodDecision::create(['project_id' => $project->id, 'recorded_by' => $member->id, 'stage' => 'proposal', 'meeting_date' => '2026-10-01', 'decision' => 'approved', 'resolution_number' => 'VISIBLE-1', 'evidence_path' => 'evidence.pdf', 'comments' => 'Approved fixture']);
        $task = Task::create([
            'project_id' => $project->id,
            'title' => 'Prepare volunteer roster',
            'description' => $description,
            'assignees' => [$member->id],
            'status' => 'In Progress',
            'priority' => 'Urgent',
            'deadline' => '2026-10-02',
            'milestone' => 'Roster confirmed',
            'notes' => 'Local coordinators have reviewed the first draft.',
            'evidence' => 'Roster review document is on file.',
        ]);

        $this->actingAs($member)->get('/projects')->assertOk()
            ->assertSee($project->title)->assertSee('Created by')->assertSee('Chair')
            ->assertSee('Oct 20, 2026')->assertSee('Progress')->assertSee('50%')
            ->assertSee('Awaiting next stage')
            ->assertSee('value="ongoing"', false);

        $this->get('/tasks')->assertOk()
            ->assertSee('Prepare volunteer roster')->assertSee('task-list-table', false)
            ->assertSee('task-assignee-avatar', false)
            ->assertSee('Assigned to')->assertSee('<th scope="col">Due</th>', false)->assertSee('priority-urgent')
            ->assertSee('Overdue')->assertSee('href="'.route('projects.show', $project).'#task-'.$task->id.'"', false)
            ->assertSee('id="task-preview-dialog"', false)
            ->assertSee('aria-label="Preview task: Prepare volunteer roster"', false)
            ->assertSee('aria-controls="task-preview-dialog"', false)
            ->assertDontSee('Quick view')
            ->assertSee('id="task-create-'.$project->id.'"', false)
            ->assertSee('data-task-preview-title', false);

        $this->get('/projects/'.$project->id)->assertOk()
            ->assertSee($objective)
            ->assertSee('id="task-'.$task->id.'"', false)
            ->assertSee($description)->assertSee('Jordan Cruz')
            ->assertSee('Local coordinators have reviewed the first draft.')
            ->assertSee('Roster review document is on file.')
            ->assertSee('Update task')
            ->assertSee('id="task-detail-'.$task->id.'"', false)
            ->assertSee('aria-label="View task details: Prepare volunteer roster"', false)
            ->assertSee('data-task-dialog-open="task-create-'.$project->id.'"', false);

        $this->travelBack();
    }

    public function test_task_table_paginates_without_losing_filters(): void
    {
        $member = User::factory()->create(['role' => 'member', 'status' => 'active']);
        $project = Project::create([
            'created_by' => $member->id,
            'chair_id' => $member->id,
            'title' => 'Paged task workspace',
            'area' => 'Community Impact',
            'status' => 'Plan Locked',
            'plan_locked_at' => now(),
        ]);

        foreach (range(1, 20) as $number) {
            Task::create([
                'project_id' => $project->id,
                'title' => sprintf('Paged task %02d', $number),
                'assignees' => [$member->id],
                'status' => 'To Do',
                'priority' => 'Medium',
                'deadline' => today()->addDays($number),
            ]);
        }

        $firstPage = $this->actingAs($member)->get('/tasks?mine=1&q=Paged');
        $firstPage->assertOk()->assertSee('Showing <strong>1&ndash;18</strong> of <strong>20</strong>', false)
            ->assertSee('aria-label="Page 2"', false)
            ->assertSee('q=Paged', false)
            ->assertSee('Paged task 18')->assertDontSee('Paged task 19');

        $this->get('/tasks?mine=1&q=Paged&page=2')->assertOk()
            ->assertSee('Showing <strong>19&ndash;20</strong> of <strong>20</strong>', false)
            ->assertSee('Paged task 19')->assertSee('Paged task 20');
    }
}
