<?php

namespace Tests\Feature;

use App\Models\{LedgerEntry, Project, ProjectFundRelease, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RemovalLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_remove_and_restore_closed_projects_without_losing_finance_history(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $member = User::factory()->create(['role' => 'member', 'status' => 'active']);
        $completed = Project::create(['created_by' => $member->id, 'title' => 'Completed chapter project', 'status' => 'Completed', 'completed_at' => now(), 'archived_at' => now()]);
        $ongoing = Project::create(['created_by' => $member->id, 'title' => 'Live chapter project', 'status' => 'Ongoing']);
        $entry = LedgerEntry::create(['project_id' => $completed->id, 'reference' => 'REMOVAL-1', 'direction' => 'debit', 'status' => 'Posted', 'amount' => 120]);

        $this->actingAs($member)->delete(route('projects.delete', $completed), ['reason' => 'Member request'])->assertForbidden();
        $this->actingAs($admin)->delete(route('projects.delete', $ongoing), ['reason' => 'Still live'])->assertForbidden();
        $this->delete(route('projects.delete', $completed), ['reason' => 'Duplicate completed record'])
            ->assertRedirect(route('projects.removed'));

        $this->assertSoftDeleted($completed);
        $this->assertNotNull($entry->fresh());
        $this->get(route('projects.removed'))->assertOk()->assertSee('Completed chapter project');
        $this->post(route('projects.restore', $completed->id))->assertRedirect(route('projects.archived', ['archive' => 'completed']));
        $this->assertNotNull($completed->fresh());
    }

    public function test_completed_and_cancelled_archive_sections_support_removal_and_restoration(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $owner = User::factory()->create(['role' => 'member', 'status' => 'active']);
        $archived = Project::create(['created_by' => $owner->id, 'title' => 'Archived chapter project', 'status' => 'Completed', 'completed_at' => now()->subDays(8), 'archived_at' => now()]);
        $cancelled = Project::create(['created_by' => $owner->id, 'title' => 'Cancelled chapter project', 'status' => 'Cancelled', 'archived_at' => now()]);
        $declined = Project::create(['created_by' => $owner->id, 'title' => 'Declined chapter project', 'status' => 'Declined', 'archived_at' => now()]);
        $notApproved = Project::create(['created_by' => $owner->id, 'title' => 'Unapproved chapter project', 'status' => 'Not Approved', 'archived_at' => now()]);

        $this->actingAs($owner)->get(route('projects.archived', ['archive' => 'completed']))
            ->assertOk()->assertSee($archived->title)->assertDontSee('data-project-remove');
        $this->delete(route('projects.delete', $cancelled), ['reason' => 'No authority'])->assertForbidden();
        $this->actingAs($admin)->get(route('projects.archived', ['archive' => 'completed']))
            ->assertOk()->assertSee($archived->title)->assertSee('data-confirm-label="Move to Deleted Projects"', false)
            ->assertSee('data-confirm="Move this project to Deleted Projects?', false)
            ->assertDontSee('project-remove-dialog');
        $this->get(route('projects.archived', ['archive' => 'cancelled']))
            ->assertOk()->assertSee($cancelled->title)->assertSee('data-confirm-label="Move to Deleted Projects"', false)
            ->assertSee('data-confirm="Move this project to Deleted Projects?', false);

        foreach ([[$archived, 'completed'], [$cancelled, 'cancelled'], [$declined, 'cancelled'], [$notApproved, 'cancelled']] as [$project, $archiveSection]) {
            $archiveRoute = route('projects.archived', ['archive' => $archiveSection]);
            $this->delete(route('projects.delete', $project), ['reason' => 'Duplicate chapter record'])
                ->assertRedirect(route('projects.removed'));
            $this->assertSoftDeleted($project);
            $this->get($archiveRoute)->assertOk()->assertDontSee($project->title);
            $this->get(route('projects.removed'))->assertOk()->assertSee($project->title);
            $this->assertDatabaseHas('audit_logs', [
                'action' => 'project_removed',
                'object_id' => $project->id,
                'remarks' => 'Removed by Admin from Deleted Projects.',
            ]);

            $this->post(route('projects.restore', $project->id))->assertRedirect($archiveRoute);
            $this->assertNotNull($project->fresh());
            $this->get($archiveRoute)->assertOk()->assertSee($project->title);
        }
    }

    public function test_pending_fund_release_must_be_resolved_before_project_removal(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $chair = User::factory()->create(['role' => 'member', 'status' => 'active']);
        $treasurer = User::factory()->create(['role' => 'treasurer', 'status' => 'active']);
        $project = Project::create(['created_by' => $chair->id, 'chair_id' => $chair->id, 'title' => 'Cancelled with cash pending', 'status' => 'Cancelled', 'archived_at' => now()]);
        $release = ProjectFundRelease::create([
            'project_id' => $project->id,
            'budget_item_id' => (string) \Illuminate\Support\Str::uuid(),
            'chair_id' => $chair->id,
            'initiated_by' => $treasurer->id,
            'release_date' => now()->toDateString(),
            'amount' => 100,
            'account' => 'Chapter cash',
            'payment_method' => 'Cash',
            'purpose' => 'Pending cash advance',
            'status' => 'Pending',
        ]);

        $this->actingAs($admin)->delete(route('projects.delete', $project), ['reason' => 'Close duplicate'])
            ->assertSessionHasErrors('project_removal');
        $this->assertNotNull($project->fresh());

        $release->update(['status' => 'Cancelled']);
        $this->delete(route('projects.delete', $project), ['reason' => 'Close duplicate'])
            ->assertRedirect(route('projects.removed'));
        $this->assertSoftDeleted($project);
        $this->assertNotNull($release->fresh());
    }

    public function test_admin_can_remove_and_restore_members_but_cannot_remove_an_active_chair(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $member = User::factory()->create(['role' => 'member', 'status' => 'active']);
        $chair = User::factory()->create(['role' => 'member', 'status' => 'active']);
        Project::create(['created_by' => $chair->id, 'chair_id' => $chair->id, 'title' => 'Live project', 'status' => 'Ongoing']);

        $this->actingAs($member)->delete(route('members.delete', $chair), ['reason' => 'Member request'])->assertForbidden();
        $this->actingAs($admin)->delete(route('members.delete', $chair), ['reason' => 'Try removal'])->assertSessionHasErrors('reason');
        $this->delete(route('members.delete', $member), ['reason' => 'Account closure'])->assertRedirect(route('accounts'));
        $this->assertSoftDeleted($member);
        $this->get(route('accounts', ['state' => 'archived']))->assertOk()->assertSee($member->name)->assertSee('Removed');
        $this->post(route('members.restore', $member->id))->assertRedirect(route('accounts', ['state' => 'inactive']));
        $restored = $member->fresh();
        $this->assertNotNull($restored);
        $this->assertSame('inactive', $restored->status);
        $this->assertTrue($restored->inactive_since->greaterThan(now()->subMinute()));
    }
}
