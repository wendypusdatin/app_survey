<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Hasil - {{ $survey->title }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #1f2937; line-height: 1.5; }
        .header { border-bottom: 2px solid #0f766e; padding-bottom: 10px; margin-bottom: 16px; }
        .title { font-size: 17px; font-weight: bold; color: #0f766e; margin: 0 0 4px 0; }
        .meta { font-size: 10px; color: #4b5563; }
        .summary-box { background: #f0fdfa; border: 1px solid #99f6e4; padding: 10px 14px; border-radius: 6px; margin-bottom: 16px; }
        .narrative { background: #f8fafc; border-left: 4px solid #0284c7; padding: 10px 14px; margin-bottom: 18px; white-space: pre-line; }
        .q-card { border: 1px solid #e5e7eb; border-radius: 6px; padding: 10px 12px; margin-bottom: 12px; page-break-inside: avoid; }
        .q-head { font-weight: bold; font-size: 12px; color: #111827; margin-bottom: 4px; }
        .q-sub { font-size: 10px; color: #6b7280; margin-bottom: 8px; }
        table { width: 100%; border-collapse: collapse; font-size: 10px; }
        th, td { border: 1px solid #d1d5db; padding: 5px 8px; text-align: left; }
        th { background: #f3f4f6; font-weight: bold; }
        .bar-wrap { background: #e5e7eb; height: 8px; width: 100%; border-radius: 4px; overflow: hidden; }
        .bar-fill { background: #0f766e; height: 8px; }
    </style>
</head>
<body>
    @php $hasScoring = $analytics['has_scoring'] ?? false; @endphp

    <div class="header">
        <div class="title">{{ $survey->title }}</div>
        <div class="meta">
            Dicetak pada: {{ $generatedAt }} • Total Responden: <strong>{{ $analytics['total_responses'] ?? 0 }}</strong>
            @if($hasScoring)
                • Rata-Rata Skor: <strong>{{ number_format((float) ($analytics['average_score'] ?? 0), 2) }}</strong>
            @endif
        </div>
    </div>

    <div class="narrative">
        <strong>Ringkasan Eksekutif &amp; Narasi Analisis Otomatis:</strong><br><br>{{ $narrative }}
    </div>

    @foreach($analytics['questions'] as $q)
        <div class="q-card">
            <div class="q-head">#{{ $q['number'] }}. {{ $q['text'] }}</div>
            <div class="q-sub">
                Tipe: {{ $q['type_name'] }} • Dijawab: {{ $q['answered_count'] }} responden
                @if($hasScoring && $q['avg_score'] !== null)
                    • Rata Skor: {{ number_format((float) $q['avg_score'], 2) }}
                @endif
            </div>

            @if($q['mode'] === 'choice')
                <table>
                    <thead>
                        <tr>
                            <th style="width: 45%;">Pilihan Jawaban</th>
                            <th style="width: 15%;">Jumlah</th>
                            <th style="width: 15%;">Persentase</th>
                            <th style="width: 25%;">Visual</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($q['labels'] as $i => $lbl)
                            @php $pct = $q['percentages'][$i] ?? 0; @endphp
                            <tr>
                                <td>{{ $lbl }}</td>
                                <td>{{ $q['values'][$i] ?? 0 }}</td>
                                <td>{{ $pct }}%</td>
                                <td><div class="bar-wrap"><div class="bar-fill" style="width: {{ min(100, $pct) }}%;"></div></div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif($q['mode'] === 'matrix')
                <table>
                    <thead>
                        <tr>
                            <th>Indikator / Baris</th>
                            @foreach($q['matrix'] as $ds)
                                <th>{{ $ds['label'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($q['labels'] as $rIdx => $rLbl)
                            <tr>
                                <td>{{ $rLbl }}</td>
                                @foreach($q['matrix'] as $ds)
                                    <td>{{ $ds['data'][$rIdx] ?? 0 }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif($q['mode'] === 'numeric' && $q['numeric_summary'])
                <table>
                    <tr>
                        <th>Minimum</th>
                        <th>Rata-Rata (Mean)</th>
                        <th>Maksimum</th>
                    </tr>
                    <tr>
                        <td>{{ $q['numeric_summary']['min'] }}</td>
                        <td><strong>{{ $q['numeric_summary']['mean'] }}</strong></td>
                        <td>{{ $q['numeric_summary']['max'] }}</td>
                    </tr>
                </table>
            @else
                <div>
                    @forelse($q['sample_texts'] as $txt)
                        <div style="padding:3px 0; border-bottom:1px dashed #e5e7eb;">“{{ $txt }}”</div>
                    @empty
                        <em>Belum ada jawaban teks.</em>
                    @endforelse
                </div>
            @endif
        </div>
    @endforeach
</body>
</html>
