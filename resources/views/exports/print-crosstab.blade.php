<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Eksekutif &amp; Cross-Tab — {{ $survey->title }}</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Arial, sans-serif; }
        body { background: #e2e8f0; color: #111827; margin: 0; padding: 24px; }
        .top-bar { max-width: 900px; margin: 0 auto 16px auto; background: #0f766e; color: #fff; padding: 12px 20px; border-radius: 10px; display: flex; justify-content: space-between; align-items: center; }
        .btn-print { background: #ffffff; color: #0f766e; border: none; padding: 8px 16px; border-radius: 7px; font-weight: 800; font-size: 13px; cursor: pointer; }
        .sheet { max-width: 900px; margin: 0 auto; background: #ffffff; padding: 32px 36px; border-radius: 10px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); }
        .doc-head { border-bottom: 2px solid #0f766e; padding-bottom: 14px; margin-bottom: 18px; }
        .kpi-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 18px; }
        .kpi-box { border: 1px solid #cbd5e1; border-radius: 8px; padding: 11px 14px; background: #f8fafc; }
        .sec-title { font-size: 12px; font-weight: 800; text-transform: uppercase; color: #0f766e; margin: 18px 0 8px 0; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px; }
        .narr-box { background: #f8fafc; border-left: 4px solid #0d9488; padding: 12px 14px; border-radius: 6px; font-size: 13px; line-height: 1.6; }
        .card-box { border: 1px solid #cbd5e1; border-radius: 8px; padding: 12px 14px; margin-bottom: 12px; break-inside: avoid; page-break-inside: avoid; }
        .badge-kw { display: inline-block; background: #f0fdfa; color: #0f766e; border: 1px solid #ccfbf1; padding: 3px 8px; border-radius: 6px; font-size: 11px; font-weight: 700; margin: 0 5px 5px 0; }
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
    @php $palette = ['#0d9488', '#2563eb', '#f59e0b', '#e11d48', '#8b5cf6', '#10b981', '#06b6d4']; @endphp

    <div class="top-bar">
        <div style="font-size: 13.5px; font-weight: 700;">📄 Pratinjau Laporan Eksekutif, Narasi Otomatis &amp; Cross-Tab (Siap Cetak PDF)</div>
        <button type="button" class="btn-print" onclick="window.print()">🖨️ Print / Simpan sebagai PDF</button>
    </div>

    <div class="sheet">
        <div class="doc-head">
            <div style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #0f766e;">Ringkasan Eksekutif Pimpinan &amp; Tabulasi Silang</div>
            <h1 style="font-size: 20px; margin: 4px 0; color: #0f172a;">{{ $narrativeData['survey_title'] ?? $survey->title }}</h1>
            <div style="font-size: 12px; color: #475569;">Dicetak pada: {{ now()->format('d/m/Y H:i') }} WIB</div>
        </div>

        <div class="kpi-row">
            <div class="kpi-box">
                <div style="font-size: 10.5px; font-weight: 700; color: #64748b;">PARTISIPAN TERHITUNG</div>
                <div style="font-size: 20px; font-weight: 800; color: #0d9488; margin-top: 3px;">{{ $narrativeData['total_responses'] ?? 0 }} Org</div>
            </div>
            <div class="kpi-box">
                <div style="font-size: 10.5px; font-weight: 700; color: #64748b;">KELENGKAPAN PENGISIAN</div>
                <div style="font-size: 20px; font-weight: 800; color: #2563eb; margin-top: 3px;">{{ $narrativeData['completion_rate'] ?? 0 }}%</div>
            </div>
            <div class="kpi-box">
                <div style="font-size: 10.5px; font-weight: 700; color: #64748b;">{{ ($narrativeData['has_scoring'] ?? false) ? 'RATA-RATA SKOR' : 'INDIKATOR AKTIF' }}</div>
                <div style="font-size: 20px; font-weight: 800; color: #059669; margin-top: 3px;">
                    {{ ($narrativeData['has_scoring'] ?? false) ? number_format((float) ($narrativeData['average_score'] ?? 0), 2) : ($narrativeData['total_questions'] ?? 0) . ' Butir' }}
                </div>
            </div>
        </div>

        <div class="sec-title">1. Narasi Kesimpulan Utama</div>
        <div class="narr-box">{{ $narrativeData['opening'] ?? '-' }}</div>

        @if(count($narrativeData['chart_labels'] ?? []) > 0)
            <div class="sec-title">2. Grafik Profil Dominansi Top 10 Indikator (%)</div>
            <div class="card-box">
                @foreach($narrativeData['chart_labels'] as $idx => $cLabel)
                    @php $cVal = min(100, (float) ($narrativeData['chart_values'][$idx] ?? 0)); @endphp
                    <div style="margin-bottom: 8px;">
                        <div style="display: flex; justify-content: space-between; font-size: 11.5px; margin-bottom: 3px;">
                            <span style="font-weight: 600;">{{ $cLabel }}</span>
                            <span style="font-weight: 800; color: #0f766e;">{{ $cVal }}%</span>
                        </div>
                        <div style="background: #e2e8f0; height: 9px; border-radius: 5px; overflow: hidden;">
                            <div style="background: #0d9488; height: 9px; width: {{ $cVal }}%;"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="card-box">
            <div style="font-size: 12px; font-weight: 800; color: #065f46; margin-bottom: 6px;">🏆 5 Indikator Kekuatan Utama (Respons Dominan Tertinggi)</div>
            <table>
                <tbody>
                    @forelse($narrativeData['top_strengths'] ?? [] as $st)
                        <tr>
                            <td style="width: 45px; font-weight: 800; color: #0f766e;">#{{ $st['number'] }}</td>
                            <td>{{ $st['question'] }}</td>
                            <td style="width: 190px; font-weight: 700; text-align: right;">{{ $st['display_metric'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" style="color: #94a3b8;">Belum ada data indikator pilihan.</td></tr>
                    @endforelse
                </tbody>
            </table>

            @if(count($narrativeData['top_weaknesses'] ?? []) > 0)
                <div style="font-size: 12px; font-weight: 800; color: #92400e; margin: 12px 0 6px 0;">⚠️ 5 Indikator Prioritas Evaluasi (Respons Dominan Terendah)</div>
                <table>
                    <tbody>
                        @foreach($narrativeData['top_weaknesses'] as $wk)
                            <tr>
                                <td style="width: 45px; font-weight: 800; color: #b45309;">#{{ $wk['number'] }}</td>
                                <td>{{ $wk['question'] }}</td>
                                <td style="width: 190px; font-weight: 700; text-align: right;">{{ $wk['display_metric'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
        @if(count($narrativeData['recommendations'] ?? []) > 0)
            <div class="sec-title">3. Rekomendasi Tindak Lanjut Otomatis</div>
            <div class="narr-box" style="border-left-color: #2563eb; margin-bottom: 12px;">
                <ul style="margin: 0; padding-left: 18px;">
                    @foreach($narrativeData['recommendations'] as $rec)
                        <li style="margin-bottom: 5px;"><strong>[Butir #{{ $rec['number'] }}]</strong> {{ $rec['action'] }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if(count($narrativeData['top_keywords'] ?? []) > 0 || count($narrativeData['open_text_samples'] ?? []) > 0)
            <div class="sec-title">4. Intisari Aspirasi &amp; Masukan Terbuka Responden</div>
            <div class="card-box">
                @if(count($narrativeData['top_keywords'] ?? []) > 0)
                    <div style="margin-bottom: 8px;">
                        <span style="font-size: 11.5px; font-weight: 700; color: #64748b; margin-right: 4px;">Kata Kunci Populer:</span>
                        @foreach($narrativeData['top_keywords'] as $kw => $cnt)
                            <span class="badge-kw">{{ $kw }} ({{ $cnt }}x)</span>
                        @endforeach
                    </div>
                @endif
                @forelse($narrativeData['open_text_samples'] ?? [] as $smp)
                    <div style="font-size: 12px; padding: 5px 0; border-bottom: 1px dashed #e2e8f0;">
                        <strong>Butir #{{ $smp['number'] }}:</strong> <em>“{{ $smp['quote'] }}”</em>
                    </div>
                @empty
                    <div style="font-size: 12px; color: #94a3b8;">Belum ada kutipan jawaban terbuka pada butir saran/masukan.</div>
                @endforelse
            </div>
        @endif

        @if($crossTabData && count($crossTabData['rows'] ?? []) > 0)
            <div class="sec-title">5. Analisis Tabulasi Silang (Cross-Tabulation) &amp; Grafik</div>
            <div class="card-box">
                <div style="font-size: 12px; margin-bottom: 8px;">
                    <strong>Baris:</strong> {{ $crossTabData['row_question'] }} &nbsp;|&nbsp;
                    <strong>Kolom:</strong> {{ $crossTabData['col_question'] }} &nbsp;|&nbsp;
                    <strong>Total Irisan:</strong> {{ $crossTabData['grand_total'] }}
                </div>
                <div class="narr-box" style="margin-bottom: 12px;">
                    <strong>💡 Kesimpulan Pola Hubungan Antar Variabel:</strong> {{ $crossTabData['insight'] }}
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>Kategori Baris \ Kolom</th>
                            @foreach($crossTabData['columns'] as $cIdx => $colName)
                                <th style="text-align: center;">
                                    <span style="display:inline-block; width:9px; height:9px; background:{{ $palette[$cIdx % count($palette)] }}; margin-right:4px;"></span>
                                    {{ $colName }}
                                </th>
                            @endforeach
                            <th style="text-align: center;">Total Baris</th>
                            <th style="width: 150px;">Proporsi Visual</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($crossTabData['rows'] as $row)
                            @php $rTotal = max(1, (int) ($row['total'] ?? 0)); @endphp
                            <tr>
                                <td style="font-weight: 600;">{{ $row['label'] }}</td>
                                @foreach($crossTabData['columns'] as $colName)
                                    @php
                                        $val = $row['cells'][$colName] ?? 0;
                                        $rowPct = $row['total'] > 0 ? round(($val / $row['total']) * 100, 1) : 0;
                                    @endphp
                                    <td style="text-align: center;"><strong>{{ $val }}</strong> ({{ $rowPct }}%)</td>
                                @endforeach
                                <td style="text-align: center; font-weight: 800;">{{ $row['total'] }} (100%)</td>
                                <td>
                                    <div style="display: flex; height: 11px; border-radius: 4px; overflow: hidden; background: #e2e8f0;">
                                        @foreach($crossTabData['columns'] as $cIdx => $colName)
                                            @php $w = (($row['cells'][$colName] ?? 0) / $rTotal) * 100; @endphp
                                            @if($w > 0)
                                                <div style="width: {{ $w }}%; background: {{ $palette[$cIdx % count($palette)] }};"></div>
                                            @endif
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr style="background: #f1f5f9; font-weight: 800;">
                            <td>Total Kolom</td>
                            @foreach($crossTabData['columns'] as $colName)
                                <td style="text-align: center;">{{ $crossTabData['col_totals'][$colName] ?? 0 }}</td>
                            @endforeach
                            <td style="text-align: center; color: #0f766e;">{{ $crossTabData['grand_total'] }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>
</body>
</html>
