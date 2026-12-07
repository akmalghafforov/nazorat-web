<?php

namespace Tests\Feature;

use App\Enums\ReportForm;
use App\Enums\ReportPeriod;
use App\Enums\Role;
use App\Models\Institution;
use App\Models\Operation;
use App\Models\Substance;
use App\Services\JournalService;
use App\Services\ReportService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class JournalTest extends NazoratTestCase
{
    private Institution $pharmacy;

    private $operator;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->pharmacy = $this->institution(['type' => 'retail_pharmacy']);
        $this->operator = $this->userWithRole(Role::InstitutionOperator, $this->pharmacy);
    }

    private function op(array $data)
    {
        return $this->actingAs($this->operator)->post('/journal', $data + [
            'category' => 'narcotic', 'substance_name' => 'Морфин 1% 1 мл', 'dosage_form' => 'ампула', 'unit' => 'ампула',
        ]);
    }

    public function test_receipt_and_dispense_with_prescription_update_stock(): void
    {
        $this->op(['type' => 'receipt', 'operation_date' => '2026-02-01', 'quantity' => 10, 'counterparty' => 'ҶДММ «Яклухт»'])
            ->assertRedirect('/journal')->assertSessionHasNoErrors();

        // A retail pharmacy must attach the prescription.
        $this->op(['type' => 'dispense', 'operation_date' => '2026-02-02', 'quantity' => 2, 'patient_code' => 'P-1',
            'prescription_no' => 'R-55', 'prescriber' => 'Беморхонаи №1'])->assertSessionHasErrors('attachment');

        $this->op(['type' => 'dispense', 'operation_date' => '2026-02-02', 'quantity' => 2, 'patient_code' => 'P-1',
            'prescription_no' => 'R-55', 'prescriber' => 'Беморхонаи №1',
            'attachment' => UploadedFile::fake()->create('rx.pdf', 200, 'application/pdf')])->assertSessionHasNoErrors();

        $stock = app(JournalService::class)->stock($this->pharmacy);
        $this->assertEquals(8, (float) $stock->first()->balance);

        $op = Operation::where('type', 'dispense')->first();
        Storage::disk('local')->assertExists($op->attachment_path);
        $this->actingAs($this->operator)->get("/journal/{$op->id}/attachment")->assertOk();
        $other = $this->userWithRole(Role::InstitutionOperator, $this->institution(['name' => 'Дигар']));
        $this->actingAs($other)->get("/journal/{$op->id}/attachment")->assertForbidden();
    }

    public function test_attachment_type_and_size_are_checked(): void
    {
        $this->op(['type' => 'receipt', 'operation_date' => '2026-02-01', 'quantity' => 10, 'counterparty' => 'X']);
        $base = ['type' => 'dispense', 'operation_date' => '2026-02-02', 'quantity' => 1, 'patient_code' => 'P', 'prescription_no' => 'R', 'prescriber' => 'B'];

        $this->op($base + ['attachment' => UploadedFile::fake()->create('rx.exe', 10)])->assertSessionHasErrors('attachment');
        $this->op($base + ['attachment' => UploadedFile::fake()->create('rx.pdf', 4000, 'application/pdf')])->assertSessionHasErrors('attachment');
    }

    public function test_stock_cannot_go_negative_now_or_later(): void
    {
        $this->op(['type' => 'receipt', 'operation_date' => '2026-03-01', 'quantity' => 5, 'counterparty' => 'X']);

        // More than in stock.
        $this->op(['type' => 'destruction', 'operation_date' => '2026-03-02', 'quantity' => 6, 'reason' => 'Мӯҳлат', 'pure_amount' => 1, 'pure_unit' => 'г'])
            ->assertSessionHasErrors('quantity');
        // Before the receipt.
        $this->op(['type' => 'destruction', 'operation_date' => '2026-02-28', 'quantity' => 1, 'reason' => 'Мӯҳлат', 'pure_amount' => 1, 'pure_unit' => 'г'])
            ->assertSessionHasErrors('quantity');

        $this->op(['type' => 'destruction', 'operation_date' => '2026-03-05', 'quantity' => 5, 'reason' => 'Мӯҳлат', 'pure_amount' => 1, 'pure_unit' => 'г'])
            ->assertSessionHasNoErrors();

        // Cancelling the receipt would leave the destruction uncovered.
        $receipt = Operation::where('type', 'receipt')->first();
        $this->actingAs($this->operator)->post("/journal/{$receipt->id}/cancel", ['cancel_reason' => 'Хато'])
            ->assertSessionHasErrors('quantity');
        $this->assertNull($receipt->fresh()->cancelled_at);
    }

    public function test_cancelled_entries_are_kept_and_excluded(): void
    {
        $this->op(['type' => 'receipt', 'operation_date' => '2026-03-01', 'quantity' => 5, 'counterparty' => 'X']);
        $receipt = Operation::first();

        $this->actingAs($this->operator)->post("/journal/{$receipt->id}/cancel", ['cancel_reason' => 'Такрор'])->assertSessionHasNoErrors();

        $this->assertNotNull($receipt->fresh()->cancelled_at);
        $this->assertSame(1, Operation::count());
        $this->assertEquals(0, app(JournalService::class)->stock($this->pharmacy)->sum('balance'));
    }

    public function test_opening_balance_only_on_first_of_january_before_other_movements(): void
    {
        $this->op(['type' => 'opening_balance', 'operation_date' => '2026-02-01', 'quantity' => 3])->assertSessionHasErrors('operation_date');
        $this->op(['type' => 'opening_balance', 'operation_date' => '2026-01-01', 'quantity' => 3])->assertSessionHasNoErrors();
        $this->op(['type' => 'opening_balance', 'operation_date' => '2026-01-01', 'quantity' => 3])->assertSessionHasErrors('type');
    }

    public function test_supervisors_read_but_do_not_write_the_journal(): void
    {
        $inspector = $this->userWithRole(Role::Inspector);
        $this->actingAs($inspector)->get("/journal?institution={$this->pharmacy->id}")->assertOk();
        $this->actingAs($inspector)->get("/stock?institution={$this->pharmacy->id}")->assertOk();
        $this->actingAs($inspector)->get('/journal/create')->assertForbidden();
        $this->actingAs($this->userWithRole(Role::SuperAdmin))->get('/journal/create')->assertForbidden();
    }

    public function test_catalogue_item_fills_name_and_pure_substance(): void
    {
        $s = Substance::create(['name' => 'Морфин', 'category' => 'narcotic', 'dosage_form' => 'ампула', 'strength' => '1% 1 мл',
            'unit' => 'ампула', 'pure_per_unit' => 10, 'pure_unit' => 'мг']);

        $this->actingAs($this->operator)->post('/journal', ['type' => 'receipt', 'operation_date' => '2026-03-01',
            'substance_id' => $s->id, 'quantity' => 4, 'counterparty' => 'X'])->assertSessionHasNoErrors();

        $op = Operation::first();
        $this->assertSame('Морфин 1% 1 мл', $op->substance_name);
        $this->assertSame('s:'.$s->id, $op->item_key);
        $this->assertEquals(40, (float) $op->pure_amount);
    }

    public function test_report_forms_are_filled_from_the_journal(): void
    {
        $this->pharmacy->update(['type' => 'public_medical']); // a hospital: no prescription upload needed
        $this->operator->unsetRelation('institution');
        $j = fn ($d) => $this->op($d)->assertSessionHasNoErrors();
        // Previous year: 10 received, 3 dispensed => 7 carried into 2026.
        $j(['type' => 'receipt', 'operation_date' => '2025-06-01', 'quantity' => 10, 'counterparty' => 'X']);
        $j(['type' => 'dispense', 'operation_date' => '2025-07-01', 'quantity' => 3, 'patient_code' => 'P']);
        // 2026, first nine months.
        $j(['type' => 'receipt', 'operation_date' => '2026-02-01', 'quantity' => 20, 'counterparty' => 'X']);
        $j(['type' => 'import', 'operation_date' => '2026-03-01', 'quantity' => 5, 'country' => 'Ҳиндустон', 'pure_amount' => 50, 'pure_unit' => 'мг']);
        $j(['type' => 'dispense', 'operation_date' => '2026-04-01', 'quantity' => 6, 'patient_code' => 'P']);
        $j(['type' => 'prescription_issued', 'operation_date' => '2026-04-01', 'quantity' => 1, 'patient_code' => 'P', 'prescription_no' => 'R']);
        $j(['type' => 'destruction', 'operation_date' => '2026-05-01', 'quantity' => 2, 'reason' => 'Мӯҳлат гузашт', 'pure_amount' => 20, 'pure_unit' => 'мг']);
        $j(['type' => 'export', 'operation_date' => '2026-06-01', 'quantity' => 1, 'country' => 'Ӯзбекистон', 'pure_amount' => 10, 'pure_unit' => 'мг']);
        // After the period: ignored.
        $j(['type' => 'receipt', 'operation_date' => '2026-10-15', 'quantity' => 100, 'counterparty' => 'X']);

        $service = app(ReportService::class);
        $make = fn (ReportForm $f) => $service->create($this->pharmacy, $f, 2026, ReportPeriod::M9, $this->operator);

        $usage = $make(ReportForm::Usage);
        $this->actingAs($this->operator)->post("/reports/{$usage->id}/fill-from-journal")->assertRedirect("/reports/{$usage->id}/edit");
        $row = $usage->rows()->first();
        $this->assertEquals(7, (float) $row->opening_qty);
        $this->assertEquals(25, (float) $row->received_qty);
        $this->assertEquals(9, (float) $row->used_qty);
        $this->assertEquals(23, (float) $row->closing_qty);

        $destruction = $make(ReportForm::Destruction);
        $this->actingAs($this->operator)->post("/reports/{$destruction->id}/fill-from-journal");
        $this->assertEquals(2, (float) $destruction->rows()->first()->quantity);
        $this->assertSame('Мӯҳлат гузашт', $destruction->rows()->first()->reason);

        $trade = $make(ReportForm::Trade);
        $this->actingAs($this->operator)->post("/reports/{$trade->id}/fill-from-journal");
        $rows = $trade->rows()->get()->keyBy('from_country');
        $this->assertCount(2, $rows);
        $this->assertSame('Тоҷикистон', $rows['Ҳиндустон']->to_country);
        $this->assertSame('Ӯзбекистон', $rows['Тоҷикистон']->to_country);
    }
}
