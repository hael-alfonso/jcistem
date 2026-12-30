<?php

namespace Tests\Feature;

use App\Models\{AuditLog, BodDecision, BudgetAllocation, LedgerEntry, Project, ProjectDocument, ProjectReport, Task, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectLibraryTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_completed_projects_appear_in_printable_project_reports(): void
    {
        $owner = User::factory()->create(['role' => 'member', 'status' => 'active']);
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $ongoing = Project::create(['created_by' => $owner->id, 'title' => 'Ongoing literacy drive', 'status' => 'Ongoing']);
        $completed = Project::create(['created_by' => $owner->id, 'title' => 'Completed literacy drive', 'status' => 'Completed']);
        $archived = Project::create(['created_by' => $owner->id, 'title' => 'Archived literacy drive', 'status' => 'Completed', 'completed_at' => now(), 'archived_at' => now()]);
        $cancelled = Project::create(['created_by' => $owner->id, 'title' => 'Cancelled literacy drive', 'status' => 'Cancelled']);
        BudgetAllocation::create(['project_id' => $completed->id, 'category' => 'Supplies', 'amount' => '2500.00']);
        LedgerEntry::create(['project_id' => $completed->id, 'reference' => 'PRINT-POSTED', 'direction' => 'debit', 'status' => 'Posted', 'amount' => '500.00']);
        LedgerEntry::create(['project_id' => $completed->id, 'reference' => 'PRINT-VOID', 'direction' => 'debit', 'status' => 'Void', 'amount' => '900.00']);
        ProjectReport::create(['project_id' => $completed->id, 'created_by' => $owner->id, 'title' => 'Reviewed literacy outcome', 'type' => 'Completion', 'status' => 'Reviewed', 'data' => ['summary' => 'Learners received reading kits.', 'objectives' => 'Improve reading access.', 'beneficiaries' => 'Children in Carmona.', 'activities' => 'Reading sessions.', 'outputs' => 'Reading kits distributed.', 'outcomes' => 'Reading sessions completed.', 'participation' => 'JCI Carmona volunteers.', 'evidence' => 'Photo documentation.', 'issues' => 'Rain delayed one session.', 'recommendations' => 'Continue the reading sessions.']]);
        ProjectReport::create(['project_id' => $completed->id, 'created_by' => $owner->id, 'title' => 'Unreviewed draft', 'type' => 'Completion', 'status' => 'Draft', 'data' => ['summary' => 'Private unfinished notes.']]);

        $this->actingAs($admin)->get(route('projects'))->assertOk()->assertDontSee('Print completed report');
        $this->get(route('projects.completed'))->assertOk()
            ->assertSee('Print completed report')
            ->assertSee(route('projects.completed', ['print' => 1]), false);
        $this->get(route('projects.completed', ['print' => 1]))->assertOk()
            ->assertViewHas('projects', fn ($projects) => $projects->modelKeys() === [$completed->id])
            ->assertSee($completed->title)->assertDontSee($ongoing->title)
            ->assertDontSee($archived->title)->assertDontSee($cancelled->title)
            ->assertSee('PHP 2,500.00')->assertSee('PHP 500.00')->assertDontSee('PHP 900.00');
        $this->get(route('projects.archived', ['archive' => 'completed', 'print' => 1]))->assertOk()
            ->assertViewHas('projects', fn ($projects) => $projects->modelKeys() === [$archived->id])
            ->assertSee('Completed Project Archive')->assertDontSee($cancelled->title);
        $this->get(route('projects.archived', ['archive' => 'completed']))->assertOk()->assertSee('Print completed report');
        $this->get(route('projects', ['print' => 1]))->assertForbidden();
        $this->get(route('projects.archived', ['archive' => 'cancelled', 'print' => 1]))->assertForbidden();
        $this->get(route('projects.removed', ['print' => 1]))->assertForbidden();
        $this->get(route('projects.archived', ['archive' => 'cancelled']))->assertOk()->assertDontSee('Print completed report');

        $this->get(route('projects.show', $completed))->assertOk()->assertSee(route('projects.completion-report', $completed), false);
        $this->get(route('projects.show', $archived))->assertOk()->assertSee(route('projects.completion-report', $archived), false);
        $this->get(route('projects.show', $ongoing))->assertOk()->assertDontSee(route('projects.completion-report', $ongoing), false);
        $this->get(route('projects.show', $cancelled))->assertOk()->assertDontSee(route('projects.completion-report', $cancelled), false);
        $this->get(route('projects.completion-report', $completed))->assertOk()->assertSee('JCI CARMONA · PROJECT COMPLETION SUMMARY')->assertSee('Print / save PDF')
            ->assertSee('PHP 2,500.00')->assertSee('PHP 500.00')->assertSee('PHP 2,000.00')->assertDontSee('PHP 900.00')
            ->assertSee('Learners received reading kits.')->assertSee('Improve reading access.')->assertSee('Children in Carmona.')
            ->assertSee('Photo documentation.')->assertSee('Continue the reading sessions.')
            ->assertDontSee('Recorded task completion')->assertDontSee('Private unfinished notes.');
        $this->get(route('projects.completion-report', $archived))->assertOk();
        $this->get(route('projects.completion-report', $ongoing))->assertForbidden();
        $this->get(route('projects.completion-report', $cancelled))->assertForbidden();
        $this->actingAs($owner)->get(route('projects.completed', ['print' => 1]))->assertForbidden();
        $this->get(route('projects.completion-report', $completed))->assertOk();
    }

    public function test_all_projects_excludes_archived_records_while_pending_closed_and_completed_projects_remain_visible(): void
    {
        $viewer = User::factory()->create(['role' => 'member', 'status' => 'active']);
        $owner = User::factory()->create(['role' => 'member', 'status' => 'active']);
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $current = Project::create(['created_by' => $viewer->id, 'title' => 'Current chapter work', 'status' => 'Draft Concept']);
        $completed = Project::create(['created_by' => $owner->id, 'title' => 'Reusable completed project', 'status' => 'Completed', 'concept_submission_method' => 'upload', 'concept' => ['objective' => 'Stale online objective']]);
        $archived = Project::create(['created_by' => $owner->id, 'title' => 'Reusable archived project', 'status' => 'Completed', 'completed_at' => now()->subDays(8), 'archived_at' => now()]);
        $cancelled = Project::create(['created_by' => $viewer->id, 'title' => 'Cancelled chapter project', 'status' => 'Cancelled', 'archived_at' => now()]);
        $pendingCancelled = Project::create(['created_by' => $viewer->id, 'title' => 'Recently cancelled project', 'status' => 'Cancelled']);

        $this->actingAs($viewer)->get(route('projects'))->assertOk()
            ->assertViewHas('projects', fn ($items) => $items->pluck('id')->sort()->values()->all() === collect([$completed, $pendingCancelled])->pluck('id')->sort()->values()->all())
            ->assertViewHas('projectFolderCounts', fn ($counts) => $counts['active'] === 2)
            ->assertSee(route('projects.completed'), false)->assertSee(route('projects.archived'), false)
            ->assertDontSee(route('projects.cancelled'), false)
            ->assertSee('Project status')->assertDontSee('Current project views');
        $this->get(route('projects', ['filter' => 'mine']))->assertOk()
            ->assertSee($current->title)->assertSee($pendingCancelled->title)->assertDontSee($cancelled->title);
        $this->get(route('projects', ['q' => $archived->title]))->assertOk()
            ->assertViewHas('projects', fn ($items) => $items->isEmpty());
        $this->get(route('projects', ['filter' => 'Draft Concept']))->assertOk()->assertViewHas('projects', fn ($items) => $items->isEmpty());
        $this->get(route('projects', ['filter' => 'Ongoing']))->assertOk()->assertDontSee($current->title);
        $this->get(route('projects.completed'))->assertOk()
            ->assertSee($completed->title)->assertDontSee($archived->title)->assertDontSee($current->title)
            ->assertSee('Chapter project records')->assertDontSee('?filter=completed', false)
            ->assertDontSee('Stale online objective');
        $completedArchive = route('projects.archived', ['archive' => 'completed']);
        $cancelledArchive = route('projects.archived', ['archive' => 'cancelled']);
        $archivePage = $this->get($completedArchive)->assertOk()
            ->assertSee('Project Archive')->assertSee('Completed')->assertSee('Cancelled &amp; Closed', false)
            ->assertSee($completedArchive, false)->assertSee($cancelledArchive, false)
            ->assertSee($archived->title)->assertDontSee($completed->title)->assertDontSee($cancelled->title);
        $this->assertSame(1, substr_count($archivePage->getContent(), '<strong>Archive</strong>'));

        $filteredCancelledArchive = route('projects.archived', ['archive' => 'cancelled', 'q' => 'Cancelled']);
        $this->get($filteredCancelledArchive)->assertOk()
            ->assertSee('name="archive" value="cancelled"', false)
            ->assertSee(route('projects.archived', ['q' => 'Cancelled', 'archive' => 'completed']))
            ->assertSee(route('projects.archived', ['q' => 'Cancelled', 'archive' => 'cancelled']))
            ->assertSee($cancelled->title)->assertDontSee($pendingCancelled->title)
            ->assertDontSee($completed->title)->assertDontSee($archived->title);
        $this->get(route('projects.cancelled', ['q' => 'Cancelled']))
            ->assertRedirect(route('projects.archived', ['q' => 'Cancelled', 'archive' => 'cancelled']));
        $this->get(route('projects.show', $completed))->assertOk()->assertSee($completed->title);
        $this->get(route('projects.show', $archived))->assertOk()->assertSee($archived->title);
        $this->get(route('projects.removed'))->assertForbidden();

        $cancelled->delete();
        $this->actingAs($admin)->get(route('projects.removed'))->assertOk()->assertSee($cancelled->title);
    }

    public function test_reusing_a_stored_project_creates_an_independent_clean_draft_owned_by_the_user(): void
    {
        $owner = User::factory()->create(['role' => 'member', 'status' => 'active']);
        $viewer = User::factory()->create(['role' => 'member', 'status' => 'active']);
        $source = Project::create([
            'created_by' => $owner->id,
            'chair_id' => $owner->id,
            'title' => 'Annual learning caravan',
            'area' => 'Individual Development',
            'status' => 'Completed',
            'starts_on' => '2026-03-01',
            'ends_on' => '2026-03-15',
            'venue' => 'Carmona City',
            'proposed_budget' => '2500.00',
            'budget_items' => [['id' => 'line-1', 'category' => 'materials_supplies', 'description' => 'Learning kits', 'quantity' => '5.00', 'unit_cost' => '500.00', 'amount' => '2500.00']],
            'concept' => ['objective' => 'Build practical skills'],
            'proposal' => ['implementation_plan' => 'Run three workshops'],
            'budget_reviewed_at' => now(),
            'budget_reviewed_by' => $owner->id,
            'plan_locked_at' => now(),
        ]);
        Task::create(['project_id' => $source->id, 'title' => 'Finished task', 'status' => 'Completed']);
        ProjectDocument::create(['project_id' => $source->id, 'uploaded_by' => $owner->id, 'title' => 'Final report', 'path' => 'projects/final.pdf']);
        BodDecision::create(['project_id' => $source->id, 'recorded_by' => $owner->id, 'meeting_date' => today(), 'decision' => 'approved', 'evidence_path' => 'decisions/signed.pdf', 'comments' => 'Approved']);
        BudgetAllocation::create(['project_id' => $source->id, 'category' => 'Supplies', 'amount' => '2500.00']);
        LedgerEntry::create(['project_id' => $source->id, 'reference' => 'SOURCE-EXPENSE', 'direction' => 'debit', 'status' => 'Posted', 'amount' => '500.00']);

        $response = $this->actingAs($viewer)->post(route('projects.reuse', $source));
        $copy = Project::where('created_by', $viewer->id)->latest('id')->firstOrFail();

        $response->assertRedirect(route('projects.edit', $copy));
        $this->assertSame('Draft Concept', $copy->status);
        $this->assertSame('Annual learning caravan (New Cycle)', $copy->title);
        $this->assertSame($source->concept, $copy->concept);
        $this->assertSame($source->budget_items, $copy->budget_items);
        $this->assertNull($copy->chair_id);
        $this->assertNull($copy->starts_on);
        $this->assertNull($copy->ends_on);
        $this->assertNull($copy->proposal);
        $this->assertNull($copy->budget_reviewed_at);
        $this->assertNull($copy->plan_locked_at);
        $this->assertSame(0, $copy->tasks()->count());
        $this->assertSame(0, $copy->documents()->count());
        $this->assertSame(0, $copy->decisions()->count());
        $this->assertSame(0, $copy->allocations()->count());
        $this->assertSame(0, $copy->transactions()->count());
        $this->assertTrue(AuditLog::where('action', 'project_reused')->where('object_id', $copy->id)->exists());

        $ongoing = Project::create(['created_by' => $viewer->id, 'title' => 'Ongoing source', 'status' => 'Ongoing']);
        $this->post(route('projects.reuse', $ongoing))->assertForbidden();
        $this->assertSame(3, Project::count());
    }

    public function test_shared_pagination_keeps_project_filters_and_shows_page_context(): void
    {
        $owner = User::factory()->create(['role' => 'member', 'status' => 'active']);
        foreach (range(1, 13) as $number) {
            Project::create([
                'created_by' => $owner->id,
                'title' => sprintf('Community initiative %02d', $number),
                'status' => 'Ongoing',
            ]);
        }

        $firstPage = $this->actingAs($owner)->get(route('projects', [
            'filter' => 'ongoing', 'q' => 'Community', 'sort' => 'title',
        ]))->assertOk()->getContent();

        $this->assertStringContainsString('Showing <strong>1&ndash;12</strong> of <strong>13</strong>', $firstPage);
        $this->assertStringContainsString('Page <strong>1</strong> of <strong>2</strong>', $firstPage);
        $this->assertStringContainsString('aria-label="Pagination"', $firstPage);
        $this->assertStringContainsString('filter=ongoing&amp;q=Community&amp;sort=title&amp;page=2', $firstPage);

        $secondPage = $this->get(route('projects', [
            'filter' => 'ongoing', 'q' => 'Community', 'sort' => 'title', 'page' => 2,
        ]))->assertOk()->getContent();

        $this->assertStringContainsString('Showing <strong>13&ndash;13</strong> of <strong>13</strong>', $secondPage);
        $this->assertStringContainsString('Page <strong>2</strong> of <strong>2</strong>', $secondPage);
        $this->assertStringContainsString('filter=ongoing&amp;q=Community&amp;sort=title&amp;page=1', $secondPage);

        $invalidPage = $this->get(route('projects', [
            'filter' => 'ongoing', 'q' => 'Community', 'sort' => 'title', 'page' => 99,
        ]))->assertOk()->getContent();
        $this->assertStringContainsString('This page is outside the available results.', $invalidPage);
        $this->assertStringContainsString('filter=ongoing&amp;q=Community&amp;sort=title&amp;page=2', $invalidPage);
    }
}
