<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Soal Selidik Pengajaran dan Pembelajaran</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10pt;
            color: #000;
            margin: 0;
            -webkit-print-color-adjust: exact;
        }
        .header { text-align: center; margin-bottom: 16px; }
        .header h1 { font-size: 12pt; margin: 0 0 4px; text-transform: uppercase; }
        .header h2 { font-size: 11pt; margin: 0 0 12px; font-weight: normal; }
        .jabatan { font-size: 10pt; font-weight: bold; text-align: left; margin-bottom: 6px; }

        table { width: 100%; border-collapse: collapse; }
        thead { display: table-header-group; }   /* repeat header on every page */
        tr { page-break-inside: avoid; }
        th, td {
            border: 1px solid #000;
            padding: 5px 6px;
            vertical-align: middle;
        }
        th {
            background: #e8e8e8;
            font-size: 9pt;
            text-align: center;
            text-transform: uppercase;
        }
        td { font-size: 9pt; }
        .num  { text-align: center; width: 4%; }
        .staf { text-align: center; width: 8%; }
        .kod  { text-align: center; width: 11%; }
        .markah { text-align: center; width: 10%; }
        .status { text-align: center; width: 13%; }

        .footer {
            margin-top: 24px;
            font-size: 8pt;
            color: #444;
            display: flex;
            justify-content: space-between;
        }

        .dept-heading {
            font-size: 10pt;
            font-weight: bold;
            margin: 14px 0 5px;
            page-break-after: avoid;
        }

        table { margin-bottom: 8px; }
        .signature { margin-top: 40px; width: 45%; }
        .sig-line { border-bottom: 1px solid #000; height: 36px; margin-bottom: 4px; }
        tfoot td { background: #f2f2f2; font-size: 9pt; }
        tfoot { display: table-row-group; }
    </style>
</head>
<body>

    <div class="header">
        <h1>Laporan Soal Selidik Pengajaran dan Pembelajaran</h1>
        <h2>
            @if ($session)
                Sesi {{ $session->term }}, Tahun Akademik {{ $session->academic_year }}
            @else
                Semua Sesi Akademik
            @endif
        </h2>
    </div>

   @php
        $department = $department ?? null;
        $summary    = $summary ?? null;

        // Department report (HOD, or admin with a department filter): one group, headed
        // by that department. Rows are already scoped per session by the caller.
        // Otherwise group by each lecturer's saved (closed session) or current department.
        $byDepartment = $department
            ? collect([$department->name => $rows])
            : $rows->groupBy(fn ($r) => $r->department?->name ?? $r->lecturer?->department?->name ?? '');
        $bil = 0;
    @endphp

   <div class="jabatan">{{ $faculty->faculty_name ?? 'Fakulti' }}</div>

    @forelse ($byDepartment as $deptName => $deptRows)
        @if (filled($deptName))
            <div class="dept-heading">{{ $deptName }}</div>
        @endif

        <table>
            <thead>
                <tr>
                    <th class="num">Bil</th>
                    <th>Nama</th>
                    <th class="staf">No. Staf</th>
                    <th class="kod">Kod Kursus</th>
                    <th>Nama Kursus</th>
                    <th class="markah">Jumlah Purata Markah</th>
                    <th class="status">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($deptRows->groupBy('lecturer_id') as $lecturerRows)
                    @php $bil++; $span = $lecturerRows->count(); @endphp

                    @foreach ($lecturerRows as $i => $row)
                        <tr>
                            @if ($i === 0)
                                <td class="num" rowspan="{{ $span }}">{{ $bil }}</td>
                                <td rowspan="{{ $span }}">{{ $row->lecturer?->user?->name ?? '—' }}</td>
                                <td class="staf" rowspan="{{ $span }}">{{ \App\Support\StaffNumber::display($row->lecturer?->staff_number) ?: '—' }}</td>
                            @endif

                            <td class="kod">{{ $row->course?->course_code ?? '—' }}</td>
                            <td>{{ $row->course?->course_name ?? '—' }}</td>
                            <td class="markah">
                                @if ((int) $row->respondent_count === 0)
                                    —
                                @else
                                    {{ number_format(\App\Support\EvaluationScoring::normalize((float) $row->avg_score), 2) }}
                                @endif
                            </td>
                            <td class="status">
                                @if ((int) $row->respondent_count === 0)
                                    Tiada Maklum Balas
                                @else
                                    {{ \App\Support\EvaluationScoring::performanceBand(
                                        \App\Support\EvaluationScoring::normalize((float) $row->avg_score)
                                    ) }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    @empty
        <table>
            <tbody>
                <tr><td colspan="7" style="text-align:center;padding:20px;">Tiada rekod ditemui.</td></tr>
            </tbody>
        </table>
    @endforelse

    @if ($summary)
        <table style="margin-top: 10px;">
            <tbody>
                <tr>
                    <td colspan="5" style="font-weight: bold; text-align: right; background: #f2f2f2;">
                        Purata Keseluruhan
                        <span style="font-weight: normal; font-size: 8pt;">
                            ({{ $summary['courses_scored'] }} daripada {{ $summary['courses_total'] }} kursus dinilai)
                        </span>
                    </td>
                    <td class="markah" style="font-weight: bold; background: #f2f2f2;">
                        {{ $summary['average'] !== null ? number_format($summary['average'], 2) : '—' }}
                    </td>
                    <td class="status" style="background: #f2f2f2;"></td>
                </tr>
            </tbody>
        </table>
    @endif

    <div class="signature">
        <div class="sig-line"></div>
        <div>Disediakan oleh: _______________________</div>
        <div>Tarikh: {{ $generatedAt->format('d/m/Y') }}</div>
    </div>

    <div class="footer">
        <span>Dijana pada {{ $generatedAt->format('d/m/Y g:i A') }}</span>
        <span>Sulit / Confidential</span>
    </div>

</body>
</html>
