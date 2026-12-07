<?php

namespace Tests\Feature;

use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Livewire\InstitutionTable;
use App\Livewire\ReportEditor;
use App\Models\Operation;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;

/** Regression tests for the issues found in the December 2026 security review. */
class SecurityRegressionTest extends NazoratTestCase
{
    private function draft(User $user): Report
    {
        $this->actingAs($user)->post('/reports', ['form' => 'destruction', 'year' => 2026, 'period' => 12])->assertRedirect();

        return Report::where('institution_id', $user->institution_id)->firstOrFail();
    }

    public function test_report_editor_ignores_protected_header_fields(): void
    {
        $own = $this->institution();
        $other = $this->institution(['name' => 'Дигар']);
        $operator = $this->userWithRole(Role::InstitutionOperator, $own);
        $report = $this->draft($operator);

        Livewire::actingAs($operator)->test(ReportEditor::class, ['report' => $report])
            ->set('header.status', 'accepted')
            ->set('header.institution_id', $other->id)
            ->set('header.institution_name', 'Spoofed')
            ->set('header.reviewed_by', $operator->id)
            ->set('header.created_by', 999)
            ->set('header.head_name', 'Роҳбар')
            ->call('save')
            ->assertHasNoErrors();

        $report->refresh();
        $this->assertSame(ReportStatus::Draft, $report->status);
        $this->assertSame($own->id, $report->institution_id);
        $this->assertNotSame('Spoofed', $report->institution_name);
        $this->assertNull($report->reviewed_by);
        $this->assertSame($operator->id, $report->created_by);
        $this->assertSame('Роҳбар', $report->head_name);
    }

    public function test_excel_export_writes_formulas_as_plain_text(): void
    {
        $head = $this->userWithRole(Role::InstitutionHead, $this->institution(['head_name' => '=1+2']));
        $report = $this->draft($head);

        Livewire::actingAs($head)->test(ReportEditor::class, ['report' => $report])
            ->call('addRow', 'narcotic')
            ->set('rows.0.substance_name', '=HYPERLINK("http://example.com","x")')
            ->set('rows.0.dosage_form', 'ампула')
            ->set('rows.0.quantity', '1')
            ->set('rows.0.reason', '+cmd')
            ->call('save')
            ->assertHasNoErrors();

        $content = $this->actingAs($head)->get("/reports/{$report->id}/xlsx")->assertOk()->streamedContent();
        $file = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($file, $content);
        $sheet = IOFactory::load($file)->getActiveSheet();
        unlink($file);

        $found = 0;
        foreach ($sheet->getRowIterator() as $row) {
            foreach ($row->getCellIterator() as $cell) {
                $this->assertNotSame(DataType::TYPE_FORMULA, $cell->getDataType(), "Cell {$cell->getCoordinate()} is a formula");
                if (str_starts_with((string) $cell->getValue(), '=HYPERLINK')) {
                    $found++;
                }
            }
        }
        $this->assertSame(1, $found);
    }

    public function test_staff_of_a_deactivated_institution_cannot_write(): void
    {
        $institution = $this->institution(['type' => 'public_medical']);
        $operator = $this->userWithRole(Role::InstitutionOperator, $institution);
        $report = $this->draft($operator);
        $institution->update(['is_active' => false]);
        $operator = $operator->fresh();

        $this->actingAs($operator)->post('/journal', [
            'type' => 'receipt', 'operation_date' => '2026-02-01', 'quantity' => 1, 'counterparty' => 'X',
            'category' => 'narcotic', 'substance_name' => 'Морфин', 'dosage_form' => 'ампула',
        ])->assertForbidden();
        $this->actingAs($operator)->post('/reports', ['form' => 'usage', 'year' => 2026, 'period' => 12])->assertForbidden();
        $this->actingAs($operator)->get("/reports/{$report->id}/edit")->assertForbidden();
        $this->actingAs($operator)->get("/reports/{$report->id}")->assertOk();

        // A supervisor cannot start a report for it either.
        $this->actingAs($this->userWithRole(Role::Inspector))
            ->post('/reports', ['form' => 'usage', 'year' => 2026, 'period' => 12, 'institution_id' => $institution->id])
            ->assertSessionHasErrors('institution_id');
    }

    public function test_inspector_cannot_accept_a_report_they_submitted(): void
    {
        $institution = $this->institution();
        $inspector = $this->userWithRole(Role::Inspector);
        $this->actingAs($inspector)->post('/reports', ['form' => 'usage', 'year' => 2026, 'period' => 12, 'institution_id' => $institution->id]);
        $report = Report::firstOrFail();
        $report->forceFill(['status' => ReportStatus::Submitted, 'submitted_by' => $inspector->id, 'submitted_at' => now()])->save();

        $this->actingAs($inspector)->post("/reports/{$report->id}/accept")->assertForbidden();
        $this->actingAs($this->userWithRole(Role::Inspector))->post("/reports/{$report->id}/accept")->assertRedirect();
        $this->assertSame(ReportStatus::Accepted, $report->fresh()->status);
    }

    public function test_password_change_invalidates_remember_me_tokens(): void
    {
        $user = $this->userWithRole(Role::InstitutionHead, $this->institution(), [
            'password' => 'OldPassword123', 'remember_token' => 'old-token',
        ]);

        $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'OldPassword123', 'password' => 'NewPassword456', 'password_confirmation' => 'NewPassword456',
        ])->assertSessionHasNoErrors();

        $this->assertNotSame('old-token', $user->fresh()->remember_token);
    }

    public function test_login_is_limited_per_account_across_addresses(): void
    {
        $user = $this->userWithRole(Role::Inspector, null, ['password' => 'RightPassword123']);

        foreach (range(1, 10) as $i) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$i}"])
                ->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])
            ->post('/login', ['email' => $user->email, 'password' => 'RightPassword123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_institution_table_rejects_bad_filters_and_non_supervisors(): void
    {
        Livewire::actingAs($this->userWithRole(Role::Inspector))
            ->test(InstitutionTable::class)
            ->set('district', 'abc')
            ->set('type', 'nonsense')
            ->assertOk()
            ->assertSet('district', '')
            ->assertSet('type', '');

        Livewire::actingAs($this->userWithRole(Role::InstitutionHead, $this->institution()))
            ->test(InstitutionTable::class)
            ->assertForbidden();
    }

    public function test_out_of_range_numbers_are_validation_errors_not_crashes(): void
    {
        $inspector = $this->userWithRole(Role::Inspector);
        $this->actingAs($inspector)->get('/reports?year=99999999999')->assertSessionHasErrors('year');
        $this->actingAs($inspector)->get('/summary?district=99999999999')->assertSessionHasErrors('district');

        $operator = $this->userWithRole(Role::InstitutionOperator, $this->institution(['type' => 'public_medical']));
        $this->actingAs($operator)->post('/journal', [
            'type' => 'destruction', 'operation_date' => '2026-02-01', 'quantity' => 1, 'reason' => 'X',
            'pure_amount' => '1e15', 'pure_unit' => 'г',
            'category' => 'narcotic', 'substance_name' => 'Морфин', 'dosage_form' => 'ампула',
        ])->assertSessionHasErrors('pure_amount');
    }

    public function test_prescription_photos_are_reencoded(): void
    {
        Storage::fake('local');
        $operator = $this->userWithRole(Role::InstitutionOperator, $this->institution(['type' => 'retail_pharmacy']));
        $post = fn (array $data) => $this->actingAs($operator)->post('/journal', $data + [
            'category' => 'narcotic', 'substance_name' => 'Морфин', 'dosage_form' => 'ампула', 'operation_date' => '2026-02-02',
        ]);
        $post(['type' => 'receipt', 'operation_date' => '2026-02-01', 'quantity' => 5, 'counterparty' => 'X']);

        $photo = UploadedFile::fake()->image('rx.jpg', 400, 300);
        $post(['type' => 'dispense', 'quantity' => 1, 'patient_code' => 'P', 'prescription_no' => 'R', 'prescriber' => 'D',
            'attachment' => $photo])->assertSessionHasNoErrors();

        $operation = Operation::where('type', 'dispense')->firstOrFail();
        $this->assertSame('rx.jpg', $operation->attachment_name);
        $stored = Storage::disk('local')->get($operation->attachment_path);
        $this->assertNotSame(file_get_contents($photo->getRealPath()), $stored);
        $this->assertSame([400, 300], array_slice(getimagesizefromstring($stored), 0, 2));
    }

    public function test_pages_carry_a_content_security_policy_and_are_not_cached(): void
    {
        $response = $this->get('/login');

        $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }
}
