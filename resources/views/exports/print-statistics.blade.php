<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Statistik &amp; Grafik — {{ $survey->title }}</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Arial, sans-serif; }
        body { background: #e2e8f0; color: #111827; margin: 0; padding: 24px; }
        .top-bar { max-width: 900px; margin: 0 auto 16px auto; background: #0f766e; color: #fff; padding: 12px 20px; border-radius: 10px; display: flex; justify-content: space-between; align-items: center; }
        .btn-print { background: #ffffff; color: #0f766e; border: none; padding: 8px 16px; border-radius: 7px; font-weight: 800; font-size: 13px; cursor: pointer; }
        .sheet { max-width: 900px; margin: 0 auto; background: #ffffff; padding: 32px 36px; border-radius: 10px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); }
        .doc-head { border-bottom: 2px solid #0f766e; padding-bottom: 14px; margin-bottom: 20px; }
        .kpi-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-bottom: 20px; }
        .kpi-box { border: 1px solid #cbd5e1; border-radius: 8px; padding: 12px 14px; background: #f8fafc; }
        .q-card { border: 1px solid #cbd5e1; border-radius: 10px; padding: 16px 18px; margin-bottom: 16px; break-inside: avoid; page-break-inside: avoid; }
        .q-head { display: flex; justify-content: space-between; gap: 12px; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px; margin-bottom: 12px; }
        .split-box { display: grid; grid-template-columns: 190px 1fr; gap: 18px; align-items: center; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; margin-top: 6px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; }
        th { background: #f1f5f9; text-align: left; }

        @media print {
            @page { size: A4 portrait; margin: 12mm; }
            body { background: #ffffff !important; padding: 0 !important; }
            .top-bar { display: none !important; }
            .sheet { box-shadow: none !important; padding: 0 !important; max-width: 100% !important; }
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        }
    </style>
</head>
<body>
    @php
        $hasScoring = $analyticsData['has_scoring'] ?? false;
        $totalResp = $analyticsData['total_responses'] ?? 0;
        $trendLabels = $analyticsData['daily_trend']['labels'] ?? [];
        $trendValues = $analyticsData['daily_trend']['values'] ?? [];
        $palette = ['#0d9488', '#2563eb', '#f59e0b', '#e11d48', '#8b5cf6', '#10b981', '#06b6d4', '#f97316'];
    @endphp

    <div class="top-bar">
        <div style="font-size: 13.5px; font-weight: 700;">📄 Pratinjau Dokumen Laporan Statistik &amp; Grafik (Siap Cetak / Simpan PDF)</div>
        <button type="button" class="btn-print" onclick="window.print()">🖨️ Print / Simpan sebagai PDF</button>
    </div>

    <div class="sheet">
        <div class="doc-head">
            <div style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #0f766e;">Laporan Hasil Analisis Statistik &amp; Visualisasi Grafik</div>
            <h1 style="font-size: 20px; margin: 4px 0; color: #0f172a;">{{ $survey->title }}</h1>
            <div style="font-size: 12px; color: #475569;">
                Dicetak pada: {{ now()->format('d/m/Y H:i') }} WIB • Total Responden: <strong>{{ $totalResp }} Orang</strong>
            </div>
        </div>

        <div class="kpi-row">
            <div class="kpi-box">
                <div style="font-size: 10.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Total Responden</div>
                <div style="font-size: 22px; font-weight: 800; color: #0d9488; margin-top: 4px;">{{ $totalResp }}</div>
            </div>
            <div class="kpi-box">
                <div style="font-size: 10.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Jumlah Pertanyaan</div>
                <div style="font-size: 22px; font-weight: 800; margin-top: 4px;">{{ count($analyticsData['questions'] ?? []) }} Butir</div>
            </div>
            <div class="kpi-box">
                <div style="font-size: 10.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">{{ $hasScoring ? 'Rata-Rata Skor' : 'Mode Instrumen' }}</div>
                <div style="font-size: {{ $hasScoring ? '22px' : '14px' }}; font-weight: 800; color: #059669; margin-top: 4px;">
                    {{ $hasScoring ? number_format((float) ($analyticsData['average_score'] ?? 0), 2) : 'Distribusi & Persentase' }}
                </div>
            </div>
        </div>

        @if(count($trendLabels) > 0)
            @php $maxTrend = max(1, max($trendValues)); @endphp
            <div class="q-card">
                <div style="font-size: 13px; font-weight: 800; margin-bottom: 10px;">📈 Tren Partisipasi Responden Harian</div>
                <div style="display: flex; align-items: flex-end; gap: 14px; height: 130px; padding: 10px 12px 0 12px; border-bottom: 1px solid #cbd5e1;">
                    @foreach($trendLabels as $tIdx => $tDate)
                        @php
                            $tVal = $trendValues[$tIdx] ?? 0;
                            $barH = max(6, round(($tVal / $maxTrend) * 95));
                        @endphp
                        <div style="flex: 1; max-width: 65px; text-align: center;">
                            <div style="font-size: 11px; font-weight: 800; color: #0f766e; margin-bottom: 3px;">{{ $tVal }}</div>
                            <div style="height: {{ $barH }}px; background: #0d9488; border-radius: 5px 5px 0 0;"></div>
                        </div>
                    @endforeach
                </div>
                <div style="display: flex; gap: 14px; padding: 5px 12px 0 12px;">
                    @foreach($trendLabels as $tDate)
                        <div style="flex: 1; max-width: 65px; text-align: center; font-size: 10.5px; color: #475569;">{{ $tDate }}</div>
                    @endforeach
                </div>
            </div>
        @endif
        @foreach($analyticsData['questions'] as $q)
            <div class="q-card">
                <div class="q-head">
                    <div>
                        <span style="background: #f0fdfa; color: #0f766e; padding: 2px 7px; border-radius: 5px; font-size: 11px; font-weight: 700;">
                            #{{ $q['number'] }} • {{ $q['type_name'] }}
                        </span>
                        <div style="font-size: 13.5px; font-weight: 700; margin-top: 5px;">{{ $q['text'] }}</div>
                    </div>
                    @if($q['mode'] !== 'display')
                        <div style="text-align: right; font-size: 11.5px; color: #475569; white-space: nowrap;">
                            <div>Dijawab: <strong>{{ $q['answered_count'] }}/{{ $totalResp }}</strong></div>
                            @if($hasScoring && $q['avg_score'] !== null)
                                <div>Skor: <strong style="color: #0d9488;">{{ number_format((float) $q['avg_score'], 2) }}</strong></div>
                            @endif
                        </div>
                    @endif
                </div>

                @if($q['mode'] === 'choice' && count($q['labels']) > 0)
                    @php
                        $sumVal = max(1, array_sum($q['values']));
                        $radius = 58;
                        $circumference = 2 * pi() * $radius;
                        $offset = 0;
                    @endphp
                    <div class="split-box">
                        <div style="text-align: center;">
                            <svg width="160" height="160" viewBox="0 0 160 160">
                                <circle cx="80" cy="80" r="{{ $radius }}" fill="none" stroke="#e2e8f0" stroke-width="24" />
                                @foreach($q['values'] as $i => $val)
                                    @php
                                        $pctSlice = ($val / $sumVal);
                                        $dash = $pctSlice * $circumference;
                                        $color = $palette[$i % count($palette)];
                                    @endphp
                                    @if($val > 0)
                                        <circle cx="80" cy="80" r="{{ $radius }}" fill="none"
                                            stroke="{{ $color }}" stroke-width="24"
                                            stroke-dasharray="{{ $dash }} {{ $circumference }}"
                                            stroke-dashoffset="-{{ $offset }}"
                                            transform="rotate(-90 80 80)" />
                                    @endif
                                    @php $offset += $dash; @endphp
                                @endforeach
                                <text x="80" y="84" text-anchor="middle" font-size="15" font-weight="800" fill="#0f172a">{{ $q['answered_count'] }}</text>
                            </svg>
                        </div>
                        <div>
                            <table>
                                <thead>
                                    <tr>
                                        <th>Pilihan Jawaban</th>
                                        <th style="width: 65px; text-align: center;">Jumlah</th>
                                        <th style="width: 75px; text-align: center;">Persentase</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($q['labels'] as $i => $label)
                                        @php
                                            $color = $palette[$i % count($palette)];
                                            $pct = $q['percentages'][$i] ?? 0;
                                        @endphp
                                        <tr>
                                            <td>
                                                <span style="display:inline-block; width:10px; height:10px; border-radius:2px; background:{{ $color }}; margin-right:6px;"></span>
                                                {{ $label }}
                                                <div style="background:#e2e8f0; height:5px; border-radius:4px; margin-top:4px; overflow:hidden;">
                                                    <div style="background:{{ $color }}; height:5px; width:{{ min(100, $pct) }}%;"></div>
                                                </div>
                                            </td>
                                            <td style="text-align: center; font-weight: 700;">{{ $q['values'][$i] ?? 0 }}</td>
                                            <td style="text-align: center; font-weight: 700; color: #0f766e;">{{ $pct }}%</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @elseif($q['mode'] === 'matrix')
                    <table>
                        <thead>
                            <tr>
                                <th>Indikator</th>
                                @foreach($q['matrix'] as $cIdx => $ds)
                                    <th style="text-align: center;">
                                        <span style="display:inline-block; width:9px; height:9px; background:{{ $palette[$cIdx % count($palette)] }}; margin-right:4px;"></span>
                                        {{ $ds['label'] }}
                                    </th>
                                @endforeach
                                <th style="width: 170px;">Distribusi Visual</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($q['labels'] as $rIdx => $rLabel)
                                @php
                                    $rowTotal = 0;
                                    foreach ($q['matrix'] as $ds) { $rowTotal += ($ds['data'][$rIdx] ?? 0); }
                                    $rowTotal = max(1, $rowTotal);
                                @endphp
                                <tr>
                                    <td style="font-weight: 600;">{{ $rLabel }}</td>
                                    @foreach($q['matrix'] as $ds)
                                        <td style="text-align: center; font-weight: 700;">{{ $ds['data'][$rIdx] ?? 0 }}</td>
                                    @endforeach
                                    <td>
                                        <div style="display: flex; height: 12px; border-radius: 4px; overflow: hidden; background: #e2e8f0;">
                                            @foreach($q['matrix'] as $cIdx => $ds)
                                                @php $w = (($ds['data'][$rIdx] ?? 0) / $rowTotal) * 100; @endphp
                                                @if($w > 0)
                                                    <div style="width: {{ $w }}%; background: {{ $palette[$cIdx % count($palette)] }};"></div>
                                                @endif
                                            @endforeach
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                @elseif($q['mode'] === 'multi_numeric')
                    @php $maxSub = max(1, collect($q['sub_items'])->max('mean') ?: 1); @endphp
                    <table>
                        <thead>
                            <tr>
                                <th>Sub-Indikator</th>
                                <th style="text-align: center;">Min</th>
                                <th style="text-align: center;">Rata-Rata</th>
                                <th style="text-align: center;">Maks</th>
                                <th style="width: 160px;">Grafik Rata-Rata</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($q['sub_items'] as $sub)
                                @php $barW = min(100, round(($sub['mean'] / $maxSub) * 100)); @endphp
                                <tr>
                                    <td>{{ $sub['label'] }}</td>
                                    <td style="text-align: center;">{{ $sub['min'] }}</td>
                                    <td style="text-align: center; font-weight: 700; color: #0f766e;">{{ $sub['mean'] }}</td>
                                    <td style="text-align: center;">{{ $sub['max'] }}</td>
                                    <td>
                                        <div style="background:#e2e8f0; height:10px; border-radius:4px; overflow:hidden;">
                                            <div style="background:#0d9488; height:10px; width:{{ $barW }}%;"></div>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                @elseif($q['mode'] === 'numeric' && $q['numeric_summary'])
                    <table>
                        <thead>
                            <tr>
                                <th style="text-align: center;">Minimum</th>
                                <th style="text-align: center;">Rata-Rata</th>
                                <th style="text-align: center;">Median</th>
                                <th style="text-align: center;">Maksimum</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td style="text-align: center; font-weight: 700;">{{ $q['numeric_summary']['min'] }}</td>
                                <td style="text-align: center; font-weight: 700; color: #0f766e;">{{ $q['numeric_summary']['mean'] }}</td>
                                <td style="text-align: center; font-weight: 700;">{{ $q['numeric_summary']['median'] }}</td>
                                <td style="text-align: center; font-weight: 700;">{{ $q['numeric_summary']['max'] }}</td>
                            </tr>
                        </tbody>
                    </table>

                @elseif($q['mode'] === 'text')
                    <div style="font-size: 12px; color: #334155;">
                        @forelse($q['sample_texts'] as $txt)
                            <div style="padding: 4px 0; border-bottom: 1px dashed #e2e8f0;">• “{{ $txt }}”</div>
                        @empty
                            <div style="color: #94a3b8;">Belum ada jawaban teks.</div>
                        @endforelse
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</body>
</html>
