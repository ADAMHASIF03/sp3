<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Keseluruhan Borang Soal Selidik</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, sans-serif; font-size: 9pt; color: #000; margin: 0; -webkit-print-color-adjust: exact; }
        .title { text-align: center; font-weight: bold; font-size: 11pt; margin-bottom: 2px; }
        .subtitle { text-align: center; font-weight: bold; font-size: 10pt; margin-bottom: 14px; }
        .section-head { font-weight: bold; font-size: 9pt; margin: 14px 0 6px; }
        .note { font-weight: normal; font-style: italic; }

        table.info { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
        table.info td { padding: 2px 4px; vertical-align: top; }
        .label { width: 20%; }
        .colon { width: 2%; }
        .value { width: 28%; background: #fce4d6; border: 1px solid #999; padding: 2px 4px; }

        table.eval { width: 100%; border-collapse: collapse; }
        table.eval th, table.eval td { border: 1px solid #000; padding: 4px 6px; }
        table.eval th { background: #e8e8e8; text-align: center; font-size: 8pt; }
        .bahagian { width: 16%; font-weight: bold; vertical-align: middle; text-align: center; font-size: 8pt; }
        .no { width: 4%; text-align: center; }
        .aspek { font-size: 8pt; }
        .purata { width: 12%; text-align: center; font-weight: bold; }

        .petunjuk { font-size: 7.5pt; font-weight: bold; text-align: center; margin: 8px 0; }
        .petunjuk span { font-weight: normal; }

        .chart-wrap { border: 1px solid #ccc; padding: 8px 8px 4px; margin-top: 6px; }
        .chart-title { text-align: center; font-size: 8pt; font-weight: bold; color: #4472c4; margin-bottom: 8px; }

        .chart-body { display: flex; }

        /* 12px headroom above the plot so a 5.00 value label has somewhere to sit */
        .y-title {
            writing-mode: vertical-rl; transform: rotate(180deg);
            font-size: 7pt; padding-right: 2px;
            display: flex; align-items: center; justify-content: center;
            height: 160px; margin-top: 12px; margin-bottom: 14px;
        }

        .y-labels { position: relative; width: 28px; height: 160px; margin-top: 12px; margin-bottom: 14px; }
        .y-labels span { position: absolute; right: 4px; font-size: 7pt; line-height: 1; transform: translateY(-50%); }

        .plot {
            flex: 1; position: relative; height: 160px;
            margin-top: 12px; margin-bottom: 14px;
            border-left: 1px solid #999; border-bottom: 1px solid #999;
        }
        .gridline { position: absolute; left: 0; right: 0; border-top: 1px solid #e2e2e2; }

        .bars { position: absolute; inset: 0; display: flex; gap: 5px; padding: 0 4px; }
        .bar-col { flex: 1; position: relative; }
        .bar { position: absolute; left: 0; right: 0; bottom: 0; background: #4472c4; }
        .bar-val { position: absolute; left: 0; right: 0; text-align: center; font-size: 6.5pt; line-height: 1; }
        .bar-lbl { position: absolute; left: 0; right: 0; bottom: -13px; text-align: center; font-size: 7pt; color: #4472c4; }
                .legend { display: flex; align-items: center; gap: 4px; font-size: 7pt; margin-left: 28px; margin-top: 2px; }
        .swatch { width: 10px; height: 8px; background: #4472c4; display: inline-block; }

        .kesimpulan { border: 1px solid #000; padding: 8px; margin-top: 6px; font-size: 9pt; }
        .kesimpulan b { font-size: 11pt; }

        .sign-wrap { display: flex; gap: 20px; margin-top: 14px; }
        .sign-box { border: 1px solid #000; padding: 8px; width: 40%; font-size: 8pt; }
        .sign-line { height: 34px; }
        .approval { font-size: 7pt; width: 40%; }
        .approval div { margin-bottom: 2px; }
    </style>
</head>
<body>

<div class="title">LAPORAN KESELURUHAN BORANG SOAL SELIDIK PENGAJARAN DAN PEMBELAJARAN</div>
<div class="subtitle">{{ strtoupper($facultyName ?? '') }}</div>

{{-- ============ A. BUTIRAN PENGAJARAN ============ --}}
<div class="section-head">A. Butiran Pengajaran</div>
<table class="info">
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
            @endif
        </td>
        <td class="label">Tarikh Pelaksanaan Soal Selidik</td><td class="colon">:</td>
        <td class="value">{{ $surveyDate ?? '—' }}</td>
    </tr>
    <tr>
        <td class="label">Jumlah Keseluruhan Pelajar</td><td class="colon">:</td>
        <td class="value">{{ $overallStats['enrolled_students'] ?? 0 }} Orang</td>
        <td class="label">Bilangan Responden</td><td class="colon">:</td>
        <td class="value">{{ $overallStats['total_students'] ?? 0 }} Orang</td>
    </tr>
</table>

{{-- ============ B. PENILAIAN ============ --}}
<div class="section-head">
    B. Penilaian
    <span class="note">– Pendapat pelajar terhadap mata pelajaran ini mengikut aspek penilaian yang diberikan adalah seperti jadual di bawah:</span>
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
        <tr>
            <th colspan="3" style="text-align: center;">JUMLAH PURATA MARKAH KESELURUHAN</th>
            <th class="purata">{{ number_format($overallStats['total_score'] ?? 0, 2) }}</th>
        </tr>
    </tbody>
</table>

<div class="petunjuk">
    Petunjuk Skala / Markah: <span>1 = Sangat Tidak Bersetuju. 2 = Tidak Bersetuju. 3 = Kurang Pasti. 4 = Bersetuju. 5 = Sangat Bersetuju.</span>
</div>
<div class="petunjuk">
    Petunjuk Indeks Prestasi: <span>1 - 12 = Tidak Memenuhi Piawaian yang ditetapkan. 13 - 24 = Sederhana. 25 - 36 = Baik. 37 - 48 = Amat Baik. 49 - 60 = Cemerlang.</span>
</div>

{{-- ============ C. ANALISIS GRAF ============ --}}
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
        <div>Nama Ketua* : _______________________</div>
        <div>Tarikh : _______________</div>
    </div>

    <div class="approval">
        <div>* Bagi Pensyarah, borang ini disemak dan disahkan oleh Ketua Jabatan.</div>
        <div>* Bagi Ketua Jabatan, borang ini disemak dan disahkan oleh Timbalan Dekan (Akademik).</div>
        <div>* Bagi Timbalan Dekan, borang ini disemak dan disahkan oleh Dekan Fakulti.</div>
        <div>* Bagi Dekan, borang ini disemak dan disahkan oleh Timbalan Rektor (Akademik).</div>
    </div>
</div>

</body>
</html>
