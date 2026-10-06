<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Keseluruhan Borang Soal Selidik</title>
    {{--
        Lecturer's own evaluation report (Lecturer\SubjectScore) — fits on ONE A4 portrait page.

        Page box: A4 (210 x 297mm) minus Browsershot's 10mm margins (ReportPdf::render)
        = 190 x 277mm printable. .page is pinned to that width so the fit-to-page
        script below measures the same layout Chromium prints.

        Used by every single-lecturer export — the lecturer's own SubjectScore,
        the faculty and department detail screens, Admin\ViewReport, and the
        per-row download on the admin report list. The list exports are a
        different report and use pdf.faculty-report-list.
    --}}
    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; font-size: 8.5pt; color: #000; -webkit-print-color-adjust: exact; print-color-adjust: exact; }

        .page { width: 190mm; }

        .title { text-align: center; font-weight: bold; font-size: 10.5pt; line-height: 1.25; }
        .subtitle { text-align: center; font-weight: bold; font-size: 9.5pt; margin: 1px 0 6px; }
        .section-head { font-weight: bold; font-size: 8.5pt; margin: 7px 0 3px; }
        .note { font-weight: normal; font-style: italic; font-size: 7.5pt; }

        /* ---- A. Butiran ---- */
        table.info { width: 100%; border-collapse: separate; border-spacing: 0 2px; table-layout: fixed; }
        table.info td { padding: 1px 4px; vertical-align: top; line-height: 1.2; }
        .colon { padding: 1px 0 !important; text-align: center; }
        .value { background: #fce4d6; border: 1px solid #999; }

        /* ---- B. Penilaian ---- */
        table.eval { width: 100%; border-collapse: collapse; table-layout: fixed; }
        table.eval th, table.eval td { border: 1px solid #000; padding: 2px 5px; line-height: 1.2; }
        table.eval th { background: #e8e8e8; text-align: center; font-size: 7.5pt; }
        .bahagian { width: 17%; font-weight: bold; vertical-align: middle; text-align: center; font-size: 7pt; }
        .no { width: 5%; text-align: center; }
        .aspek { font-size: 7.5pt; }
        .purata { width: 11%; text-align: center; font-weight: bold; }
        tr.total th { background: #d9d9d9; font-size: 8pt; }

        .petunjuk { border: 1px solid #bbb; background: #fafafa; padding: 3px 6px; margin-top: 4px; font-size: 6.8pt; line-height: 1.35; }
        .petunjuk b { font-weight: bold; }

        /* ---- C. Graf ---- */
        .chart-wrap { border: 1px solid #ccc; padding: 4px 8px 3px; margin-top: 6px; }
        .chart-title { text-align: center; font-size: 7.5pt; font-weight: bold; color: #4472c4; margin-bottom: 2px; }
        .chart-body { display: flex; }

        /* 10px headroom above the plot so a 5.00 value label has somewhere to sit */
        .y-title {
            writing-mode: vertical-rl; transform: rotate(180deg);
            font-size: 6.5pt; padding-right: 2px;
            display: flex; align-items: center; justify-content: center;
            height: 105px; margin-top: 10px; margin-bottom: 12px;
        }
        .y-labels { position: relative; width: 24px; height: 105px; margin-top: 10px; margin-bottom: 12px; }
        .y-labels span { position: absolute; right: 3px; font-size: 6.5pt; line-height: 1; transform: translateY(-50%); }

        .plot {
            flex: 1; position: relative; height: 105px;
            margin-top: 10px; margin-bottom: 12px;
            border-left: 1px solid #999; border-bottom: 1px solid #999;
        }
        .gridline { position: absolute; left: 0; right: 0; border-top: 1px solid #e2e2e2; }

        .bars { position: absolute; inset: 0; display: flex; gap: 6px; padding: 0 6px; }
        .bar-col { flex: 1; position: relative; }
        .bar { position: absolute; left: 12%; right: 12%; bottom: 0; background: #4472c4; }
        .bar-val { position: absolute; left: -4px; right: -4px; text-align: center; font-size: 6pt; line-height: 1; }
        .bar-lbl { position: absolute; left: 0; right: 0; bottom: -11px; text-align: center; font-size: 6.5pt; color: #4472c4; }
        .legend { display: flex; align-items: center; justify-content: center; gap: 4px; font-size: 6.5pt; }
        .swatch { width: 9px; height: 7px; background: #4472c4; display: inline-block; }

        /* ---- D. Kesimpulan ---- */
        .kesimpulan { border: 1px solid #000; padding: 5px 8px; font-size: 8.5pt; }
        .kesimpulan b { font-size: 10pt; }

        .sign-wrap { display: flex; gap: 12px; margin-top: 8px; }
        .sign-box { flex: 1; border: 1px solid #000; padding: 5px 8px; font-size: 7.5pt; line-height: 1.45; }
        .sign-line { height: 26px; }
        .approval { margin-top: 4px; font-size: 6.3pt; line-height: 1.35; color: #222; }

        .page, .chart-wrap, .sign-wrap, table.eval tr { page-break-inside: avoid; break-inside: avoid; }
    </style>
</head>
<body>
<div class="page" id="page">

<div class="title">LAPORAN KESELURUHAN BORANG SOAL SELIDIK PENGAJARAN DAN PEMBELAJARAN</div>
<div class="subtitle">{{ strtoupper($facultyName ?? '') }}</div>

{{-- ============ A. BUTIRAN PENGAJARAN ============ --}}
<div class="section-head">A. Butiran Pengajaran</div>
<table class="info">
    <colgroup>
        <col style="width: 18%"><col style="width: 2%"><col style="width: 30%">
        <col style="width: 20%"><col style="width: 2%"><col style="width: 28%">
    </colgroup>
    <tr>
        <td class="label">Nama Pensyarah</td><td class="colon">:</td>
        <td class="value" colspan="4">{{ $lecturername }}</td>
    </tr>
    <tr>
        <td class="label">Kod &amp; Nama Kursus</td><td class="colon">:</td>
        <td class="value" colspan="4">{{ $subjectInfo->course_code ?? '' }} {{ $subjectInfo->course_name ?? '' }}</td>
    </tr>
    <tr>
        <td class="label">Sesi Akademik</td><td class="colon">:</td>
        <td class="value">SESI {{ $semesterInfo->term ?? '' }}</td>
        <td class="label">Tahun Akademik</td><td class="colon">:</td>
        <td class="value">{{ $semesterInfo->academic_year ?? '' }}</td>
    </tr>
    <tr>
        <td class="label">Jam Kredit</td><td class="colon">:</td>
        <td class="value">{{ $creditHours ?? '—' }}</td>
        <td class="label">Jam Pertemuan Seminggu</td><td class="colon">:</td>
        <td class="value">{{ $contactHoursPerWeek ?? '—' }}</td>
    </tr>
    <tr>
        <td class="label">Tempoh Pelaksanaan P&amp;P</td><td class="colon">:</td>
        <td class="value">
            @if ($semesterInfo?->pdp_start_date)
                {{ \Carbon\Carbon::parse($semesterInfo->pdp_start_date)->format('d/m/Y') }} –
                {{ \Carbon\Carbon::parse($semesterInfo->pdp_end_date)->format('d/m/Y') }}
            @else
                —
            @endif
        </td>
        <td class="label">Tarikh Soal Selidik</td><td class="colon">:</td>
        <td class="value">{{ $surveyDate ?? '—' }}</td>
    </tr>
    <tr>
        <td class="label">Jumlah Pelajar</td><td class="colon">:</td>
        <td class="value">{{ $overallStats['enrolled_students'] ?? 0 }} Orang</td>
        <td class="label">Bilangan Responden</td><td class="colon">:</td>
        <td class="value">{{ $overallStats['total_students'] ?? 0 }} Orang</td>
    </tr>
</table>

{{-- ============ B. PENILAIAN ============ --}}
<div class="section-head">
    B. Penilaian
    <span class="note">– Pendapat pelajar terhadap mata pelajaran ini mengikut aspek penilaian yang diberikan:</span>
</div>

<table class="eval">
    <thead>
        <tr>
            <th class="bahagian">Bahagian</th>
            <th class="no">Bil</th>
            <th>Aspek Penilaian</th>
            <th class="purata">Markah Purata</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($sectionRows as $section)
            @foreach ($section['questions'] as $i => $q)
                <tr>
                    @if ($i === 0)
                        <td class="bahagian" rowspan="{{ count($section['questions']) }}">{{ $section['label'] }}</td>
                    @endif
                    <td class="no">{{ $i + 1 }}</td>
                    <td class="aspek">{{ $q['text'] }}</td>
                    <td class="purata">{{ number_format($q['avg'], 2) }}</td>
                </tr>
            @endforeach
        @endforeach
        <tr class="total">
            <th colspan="3">JUMLAH PURATA MARKAH KESELURUHAN</th>
            <th class="purata">{{ number_format($overallStats['total_score'] ?? 0, 2) }}</th>
        </tr>
    </tbody>
</table>

<div class="petunjuk">
    <div><b>Petunjuk Skala / Markah:</b> 1 = Sangat Tidak Bersetuju. 2 = Tidak Bersetuju. 3 = Kurang Pasti. 4 = Bersetuju. 5 = Sangat Bersetuju.</div>
    <div><b>Petunjuk Indeks Prestasi:</b> 1 - 12 = Tidak Memenuhi Piawaian. 13 - 24 = Sederhana. 25 - 36 = Baik. 37 - 48 = Amat Baik. 49 - 60 = Cemerlang.</div>
</div>

{{-- ============ C. ANALISIS GRAF ============ --}}
<div class="section-head">C. Analisis Graf</div>
<div class="chart-wrap">
    <div class="chart-title">
        Markah Purata Pengajaran dan Pembelajaran (P&amp;P) yang dilaksanakan oleh Pensyarah
    </div>

    <div class="chart-body">
        <div class="y-title">Purata</div>

        <div class="y-labels">
            @foreach ([5, 4, 3, 2, 1, 0] as $v)
                <span style="top: {{ (1 - $v / 5) * 100 }}%;">{{ number_format($v, 2) }}</span>
            @endforeach
        </div>

        <div class="plot">
            @foreach ([0, 20, 40, 60, 80] as $pct)
                <div class="gridline" style="top: {{ $pct }}%;"></div>
            @endforeach

            <div class="bars">
                @foreach ($chartBars as $bar)
                    @php $h = max(0, min(100, ($bar['avg'] / 5) * 100)); @endphp
                    <div class="bar-col">
                        <div class="bar-val" style="bottom: calc({{ $h }}% + 2px);">{{ number_format($bar['avg'], 2) }}</div>
                        <div class="bar" style="height: {{ $h }}%;"></div>
                        <div class="bar-lbl">{{ $bar['label'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="legend">
        <span class="swatch"></span> Markah Purata
    </div>
</div>

{{-- ============ D. KESIMPULAN ============ --}}
<div class="section-head">D. Kesimpulan Analisis Soal Selidik Pengajaran dan Pembelajaran</div>
<div class="kesimpulan">
    Berdasarkan markah yang diberikan oleh pelajar sebagai responden dalam soal selidik ini,
    didapati prestasi pensyarah adalah <b>{{ strtoupper($performanceGrade) }}</b>
</div>

<div class="sign-wrap">
    <div class="sign-box">
        <div>Disediakan oleh:</div>
        <div class="sign-line"></div>
        <div>Nama Pensyarah : {{ $lecturername }}</div>
        <div>Tarikh : {{ $generatedAt->format('d/m/Y') }}</div>
    </div>

    <div class="sign-box">
        <div>Disemak dan disahkan oleh:</div>
        <div class="sign-line"></div>
        <div>Nama Ketua* : ______________________________</div>
        <div>Tarikh : _______________</div>
    </div>
</div>

<div class="approval">
    * Bagi Pensyarah, borang ini disemak dan disahkan oleh Ketua Jabatan.
    * Bagi Ketua Jabatan, oleh Timbalan Dekan (Akademik).
    * Bagi Timbalan Dekan, oleh Dekan Fakulti.
    * Bagi Dekan, oleh Timbalan Rektor (Akademik).
</div>

</div>

{{--
    Safety net: if an unusually long course name / question text pushes the
    content past one page, shrink the whole page to fit instead of spilling a
    few lines onto a second sheet. 277mm = printable height (297mm - 2 x 10mm).
--}}
<script>
    (function () {
        var page = document.getElementById('page');
        var mm = 96 / 25.4;
        var max = 277 * mm - 4;
        var h = page.getBoundingClientRect().height;
        if (h > max) {
            page.style.zoom = (max / h).toFixed(4);
        }
    })();
</script>
</body>
</html>
