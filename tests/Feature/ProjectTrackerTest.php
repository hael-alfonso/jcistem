<?php

namespace Tests\Feature;

use App\Models\{Project, ProjectReview, Task, User};
use App\Support\ProjectFlow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectTrackerTest extends TestCase
{
    use RefreshDatabase;

    public function test_six_stages_follow_the_actual_review_task_delivery_and_reporting_states(): void
    {
        $project = new Project(['status' => 'Draft Concept']);
        $tracker = ProjectFlow::tracker($project);

        $this->assertSame(['Project Idea', 'Review & Approval', 'Work Plan', 'Implementation', 'Reports & Evaluation', 'Completed'], array_column($tracker['steps'], 'title'));
        $this->assertSame(['current', 'next', 'later', 'later', 'later', 'later'], array_column($tracker['steps'], 'state'));
        $this->assertSame('Stage 1 of 6', $tracker['position']);

        $project->status = 'Approved';
        $tracker = ProjectFlow::tracker($project);
        $this->assertSame('current', $tracker['steps'][1]['state']);
        $this->assertStringContainsString('concept is approved', $tracker['steps'][1]['detail']);
        $this->assertSame('proposal', $tracker['steps'][1]['anchor']);

        $project->proposal_reviewed_at = now();
        $tracker = ProjectFlow::tracker($project);
        $this->assertSame('done', $tracker['steps'][1]['state']);
        $this->assertSame('current', $tracker['steps'][2]['state']);
        $this->assertStringContainsString('full proposal is approved', $tracker['steps'][2]['detail']);

        $project->status = 'Plan Locked';
        $this->assertSame('current', ProjectFlow::tracker($project)['steps'][2]['state']);
        $project->status = 'Ongoing';
        $this->assertSame('2 of 3 tasks complete. Record activities and evidence.', ProjectFlow::tracker($project, 2, 3)['steps'][3]['detail']);
        $project->status = 'Completion Review';
        $this->assertSame('current', ProjectFlow::tracker($project)['steps'][4]['state']);
        $project->status = 'Completed';
        $this->assertSame('finished', ProjectFlow::tracker($project)['steps'][5]['state']);
        $this->assertSame('All 6 stages complete', ProjectFlow::tracker($project)['position']);
    }

    public function test_cancelled_project_stops_at_its_last_reached_stage(): void
    {
        $project = new Project(['status' => 'Cancelled']);
        $project->setRelation('reviews', collect([
            new ProjectReview(['id' => 4, 'action' => 'cancel', 'from_status' => 'Ongoing']),
        ]));

        $tracker = ProjectFlow::tracker($project);
        $this->assertSame('Stopped at Implementation', $tracker['position']);
        $this->assertSame(['done', 'done', 'done', 'stopped', 'later', 'later'], array_column($tracker['steps'], 'state'));
        $this->assertFalse($tracker['steps'][4]['reached']);
    }

    public function test_project_page_keeps_tracker_stages_static_and_cancel_control_separate(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $project = Project::create(['created_by' => $admin->id, 'title' => 'Stage navigation check', 'status' => 'Draft Concept']);

        $response = $this->actingAs($admin)->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Follow the project from idea to completion.')
            ->assertSee('aria-current="step"', false)
            ->assertSee('project-cancel-wrap', false)
            ->assertSee('id="project-cancel-dialog"', false);

        preg_match('/<ol class="project-stage-list".*?<\/ol>/s', $response->getContent(), $trackerMarkup);
        $this->assertNotEmpty($trackerMarkup);
        $this->assertStringNotContainsString('<a ', $trackerMarkup[0]);
    }

    public function test_project_list_links_to_the_full_detail_page_with_the_static_tracker(): void
    {
        $owner = User::factory()->create(['role' => 'member', 'status' => 'active']);
        $project = Project::create([
            'created_by' => $owner->id,
            'title' => 'Neighborhood learning day',
            'area' => 'Community Impact',
            'status' => 'Ongoing',
            'concept' => ['objective' => 'Help neighbors learn together', 'beneficiaries' => 'Local families'],
            'proposed_budget' => 2000,
        ]);
        Task::create(['project_id' => $project->id, 'title' => 'Prepare materials', 'status' => 'Completed']);

        $this->actingAs($owner)->get(route('projects'))->assertOk()
            ->assertSee(route('projects.show', $project), false)
            ->assertDontSee('project-detail-dialog')->assertDontSee('project-preview-dialog');
        $response = $this->get(route('projects.show', $project))->assertOk()
            ->assertSee('Help neighbors learn together')
            ->assertSee('Local families')
            ->assertSee('Project tracker')
            ->assertSee('Implementation')
            ->assertSee('1 of 1 tasks complete');

        preg_match('/<ol class="project-stage-list".*?<\/ol>/s', $response->getContent(), $trackerMarkup);
        $this->assertNotEmpty($trackerMarkup);
        $this->assertStringNotContainsString('<a ', $trackerMarkup[0]);
    }

    public function test_project_list_does_not_expose_a_submitted_plan_to_an_unrelated_member(): void
    {
        $owner = User::factory()->create(['role' => 'member', 'status' => 'active']);
        $viewer = User::factory()->create(['role' => 'member', 'status' => 'active']);
        Project::create([
            'created_by' => $owner->id,
            'title' => 'Shared chapter project',
            'area' => 'Community Impact',
            'status' => 'Admin Review',
            'concept' => ['objective' => 'Private concept objective'],
        ]);

        $this->actingAs($viewer)->get(route('projects'))->assertOk()
            ->assertSee('Shared chapter project')
            ->assertDontSee('Private concept objective');
    }
}
