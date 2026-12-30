<x-filament-panels::page>
    <style>
        .stat-kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 20px; }
        .stat-card { background: #ffffff; border: 1px solid #e5e7eb; border-radius: 14px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.04); margin-bottom: 18px; }
        .dark .stat-card { background: #111827; border-color: #374151; }
        .stat-q-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(460px, 1fr)); gap: 20px; }
        .stat-q-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; border-bottom: 1px solid #f3f4f6; padding-bottom: 12px; margin-bottom: 14px; }
        .dark .stat-q-head { border-color: #1f2937; }
        .stat-chart-split { display: grid; grid-template-columns: 210px 1fr; gap: 20px; align-items: center; }
        @media (max-width: 640px) { .stat-q-grid { grid-template-columns: 1fr; } .stat-chart-split { grid-template-columns: 1fr; } }
        .stat-btn-group { display: flex; justify-content: flex-end; gap: 6px; margin-bottom: 12px; }
        .stat-btn { padding: 5px 11px; border-radius: 6px; font-size: 11px; font-weight: 600; border: 1px solid #e5e7eb; cursor: pointer; }
        .stat-btn-active { background: #0d9488; color: #ffffff; border-color: #0d9488; }
        .stat-btn-idle { background: #f9fafb; color: #374151; }
        .report-toolbar { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; background: #f0fdfa; border: 1px solid #99f6e4; border-radius: 12px; padding: 12px 16px; margin-bottom: 18px; }
        .report-btn-print { display: inline-flex; align-items: center; gap: 6px; padding: 9px 16px; border-radius: 8px; font-size: 13px; font-weight: 700; background: #0f766e; color: #ffffff; text-decoration: none; }
        .report-btn-print:hover { background: #115e59; }
    </style>

    <div style="margin-bottom: 20px;">
        <form wire:submit="loadAnalytics">
            {{ $this->form }}
        </form>
    </div>

    @if($analyticsData)
        @php
            $hasScoring = $analyticsData['has_scoring'] ?? false;
            $totalResp = $analyticsData['total_responses'] ?? 0;
            $trendLabels = $analyticsData['daily_trend']['labels'] ?? [];
            $trendValues = $analyticsData['daily_trend']['values'] ?? [];

            $formState = $this->data ?? ($data ?? []);
            $firstQId = $analyticsData['questions'][0]['id'] ?? null;
            $activeSurveyId = $formState['survey_id']
                ?? ($formState['surveyId'] ?? null)
                ?? ($this->surveyId ?? null)
                ?? ($analyticsData['survey_id'] ?? null)
                ?? ($firstQId ? \App\Models\Question::where('id', $firstQId)->value('survey_id') : null)
                ?? \App\Models\Survey::value('id');

            $printParams = array_filter([
                'survey' => $activeSurveyId,
                'include_test' => ! empty($formState['include_test'] ?? ($formState['includeTest'] ?? true)) ? 1 : 0,
                'date_from' => $formState['date_from'] ?? ($formState['dateFrom'] ?? null),
                'date_until' => $formState['date_until'] ?? ($formState['dateUntil'] ?? null),
            ], fn ($v) => $v !== null && $v !== '');
        @endphp

        <div class="report-toolbar">
            <div style="font-size: 13px; color: #0f766e; font-weight: 700;">
                📑 Laporan Statistik &amp; Grafik Lengkap Siap Pratinjau &amp; Cetak PDF
            </div>
            <div>
                <a href="{{ route('export.print_statistics', $printParams) }}" target="_blank" rel="noopener" class="report-btn-print">
                    👁️ View &amp; Print Laporan PDF (Tab Baru)
                </a>
            </div>
        </div>
        <div class="stat-kpi-grid">
            <div class="stat-card" style="margin-bottom:0;">
                <div style="font-size:11px; font-weight:700; text-transform:uppercase; color:#6b7280;">Total Responden Terhitung</div>
                <div style="margin-top:6px; font-size:28px; font-weight:800; color:#0d9488;">{{ $totalResp }}</div>
            </div>
            <div class="stat-card" style="margin-bottom:0;">
                <div style="font-size:11px; font-weight:700; text-transform:uppercase; color:#6b7280;">Jumlah Butir Pertanyaan</div>
                <div style="margin-top:6px; font-size:28px; font-weight:800;">{{ count($analyticsData['questions'] ?? []) }}</div>
            </div>
            <div class="stat-card" style="margin-bottom:0;">
                @if($hasScoring)
                    <div style="font-size:11px; font-weight:700; text-transform:uppercase; color:#6b7280;">Rata-Rata Skor Keseluruhan</div>
                    <div style="margin-top:6px; font-size:28px; font-weight:800; color:#059669;">{{ number_format((float) ($analyticsData['average_score'] ?? 0), 2) }}</div>
                @else
                    <div style="font-size:11px; font-weight:700; text-transform:uppercase; color:#6b7280;">Mode Instrumen</div>
                    <div style="margin-top:8px; font-size:16px; font-weight:700;">Non-Skor (Distribusi &amp; Persentase)</div>
                @endif
            </div>
        </div>

        @if(count($trendLabels) > 0)
            <div class="stat-card" wire:ignore>
                <div style="font-size:14px; font-weight:700; margin-bottom:10px;">📈 Tren Partisipasi Responden Harian</div>
                <div style="height: 200px; position: relative;">
                    <canvas id="dailyTrendChart"></canvas>
                </div>
            </div>
        @endif

        <div class="stat-q-grid">
            @foreach($analyticsData['questions'] as $q)
                @php $canvasId = 'qChart_' . $q['id']; @endphp
                <div class="stat-card" style="margin-bottom:0;" x-data="{ chartType: '{{ $q['default_chart'] }}' }">
                    <div class="stat-q-head">
                        <div style="flex:1;">
                            <span style="display:inline-block; background:#f0fdfa; color:#0f766e; padding:2px 8px; border-radius:6px; font-size:11px; font-weight:700;">
                                #{{ $q['number'] }} • {{ $q['type_name'] }}
                            </span>
                            <h3 style="margin-top:6px; font-size:14px; font-weight:700; line-height:1.4;">{{ $q['text'] }}</h3>
                        </div>
                        @if($q['mode'] !== 'display')
                            <div style="text-align:right; font-size:12px; color:#6b7280; white-space:nowrap;">
                                <div>Dijawab: <strong>{{ $q['answered_count'] }}/{{ $totalResp }}</strong></div>
                                @if($hasScoring && $q['avg_score'] !== null)
                                    <div>Skor: <strong style="color:#0d9488;">{{ number_format((float) $q['avg_score'], 2) }}</strong></div>
                                @endif
                            </div>
                        @endif
                    </div>

                    @if($q['mode'] === 'display')
                        <div style="background:#f8fafc; border:1px dashed #cbd5e1; border-radius:8px; padding:12px; font-size:12px; color:#475569;">
                            ℹ️ Blok Teks Instruksi / Informasi (Bukan pertanyaan input responden).
                        </div>

                    @elseif($q['mode'] === 'choice' && count($q['labels']) > 0)
                        <div class="stat-btn-group">
                            <button type="button" @click="chartType = 'doughnut'; window.renderQuestionChart('{{ $canvasId }}', 'doughnut')"
                                :class="chartType === 'doughnut' ? 'stat-btn stat-btn-active' : 'stat-btn stat-btn-idle'">Donut</button>
                            <button type="button" @click="chartType = 'bar'; window.renderQuestionChart('{{ $canvasId }}', 'bar')"
                                :class="chartType === 'bar' ? 'stat-btn stat-btn-active' : 'stat-btn stat-btn-idle'">Batang</button>
                            <button type="button" @click="chartType = 'pie'; window.renderQuestionChart('{{ $canvasId }}', 'pie')"
                                :class="chartType === 'pie' ? 'stat-btn stat-btn-active' : 'stat-btn stat-btn-idle'">Pie</button>
                        </div>

                        <div class="stat-chart-split">
                            <div style="height: 200px; width: 100%; position: relative;" wire:ignore>
                                <canvas id="{{ $canvasId }}"></canvas>
                            </div>
                            <div style="display:flex; flex-direction:column; gap:10px;">
                                @foreach($q['labels'] as $i => $label)
                                    @php $cnt = $q['values'][$i] ?? 0; $pct = $q['percentages'][$i] ?? 0; @endphp
                                    <div>
                                        <div style="display:flex; justify-content:space-between; font-size:12px; gap:8px;">
                                            <span style="font-weight:500;">{{ $label }}</span>
                                            <span style="font-weight:700; white-space:nowrap;">{{ $cnt }} ({{ $pct }}%)</span>
                                        </div>
                                        <div style="background:#e5e7eb; height:7px; border-radius:999px; overflow:hidden; margin-top:4px;">
                                            <div style="background:#0d9488; height:7px; width:{{ min(100, $pct) }}%;"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @elseif($q['mode'] === 'matrix')
                        <div style="height: 210px; position: relative; margin-bottom:12px;" wire:ignore>
                            <canvas id="{{ $canvasId }}"></canvas>
                        </div>
                        <div style="overflow-x:auto;">
                            <table style="width:100%; border-collapse:collapse; font-size:12px;">
                                <thead>
                                    <tr style="background:#f9fafb; border-bottom:1px solid #e5e7eb;">
                                        <th style="padding:6px 8px; text-align:left;">Indikator</th>
                                        @foreach($q['matrix'] as $ds)
                                            <th style="padding:6px 8px; text-align:center;">{{ $ds['label'] }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($q['labels'] as $rIdx => $rLabel)
                                        <tr style="border-bottom:1px solid #f3f4f6;">
                                            <td style="padding:6px 8px; font-weight:500;">{{ $rLabel }}</td>
                                            @foreach($q['matrix'] as $ds)
                                                <td style="padding:6px 8px; text-align:center; font-weight:700;">{{ $ds['data'][$rIdx] ?? 0 }}</td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                    @elseif($q['mode'] === 'multi_numeric')
                        <div style="height: 190px; position: relative; margin-bottom:12px;" wire:ignore>
                            <canvas id="{{ $canvasId }}"></canvas>
                        </div>
                        <table style="width:100%; border-collapse:collapse; font-size:12px;">
                            <thead>
                                <tr style="background:#f9fafb; border-bottom:1px solid #e5e7eb;">
                                    <th style="padding:6px 8px; text-align:left;">Sub-Indikator</th>
                                    <th style="padding:6px 8px; text-align:center;">Min</th>
                                    <th style="padding:6px 8px; text-align:center;">Rata-Rata</th>
                                    <th style="padding:6px 8px; text-align:center;">Maks</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($q['sub_items'] as $sub)
                                    <tr style="border-bottom:1px solid #f3f4f6;">
                                        <td style="padding:6px 8px; font-weight:500;">{{ $sub['label'] }}</td>
                                        <td style="padding:6px 8px; text-align:center;">{{ $sub['min'] }}</td>
                                        <td style="padding:6px 8px; text-align:center; font-weight:700; color:#0d9488;">{{ $sub['mean'] }}</td>
                                        <td style="padding:6px 8px; text-align:center;">{{ $sub['max'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>

                    @elseif($q['mode'] === 'multi_text')
                        <div style="display:flex; flex-direction:column; gap:10px; max-height:240px; overflow-y:auto;">
                            @foreach($q['sub_items'] as $sub)
                                <div style="background:#f9fafb; border-radius:8px; padding:10px;">
                                    <div style="font-size:12px; font-weight:700; color:#0f766e; margin-bottom:4px;">{{ $sub['label'] }}</div>
                                    @forelse($sub['samples'] as $sTxt)
                                        <div style="font-size:12px; color:#374151; padding:2px 0;">• “{{ $sTxt }}”</div>
                                    @empty
                                        <div style="font-size:11px; color:#9ca3af;">Belum ada isian.</div>
                                    @endforelse
                                </div>
                            @endforeach
                        </div>

                    @elseif($q['mode'] === 'numeric' && $q['numeric_summary'])
                        <div style="height: 170px; position: relative; margin-bottom:12px;" wire:ignore>
                            <canvas id="{{ $canvasId }}"></canvas>
                        </div>
                        <div style="display:grid; grid-template-columns:repeat(4,1fr); gap:8px; text-align:center;">
                            <div style="background:#f9fafb; padding:8px; border-radius:8px;">
                                <div style="font-size:10px; color:#6b7280;">Minimum</div>
                                <div style="font-size:14px; font-weight:700;">{{ $q['numeric_summary']['min'] }}</div>
                            </div>
                            <div style="background:#f0fdfa; padding:8px; border-radius:8px;">
                                <div style="font-size:10px; color:#0f766e;">Rata-Rata</div>
                                <div style="font-size:14px; font-weight:700; color:#0f766e;">{{ $q['numeric_summary']['mean'] }}</div>
                            </div>
                            <div style="background:#f9fafb; padding:8px; border-radius:8px;">
                                <div style="font-size:10px; color:#6b7280;">Median</div>
                                <div style="font-size:14px; font-weight:700;">{{ $q['numeric_summary']['median'] }}</div>
                            </div>
                            <div style="background:#f9fafb; padding:8px; border-radius:8px;">
                                <div style="font-size:10px; color:#6b7280;">Maksimum</div>
                                <div style="font-size:14px; font-weight:700;">{{ $q['numeric_summary']['max'] }}</div>
                            </div>
                        </div>
                    @elseif($q['mode'] === 'text')
                        @if(count($q['labels']) > 0)
                            <div style="height: 160px; position: relative; margin-bottom:12px;" wire:ignore>
                                <canvas id="{{ $canvasId }}"></canvas>
                            </div>
                        @endif
                        <div style="display:flex; flex-direction:column; gap:6px; max-height:140px; overflow-y:auto;">
                            @forelse($q['sample_texts'] as $txt)
                                <div style="background:#f9fafb; border-left:3px solid #0d9488; padding:6px 10px; border-radius:6px; font-size:12px;">“{{ $txt }}”</div>
                            @empty
                                <p style="font-size:12px; color:#9ca3af;">Belum ada jawaban teks.</p>
                            @endforelse
                        </div>

                    @else
                        <div style="display:flex; flex-direction:column; gap:6px; max-height:190px; overflow-y:auto;">
                            @forelse($q['sample_texts'] as $txt)
                                <div style="background:#f9fafb; border-left:3px solid #2563eb; padding:7px 10px; border-radius:6px; font-size:12px;">{{ $txt }}</div>
                            @empty
                                <p style="font-size:12px; color:#9ca3af;">Belum ada data terkirim.</p>
                            @endforelse
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        <script>
            window.surveyChartInstances = window.surveyChartInstances || {};
            window.surveyChartConfigs = @json($analyticsData['questions']);
            window.surveyPalette = ['#0d9488', '#2563eb', '#f59e0b', '#e11d48', '#8b5cf6', '#10b981', '#06b6d4', '#f97316'];

            window.renderQuestionChart = function(canvasId, forcedType = null) {
                const el = document.getElementById(canvasId);
                if (!el || typeof Chart === 'undefined') return;
                const qId = parseInt(canvasId.replace('qChart_', ''), 10);
                const q = (window.surveyChartConfigs || []).find(item => item.id === qId);
                if (!q) return;

                if (window.surveyChartInstances[canvasId]) {
                    window.surveyChartInstances[canvasId].destroy();
                }

                const type = forcedType || q.default_chart || 'bar';
                let dataConfig = {};
                let optionsConfig = {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: false,
                    plugins: { legend: { display: false } }
                };

                if (q.mode === 'matrix') {
                    dataConfig = {
                        labels: q.labels,
                        datasets: q.matrix.map((ds, idx) => ({
                            label: ds.label,
                            data: ds.data,
                            backgroundColor: window.surveyPalette[idx % window.surveyPalette.length],
                        }))
                    };
                    optionsConfig.plugins.legend = { display: true, position: 'bottom', labels: { boxWidth: 11, font: { size: 11 } } };
                    optionsConfig.scales = { x: { stacked: true }, y: { stacked: true, beginAtZero: true } };
                } else {
                    dataConfig = {
                        labels: q.labels,
                        datasets: [{
                            label: q.mode === 'multi_numeric' ? 'Rata-Rata' : 'Jumlah',
                            data: q.values,
                            backgroundColor: window.surveyPalette,
                            borderWidth: 1
                        }]
                    };
                    if (type === 'bar') {
                        if (q.mode === 'text') optionsConfig.indexAxis = 'y';
                        optionsConfig.scales = { y: { beginAtZero: true }, x: { beginAtZero: true } };
                    }
                }

                window.surveyChartInstances[canvasId] = new Chart(el, { type: type, data: dataConfig, options: optionsConfig });
            };

            function initAllSurveyCharts() {
                if (typeof Chart === 'undefined') {
                    setTimeout(initAllSurveyCharts, 100);
                    return;
                }
                const trendEl = document.getElementById('dailyTrendChart');
                if (trendEl) {
                    if (window.surveyChartInstances['dailyTrendChart']) {
                        window.surveyChartInstances['dailyTrendChart'].destroy();
                    }
                    window.surveyChartInstances['dailyTrendChart'] = new Chart(trendEl, {
                        type: 'bar',
                        data: {
                            labels: @json($trendLabels),
                            datasets: [{
                                label: 'Responden Masuk',
                                data: @json($trendValues),
                                backgroundColor: '#0d9488',
                                borderRadius: 6,
                                maxBarThickness: 48
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            animation: false,
                            plugins: { legend: { display: false } },
                            scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
                        }
                    });
                }

                (window.surveyChartConfigs || []).forEach(q => {
                    if (['choice', 'matrix', 'numeric', 'multi_numeric'].includes(q.mode) || (q.mode === 'text' && (q.labels || []).length > 0)) {
                        window.renderQuestionChart('qChart_' + q.id);
                    }
                });
            }

            document.addEventListener('DOMContentLoaded', initAllSurveyCharts);
            document.addEventListener('livewire:navigated', initAllSurveyCharts);
            setTimeout(initAllSurveyCharts, 150);
        </script>
    @endif
</x-filament-panels::page>
