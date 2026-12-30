<?php

namespace Tests\Feature;

use App\Models\{Project, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectCancellationAppealTest extends TestCase
{
    use RefreshDatabase;

    public function test_closed_archived_and_inactive_projects_cannot_be_cancelled(): void
    {
        $owner = User::factory()->create(['role' => 'member', 'status' => 'active']);
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        foreach (['Completed', 'Archived', 'Cancelled', 'Declined', 'Not Approved'] as $status) {
            $project = Project::create(['created_by' => $owner->id, 'title' => 'Closed '.$status, 'status' => $status]);
            foreach ([$owner, $admin] as $actor) {
                $this->assertFalse($project->canCancel($actor));
                $this->actingAs($actor)->post(route('projects.transition', $project), [
                    'action' => 'cancel', 'comments' => 'This closed project must retain its recorded status.',
                ])->assertForbidden();
            }
            $this->assertSame($status, $project->fresh()->status);
        }

        $project = Project::create(['created_by' => $owner->id, 'title' => 'Already filed', 'status' => 'Ongoing', 'archived_at' => now()]);
        $this->assertFalse($project->canCancel($owner));
        $this->assertFalse($project->canCancel($admin));
        $project->archived_at = null;
        $owner->status = 'inactive';
        $this->assertFalse($project->canCancel($owner));
        $project->delete();
        $this->assertFalse($project->canCancel($admin));
    }

    public function test_creator_can_cancel_without_being_chair_and_others_cannot(): void
    {
        $owner = User::factory()->create(['role' => 'member', 'status' => 'active']);
        $outsider = User::factory()->create(['role' => 'member', 'status' => 'active']);
        $project = Project::create(['created_by' => $owner->id, 'title' => 'Creator cancellation', 'status' => 'Admin Review']);
        $dialogId = 'project-cancel-dialog-'.$project->id;

        $this->actingAs($owner)->get(route('projects'))->assertOk()
            ->assertSee('data-project-dialog-open="'.$dialogId.'"', false);
        $this->get(route('projects.show', $project))->assertOk()
            ->assertSee('data-project-dialog-open="project-cancel-dialog"', false);

        $this->actingAs($outsider)->post(route('projects.transition', $project), [
            'action' => 'cancel', 'comments' => 'This person is not allowed to cancel this project.',
        ])->assertForbidden();
        $this->assertSame('Admin Review', $project->fresh()->status);

        $this->actingAs($owner)->post(route('projects.transition', $project), [
            'action' => 'cancel', '_cancel_list' => '1', 'comments' => 'The venue is no longer available for this project.',
        ])->assertRedirect(route('projects'));
        $this->assertSame('Cancelled', $project->fresh()->status);
        $this->assertNull($project->fresh()->archived_at);
        $this->get(route('projects'))->assertOk()
            ->assertSee('Reason &amp; appeal', false)
            ->assertSee(route('projects.show', $project).'#project-cancellation-dialog', false)
            ->assertDontSee('data-project-dialog-open="'.$dialogId.'"', false);
        $this->get(route('projects.show', $project))->assertOk()
            ->assertSee('The venue is no longer available for this project.')
            ->assertSee('Send appeal to Admin');
        $this->post(route('projects.transition', $project), [
            'action' => 'cancel', 'comments' => 'Attempt to cancel this project for a second time.',
        ])->assertForbidden();
    }

    public function test_cancelled_project_stays_in_owners_my_projects_with_a_reviewable_reason(): void
    {
        $owner = User::factory()->create(['role' => 'member', 'status' => 'active']);
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $project = Project::create(['created_by' => $owner->id, 'title' => 'Community garden appeal', 'status' => 'Ongoing']);

        $this->actingAs($admin)->get(route('projects.show', $project))->assertOk()
            ->assertSee('data-project-dialog-open="project-cancel-dialog"', false)
            ->assertSee('name="action" value="cancel"', false)
            ->assertSee('Confirm cancellation');
        $dialogId = 'project-cancel-dialog-'.$project->id;
        $this->get(route('projects'))->assertOk()
            ->assertSee('data-project-dialog-open="'.$dialogId.'"', false)
            ->assertSee('name="_cancel_list" value="1"', false);
        $this->from(route('projects'))->post(route('projects.transition', $project), [
            'action' => 'cancel', '_cancel_list' => '1', '_project_dialog' => $dialogId, 'comments' => 'q',
        ])->assertSessionHasErrors('comments')->assertSessionHas('_old_input._project_dialog', $dialogId);
        $this->assertSame('Ongoing', $project->fresh()->status);
        $this->actingAs($admin)->post(route('projects.transition', $project), [
            'action' => 'cancel', '_cancel_list' => '1', '_project_dialog' => $dialogId,
            'comments' => 'The site agreement fell through.',
        ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('projects'))
            ->assertSessionHas('success');
        $this->assertSame('Cancelled', $project->fresh()->status);
        $this->assertNull($project->fresh()->archived_at);
        $this->get(route('projects', ['filter' => 'Cancelled']))->assertOk()
            ->assertSee('Archive cancelled project: '.$project->title)
            ->assertDontSee('data-project-dialog-open="'.$dialogId.'"', false);

        $this->actingAs($owner)->get(route('projects', ['filter' => 'mine']))->assertOk()->assertSee($project->title)->assertSee('Cancelled');
        $this->get(route('projects'))->assertOk()->assertSee($project->title);
        $this->get(route('projects.show', $project))->assertOk()->assertSee('View reason')->assertSee('The site agreement fell through.');
        $this->assertDatabaseHas('notifications', ['user_id' => $owner->id, 'title' => $project->title]);
    }

    public function test_owner_can_appeal_once_and_admin_can_reopen_without_erasing_cancellation_history(): void
    {
        $owner = User::factory()->create(['role' => 'member', 'status' => 'active']);
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $outsider = User::factory()->create(['role' => 'member', 'status' => 'active']);
        $project = Project::create(['created_by' => $owner->id, 'title' => 'Appealed project', 'status' => 'Ongoing']);
        $this->actingAs($admin)->post(route('projects.transition', $project), ['action' => 'cancel', 'comments' => 'Venue unavailable.'])->assertSessionHasNoErrors();

        $message = 'We secured a replacement venue and can continue as planned.';
        $this->actingAs($outsider)->post(route('projects.appeal', $project), ['message' => $message])->assertForbidden();
        $this->actingAs($owner)->post(route('projects.appeal', $project), ['message' => $message])->assertRedirect(route('projects.show', $project));
        $this->assertSame('Cancelled', $project->fresh()->status);
        $this->post(route('projects.appeal', $project), ['message' => $message])->assertStatus(409);
        $this->get(route('projects.show', $project))->assertOk()->assertSee('Appeal awaiting Admin review');

        $this->actingAs($outsider)->post(route('projects.appeal.decision', $project), ['decision' => 'approve', 'comments' => 'Accept the revised plan.'])->assertForbidden();
        $this->actingAs($admin)->post(route('projects.appeal.decision', $project), ['decision' => 'approve', 'comments' => 'Replacement venue verified.'])->assertRedirect(route('projects.show', $project));
        $this->assertSame('Ongoing', $project->fresh()->status);
        $this->assertNull($project->fresh()->archived_at);
        $this->assertDatabaseHas('project_reviews', ['project_id' => $project->id, 'action' => 'cancel']);
        $this->assertDatabaseHas('project_reviews', ['project_id' => $project->id, 'action' => 'appeal_submitted']);
        $this->assertDatabaseHas('project_reviews', ['project_id' => $project->id, 'action' => 'appeal_approved']);
        $this->actingAs($owner)->get(route('projects.show', $project))->assertOk()->assertSee('Cancellation &amp; appeal history', false)->assertSee('Replacement venue verified.');
        $this->post(route('projects.appeal.decision', $project), ['decision' => 'approve', 'comments' => 'Try again now.'])->assertStatus(403);
    }

    public function test_declined_appeal_keeps_project_closed(): void
    {
        $owner = User::factory()->create(['role' => 'member', 'status' => 'active']);
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $project = Project::create(['created_by' => $owner->id, 'title' => 'Closed proposal', 'status' => 'Admin Review']);
        $this->actingAs($admin)->post(route('projects.transition', $project), ['action' => 'cancel', 'comments' => 'Not viable this cycle.'])->assertSessionHasNoErrors();
        $this->actingAs($owner)->post(route('projects.appeal', $project), ['message' => 'We would like one more chance to complete the proposal.'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('projects.appeal.decision', $project), ['decision' => 'decline', 'comments' => 'No approved venue or revised schedule was supplied.'])->assertSessionHasNoErrors();

        $this->assertSame('Cancelled', $project->fresh()->status);
        $this->assertNull($project->fresh()->archived_at);
        $this->actingAs($owner)->get(route('projects.show', $project))->assertOk()->assertSee('Appeal declined');
    }
}
