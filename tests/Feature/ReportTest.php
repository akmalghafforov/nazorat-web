<?php

namespace Tests\Feature;

use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Livewire\ReportEditor;
use App\Models\Report;
use App\Models\Substance;
use Livewire\Livewire;

class ReportTest extends NazoratTestCase
{
    private function headUser($institution = null)
    {
        return $this->userWithRole(Role::InstitutionHead, $institution ?? $this->institution([
            'head_name' => 'Раҳимов Р.', 'responsible_name' => 'Саидова М.', 'license_number' => 'L-77',
        ]));
    }

    private function createReport($user, string $form = 'usage', int $year = 2026, int $period = 9): Report
    {
        $this->actingAs($user)->post('/reports', compact('form', 'year', 'period'))->assertRedirect();

        return Report::where(['institution_id' => $user->institution_id, 'form' => $form, 'year' => $year, 'period_months' => $period])->firstOrFail();
    }

    public function test_creating_a_report_copies_institution_requisites(): void
    {
        $head = $this->headUser();
        $report = $this->createReport($head);

        $this->assertSame(ReportStatus::Draft, $report->status);
        $this->assertSame('L-77', $report->license_number);
        $this->assertSame('Раҳимов Р.', $report->head_name);
        $this->assertSame('ҶДММ «Санҷишӣ»', $report->institution_name);
    }

    public function test_the_same_report_cannot_be_created_twice(): void
    {
        $head = $this->headUser();
        $first = $this->createReport($head);

        $this->actingAs($head)->post('/reports', ['form' => 'usage', 'year' => 2026, 'period' => 9])
            ->assertRedirect("/reports/{$first->id}");
        $this->assertSame(1, Report::count());
    }

    public function test_usage_closing_stock_is_calculated_and_overspending_rejected(): void
    {
        $head = $this->headUser();
        $report = $this->createReport($head);

        $component = Livewire::actingAs($head)->test(ReportEditor::class, ['report' => $report])
            ->call('addRow', 'narcotic')
            ->set('rows.0.substance_name', 'Морфин 1% 1 мл')
            ->set('rows.0.dosage_form', 'ампула')
            ->set('rows.0.opening_qty', '20')
            ->set('rows.0.received_qty', '50')
            ->set('rows.0.used_qty', '80')
            ->call('save')
            ->assertHasErrors('rows.0.used_qty')
            ->assertSet('dirty', true)
            ->assertSet('savedAt', null);
        $this->assertSame(0, $report->rows()->count());

        $component->set('rows.0.used_qty', '35.5')->call('save')->assertHasNoErrors()
            ->assertSet('dirty', false)
            ->assertSet('savedAt', now()->format('H:i'));
        $this->assertSame('34.500', $report->rows()->first()->closing_qty);
    }

    public function test_picking_a_catalogue_item_fills_the_row(): void
    {
        $substance = Substance::create([
            'name' => 'Трамадол', 'category' => 'psychotropic', 'dosage_form' => 'маҳлул дар ампула',
            'strength' => '5% 2 мл', 'unit' => 'ампула', 'pure_per_unit' => 100, 'pure_unit' => 'мг',
        ]);
        $head = $this->headUser();
        $report = $this->createReport($head, 'destruction');

        Livewire::actingAs($head)->test(ReportEditor::class, ['report' => $report])
            ->call('addRow', 'narcotic')
            ->set('rows.0.substance_id', $substance->id)
            ->assertSet('rows.0.substance_name', 'Трамадол 5% 2 мл')
            ->assertSet('rows.0.category', 'psychotropic')
            ->set('rows.0.quantity', '3')
            ->assertSet('rows.0.pure_amount', '300')
            ->set('rows.0.reason', 'Мӯҳлаташ гузаштааст')
            ->call('save')
            ->assertHasNoErrors();

        $row = $report->rows()->first();
        $this->assertSame('300.000000', $row->pure_amount);
        $this->assertNull($row->opening_qty);
    }

    public function test_destruction_and_trade_require_their_own_columns(): void
    {
        $head = $this->headUser();

        Livewire::actingAs($head)->test(ReportEditor::class, ['report' => $this->createReport($head, 'destruction')])
            ->call('addRow', 'precursor')
            ->set('rows.0.substance_name', 'Ацетон')->set('rows.0.dosage_form', 'моеъ')
            ->set('rows.0.quantity', '0')
            ->call('save')
            ->assertHasErrors(['rows.0.quantity', 'rows.0.reason']);

        Livewire::actingAs($head)->test(ReportEditor::class, ['report' => $this->createReport($head, 'trade')])
            ->call('addRow', 'narcotic')
            ->set('rows.0.substance_name', 'Морфин')->set('rows.0.dosage_form', 'ампула')
            ->set('rows.0.quantity', '100')
            ->call('save')
            ->assertHasErrors(['rows.0.from_country', 'rows.0.to_country']);
    }

    public function test_opening_stock_is_carried_over_from_last_years_annual_report(): void
    {
        $head = $this->headUser();
        $last = $this->createReport($head, 'usage', 2025, 12);
        Livewire::actingAs($head)->test(ReportEditor::class, ['report' => $last])
            ->call('addRow', 'narcotic')
            ->set('rows.0.substance_name', 'Морфин')->set('rows.0.dosage_form', 'ампула')
            ->set('rows.0.opening_qty', '10')->set('rows.0.received_qty', '100')->set('rows.0.used_qty', '60')
            ->call('addRow', 'psychotropic')
            ->set('rows.1.substance_name', 'Диазепам')->set('rows.1.dosage_form', 'ҳаб')
            ->set('rows.1.opening_qty', '5')->set('rows.1.received_qty', '0')->set('rows.1.used_qty', '5')
            ->call('save')->assertHasNoErrors();

        $new = $this->createReport($head, 'usage', 2026, 3);

        $this->assertCount(1, $new->rows); // the item with zero closing stock is not carried
        $this->assertSame('Морфин', $new->rows[0]->substance_name);
        $this->assertSame('50.000', $new->rows[0]->opening_qty);
    }

    public function test_head_submits_and_the_report_is_locked(): void
    {
        $head = $this->headUser();
        $operator = $this->userWithRole(Role::InstitutionOperator, $head->institution);
        $report = $this->createReport($head);

        Livewire::actingAs($operator)->test(ReportEditor::class, ['report' => $report])
            ->call('submit')->assertForbidden();

        Livewire::actingAs($head)->test(ReportEditor::class, ['report' => $report])
            ->call('submit')->assertRedirect("/reports/{$report->id}");

        $report->refresh();
        $this->assertSame(ReportStatus::Submitted, $report->status);
        $this->assertSame($head->id, $report->submitted_by);

        $this->actingAs($head)->get("/reports/{$report->id}/edit")->assertRedirect("/reports/{$report->id}");
        $this->actingAs($this->userWithRole(Role::SuperAdmin))->delete("/reports/{$report->id}")->assertForbidden();
    }

    public function test_submission_requires_signatories(): void
    {
        $head = $this->headUser($this->institution());
        $report = $this->createReport($head);

        Livewire::actingAs($head)->test(ReportEditor::class, ['report' => $report])
            ->call('submit')->assertHasErrors(['header.head_name', 'header.responsible_name']);
        $this->assertSame(ReportStatus::Draft, $report->fresh()->status);
    }

    public function test_institutions_only_see_their_own_reports(): void
    {
        $mine = $this->headUser();
        $other = $this->headUser($this->institution(['name' => 'Дигар', 'head_name' => 'X', 'responsible_name' => 'Y']));
        $otherReport = $this->createReport($other);
        $myReport = $this->createReport($mine);

        $this->actingAs($mine)->get('/reports')->assertOk()->assertSee('ҶДММ «Санҷишӣ»')->assertDontSee('Дигар');
        $this->actingAs($mine)->get("/reports/{$otherReport->id}")->assertForbidden();
        $this->actingAs($mine)->get("/reports/{$otherReport->id}/print")->assertForbidden();

        $inspector = $this->userWithRole(Role::Inspector);
        $this->actingAs($inspector)->get('/reports')->assertSee('Дигар')->assertSee('ҶДММ «Санҷишӣ»');
        $this->actingAs($inspector)->get("/reports/{$myReport->id}")->assertOk();
    }

    public function test_supervisor_can_enter_a_paper_report_for_an_institution(): void
    {
        $institution = $this->institution();
        $inspector = $this->userWithRole(Role::Inspector);

        $this->actingAs($inspector)->post('/reports', ['form' => 'trade', 'year' => 2026, 'period' => 12])
            ->assertSessionHasErrors('institution_id');
        $this->actingAs($inspector)->post('/reports', ['form' => 'trade', 'year' => 2026, 'period' => 12, 'institution_id' => $institution->id])
            ->assertRedirect();
        $this->assertSame($institution->id, Report::first()->institution_id);
    }

    public function test_print_and_pdf_render_the_official_form(): void
    {
        $head = $this->headUser();
        $report = $this->createReport($head);
        Livewire::actingAs($head)->test(ReportEditor::class, ['report' => $report])
            ->call('addRow', 'narcotic')
            ->set('rows.0.substance_name', 'Морфин 1% 1 мл')->set('rows.0.dosage_form', 'ампула')
            ->set('rows.0.opening_qty', '20')->set('rows.0.received_qty', '50')->set('rows.0.used_qty', '35')
            ->call('save');

        $this->actingAs($head)->get("/reports/{$report->id}/print")->assertOk()
            ->assertSee('ОИД БА ИСТИФОДАБАРИИ МАВОДҲОИ ДОРУГИИ НАШЪАДОР', false)
            ->assertSee('БАРОИ СОЛИ 2026')
            ->assertSee('9 моҳ (январ – сентябр)')
            ->assertSee('ВОСИТАҲОИ НАШЪАДОР')
            ->assertSee('ПРЕКУРСОРҲО')
            ->assertSee('Мавлонзода А.Ҳ.')
            ->assertSee('Ҷой барои муҳр');

        $pdf = $this->actingAs($head)->get("/reports/{$report->id}/pdf");
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }
}
