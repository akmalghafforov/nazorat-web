{{-- Report table exactly as on the official form. Used by the web view and the print/PDF view. --}}
@php
    use App\Enums\ReportForm;
    use App\Support\Num;
    $form = $report->form;
    $cols = match ($form) { ReportForm::Usage => 10, ReportForm::Destruction => 6, ReportForm::Trade => 7 };
@endphp
<table class="form-table">
    <thead>
        @if ($form === ReportForm::Usage)
            <tr>
                <th rowspan="2" class="c-no">№ р/т</th>
                <th rowspan="2" class="c-name">Номгӯи маводи доругии нашъадор, психотропӣ, сахттаъсир, заҳрнок ва прекурсорҳо</th>
                <th colspan="2">Захира дар аввали давраи ҳисоботӣ</th>
                <th colspan="2">Воридот</th>
                <th colspan="2">Истифода гардида</th>
                <th colspan="2">Захира дар охири давраи ҳисоботӣ</th>
            </tr>
            <tr>
                @for ($k = 0; $k < 4; $k++)
                    <th class="c-qty">Миқдор</th><th class="c-form">Шакли маводи доругӣ</th>
                @endfor
            </tr>
        @else
            <tr>
                <th class="c-no">№ р/т</th>
                <th class="c-name">Номгӯи маводи доругии нашъадор, моддаҳои психотропӣ, сахттаъсир, заҳрнок ва прекурсорҳо</th>
                <th class="c-qty">Миқдор</th>
                <th class="c-form">Шакли маводи доругӣ</th>
                <th class="c-qty">Моддаи холис</th>
                @if ($form === ReportForm::Destruction)
                    <th>Сабаби нобудсозӣ</th>
                @else
                    <th>Аз кадом давлат</th>
                    <th>Ба кадом давлат</th>
                @endif
            </tr>
        @endif
        <tr class="nums">@for ($k = 1; $k <= $cols; $k++)<td>{{ $k }}</td>@endfor</tr>
    </thead>
    <tbody>
        @foreach ($report->rowsByCategory() as $category => $rows)
            <tr class="group"><td colspan="{{ $cols }}">{{ App\Enums\SubstanceCategory::from($category)->formHeading() }}</td></tr>
            @forelse ($rows as $n => $row)
                <tr>
                    <td class="c-no">{{ $n + 1 }}</td>
                    <td class="c-name">{{ $row->substance_name }}</td>
                    @if ($form === ReportForm::Usage)
                        @foreach (['opening_qty', 'received_qty', 'used_qty', 'closing_qty'] as $f)
                            <td class="num">{{ Num::fmt($row->{$f}) }}</td><td>{{ $row->dosage_form }}</td>
                        @endforeach
                    @else
                        <td class="num">{{ Num::fmt($row->quantity) }}</td>
                        <td>{{ $row->dosage_form }}</td>
                        <td class="num">{{ $row->pure_amount !== null ? Num::fmt($row->pure_amount).' '.$row->pure_unit : '' }}</td>
                        @if ($form === ReportForm::Destruction)
                            <td>{{ $row->reason }}</td>
                        @else
                            <td>{{ $row->from_country }}</td>
                            <td>{{ $row->to_country }}</td>
                        @endif
                    @endif
                </tr>
            @empty
                <tr class="empty"><td class="c-no">—</td>@for ($k = 2; $k <= $cols; $k++)<td></td>@endfor</tr>
            @endforelse
        @endforeach
    </tbody>
</table>
