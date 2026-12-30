<x-filament-panels::page>
    <style>
        .ex-card { background: #ffffff; border: 1px solid #e5e7eb; border-radius: 14px; padding: 22px; box-shadow: 0 1px 3px rgba(0,0,0,0.04); margin-bottom: 20px; }
        .dark .ex-card { background: #111827; border-color: #374151; }
        .ex-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; border-bottom: 1px solid #f3f4f6; padding-bottom: 14px; margin-bottom: 16px; }
        .dark .ex-head { border-color: #1f2937; }
        .ex-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .ex-table th { background: #f1f5f9; color: #334155; font-weight: 700; text-align: left; padding: 10px 12px; border-bottom: 1px solid #e2e8f0; }
        .dark .ex-table th { background: #1f2937; color: #e2e8f0; border-color: #374151; }
        .ex-table td { padding: 10px 12px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
        .dark .ex-table td { border-color: #1f2937; }
        .ex-badge { display: inline-block; background: #f0fdfa; color: #0f766e; border: 1px solid #ccfbf1; padding: 3px 9px; border-radius: 7px; font-size: 11.5px; font-weight: 700; }
        .ex-input { border: 1px solid #d1d5db; border-radius: 8px; padding: 7px 32px 7px 12px; font-size: 13px; background-color: #ffffff; }
        .dark .ex-input { background-color: #1f2937; border-color: #374151; color: #f3f4f6; }
        .ex-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px; }
        .ex-item { border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px; display: flex; flex-direction: column; justify-content: space-between; gap: 12px; background: #f8fafc; }
        .dark .ex-item { background: #1f2937; border-color: #374151; }
        .ex-btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; padding: 9px 14px; border-radius: 8px; font-size: 12.5px; font-weight: 700; text-decoration: none; color: #ffffff; }
    </style>

    <div class="ex-card">
        <div class="ex-head">
            <div>
                <h2 style="font-size: 16px; font-weight: 800;">🗂️ Direktori Instrumen Survei ({{ $globalSummary['total_surveys'] ?? 0 }} Survei • {{ $globalSummary['total_responses'] ?? 0 }} Total Responden)</h2>
                <p style="font-size: 12px; color: #6b7280; margin-top: 2px;">Pilih instrumen survei yang ingin dicetak atau diekspor</p>
            </div>
            <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                <input type="text" wire:model.live.debounce.300ms="searchSurvey" placeholder="🔍 Cari judul survei..." class="ex-input" style="min-width: 210px;">
                <select wire:model.live="filterGroupId" class="ex-input">
                    <option value="">Semua Grup Survei</option>
                    @foreach($this->surveyGroups as $gId => $gTitle)
                        <option value="{{ $gId }}">{{ $gTitle }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div style="overflow-x: auto; border: 1px solid #e5e7eb; border-radius: 10px;">
            <table class="ex-table">
                <thead>
                    <tr>
                        <th>Judul Instrumen Survei</th>
                        <th style="width: 170px;">Grup / Kategori</th>
                        <th style="width: 90px; text-align: center;">Butir</th>
                        <th style="width: 110px; text-align: center;">Responden</th>
                        <th style="width: 155px; text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($this->paginatedSurveys as $srv)
                        @php $isSelected = (int) ($data['survey_id'] ?? 0) === (int) $srv->id; @endphp
                        <tr style="{{ $isSelected ? 'background:#f0fdfa;' : '' }}">
                            <td style="font-weight: 600;">
                                {{ $srv->title }}
                                @if($isSelected)
                                    <span class="ex-badge" style="margin-left:6px;">Terpilih</span>
                                @endif
                            </td>
                            <td style="font-size: 12px; color: #6b7280;">{{ $srv->group?->name ?? 'Umum' }}</td>
                            <td style="text-align: center;">{{ $srv->questions_count }}</td>
                            <td style="text-align: center;"><strong>{{ $srv->responses_count }}</strong></td>
                            <td style="text-align: right;">
                                <button type="button" wire:click="selectSurveyForExport({{ $srv->id }})"
                                    style="background: {{ $isSelected ? '#0f766e' : '#0d9488' }}; color:#fff; border:none; border-radius:7px; padding:6px 12px; font-size:12px; font-weight:600; cursor:pointer;">
                                    ✅ Pilih Survei
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="text-align: center; color: #9ca3af; padding: 18px;">Tidak ada survei yang cocok.</td></tr>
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
        {{ $this->form }}
    </div>
    @if(! empty($selectedSummary['id']))
        @php
            $sId = $selectedSummary['id'];
            $qParams = array_merge(['survey' => $sId], $this->getExportQueryParams());
        @endphp

        <div class="ex-card">
            <div class="ex-head">
                <div>
                    <h2 style="font-size: 17px; font-weight: 800;">📦 Paket Unduhan &amp; Cetak — {{ $selectedSummary['title'] }}</h2>
                    <p style="font-size: 12px; color: #6b7280; margin-top: 2px;">
                        Total Pertanyaan: <strong>{{ $selectedSummary['questions_count'] }} Butir</strong> &nbsp;|&nbsp;
                        Responden Terfilter: <strong>{{ $selectedSummary['filtered_responses'] }} Orang</strong>
                    </p>
                </div>
                <span class="ex-badge">Siap Ekspor &amp; Cetak</span>
            </div>

            <div style="font-size: 12px; font-weight: 800; text-transform: uppercase; color: #0f766e; margin-bottom: 10px;">
                1. Laporan Visual &amp; Ringkasan Eksekutif (Siap Cetak PDF)
            </div>
            <div class="ex-grid" style="margin-bottom: 22px;">
                <div class="ex-item">
                    <div>
                        <div style="font-weight: 800; font-size: 14px;">📊 Laporan Statistik &amp; Grafik Lengkap</div>
                        <p style="font-size: 12px; color: #64748b; margin-top: 4px;">Pratinjau A4 berisi KPI utama dan grafik batang/lingkaran SVG seluruh butir pertanyaan siap simpan ke PDF.</p>
                    </div>
                    <a href="{{ route('export.print_statistics', $qParams) }}" target="_blank" rel="noopener" class="ex-btn" style="background: #0f766e;">
                        👁️ View &amp; Print Statistik PDF
                    </a>
                </div>

                <div class="ex-item">
                    <div>
                        <div style="font-weight: 800; font-size: 14px;">📋 Laporan Ringkasan Eksekutif &amp; Narasi</div>
                        <p style="font-size: 12px; color: #64748b; margin-top: 4px;">Pratinjau A4 berisi kesimpulan otomatis, top 10 indikator, rekomendasi tindak lanjut, dan aspirasi terbuka.</p>
                    </div>
                    <a href="{{ route('export.print_crosstab', $qParams) }}" target="_blank" rel="noopener" class="ex-btn" style="background: #0d9488;">
                        👁️ View &amp; Print Narasi PDF
                    </a>
                </div>

                <div class="ex-item">
                    <div>
                        <div style="font-weight: 800; font-size: 14px;">🌐 Dokumen Web Mandiri (.HTML)</div>
                        <p style="font-size: 12px; color: #64748b; margin-top: 4px;">Berkas arsip HTML offline yang dapat dibuka langsung di peramban tanpa koneksi server.</p>
                    </div>
                    <a href="{{ route('export.html', $qParams) }}" class="ex-btn" style="background: #2563eb;">
                        ⬇️ Unduh Arsip HTML
                    </a>
                </div>
            </div>

            <div style="font-size: 12px; font-weight: 800; text-transform: uppercase; color: #0f766e; margin-bottom: 10px;">
                2. Dataset Mentah &amp; Olah Data Statistik Lanjutan
            </div>
            <div class="ex-grid">
                <div class="ex-item">
                    <div>
                        <div style="font-weight: 800; font-size: 14px;">📗 Microsoft Excel (.XLSX)</div>
                        <p style="font-size: 12px; color: #64748b; margin-top: 4px;">Tabel lengkap seluruh jawaban responden per kolom pertanyaan siap diolah dengan pivot table atau rumus.</p>
                    </div>
                    <a href="{{ route('export.excel', $qParams) }}" class="ex-btn" style="background: #15803d;">
                        ⬇️ Unduh Excel (.XLSX)
                    </a>
                </div>

                <div class="ex-item">
                    <div>
                        <div style="font-weight: 800; font-size: 14px;">📄 Comma-Separated Values (.CSV)</div>
                        <p style="font-size: 12px; color: #64748b; margin-top: 4px;">Format teks tabular ringan untuk impor ke Python, R, Google Sheets, atau database eksternal.</p>
                    </div>
                    <a href="{{ route('export.csv', $qParams) }}" class="ex-btn" style="background: #475569;">
                        ⬇️ Unduh CSV (.CSV)
                    </a>
                </div>

                <div class="ex-item">
                    <div>
                        <div style="font-weight: 800; font-size: 14px;">📈 Syntax IBM SPSS (.SPS)</div>
                        <p style="font-size: 12px; color: #64748b; margin-top: 4px;">Skrip otomatis VARIABLE LABELS dan VALUE LABELS untuk mempercepat pelabelan variabel di SPSS.</p>
                    </div>
                    <a href="{{ route('export.spss', $qParams) }}" class="ex-btn" style="background: #7c3aed;">
                        ⬇️ Unduh Syntax SPSS (.SPS)
                    </a>
                </div>
            </div>
        </div>
    @endif
</x-filament-panels::page>
