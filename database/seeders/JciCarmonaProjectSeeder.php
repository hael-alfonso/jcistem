<?php

namespace Database\Seeders;

use App\Models\BodDecision;
use App\Models\CalendarEvent;
use App\Models\Project;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class JciCarmonaProjectSeeder extends Seeder
{
    /** One complete local mockup for every supported project status. */
    public const PROJECTS = [
        ['JCI-2026-LAPIS', 'JCI Carmona Mockup - Project LAPIS Learning Support', 'Community Impact', 'Ongoing', '2026-10-01', '2027-02-28', 'Quality education', '4', 50000, 'Children and families in Carmona', 'Improve access to inclusive reading and learning sessions.', 'A chapter volunteer program that pairs learning materials with guided reading activities.', 'Carmona schools and community learning groups', 'Coordinate weekly learning sessions, prepare kits, orient volunteers, and review attendance.', 'Confirm school schedules and child-safeguarding requirements before each session.'],
        ['JCI-2025-REDHEART', 'JCI Carmona Mockup - Youth Wellbeing Dialogue', 'Individual Development', 'Completed', '2026-08-03', '2026-09-30', 'Good health and well-being', '3', 3000, 'Young people and youth volunteers in Carmona', 'Create a supportive space for youth to discuss wellbeing and community care.', 'A facilitated dialogue with practical reflection activities and a resource handout.', 'Carmona youth groups and community wellbeing partners', 'Confirm facilitators, prepare a safe discussion guide, run the dialogue, and collect feedback.', 'Use trained facilitators and keep participation voluntary and confidential.'],
        ['JCI-2026-IVY', 'JCI Carmona Mockup - Volunteer Leadership Forum', 'Community Impact', 'Completion Review', '2026-10-12', '2026-12-20', 'Partnerships for the goals', '17', 12000, 'Volunteer organizations and chapter members', 'Share practical ways to organize and support community volunteers.', 'A local learning forum with short talks, peer exchange, and an action-planning session.', 'Carmona volunteer groups and civic partners', 'Invite speakers, prepare the program, host the forum, and compile participant feedback.', 'Confirm speaker availability and provide an accessible venue.'],
        ['JCI-2026-LAPIS-FAMILY', 'JCI Carmona Mockup - Family Learning Workshops', 'Community Impact', 'Draft Concept', '2027-03-01', '2027-05-31', 'Quality education', '4', 18000, 'Parents and caregivers of school-age children', 'Help caregivers support regular reading and positive learning routines at home.', 'A proposed series of short, practical family learning workshops.', 'Local schools and parent groups in Carmona', 'Consult caregivers, prepare take-home activities, host workshops, and gather feedback.', 'Schedule sessions around family availability and school calendars.'],
        ['JCI-2026-YOUTH-DIALOGUE', 'JCI Carmona Mockup - Civic Action Workshop', 'Individual Development', 'Needs Revision', '2027-02-10', '2027-04-30', 'Peace, justice and strong institutions', '16', 22000, 'Senior high school and college-age youth', 'Turn youth dialogue into small, achievable community action plans.', 'A proposed workshop using group discussion and guided action planning.', 'Carmona youth organizations and schools', 'Review the concept, clarify participant safeguarding, and prepare a facilitator guide.', 'The plan needs a clearer participant count and partner confirmation before resubmission.'],
        ['JCI-2026-VOLUNTEER-TOOLKIT', 'JCI Carmona Mockup - Volunteer Mobilization Toolkit', 'Business & Entrepreneurship', 'Approved', '2027-01-15', '2027-03-30', 'Decent work and economic growth', '8', 5000, 'Chapter volunteers and community project teams', 'Create a reusable guide for recruiting, orienting, and supporting volunteers.', 'A practical toolkit assembled from chapter planning exercises and volunteer feedback.', 'JCI Carmona committees and prospective community partners', 'Draft the guide, review it with volunteers, revise it, and prepare a shareable copy.', 'Keep the toolkit practical and check that examples respect privacy.'],
        ['JCI-2026-CARMONA-HEALTH', 'JCI Carmona Mockup - Community Wellness Information Day', 'Community Impact', 'Submitted for President Review', '2027-02-05', '2027-04-05', 'Good health and well-being', '3', 26000, 'Residents seeking reliable preventive health information', 'Connect residents with practical, plain-language wellness information.', 'A proposed community information day with partner-led learning stations.', 'Carmona community health partners and neighborhood groups', 'Confirm the partner scope, prepare information stations, and set a referral process.', 'Only qualified partners should provide health guidance or screening.'],
        ['JCI-2026-CLEAN-RIVERS', 'JCI Carmona Mockup - Clean Waterway Stewardship', 'Community Impact', 'Admin Review', '2027-03-10', '2027-05-15', 'Clean water and sanitation', '6', 34000, 'Residents and volunteers near selected waterways', 'Promote cleaner waterways through education and coordinated volunteer action.', 'A proposed cleanup and waste-prevention activity with documented safety controls.', 'Carmona environmental offices and local community groups', 'Confirm the site, obtain clearances, brief volunteers, and document collected waste.', 'Site approval, protective equipment, and proper waste handling must be confirmed.'],
        ['JCI-2026-STARTUP-CIRCLE', 'JCI Carmona Mockup - Young Entrepreneurs Circle', 'Business & Entrepreneurship', 'Treasurer Review', '2027-03-20', '2027-06-20', 'Decent work and economic growth', '8', 28000, 'Early-stage entrepreneurs and aspiring business owners', 'Build practical business planning and peer mentoring skills.', 'A proposed three-session learning circle with guided business exercises.', 'Carmona business groups and volunteer mentors', 'Review the itemized costs, confirm mentor availability, and prepare session materials.', 'Keep the program educational and disclose any sponsor relationships.'],
        ['JCI-2026-SAFE-CITIES', 'JCI Carmona Mockup - Safer Streets for Everyone', 'Community Impact', 'BOD Agenda', '2027-04-01', '2027-07-31', 'Sustainable cities and communities', '11', 42000, 'Pedestrians, commuters, and residents in selected areas', 'Identify practical community actions that improve pedestrian safety.', 'A proposed walkability assessment followed by a community feedback session.', 'Carmona transport stakeholders and neighborhood representatives', 'Map a proposed route, collect observations, and present prioritized recommendations.', 'Do not conduct traffic interventions without the proper authority.'],
        ['JCI-2026-DIGITAL-LITERACY', 'JCI Carmona Mockup - Digital Skills for Work', 'Individual Development', 'Endorsed for Development', '2027-04-15', '2027-07-15', 'Quality education', '4', 24000, 'Jobseekers and young adults in Carmona', 'Practice essential digital tasks that support learning and job applications.', 'A proposed hands-on workshop series using supervised practice stations.', 'Carmona learning groups and volunteer instructors', 'Develop practice activities, confirm devices, and recruit volunteer coaches.', 'Protect participant accounts and use fictional practice data.'],
        ['JCI-2026-LEADERSHIP', 'JCI Carmona Mockup - NextGen Chapter Leadership Lab', 'Individual Development', 'Full Proposal Draft', '2027-05-01', '2027-08-15', 'Quality education', '4', 31000, 'New and emerging chapter leaders', 'Build member confidence in planning, facilitation, and accountable teamwork.', 'A proposed leadership lab with practical scenarios and peer coaching.', 'JCI Carmona officers and volunteer facilitators', 'Complete the proposal, confirm session leads, and define learning indicators.', 'Balance facilitator workload and provide accessible participation options.'],
        ['JCI-2026-FOOD-SECURITY', 'JCI Carmona Mockup - Community Food Skills Exchange', 'Community Impact', 'Returned for Revision', '2027-05-15', '2027-08-30', 'Zero hunger', '2', 27000, 'Families interested in practical food planning', 'Share useful food planning and preparation skills through community learning.', 'A proposed skills exchange with demonstrations and take-home planning tools.', 'Community groups and local food education partners', 'Revise the scope, clarify food safety roles, and update the proposed costs.', 'The proposal needs a clearer food safety plan and confirmed venue.'],
        ['JCI-2026-GREEN-CARMONA', 'JCI Carmona Mockup - Greener Neighborhood Challenge', 'Community Impact', 'Submitted for Formal Approval', '2027-06-01', '2027-09-30', 'Sustainable cities and communities', '11', 36000, 'Neighborhood volunteers and participating households', 'Encourage practical waste reduction and neighborhood greening habits.', 'A proposed challenge with volunteer-led activities and a simple progress record.', 'Neighborhood associations and local environmental partners', 'Admin and Treasurer reviews are complete; the proposal is prepared for a Board decision.', 'Use measurable actions and agree on a maintenance plan with participants.'],
        ['JCI-2026-CIVIC-LAB', 'JCI Carmona Mockup - Youth Civic Ideas Lab', 'International Cooperation', 'Plan Locked', '2027-01-20', '2027-04-20', 'Peace, justice and strong institutions', '16', 29000, 'Youth groups and civic volunteers', 'Help youth teams turn local observations into responsible civic ideas.', 'An approved, scheduled series of idea labs and community presentations.', 'Carmona youth groups and civic learning partners', 'Assign facilitators, confirm the venue, and begin participant outreach.', 'Keep proposals evidence-based and route recommendations to the proper offices.'],
        ['JCI-2026-CARE-KITS', 'JCI Carmona Mockup - Ready-to-Learn Care Kits', 'Community Impact', 'Declined', '2026-07-10', '2026-09-15', 'Reduced inequalities', '10', 16000, 'Learners identified by participating community partners', 'Explore a fair way to provide basic learning supplies to learners who need them.', 'A proposed learning-kit distribution with partner-confirmed eligibility.', 'Community learning partners and local schools', 'The concept was not advanced after review of duplicate support and partner capacity.', 'Any future version should avoid duplicating existing support and protect recipient privacy.'],
        ['JCI-2026-COMMUNITY-MARKET', 'JCI Carmona Mockup - Local Makers Learning Market', 'Business & Entrepreneurship', 'Not Approved', '2026-08-01', '2026-10-31', 'Decent work and economic growth', '8', 39000, 'Local makers and small business owners', 'Offer a fair learning space for local makers to present products and share skills.', 'A proposed market and learning event with transparent participation terms.', 'Carmona maker groups and business mentors', 'The proposal was not approved because venue and cost assumptions were not sufficiently supported.', 'Rework the cost basis and access plan before any future submission.'],
        ['JCI-2026-ACCESSIBLE-PARKS', 'JCI Carmona Mockup - Accessible Parks Walkthrough', 'Community Impact', 'Cancelled', '2026-09-01', '2026-11-30', 'Reduced inequalities', '10', 33000, 'Park users with varied mobility and access needs', 'Collect practical feedback on accessibility at selected public spaces.', 'A proposed guided walkthrough with consent-based observations and a findings brief.', 'Carmona accessibility advocates and community organizations', 'The mockup was cancelled after the partner calendar changed; no activity or spending is implied.', 'Reschedule only after partner confirmation and accessible participation planning.'],
    ];

    public function run(): void
    {
        $owner = User::where('role', 'admin')->where('status', 'active')->orderBy('id')->first();
        $members = User::where('role', 'member')->where('status', 'active')->orderBy('id')->get();

        if (!$owner || $members->isEmpty()) {
            $this->command?->warn('Create active local JCI Carmona admin and member accounts before seeding project mockups.');
            return;
        }

        $president = 'JCI Carmona Local President (mockup)';
        foreach (self::PROJECTS as $index => [$reference, $title, $area, $status, $starts, $ends, $sdgName, $sdgNumber, $budget, $beneficiaries, $objective, $background, $partners, $approach, $risks]) {
            $proponent = $members[$index % $members->count()];
            $chair = $members[($index + 1) % $members->count()];
            $items = $this->budgetItems((float) $budget);
            $concept = [
                'letter_date' => now()->toDateString(),
                'president_name' => $president,
                'chapter_address' => 'JCI Carmona, Carmona City, Cavite',
                'sdg_number' => (string) $sdgNumber,
                'sdg_name' => $sdgName,
                'objective' => $objective,
                'beneficiaries' => $beneficiaries,
                'committee_size' => '4 to 8 active JCI Carmona members, depending on the approved scope.',
                'funding_source' => 'Mockup estimate: chapter allocation and partner support, subject to Treasurer review.',
                'resources' => 'Volunteer time, an accessible venue, activity materials, coordination support, and basic documentation.',
                'request' => 'For JCI Carmona review and planning. This is local demonstration data, not an approved operational commitment.',
                'proponent_position' => 'Project Proponent, JCI Carmona (mockup)',
                'contact_info' => 'mockup-projects@jci-carmona.test',
                'background' => $background.' This project is a fictional local system mockup for JCI Carmona.',
                'approach' => $approach,
                'partners' => $partners,
                'risks' => $risks,
            ];
            $proposal = $this->proposal($title, $objective, $beneficiaries, $partners, $approach, $risks, $items, (float) $budget);
            $date = $starts;
            $boardMeetingDate = CarbonImmutable::parse($date)->subDays(14)->toDateString();
            if ($status === 'Submitted for Formal Approval') $proposal['board_meeting_date'] = $boardMeetingDate;
            $proposalAdminReviewedAt = in_array($status, ['Submitted for Formal Approval', 'Approved', 'Plan Locked', 'Ongoing', 'Completion Review', 'Completed'], true) ? $date.' 09:00:00' : null;
            $proposalBudgetReviewedAt = in_array($status, ['Submitted for Formal Approval', 'Approved', 'Plan Locked', 'Ongoing', 'Completion Review', 'Completed'], true) ? $date.' 10:00:00' : null;
            $proposalReviewedAt = in_array($status, ['Approved', 'Plan Locked', 'Ongoing', 'Completion Review', 'Completed'], true) ? $date.' 11:00:00' : null;
            $closed = in_array($status, ['Cancelled', 'Declined', 'Not Approved'], true);

            $attributes = [
                'title' => $title,
                'area' => $area,
                'status' => $status,
                'created_by' => $proponent->id,
                'chair_id' => $chair->id,
                'starts_on' => $starts,
                'ends_on' => $ends,
                'venue' => 'Carmona City, Cavite (proposed; confirm before use)',
                'proposed_budget' => number_format((float) $budget, 2, '.', ''),
                'budget_items' => $items,
                'concept' => $concept,
                'proposal' => $proposal,
                'revision' => in_array($status, ['Needs Revision', 'Returned for Revision'], true) ? 2 : 1,
                'budget_reviewed_at' => $status === 'Treasurer Review' ? $date.' 10:00:00' : null,
                'budget_reviewed_by' => $status === 'Treasurer Review' ? ($this->treasurerId() ?? $owner->id) : null,
                'proposal_admin_reviewed_at' => $proposalAdminReviewedAt,
                'proposal_admin_reviewed_by' => $proposalAdminReviewedAt ? $owner->id : null,
                'proposal_budget_reviewed_at' => $proposalBudgetReviewedAt,
                'proposal_budget_reviewed_by' => $proposalBudgetReviewedAt ? ($this->treasurerId() ?? $owner->id) : null,
                'proposal_submitted_revision' => $status === 'Submitted for Formal Approval' ? 1 : null,
                'proposal_reviewed_at' => $proposalReviewedAt,
                'proposal_reviewed_by' => $proposalReviewedAt ? $owner->id : null,
                'plan_locked_at' => in_array($status, ['Plan Locked', 'Ongoing', 'Completion Review', 'Completed'], true) ? $date.' 12:00:00' : null,
                'completed_at' => $status === 'Completed' ? $ends.' 17:00:00' : null,
                'archived_at' => $closed ? now() : null,
            ];

            $project = Project::withTrashed()->where('reference', $reference)->first() ?? new Project(['reference' => $reference]);
            $project->fill($attributes);
            $project->reference = $reference;
            $project->save();
            if ($project->trashed()) $project->restore();

            if ($proposalReviewedAt) $this->seedDecision($project, $owner, $boardMeetingDate, 'approved');
            if ($status === 'Not Approved') $this->seedDecision($project, $owner, $boardMeetingDate, 'rejected');
            if ($status === 'Submitted for Formal Approval') $this->seedBoardMeeting($project, $owner, $boardMeetingDate);
        }
    }

    private function treasurerId(): ?int
    {
        return User::where('role', 'treasurer')->where('status', 'active')->orderBy('id')->value('id');
    }

    private function budgetItems(float $budget): array
    {
        $materials = round($budget * 0.5, 2);
        $logistics = round($budget * 0.3, 2);
        $documentation = round($budget - $materials - $logistics, 2);
        $lines = [
            ['materials_supplies', 'Program materials and supplies', $materials],
            ['venue_logistics', 'Venue and local logistics', $logistics],
            ['documentation', 'Accessibility and documentation', $documentation],
        ];

        return array_map(fn (array $line) => [
            'id' => (string) Str::uuid(),
            'category' => $line[0],
            'description' => $line[1],
            'quantity' => '1.00',
            'unit_cost' => number_format($line[2], 2, '.', ''),
            'amount' => number_format($line[2], 2, '.', ''),
        ], $lines);
    }

    private function proposal(string $title, string $objective, string $beneficiaries, string $partners, string $approach, string $risks, array $items, float $budget): array
    {
        $materials = (float) collect($items)->where('category', 'materials_supplies')->sum('amount');
        $logistics = (float) collect($items)->where('category', 'venue_logistics')->sum('amount');
        $documentation = (float) collect($items)->where('category', 'documentation')->sum('amount');

        return [
            'rationale' => $objective.' The concept is a local JCI Carmona mockup that requires real partner validation before use.',
            'objectives' => $objective.' Progress will be checked against the agreed participant, activity, and documentation targets.',
            'beneficiaries' => $beneficiaries,
            'description' => $title.' is planned as a chapter-led activity in Carmona, Cavite. Its scope and dates remain mockup assumptions.',
            'activities' => $approach,
            'outputs' => 'A documented activity plan, participation record, learning or community output, and review notes.',
            'team' => 'Project Chair, project committee, activity lead, finance focal person, and documentation lead from JCI Carmona.',
            'volunteers' => 'Four to eight JCI Carmona members, with roles confirmed after approval.',
            'partners' => $partners.' Partner names and commitments must be confirmed before operational use.',
            'timeline' => 'Preparation and partner confirmation; delivery on the project dates; closeout and evaluation after activities.',
            'resources' => 'Volunteer time, proposed venue, activity supplies, local transport, accessibility support, and documentation.',
            'budget' => implode('; ', array_map(fn ($item) => $item['description'].': PHP '.number_format((float) $item['amount'], 2), $items)).'. Mockup total: PHP '.number_format($budget, 2).'.',
            'funding' => 'Mockup assumption: chapter allocation and partner support. No funding commitment is represented by this sample.',
            'risks' => $risks,
            'evaluation' => 'Review attendance, activity completion, participant feedback, and the accuracy of submitted evidence.',
            'indicators' => 'Approved plan completed; participation recorded; outputs documented; follow-up actions assigned.',
            'documentation' => 'Keep approved plans, attendance with consent, receipts, activity notes, and final report in authorized project records.',
            'letters' => 'Obtain partner letters or confirmations before publishing dates or commitments.',
            'sustainability' => 'Share lessons with the relevant JCI Carmona committee and agree on any follow-up with partners.',
            'committee_director' => 'JCI Carmona Project Committee (mockup)',
            'president_name' => 'JCI Carmona Local President (mockup)',
            'board_meeting_date' => null,
            'projected_income' => 0,
            'income_lines' => ['chapter_allocation' => $budget, 'sponsorships' => 0, 'other_sources' => 0],
            'expense_lines' => ['logistics_venue' => $logistics, 'marketing_materials' => $materials, 'tokens_refreshments' => 0, 'other_expenses' => $documentation],
        ];
    }

    private function seedDecision(Project $project, User $admin, string $date, string $decision): void
    {
        $path = 'project-documents/seeded/mockup-board-decision-'.$project->reference.'.txt';
        Storage::disk('local')->put($path, implode("\n", [
            'JCI CARMONA - LOCAL MOCKUP ONLY',
            'Sample Board '.$decision.' decision evidence for '.$project->title,
            'This file is fictional demonstration data and is not a signed or official resolution.',
        ]));

        BodDecision::updateOrCreate(
            ['resolution_number' => 'DEMO-'.$project->reference],
            ['project_id' => $project->id, 'recorded_by' => $admin->id, 'stage' => 'proposal',
             'meeting_date' => $date, 'decision' => $decision, 'evidence_path' => $path,
             'comments' => 'Local mockup decision only. Not an official JCI Carmona Board resolution.']
        );
    }

    private function seedBoardMeeting(Project $project, User $admin, string $date): void
    {
        CalendarEvent::updateOrCreate(
            ['project_id' => $project->id, 'purpose' => 'proposal_board'],
            ['created_by' => $admin->id, 'title' => 'Mockup Board review: '.$project->title,
             'type' => 'Meeting', 'starts_on' => $date, 'ends_on' => $date,
             'venue' => 'JCI Carmona chapter workspace (mockup)',
             'description' => 'Fictional local mockup meeting date for a proposed Board decision. Confirm all real dates and authorization before use.']
        );
    }
}
