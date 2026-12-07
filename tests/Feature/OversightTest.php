<?php

namespace Tests\Feature;

use App\Enums\ReportForm;
use App\Enums\ReportPeriod;
use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Models\Institution;
use App\Models\Report;
use App\Services\ReportService;
use App\Services\SummaryService;

class OversightTest extends NazoratTestCase
{
    private function submittedUsage(Institution $institution, array $rows, int $year = 2026, ReportStatus $status = ReportStatus::Submitted): Report
    {
        $service = app(ReportService::class);
        $user = $this->userWithRole(Role::InstitutionHead, $institution);
        $report = $service->create($institution, ReportForm::Usage, $year, ReportPeriod::Year, $user);
        $service->saveRows($report, $rows);
        $report->forceFill(['status' => $status, 'submitted_by' => $user->id, 'submitted_at' => now()])->save();

        return $report;
    }

    private function row(string $name, $open, $in, $used): array
    {
        return ['category' => 'narcotic', 'substance_name' => $name, 'dosage_form' => 'ампула',
            'opening_qty' => $open, 'received_qty' => $in, 'used_qty' => $used];
    }

    public function test_inspector_accepts_a_submitted_report(): void
    {
        $report = $this->submittedUsage($this->institution(), [$this->row('Морфин', 1, 2, 3)]);
        $inspector = $this->userWithRole(Role::Inspector);

        $this->actingAs($inspector)->post("/reports/{$report->id}/accept")->assertRedirect();

        $report->refresh();
        $this->assertSame(ReportStatus::Accepted, $report->status);
        $this->assertSame($inspector->id, $report->reviewed_by);
        $this->assertDatabaseHas('activity_log', ['subject_id' => $report->id, 'causer_id' => $inspector->id, 'description' => 'updated']);
    }

    public function test_returning_requires_a_comment_and_reopens_editing(): void
    {
        $institution = $this->institution();
        $report = $this->submittedUsage($institution, []);
        $inspector = $this->userWithRole(Role::Inspector);

        $this->actingAs($inspector)->post("/reports/{$report->id}/return")->assertSessionHasErrors('comment');
        $this->actingAs($inspector)->post("/reports/{$report->id}/return", ['comment' => 'Рақами иҷозатномаро санҷед'])->assertRedirect();
        $this->assertSame(ReportStatus::Returned, $report->fresh()->status);

        $head = $this->userWithRole(Role::InstitutionHead, $institution);
        $this->actingAs($head)->get("/reports/{$report->id}/edit")->assertOk()->assertSee('Рақами иҷозатномаро санҷед');
        $this->actingAs($head)->get('/')->assertSee('Рақами иҷозатномаро санҷед');
    }

    public function test_institutions_cannot_review_and_drafts_cannot_be_accepted(): void
    {
        $institution = $this->institution();
        $report = $this->submittedUsage($institution, []);
        $head = $this->userWithRole(Role::InstitutionHead, $institution);

        $this->actingAs($head)->post("/reports/{$report->id}/accept")->assertForbidden();

        $report->forceFill(['status' => ReportStatus::Draft])->save();
        $this->actingAs($this->userWithRole(Role::Inspector))->post("/reports/{$report->id}/accept")->assertForbidden();
    }

    public function test_accepted_report_can_be_reopened_by_supervisor(): void
    {
        $report = $this->submittedUsage($this->institution(), [], status: ReportStatus::Accepted);

        $this->actingAs($this->userWithRole(Role::Inspector))
            ->post("/reports/{$report->id}/reopen", ['comment' => 'Хато дар сатри 2'])->assertRedirect();
        $this->assertSame(ReportStatus::Returned, $report->fresh()->status);
    }

    public function test_tracker_shows_who_has_and_has_not_submitted(): void
    {
        $done = $this->institution(['name' => 'Пешниҳодкарда']);
        $this->institution(['name' => 'Ҳанӯз не']);
        $this->submittedUsage($done, []);
        $inspector = $this->userWithRole(Role::Inspector);

        $this->actingAs($inspector)->get('/tracker?year=2026&period=12')->assertOk()
            ->assertSee('Пешниҳодкарда')->assertSee('Ҳанӯз не');
        $this->actingAs($inspector)->get('/tracker?year=2026&period=12&show=missing')->assertOk()
            ->assertSee('Ҳанӯз не')->assertDontSee('Пешниҳодкарда');

        $xlsx = $this->actingAs($inspector)->get('/tracker?year=2026&period=12&export=xlsx');
        $xlsx->assertOk();
        $this->assertStringStartsWith('PK', $xlsx->streamedContent());

        $this->actingAs($this->userWithRole(Role::InstitutionOperator, $done))->get('/tracker')->assertForbidden();
    }

    public function test_summary_totals_accepted_reports_across_institutions(): void
    {
        $this->submittedUsage($this->institution(['name' => 'A']), [$this->row('Морфин', 10, 20, 5)], status: ReportStatus::Accepted);
        $this->submittedUsage($this->institution(['name' => 'B']), [$this->row('морфин ', 1, 2, 3)], status: ReportStatus::Accepted);
        $this->submittedUsage($this->institution(['name' => 'C']), [$this->row('Морфин', 100, 0, 0)]); // submitted only
        $inspector = $this->userWithRole(Role::Inspector);

        $summary = app(SummaryService::class)->summary(2026, ReportPeriod::Year, ReportForm::Usage, ['accepted']);
        $row = $summary['narcotic']->first();
        $this->assertSame(2, (int) $row->institutions);
        $this->assertEquals(11, (float) $row->opening_qty);
        $this->assertEquals(25, (float) $row->closing_qty);

        $withSubmitted = app(SummaryService::class)->summary(2026, ReportPeriod::Year, ReportForm::Usage, ['accepted', 'submitted']);
        $this->assertEquals(111, (float) $withSubmitted['narcotic']->first()->opening_qty);

        $this->actingAs($inspector)->get('/summary?year=2026&period=12&form=usage')->assertOk()->assertSee('Морфин');
        $this->actingAs($inspector)->get('/summary?year=2026&period=12&form=usage&export=xlsx')->assertOk();
    }

    public function test_single_report_excel_export(): void
    {
        $institution = $this->institution();
        $report = $this->submittedUsage($institution, [$this->row('Морфин', 1, 2, 3)]);
        $head = $this->userWithRole(Role::InstitutionHead, $institution);

        $response = $this->actingAs($head)->get("/reports/{$report->id}/xlsx");
        $response->assertOk();
        $this->assertStringStartsWith('PK', $response->streamedContent());
    }

    public function test_current_period_is_the_last_one_that_has_ended(): void
    {
        $this->assertSame([2025, ReportPeriod::Year], ReportPeriod::current(new \DateTimeImmutable('2026-02-10')));
        $this->assertSame([2026, ReportPeriod::Q1], ReportPeriod::current(new \DateTimeImmutable('2026-05-01')));
        $this->assertSame([2026, ReportPeriod::H1], ReportPeriod::current(new \DateTimeImmutable('2026-09-30')));
        $this->assertSame([2026, ReportPeriod::M9], ReportPeriod::current(new \DateTimeImmutable('2026-12-07')));
    }

    public function test_tracker_opens_on_the_current_period_and_keeps_an_explicit_choice(): void
    {
        $this->travelTo(new \DateTimeImmutable('2026-12-07 10:00'));
        $institution = $this->institution();
        $service = app(ReportService::class);
        $head = $this->userWithRole(Role::InstitutionHead, $institution);
        $report = $service->create($institution, ReportForm::Usage, 2026, ReportPeriod::M9, $head);
        $inspector = $this->userWithRole(Role::Inspector);

        $this->actingAs($inspector)->get('/tracker')->assertOk()
            ->assertSee(route('reports.show', $report), false);
        $this->actingAs($inspector)->get('/tracker?period=12')->assertOk()
            ->assertDontSee(route('reports.show', $report), false);
    }
}
