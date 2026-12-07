@php
    use App\Enums\ReportForm;
    use App\Support\Num;
    $form = $report->form;
    $blank = fn ($v, $w = '14em') => filled($v) ? e($v) : '<span class="blank" style="width:'.$w.'"></span>';
@endphp
<!DOCTYPE html>
<html lang="tg">
<head>
    <meta charset="utf-8">
    <title>{{ $report->title() }} — {{ $report->institution_name }}</title>
    <style>
        @page { margin: 14mm 12mm; }
        * { box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', 'Times New Roman', serif; font-size: {{ $form === ReportForm::Usage ? '9pt' : '10pt' }}; color: #000; margin: 0; }
        .page { max-width: {{ $form === ReportForm::Usage ? '277mm' : '186mm' }}; margin: 0 auto; }
        .addressee { margin-left: 55%; margin-bottom: 10pt; }
        .addressee .name { text-align: right; font-weight: bold; margin-top: 2pt; }
        h1 { text-align: center; font-size: 12pt; margin: 6pt 0 2pt; }
        h2 { text-align: center; font-size: 10pt; margin: 0 0 8pt; font-weight: bold; }
        .line { margin: 3pt 0; }
        .under { border-bottom: 1px solid #000; display: inline-block; min-width: 60%; padding: 0 4pt; }
        .full { border-bottom: 1px solid #000; padding: 0 4pt; min-height: 13pt; text-align: center; }
        .hint { font-size: 7pt; text-align: center; color: #333; margin-bottom: 4pt; }
        .blank { display: inline-block; border-bottom: 1px solid #000; height: 10pt; }
        table.form-table { width: 100%; border-collapse: collapse; margin: 8pt 0 12pt; }
        .form-table th, .form-table td { border: 1px solid #000; padding: 2pt 3pt; vertical-align: top; }
        .form-table th { font-weight: bold; text-align: center; vertical-align: middle; }
        .form-table tr.nums td { text-align: center; font-size: 7pt; padding: 1pt; }
        .form-table tr.group td { font-weight: bold; text-align: center; }
        .form-table tr.empty td { height: 12pt; }
        .form-table .c-no { width: 4%; text-align: center; }
        .form-table th.c-name, .form-table td.c-name { width: {{ $form === ReportForm::Usage ? "22%" : "34%" }}; }
        .form-table td { line-height: 1.2; }
        .form-table .num { text-align: right; white-space: nowrap; }
        .sign { width: 100%; margin-top: 8pt; border-collapse: collapse; }
        .sign td { padding: 4pt 6pt 0; vertical-align: bottom; }
        .sign .val { border-bottom: 1px solid #000; text-align: center; height: 14pt; }
        .sign .cap { font-size: 7pt; text-align: center; padding-top: 0; vertical-align: top; }
        .stamp { border: 1px solid #000; width: 45mm; height: 25mm; text-align: center; padding-top: 9mm; margin-top: 8pt; font-size: 8pt; }
        .toolbar { font-family: system-ui, sans-serif; background: #f1f5f9; padding: 8px 12px; margin-bottom: 12px; display: flex; gap: 12px; align-items: center; }
        .toolbar a, .toolbar button { font-size: 14px; }
        .draft { font-family: system-ui, sans-serif; color: #b45309; font-size: 13px; }
        @media print { .toolbar { display: none; } }
    </style>
</head>
<body>
@unless ($pdf)
    <div class="toolbar">
        <button type="button" id="print-button">{{ __('Print') }}</button>
        <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">document.getElementById('print-button').addEventListener('click', () => window.print());</script>
        <a href="{{ route('reports.pdf', $report) }}">{{ __('Download PDF') }}</a>
        <a href="{{ route('reports.show', $report) }}">{{ __('Back') }}</a>
        @if ($report->isEditable())<span class="draft">{{ __('Not submitted yet') }}</span>@endif
    </div>
@endunless
<div class="page">
    @if ($form !== ReportForm::Destruction)
        <div class="addressee">
            <div>{{ config('nazorat.addressee.position') }}</div>
            <div class="name">{{ config('nazorat.addressee.name') }}</div>
        </div>
    @endif

    <h1>ҲИСОБОТ</h1>
    <h2>{{ $form->officialTitle() }} БАРОИ СОЛИ {{ $report->year }}</h2>

    <div class="line">Давра: <span class="under">{{ $report->period_months->formText() }}</span></div>
    <div class="full">{{ $report->institution_name }}</div>
    <div class="hint">(номи муассиса/идора/ташкилот)</div>
    <div class="line">Суроғаи электронӣ: {!! $blank($report->email, '60%') !!}</div>
    <div class="line">Суроғаи муассиса: {!! $blank(collect([$report->address, $report->phone ? 'тел. '.$report->phone : null, $report->fax ? 'факс '.$report->fax : null])->filter()->implode(', '), '60%') !!}</div>
    <div class="hint">(суроға, телефон, факс)</div>
    @if ($form === ReportForm::Usage)
        <div class="line">Иҷозатнома: № {!! $blank($report->license_number, '8em') !!}
            аз {!! $blank($report->license_from?->format('d.m.Y'), '6em') !!} сол
            то {!! $blank($report->license_to?->format('d.m.Y'), '6em') !!} сол.</div>
    @endif

    @include('reports.partials.table')

    <table class="sign">
        <tr>
            <td style="width:28%">Роҳбари муассиса</td>
            <td class="val" style="width:40%">{{ $report->head_name }}</td>
            <td style="width:4%"></td>
            <td class="val" style="width:28%"></td>
        </tr>
        <tr><td></td><td class="cap">(Ному насаб)</td><td></td><td class="cap">(имзо)</td></tr>
    </table>
    <table class="sign">
        <tr>
            <td style="width:28%">Шахси масъул оид ба ҳисобот</td>
            <td class="val" style="width:24%">{{ $report->responsible_position }}</td>
            <td class="val" style="width:24%">{{ $report->responsible_name }}</td>
            <td class="val" style="width:24%"></td>
        </tr>
        <tr><td></td><td class="cap">(вазифа)</td><td class="cap">(ному насаб)</td><td class="cap">(имзо)</td></tr>
    </table>
    <table class="sign">
        <tr>
            <td class="val" style="width:30%">{{ $report->responsible_phone }}</td>
            <td style="width:30%"></td>
            <td class="val" style="width:40%">{{ Num::tjDate($report->compiled_on) }}</td>
        </tr>
        <tr><td class="cap">(рақами телефон)</td><td></td><td class="cap">(санаи тартибдиҳӣ)</td></tr>
    </table>

    @if ($form === ReportForm::Usage)
        <div class="stamp">Ҷой барои муҳр</div>
    @endif
</div>
</body>
</html>
