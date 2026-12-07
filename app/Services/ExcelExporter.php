<?php

namespace App\Services;

use App\Enums\ReportForm;
use App\Enums\SubstanceCategory;
use App\Models\Report;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelExporter
{
    /** One report in the layout of the official form. */
    public function report(Report $report): StreamedResponse
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->setTitle(mb_substr($report->form->label(), 0, 31));

        $headers = $this->formHeaders($report->form);
        $title = 'ҲИСОБОТ '.$report->form->officialTitle().' БАРОИ СОЛИ '.$report->year;
        $meta = [
            ['Давра', $report->period_months->formText()],
            ['Муассиса', $report->institution_name],
            ['Суроғаи электронӣ', $report->email],
            ['Суроғаи муассиса', collect([$report->address, $report->phone, $report->fax])->filter()->implode(', ')],
        ];
        if ($report->form === ReportForm::Usage) {
            $meta[] = ['Иҷозатнома', trim('№ '.$report->license_number.' аз '.$report->license_from?->format('d.m.Y').' то '.$report->license_to?->format('d.m.Y'))];
        }

        $groups = $report->rowsByCategory()->map(fn ($rows) => $rows->values()->map(fn ($row, $n) => match ($report->form) {
            ReportForm::Usage => [$n + 1, $row->substance_name,
                $this->n($row->opening_qty), $row->dosage_form, $this->n($row->received_qty), $row->dosage_form,
                $this->n($row->used_qty), $row->dosage_form, $this->n($row->closing_qty), $row->dosage_form],
            ReportForm::Destruction => [$n + 1, $row->substance_name, $this->n($row->quantity), $row->dosage_form,
                $row->pure_amount !== null ? $this->n($row->pure_amount).' '.$row->pure_unit : '', $row->reason],
            ReportForm::Trade => [$n + 1, $row->substance_name, $this->n($row->quantity), $row->dosage_form,
                $row->pure_amount !== null ? $this->n($row->pure_amount).' '.$row->pure_unit : '', $row->from_country, $row->to_country],
        }));

        $this->writeGrouped($sheet, $title, $meta, $headers, $groups);

        $footer = $sheet->getHighestRow() + 2;
        $this->put($sheet, "A{$footer}", 'Роҳбари муассиса: '.$report->head_name);
        $this->put($sheet, 'A'.($footer + 1), 'Шахси масъул оид ба ҳисобот: '.trim($report->responsible_position.' '.$report->responsible_name).($report->responsible_phone ? ', тел. '.$report->responsible_phone : ''));
        $this->put($sheet, 'A'.($footer + 2), 'Санаи тартибдиҳӣ: '.$report->compiled_on?->format('d.m.Y'));

        return $this->download($book, sprintf('nazorat-%s-%d-%dm-%d.xlsx', $report->form->value, $report->year, $report->period_months->value, $report->institution_id));
    }

    /** Regional summary for one form and period. */
    public function summary(Collection $summary, ReportForm $form, string $title, array $meta): StreamedResponse
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('Ҷамъбаст');

        $headers = match ($form) {
            ReportForm::Usage => [['№', 'Номгӯй', 'Шакли маводи доругӣ', 'Шумораи муассисаҳо', 'Захира дар аввал', 'Воридот', 'Истифода гардида', 'Захира дар охир']],
            ReportForm::Destruction => [['№', 'Номгӯй', 'Шакли маводи доругӣ', 'Шумораи муассисаҳо', 'Миқдор', 'Моддаи холис']],
            ReportForm::Trade => [['№', 'Номгӯй', 'Шакли маводи доругӣ', 'Шумораи муассисаҳо', 'Миқдор', 'Моддаи холис', 'Аз кадом давлат', 'Ба кадом давлат']],
        };

        $groups = $summary->map(fn ($rows) => $rows->values()->map(fn ($r, $n) => array_merge(
            [$n + 1, $r->substance_name, $r->dosage_form, (int) $r->institutions],
            match ($form) {
                ReportForm::Usage => [$this->n($r->opening_qty), $this->n($r->received_qty), $this->n($r->used_qty), $this->n($r->closing_qty)],
                ReportForm::Destruction => [$this->n($r->quantity), $r->pure_amount !== null ? $this->n($r->pure_amount).' '.$r->pure_unit : ''],
                ReportForm::Trade => [$this->n($r->quantity), $r->pure_amount !== null ? $this->n($r->pure_amount).' '.$r->pure_unit : '', $r->from_country, $r->to_country],
            }
        )));

        $this->writeGrouped($sheet, $title, $meta, $headers, $groups);

        return $this->download($book, 'nazorat-summary.xlsx');
    }

    /** Submission tracker. */
    public function tracker(Collection $tracker, string $title, array $meta): StreamedResponse
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('Пешниҳод');

        $headers = [array_merge(['№', 'Муассиса', 'Навъ', 'Шаҳр / ноҳия'], array_map(fn (ReportForm $f) => $f->label(), ReportForm::cases()))];
        $rows = $tracker->values()->map(fn ($row, $n) => array_merge(
            [$n + 1, $row['institution']->displayName(), $row['institution']->type->label(), $row['institution']->district?->name],
            array_map(fn (ReportForm $f) => $row['reports'][$f->value]?->status->label() ?? __('Not started'), ReportForm::cases()),
        ));

        $this->writeGrouped($sheet, $title, $meta, $headers, collect(['' => $rows]));

        return $this->download($book, 'nazorat-tracker.xlsx');
    }

    private function formHeaders(ReportForm $form): array
    {
        return match ($form) {
            ReportForm::Usage => [
                ['№ р/т', 'Номгӯи маводи доругии нашъадор, психотропӣ, сахттаъсир, заҳрнок ва прекурсорҳо',
                    'Захира дар аввали давраи ҳисоботӣ', '', 'Воридот', '', 'Истифода гардида', '', 'Захира дар охири давраи ҳисоботӣ', ''],
                ['', '', 'Миқдор', 'Шакли маводи доругӣ', 'Миқдор', 'Шакли маводи доругӣ', 'Миқдор', 'Шакли маводи доругӣ', 'Миқдор', 'Шакли маводи доругӣ'],
            ],
            ReportForm::Destruction => [['№ р/т', 'Номгӯи маводи доругии нашъадор, моддаҳои психотропӣ, сахттаъсир, заҳрнок ва прекурсорҳо', 'Миқдор', 'Шакли маводи доругӣ', 'Моддаи холис', 'Сабаби нобудсозӣ']],
            ReportForm::Trade => [['№ р/т', 'Номгӯи маводи доругии нашъадор, моддаҳои психотропӣ, сахттаъсир, заҳрнок ва прекурсорҳо', 'Миқдор', 'Шакли маводи доругӣ', 'Моддаи холис', 'Аз кадом давлат', 'Ба кадом давлат']],
        };
    }

    /**
     * @param  array<int, array{0: string, 1: ?string}>  $meta
     * @param  array<int, array<int, string>>  $headers
     * @param  Collection<string, Collection<int, array>>  $groups  keyed by category value ('' = no group heading)
     */
    private function writeGrouped(Worksheet $sheet, string $title, array $meta, array $headers, Collection $groups): void
    {
        $cols = count($headers[0]);
        $last = Coordinate::stringFromColumnIndex($cols);

        $this->put($sheet, 'A1', $title);
        $sheet->mergeCells("A1:{$last}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A1')->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(48);

        $r = 3;
        foreach ($meta as [$label, $value]) {
            $this->put($sheet, "A{$r}", $label);
            $this->put($sheet, "C{$r}", (string) $value);
            $sheet->getStyle("A{$r}")->getFont()->setBold(true);
            $r++;
        }
        $r++;

        $headerStart = $r;
        foreach ($headers as $headerRow) {
            foreach ($headerRow as $c => $text) {
                $this->put($sheet, Coordinate::stringFromColumnIndex($c + 1).$r, $text);
            }
            $r++;
        }
        // Two-level header (Usage form): merge the group titles and the first two columns.
        if (count($headers) === 2) {
            foreach ([[1, 1], [2, 2]] as [$c]) {
                $col = Coordinate::stringFromColumnIndex($c);
                $sheet->mergeCells("{$col}{$headerStart}:{$col}".($headerStart + 1));
            }
            for ($c = 3; $c <= $cols; $c += 2) {
                $sheet->mergeCells(Coordinate::stringFromColumnIndex($c).$headerStart.':'.Coordinate::stringFromColumnIndex($c + 1).$headerStart);
            }
        }
        $headerEnd = $r - 1;
        $sheet->getStyle("A{$headerStart}:{$last}{$headerEnd}")->applyFromArray([
            'font' => ['bold' => true],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'F1F5F9']],
        ]);

        foreach ($groups as $category => $rows) {
            if ($category !== '') {
                $this->put($sheet, "A{$r}", SubstanceCategory::from($category)->formHeading());
                $sheet->mergeCells("A{$r}:{$last}{$r}");
                $sheet->getStyle("A{$r}")->getFont()->setBold(true);
                $sheet->getStyle("A{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $r++;
            }
            foreach ($rows as $row) {
                foreach (array_values($row) as $c => $value) {
                    $this->put($sheet, Coordinate::stringFromColumnIndex($c + 1).$r, $value);
                }
                $r++;
            }
        }

        $sheet->getStyle("A{$headerStart}:{$last}".($r - 1))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle("A{$headerStart}:{$last}".($r - 1))->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);
        $sheet->getColumnDimension('A')->setWidth(6);
        $sheet->getColumnDimension('B')->setWidth(42);
        for ($c = 3; $c <= $cols; $c++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setWidth(16);
        }
        $sheet->freezePane('A'.($headerEnd + 1));
    }

    /**
     * Write a cell with an explicit type. Text typed by institutions is never interpreted as a
     * formula (a name such as "=HYPERLINK(...)" stays plain text).
     */
    private function put(Worksheet $sheet, string $cell, mixed $value): void
    {
        if ($value === null || $value === '') {
            return;
        }
        if (is_int($value) || is_float($value)) {
            $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_NUMERIC);

            return;
        }
        $sheet->setCellValueExplicit($cell, (string) $value, DataType::TYPE_STRING);
    }

    private function n(mixed $value): float|string
    {
        return $value === null ? '' : (float) $value;
    }

    private function download(Spreadsheet $book, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
