<x-filament-panels::page>
    <style>
        .ct-card { background: #ffffff; border: 1px solid #e5e7eb; border-radius: 14px; padding: 22px; box-shadow: 0 1px 3px rgba(0,0,0,0.04); margin-bottom: 20px; }
        .dark .ct-card { background: #111827; border-color: #374151; }
        .ct-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; border-bottom: 1px solid #f3f4f6; padding-bottom: 14px; margin-bottom: 16px; }
        .dark .ct-head { border-color: #1f2937; }
        .ct-box { background: #f8fafc; border-left: 4px solid #0d9488; border-radius: 8px; padding: 14px 16px; font-size: 13.5px; line-height: 1.65; color: #1f2937; margin-bottom: 18px; }
        .dark .ct-box { background: #1f2937; color: #e5e7eb; }
        .ct-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .ct-table th { background: #f1f5f9; color: #334155; font-weight: 700; text-align: left; padding: 10px 12px; border-bottom: 1px solid #e2e8f0; }
        .dark .ct-table th { background: #1f2937; color: #e2e8f0; border-color: #374151; }
        .ct-table td { padding: 10px 12px; border-bottom: 1px solid #f1f5f9; vertical-align: top; line-height: 1.5; }
        .dark .ct-table td { border-color: #1f2937; }
        .ct-badge { display: inline-block; background: #f0fdfa; color: #0f766e; border: 1px solid #ccfbf1; padding: 4px 10px; border-radius: 8px; font-size: 12px; font-weight: 700; max-width: 100%; }
        .ct-copy-btn { background: #0d9488; color: #ffffff; border: none; border-radius: 8px; padding: 7px 14px; font-size: 12px; font-weight: 600; cursor: pointer; }
        .ct-print-btn { display: inline-flex; align-items: center; gap: 5px; background: #0f766e; color: #ffffff; text-decoration: none; border-radius: 8px; padding: 7px 14px; font-size: 12px; font-weight: 700; }
        .ct-print-btn:hover { background: #115e59; }
        .ct-rank-item { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; padding: 12px 14px; border-bottom: 1px solid #f1f5f9; }
        .dark .ct-rank-item { border-color: #1f2937; }
        .ct-rank-item:last-child { border-bottom: none; }
        .ct-input { border: 1px solid #d1d5db; border-radius: 8px; padding: 7px 32px 7px 12px; font-size: 13px; background-color: #ffffff; background-position: right 10px center; background-repeat: no-repeat; }
        .dark .ct-input { background-color: #1f2937; border-color: #374151; color: #f3f4f6; }
    </style>

    <div class="ct-card">
        <div class="ct-head">
            <div>
                <h2 style="font-size: 16px; font-weight: 800;">🗂️ Direktori Instrumen Survei ({{ $globalSummary['total_surveys'] ?? 0 }} Survei • {{ $globalSummary['total_responses'] ?? 0 }} Total Responden)</h2>
                <p style="font-size: 12px; color: #6b7280; margin-top: 2px;">Gunakan pencarian atau filter grup jika jumlah survei banyak (menampilkan 5 per halaman)</p>
            </div>
            <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                <input type="text" wire:model.live.debounce.300ms="searchSurvey" placeholder="🔍 Cari judul survei..." class="ct-input" style="min-width: 210px;">
                <select wire:model.live="filterGroupId" class="ct-input">
                    <option value="">Semua Grup Survei</option>
                    @foreach($this->surveyGroups as $gId => $gTitle)
                        <option value="{{ $gId }}">{{ $gTitle }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div style="overflow-x: auto; border: 1px solid #e5e7eb; border-radius: 10px;">
            <table class="ct-table">
                <thead>
                    <tr>
                        <th>Judul Instrumen Survei</th>
                        <th style="width: 170px;">Grup / Kategori</th>
                        <th style="width: 100px; text-align: center;">Butir</th>
                        <th style="width: 110px; text-align: center;">Responden</th>
                        <th style="width: 165px; text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($this->paginatedSurveys as $srv)
                        @php $isSelected = (int) ($data['survey_id'] ?? 0) === (int) $srv->id; @endphp
                        <tr style="{{ $isSelected ? 'background:#f0fdfa;' : '' }}">
                            <td style="font-weight: 600;">
                                {{ $srv->title }}
                                @if($isSelected)
                                    <span class="ct-badge" style="margin-left:6px;">Aktif</span>
                                @endif
                            </td>
                            <td style="font-size: 12px; color: #6b7280;">{{ $srv->group?->name ?? 'Umum' }}</td>
                            <td style="text-align: center;">{{ $srv->questions_count }}</td>
                            <td style="text-align: center;"><strong>{{ $srv->responses_count }}</strong></td>
                            <td style="text-align: right;">
                                <button type="button" wire:click="selectSurveyForAnalysis({{ $srv->id }})"
                                    style="background: {{ $isSelected ? '#0f766e' : '#0d9488' }}; color:#fff; border:none; border-radius:7px; padding:6px 12px; font-size:12px; font-weight:600; cursor:pointer;">
                                    📊 Buka Ringkasan
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="text-align: center; color: #9ca3af; padding: 18px;">Tidak ada survei yang cocok dengan filter pencarian.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($this->paginatedSurveys->hasPages())
            <div style="margin-top: 12px;">
                {{ $this->paginatedSurveys->links() }}
            </div>
        @endif
    </div>

    <div style="margin-bottom: 20px;">
        <form wire:submit="runAnalysis">
            {{ $this->form }}
        </form>
    </div>
    @if($narrativeData)
        @php
            $ctForm = $this->data ?? ($data ?? []);
            $ctSurveyId = $ctForm['survey_id']
                ?? ($ctForm['surveyId'] ?? null)
                ?? \App\Models\Survey::where('title', $narrativeData['survey_title'] ?? '')->value('id')
                ?? \App\Models\Survey::value('id');
            $ctPrintParams = array_filter([
                'survey' => $ctSurveyId,
                'include_test' => ! empty($ctForm['include_test'] ?? true) ? 1 : 0,
                'row_question_id' => $ctForm['row_question_id'] ?? ($ctForm['row_question'] ?? ($ctForm['row_id'] ?? null)),
                'col_question_id' => $ctForm['col_question_id'] ?? ($ctForm['col_question'] ?? ($ctForm['col_id'] ?? null)),
            ], fn ($v) => $v !== null && $v !== '');
        @endphp

        <div class="ct-card" x-data="{ copied: false }">
            <div class="ct-head">
                <div>
                    <h2 style="font-size: 17px; font-weight: 800;">📋 Ringkasan Eksekutif Pimpinan — {{ $narrativeData['survey_title'] }}</h2>
                    <p style="font-size: 12px; color: #6b7280; margin-top: 2px;">Sintesis otomatis tingkat kelengkapan, grafik sorotan, evaluasi prioritas, aspirasi terbuka &amp; rekomendasi</p>
                </div>
                <div style="display: flex; flex-wrap: wrap; gap: 8px; align-items: center;">
                    <a href="{{ route('export.print_crosstab', $ctPrintParams) }}" target="_blank" rel="noopener" class="ct-print-btn">
                        👁️ View &amp; Print Laporan PDF (Tab Baru)
                    </a>
                    <button type="button" class="ct-copy-btn"
                        @click="navigator.clipboard.writeText($refs.plainNarrative.value); copied = true; setTimeout(() => copied = false, 2500)">
                        <span x-show="!copied">📄 Salin Naskah Laporan</span>
                        <span x-show="copied">✅ Tersalin!</span>
                    </button>
                </div>
                <textarea x-ref="plainNarrative" style="display:none;">{{ $narrativeData['plain_text'] }}</textarea>
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:12px; margin-bottom:16px;">
                <div style="background:#f8fafc; padding:12px 14px; border-radius:10px; border:1px solid #e2e8f0;">
                    <div style="font-size:11px; color:#64748b; font-weight:700;">PARTISIPAN TERHITUNG</div>
                    <div style="font-size:22px; font-weight:800; color:#0d9488;">{{ $narrativeData['total_responses'] }} Org</div>
                </div>
                <div style="background:#f8fafc; padding:12px 14px; border-radius:10px; border:1px solid #e2e8f0;">
                    <div style="font-size:11px; color:#64748b; font-weight:700;">KELENGKAPAN PENGISIAN</div>
                    <div style="font-size:22px; font-weight:800; color:#2563eb;">{{ $narrativeData['completion_rate'] }}%</div>
                </div>
                <div style="background:#f8fafc; padding:12px 14px; border-radius:10px; border:1px solid #e2e8f0;">
                    <div style="font-size:11px; color:#64748b; font-weight:700;">{{ $narrativeData['has_scoring'] ? 'RATA-RATA SKOR' : 'INDIKATOR AKTIF' }}</div>
                    <div style="font-size:22px; font-weight:800; color:#059669;">
                        {{ $narrativeData['has_scoring'] ? number_format((float) $narrativeData['average_score'], 2) : $narrativeData['total_questions'] . ' Butir' }}
                    </div>
                </div>
            </div>

            <div style="font-size: 12px; font-weight: 800; text-transform: uppercase; color: #0f766e; margin-bottom: 6px;">1. Narasi Kesimpulan Utama</div>
            <div class="ct-box">{{ $narrativeData['opening'] }}</div>

            @if(count($narrativeData['chart_labels']) > 0)
                <div style="font-size: 12px; font-weight: 800; text-transform: uppercase; color: #0f766e; margin-bottom: 8px;">2. Grafik Profil Dominansi Top 10 Indikator (%)</div>
                <div style="height: 220px; position: relative; margin-bottom: 18px;" wire:ignore>
                    <canvas id="execHighlightChart"></canvas>
                </div>
            @endif

            <div style="display: grid; grid-template-columns: 1fr; gap: 18px; margin-bottom: 18px;">
                <div style="border: 1px solid #d1fae5; border-radius: 10px; overflow: hidden;">
                    <div style="background: #ecfdf5; padding: 10px 14px; font-size: 12.5px; font-weight: 800; color: #065f46;">
                        🏆 5 Indikator Kekuatan Utama (Respons Dominan Tertinggi)
                    </div>
                    @forelse($narrativeData['top_strengths'] as $st)
                        <div class="ct-rank-item">
                            <div style="flex: 1 1 320px; font-size: 13px; line-height: 1.45;">
                                <span style="font-weight: 800; color: #0f766e; margin-right: 6px;">#{{ $st['number'] }}</span>
                                <span>{{ $st['question'] }}</span>
                            </div>
                            <div style="flex: 0 0 auto;">
                                <span class="ct-badge">{{ \Illuminate\Support\Str::limit($st['display_metric'], 55) }}</span>
                            </div>
                        </div>
                    @empty
                        <div style="padding: 12px 14px; font-size: 13px; color: #9ca3af;">Belum ada data indikator pilihan.</div>
                    @endforelse
                </div>

                @if(count($narrativeData['top_weaknesses']) > 0)
                    <div style="border: 1px solid #fef3c7; border-radius: 10px; overflow: hidden;">
                        <div style="background: #fffbeb; padding: 10px 14px; font-size: 12.5px; font-weight: 800; color: #92400e;">
                            ⚠️ 5 Indikator Prioritas Evaluasi (Respons Dominan Terendah)
                        </div>
                        @foreach($narrativeData['top_weaknesses'] as $wk)
                            <div class="ct-rank-item">
                                <div style="flex: 1 1 320px; font-size: 13px; line-height: 1.45;">
                                    <span style="font-weight: 800; color: #b45309; margin-right: 6px;">#{{ $wk['number'] }}</span>
                                    <span>{{ $wk['question'] }}</span>
                                </div>
                                <div style="flex: 0 0 auto;">
                                    <span class="ct-badge" style="background:#fef3c7; color:#92400e; border-color:#fde68a;">{{ \Illuminate\Support\Str::limit($wk['display_metric'], 55) }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
            @if(count($narrativeData['recommendations']) > 0)
                <div style="font-size: 12px; font-weight: 800; text-transform: uppercase; color: #0f766e; margin-bottom: 8px;">3. Rekomendasi Tindak Lanjut Otomatis</div>
                <div class="ct-box" style="border-left-color: #2563eb;">
                    <ul style="margin: 0; padding-left: 18px; display: flex; flex-direction: column; gap: 8px;">
                        @foreach($narrativeData['recommendations'] as $rec)
                            <li><strong>[Butir #{{ $rec['number'] }}]</strong> {{ $rec['action'] }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if(count($narrativeData['top_keywords']) > 0 || count($narrativeData['open_text_samples']) > 0)
                <div style="font-size: 12px; font-weight: 800; text-transform: uppercase; color: #0f766e; margin-bottom: 8px;">4. Intisari Aspirasi &amp; Masukan Terbuka Responden</div>
                <div style="border: 1px solid #e5e7eb; border-radius: 10px; padding: 14px;">
                    @if(count($narrativeData['top_keywords']) > 0)
                        <div style="margin-bottom: 10px; display: flex; flex-wrap: wrap; gap: 6px; align-items: center;">
                            <span style="font-size: 12px; font-weight: 700; color: #6b7280; margin-right: 4px;">Kata Kunci Populer:</span>
                            @foreach($narrativeData['top_keywords'] as $kw => $cnt)
                                <span class="ct-badge">{{ $kw }} ({{ $cnt }}x)</span>
                            @endforeach
                        </div>
                    @endif
                    @if(count($narrativeData['open_text_samples']) > 0)
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 10px;">
                            @foreach($narrativeData['open_text_samples'] as $smp)
                                <div style="background: #f8fafc; border-radius: 8px; padding: 10px 12px; font-size: 12.5px; border: 1px solid #f1f5f9;">
                                    <div style="font-size: 11px; color: #64748b; font-weight: 700;">Butir #{{ $smp['number'] }}</div>
                                    <div style="font-style: italic; margin-top: 3px;">"{{ $smp['quote'] }}"</div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif
        </div>
    @endif

    @if($crossTabData)
        <div class="ct-card">
            <div class="ct-head">
                <div>
                    <h2 style="font-size: 17px; font-weight: 800;">🔀 5. Analisis Tabulasi Silang (Cross-Tabulation) &amp; Grafik</h2>
                    <p style="font-size: 12px; color: #6b7280; margin-top: 3px;">
                        <strong>Baris:</strong> {{ $crossTabData['row_question'] }} &nbsp;|&nbsp;
                        <strong>Kolom:</strong> {{ $crossTabData['col_question'] }}
                    </p>
                </div>
                <span class="ct-badge">Total Irisan: {{ $crossTabData['grand_total'] }}</span>
            </div>

            <div class="ct-box">
                <strong>💡 Kesimpulan Pola Hubungan Antar Variabel:</strong> {{ $crossTabData['insight'] }}
            </div>

            @if(count($crossTabData['rows']) > 0 && count($crossTabData['columns']) > 0)
                <div style="height: 230px; position: relative; margin-bottom: 18px;" wire:ignore>
                    <canvas id="crossTabChart"></canvas>
                </div>

                <div style="overflow-x: auto; border: 1px solid #e5e7eb; border-radius: 10px;">
                    <table class="ct-table">
                        <thead>
                            <tr>
                                <th>Kategori Baris \ Kolom</th>
                                @foreach($crossTabData['columns'] as $colName)
                                    <th style="text-align: center;">{{ $colName }}</th>
                                @endforeach
                                <th style="text-align: center; background: #e2e8f0;">Total Baris</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($crossTabData['rows'] as $row)
                                <tr>
                                    <td style="font-weight: 600;">{{ $row['label'] }}</td>
                                    @foreach($crossTabData['columns'] as $colName)
                                        @php
                                            $val = $row['cells'][$colName] ?? 0;
                                            $rowPct = $row['total'] > 0 ? round(($val / $row['total']) * 100, 1) : 0;
                                        @endphp
                                        <td style="text-align: center;">
                                            <strong>{{ $val }}</strong>
                                            <span style="font-size: 11px; color: #6b7280;">({{ $rowPct }}%)</span>
                                        </td>
                                    @endforeach
                                    <td style="text-align: center; font-weight: 800; background: #f8fafc;">{{ $row['total'] }} (100%)</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr style="background: #f1f5f9; font-weight: 800;">
                                <td style="padding: 10px 12px;">Total Kolom</td>
                                @foreach($crossTabData['columns'] as $colName)
                                    <td style="padding: 10px 12px; text-align: center;">{{ $crossTabData['col_totals'][$colName] ?? 0 }}</td>
                                @endforeach
                                <td style="padding: 10px 12px; text-align: center; color: #0f766e;">{{ $crossTabData['grand_total'] }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </div>
    @endif

    <script>
        function renderExecutiveAndCrossCharts() {
            if (typeof Chart === 'undefined') {
                setTimeout(renderExecutiveAndCrossCharts, 120);
                return;
            }
            const palette = ['#0d9488', '#2563eb', '#f59e0b', '#e11d48', '#8b5cf6', '#10b981', '#06b6d4'];

            const execEl = document.getElementById('execHighlightChart');
            if (execEl) {
                if (window.execChartInstance) window.execChartInstance.destroy();
                window.execChartInstance = new Chart(execEl, {
                    type: 'bar',
                    data: {
                        labels: @json($narrativeData['chart_labels'] ?? []),
                        datasets: [{
                            label: 'Persentase Pilihan Dominan (%)',
                            data: @json($narrativeData['chart_values'] ?? []),
                            backgroundColor: '#0d9488',
                            borderRadius: 6,
                            maxBarThickness: 36
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: { y: { beginAtZero: true, max: 100 } }
                    }
                });
            }

            const ctEl = document.getElementById('crossTabChart');
            if (ctEl) {
                if (window.crossTabChartInstance) window.crossTabChartInstance.destroy();
                const rows = @json($crossTabData['rows'] ?? []);
                const cols = @json($crossTabData['columns'] ?? []);
                window.crossTabChartInstance = new Chart(ctEl, {
                    type: 'bar',
                    data: {
                        labels: rows.map(r => r.label),
                        datasets: cols.map((cName, idx) => ({
                            label: cName,
                            data: rows.map(r => r.cells[cName] ?? 0),
                            backgroundColor: palette[idx % palette.length],
                            borderRadius: 4
                        }))
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } },
                        scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true, ticks: { stepSize: 1 } } }
                    }
                });
            }
        }

        document.addEventListener('DOMContentLoaded', renderExecutiveAndCrossCharts);
        document.addEventListener('livewire:navigated', renderExecutiveAndCrossCharts);
        document.addEventListener('livewire:initialized', () => {
            Livewire.hook('morph.updated', () => {
                setTimeout(renderExecutiveAndCrossCharts, 60);
            });
            Livewire.on('crosstab-updated', () => {
                setTimeout(renderExecutiveAndCrossCharts, 80);
            });
        });
        setTimeout(renderExecutiveAndCrossCharts, 180);
    </script>
</x-filament-panels::page>
