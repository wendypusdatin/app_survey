<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $survey->title }} — {{ $setting->site_title }}</title>
    @if($setting->favicon_path)
        <link rel="icon" href="{{ asset('storage/' . $setting->favicon_path) }}">
    @endif
    <link rel="stylesheet" href="{{ asset('css/portal-theme.css') }}">
    <style>
        :root {
            --color-primary: {{ $setting->primary_color ?? '#0f766e' }};
            --color-secondary: {{ $setting->secondary_color ?? '#0369a1' }};
        }
        .section-banner {
            background: linear-gradient(135deg, var(--color-primary), var(--color-secondary));
            color: #fff;
            padding: 0.9rem 1.25rem;
            border-radius: 10px;
            margin: 1.75rem 0 0.85rem;
        }
        .section-banner h3 { margin: 0; font-size: 1.05rem; }
        .section-banner p { margin: 0.25rem 0 0; font-size: 0.85rem; opacity: 0.9; }
        .scale-pills { display: flex; flex-wrap: wrap; gap: 0.5rem; margin-top: 0.5rem; }
        .scale-pill { cursor: pointer; }
        .scale-pill input { display: none; }
        .scale-pill span {
            display: inline-block; padding: 0.5rem 0.95rem; border: 1.5px solid #cbd5e1;
            border-radius: 8px; font-weight: 600; font-size: 0.9rem; background: #fff; transition: all .15s;
        }
        .scale-pill input:checked + span {
            background: var(--color-primary); color: #fff; border-color: var(--color-primary);
        }
        .dual-scale-header { background: #f1f5f9; font-size: 0.8rem; text-transform: uppercase; color: #334155; }
    </style>
</head>
<body>

    <header class="site-header">
        <div class="container-narrow header-inner">
            <a href="{{ route('home') }}" class="brand-box">
                <div class="brand-fallback">S</div>
                <div>
                    <div class="brand-title">{{ $setting->site_title }}</div>
                    <div class="brand-subtitle">Kode Instrumen: {{ $survey->short_code }}</div>
                </div>
            </a>
            <a href="{{ route('home') }}" class="btn-outline">← Kembali ke Beranda</a>
        </div>
    </header>

    <main class="container-narrow main-content">
        <div class="form-card" style="border-top: 5px solid var(--color-primary);">
            <span class="badge-group">{{ strtoupper($survey->module_type ?? 'INSTRUMEN') }}</span>
            <h1 class="section-title" style="margin-top: 0.75rem;">{{ $survey->title }}</h1>
            @if($survey->welcome_message || $survey->description)
                <p class="section-subtitle" style="margin-top: 0.5rem;">
                    {{ $survey->welcome_message ?: $survey->description }}
                </p>
            @endif
        </div>

        @if($errors->any())
            <div class="alert-error">
                <strong>Periksa kembali isian Anda:</strong>
                <ul style="margin-left: 1.25rem; margin-top: 0.35rem;">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('survey.submit', ['shortCode' => $survey->short_code]) }}" method="POST" id="surveyForm">
            @csrf

            <div class="form-card">
                <h3 class="card-title" style="margin-bottom: 1rem;">Informasi Responden</h3>

                <div class="grid-two-col">
                    <div class="form-group">
                        <label class="form-label">Nama Lengkap / Inisial (Opsional)</label>
                        <input type="text" name="respondent_name" value="{{ old('respondent_name') }}" class="form-control" placeholder="Masukkan nama Anda">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Alamat Email (Opsional)</label>
                        <input type="email" name="respondent_email" value="{{ old('respondent_email') }}" class="form-control" placeholder="nama@email.com">
                    </div>
                </div>

                @if($survey->require_organization)
                    <div class="form-group">
                        <label class="form-label">Organisasi / Lembaga / Instansi <span style="color:#dc2626;">*</span></label>
                        <select name="organization_id" class="form-control" required>
                            <option value="">-- Pilih Organisasi / Instansi --</option>
                            @foreach($organizations as $org)
                                <option value="{{ $org->id }}" @selected(old('organization_id') == $org->id)>{{ $org->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if($survey->require_region)
                    <div class="grid-three-col">
                        <div class="form-group">
                            <label class="form-label">Provinsi <span style="color:#dc2626;">*</span></label>
                            <select name="province_code" id="province_code" class="form-control" required>
                                <option value="">-- Pilih Provinsi --</option>
                                @foreach($provinces as $prov)
                                    <option value="{{ $prov->code }}">{{ $prov->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Kabupaten / Kota <span style="color:#dc2626;">*</span></label>
                            <select name="regency_code" id="regency_code" class="form-control" required>
                                <option value="">-- Pilih Kab/Kota --</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Kecamatan</label>
                            <select name="district_code" id="district_code" class="form-control">
                                <option value="">-- Pilih Kecamatan --</option>
                            </select>
                        </div>
                    </div>
                @endif
            </div>
            @php $currentGroupId = null; @endphp
            @foreach($survey->questions as $index => $q)
                @if($q->question_group_id && $q->question_group_id !== $currentGroupId)
                    @php
                        $currentGroupId = $q->question_group_id;
                        $grp = $survey->questionGroups->firstWhere('id', $currentGroupId);
                    @endphp
                    @if($grp)
                        <div class="section-banner">
                            <h3>{{ $grp->title }}</h3>
                            @if($grp->description)
                                <p>{{ $grp->description }}</p>
                            @endif
                        </div>
                    @endif
                @endif

                @php
                    $condKey = '';
                    $condVal = '';
                    if (!empty($q->condition_rules) && is_array($q->condition_rules)) {
                        $condKey = array_key_first($q->condition_rules);
                        $condVal = $q->condition_rules[$condKey] ?? '';
                    }
                    $opts = $q->getEffectiveOptions();
                    $caps = $q->typeDefinition?->builder_capabilities ?? [];
                    $catCode = $q->typeDefinition?->category_code ?? '';
                    $tCode = $q->question_type;
                @endphp

                <div
                    class="form-card question-block"
                    data-qcode="{{ $q->code }}"
                    data-cond-key="{{ $condKey }}"
                    data-cond-val="{{ $condVal }}"
                >
                    <label class="form-label">
                        {{ $index + 1 }}. {{ $q->question_text }}
                        @if($q->is_required)
                            <span style="color:#dc2626;">*</span>
                        @endif
                    </label>

                    @if($q->help_text)
                        <span class="form-help">{{ $q->help_text }}</span>
                    @endif

                    @if(!empty($caps['dual_scale']))
                        <div class="matrix-table-wrap">
                            <table class="matrix-table">
                                <thead>
                                    <tr class="dual-scale-header">
                                        <th rowspan="2" style="text-align:left;">Pernyataan / Indikator</th>
                                        <th colspan="{{ count($q->matrix_columns ?? []) }}">{{ $q->scale_1_label ?: 'Skala 1' }}</th>
                                        <th colspan="{{ count($q->matrix_columns_secondary ?? []) }}">{{ $q->scale_2_label ?: 'Skala 2' }}</th>
                                    </tr>
                                    <tr>
                                        @foreach($q->matrix_columns ?? [] as $col1)
                                            <th>{{ $col1['label'] }}</th>
                                        @endforeach
                                        @foreach($q->matrix_columns_secondary ?? [] as $col2)
                                            <th>{{ $col2['label'] }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($q->matrix_rows ?? [] as $row)
                                        <tr>
                                            <td class="row-label">{{ $row['label'] }}</td>
                                            @foreach($q->matrix_columns ?? [] as $col1)
                                                <td class="cell-center">
                                                    <input type="radio" name="answers[{{ $q->id }}][{{ $row['code'] }}][scale_1]" value="{{ $col1['value'] }}" {{ $q->is_required ? 'required' : '' }}>
                                                </td>
                                            @endforeach
                                            @foreach($q->matrix_columns_secondary ?? [] as $col2)
                                                <td class="cell-center">
                                                    <input type="radio" name="answers[{{ $q->id }}][{{ $row['code'] }}][scale_2]" value="{{ $col2['value'] }}" {{ $q->is_required ? 'required' : '' }}>
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                    @elseif(!empty($caps['matrix_rows']))
                        <div class="matrix-table-wrap">
                            <table class="matrix-table">
                                <thead>
                                    <tr>
                                        <th style="text-align:left;">Pernyataan / Indikator</th>
                                        @foreach($q->matrix_columns ?? [] as $col)
                                            <th>{{ $col['label'] }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($q->matrix_rows ?? [] as $row)
                                        <tr>
                                            <td class="row-label">{{ $row['label'] }}</td>
                                            @foreach($q->matrix_columns ?? [] as $col)
                                                <td class="cell-center">
                                                    <input
                                                        type="{{ str_contains($tCode, 'checkbox') || str_contains($tCode, 'multi') ? 'checkbox' : 'radio' }}"
                                                        name="answers[{{ $q->id }}][{{ $row['code'] }}]{{ str_contains($tCode, 'checkbox') || str_contains($tCode, 'multi') ? '[]' : '' }}"
                                                        value="{{ $col['value'] }}"
                                                    >
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                    @elseif($catCode === 'multiple_choice' || str_contains($tCode, 'multiple') || str_contains($tCode, 'ranking'))
                        <div class="option-list">
                            @foreach($opts as $opt)
                                <label class="option-item">
                                    <input type="checkbox" name="answers[{{ $q->id }}][]" value="{{ $opt['value'] }}">
                                    <span>{{ $opt['label'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    @elseif(str_contains($tCode, 'dropdown') || str_contains($tCode, 'select'))
                        <select name="answers[{{ $q->id }}]" class="form-control" data-trigger-code="{{ $q->code }}" {{ $q->is_required ? 'required' : '' }}>
                            <option value="">-- Pilih Jawaban --</option>
                            @foreach($opts as $opt)
                                <option value="{{ $opt['value'] }}">{{ $opt['label'] }}</option>
                            @endforeach
                        </select>

                    @elseif(str_contains($tCode, 'rating') || str_contains($tCode, 'scale') || str_contains($tCode, 'nps'))
                        <div class="scale-pills">
                            @foreach($opts as $opt)
                                <label class="scale-pill">
                                    <input type="radio" name="answers[{{ $q->id }}]" value="{{ $opt['value'] }}" data-trigger-code="{{ $q->code }}" {{ $q->is_required ? 'required' : '' }}>
                                    <span>{{ $opt['label'] }}</span>
                                </label>
                            @endforeach
                        </div>

                    @elseif(!empty($caps['options']) || $catCode === 'single_choice')
                        <div class="option-list">
                            @foreach($opts as $opt)
                                <label class="option-item">
                                    <input type="radio" name="answers[{{ $q->id }}]" value="{{ $opt['value'] }}" data-trigger-code="{{ $q->code }}" {{ $q->is_required ? 'required' : '' }}>
                                    <span>{{ $opt['label'] }}</span>
                                </label>
                            @endforeach
                        </div>

                    @elseif(str_contains($tCode, 'organization'))
                        <select name="answers[{{ $q->id }}]" class="form-control" {{ $q->is_required ? 'required' : '' }}>
                            <option value="">-- Pilih Organisasi / Instansi --</option>
                            @foreach($organizations as $org)
                                <option value="{{ $org->id }}">{{ $org->name }}</option>
                            @endforeach
                        </select>

                    @elseif(str_contains($tCode, 'region'))
                        <div class="grid-three-col">
                            <select name="answers[{{ $q->id }}][province]" class="form-control" {{ $q->is_required ? 'required' : '' }}>
                                <option value="">-- Pilih Provinsi --</option>
                                @foreach($provinces as $prov)
                                    <option value="{{ $prov->code }}">{{ $prov->name }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="answers[{{ $q->id }}][regency]" class="form-control" placeholder="Nama Kabupaten/Kota">
                            <input type="text" name="answers[{{ $q->id }}][district]" class="form-control" placeholder="Nama Kecamatan">
                        </div>

                    @elseif(!empty($caps['mask']) || $tCode === 'mask')
                        <input
                            type="text"
                            name="answers[{{ $q->id }}]"
                            class="form-control mask-input"
                            data-mask="{{ $q->mask_pattern }}"
                            placeholder="{{ $q->mask_placeholder ?: $q->mask_pattern }}"
                            {{ $q->is_required ? 'required' : '' }}
                        >

                    @elseif(str_contains($tCode, 'slider'))
                        <div style="display:flex; align-items:center; gap:1rem;">
                            <input type="range" name="answers[{{ $q->id }}]" min="0" max="100" value="50" oninput="this.nextElementSibling.textContent = this.value" style="flex:1;">
                            <strong style="min-width:2.5rem; text-align:right;">50</strong>
                        </div>

                    @elseif(str_contains($tCode, 'number') || str_contains($tCode, 'numeric'))
                        <input type="number" step="any" name="answers[{{ $q->id }}]" class="form-control" placeholder="Masukkan angka..." {{ $q->is_required ? 'required' : '' }}>

                    @elseif(str_contains($tCode, 'date'))
                        <input type="date" name="answers[{{ $q->id }}]" class="form-control" {{ $q->is_required ? 'required' : '' }}>

                    @elseif(str_contains($tCode, 'time'))
                        <input type="time" name="answers[{{ $q->id }}]" class="form-control" {{ $q->is_required ? 'required' : '' }}>

                    @elseif(str_contains($tCode, 'email'))
                        <input type="email" name="answers[{{ $q->id }}]" class="form-control" placeholder="nama@domain.com" {{ $q->is_required ? 'required' : '' }}>

                    @elseif(str_contains($tCode, 'long') || str_contains($tCode, 'essay') || str_contains($tCode, 'paragraph'))
                        <textarea name="answers[{{ $q->id }}]" rows="3" class="form-control" placeholder="Tuliskan jawaban lengkap Anda..." {{ $q->is_required ? 'required' : '' }}></textarea>

                    @else
                        <input type="text" name="answers[{{ $q->id }}]" class="form-control" placeholder="Tuliskan jawaban singkat Anda..." {{ $q->is_required ? 'required' : '' }}>
                    @endif
                </div>
            @endforeach
            <div style="display:flex; justify-content:flex-end; gap:0.75rem; margin-top:1.5rem;">
                <a href="{{ route('home') }}" class="btn-outline">Batal</a>
                <button type="submit" class="btn-primary" style="padding: 0.85rem 2rem; font-size: 1rem;">
                    Kirim Jawaban ✓
                </button>
            </div>
        </form>
    </main>

    <footer class="site-footer">
        <div class="container footer-bottom">{{ $setting->footer_text }}</div>
    </footer>

    <script>
        const provSelect = document.getElementById('province_code');
        const regSelect = document.getElementById('regency_code');
        const distSelect = document.getElementById('district_code');

        if (provSelect) {
            provSelect.addEventListener('change', async function () {
                regSelect.innerHTML = '<option value="">Memuat...</option>';
                distSelect.innerHTML = '<option value="">-- Pilih Kecamatan --</option>';
                if (!this.value) {
                    regSelect.innerHTML = '<option value="">-- Pilih Kab/Kota --</option>';
                    return;
                }
                const res = await fetch(`{{ route('api.regions') }}?level=regency&parent=${encodeURIComponent(this.value)}`);
                const data = await res.json();
                regSelect.innerHTML = '<option value="">-- Pilih Kab/Kota --</option>' +
                    data.map(r => `<option value="${r.code}">${r.name}</option>`).join('');
            });

            regSelect.addEventListener('change', async function () {
                distSelect.innerHTML = '<option value="">Memuat...</option>';
                if (!this.value) {
                    distSelect.innerHTML = '<option value="">-- Pilih Kecamatan --</option>';
                    return;
                }
                const res = await fetch(`{{ route('api.regions') }}?level=district&parent=${encodeURIComponent(this.value)}`);
                const data = await res.json();
                distSelect.innerHTML = '<option value="">-- Pilih Kecamatan --</option>' +
                    data.map(d => `<option value="${d.code}">${d.name}</option>`).join('');
            });
        }

        document.querySelectorAll('.mask-input').forEach(input => {
            const pattern = input.dataset.mask || '';
            if (!pattern) return;

            input.addEventListener('input', function () {
                const raw = this.value.replace(/[^a-zA-Z0-9]/g, '');
                let formatted = '';
                let rawIdx = 0;

                for (let i = 0; i < pattern.length && rawIdx < raw.length; i++) {
                    const pChar = pattern[i];
                    const rChar = raw[rawIdx];

                    if (pChar === '9') {
                        if (/\d/.test(rChar)) {
                            formatted += rChar;
                            rawIdx++;
                        } else {
                            break;
                        }
                    } else if (pChar === 'a') {
                        if (/[a-zA-Z]/.test(rChar)) {
                            formatted += rChar;
                            rawIdx++;
                        } else {
                            break;
                        }
                    } else if (pChar === '*') {
                        formatted += rChar;
                        rawIdx++;
                    } else {
                        formatted += pChar;
                    }
                }
                this.value = formatted;
            });
        });

        function evaluateConditions() {
            const values = {};
            document.querySelectorAll('input[type="radio"]:checked, select[data-trigger-code]').forEach(el => {
                if (el.dataset.triggerCode && el.value !== '') {
                    values[el.dataset.triggerCode] = el.value;
                }
            });

            document.querySelectorAll('.question-block').forEach(block => {
                const key = block.dataset.condKey;
                const expected = block.dataset.condVal;
                if (!key) return;

                const matched = (values[key] !== undefined && String(values[key]) === String(expected));
                block.style.display = matched ? 'block' : 'none';
                block.querySelectorAll('input, textarea, select').forEach(inp => {
                    inp.disabled = !matched;
                });
            });
        }

        document.querySelectorAll('input[type="radio"], select[data-trigger-code]').forEach(el => {
            el.addEventListener('change', evaluateConditions);
        });
        evaluateConditions();
    </script>

</body>
</html>
