<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terima Kasih — {{ $setting->site_title }}</title>
    @if($setting->favicon_path)
        <link rel="icon" href="{{ asset('storage/' . $setting->favicon_path) }}">
    @endif
    <link rel="stylesheet" href="{{ asset('css/portal-theme.css') }}">
    <style>
        :root {
            --color-primary: {{ $setting->primary_color ?? '#0f766e' }};
            --color-secondary: {{ $setting->secondary_color ?? '#0369a1' }};
        }
    </style>
</head>
<body>

    <main class="container-narrow main-content" style="display:flex; align-items:center; justify-content:center;">
        <div class="form-card" style="text-align:center; padding: 3rem 2rem; width:100%;">
            <div style="width:4rem; height:4rem; border-radius:9999px; background:#ccfbf1; color:var(--color-primary); display:flex; align-items:center; justify-content:center; font-size:2rem; font-weight:800; margin:0 auto 1.25rem;">
                ✓
            </div>

            <h1 class="section-title">Terima Kasih Atas Partisipasi Anda!</h1>

            <p class="section-subtitle" style="margin-top:0.5rem; max-width:520px; margin-left:auto; margin-right:auto;">
                {{ $survey->closing_message ?: 'Jawaban Anda telah berhasil direkam ke dalam sistem secara aman.' }}
            </p>

            @if($response && $response->assessment_result)
                <div style="margin: 1.5rem auto; padding: 1.25rem; border-radius: 1rem; background: #f0fdfa; border: 1px solid #99f6e4; max-width: 420px;">
                    <div style="font-size: 0.8rem; color: #64748b;">Hasil Evaluasi / Kelayakan</div>
                    <div style="font-size: 1.5rem; font-weight: 800; color: var(--color-primary); margin-top: 0.25rem;">
                        {{ $response->assessment_result }} (Skor: {{ number_format($response->total_score, 2) }})
                    </div>
                </div>
            @endif

            <div style="margin-top: 2rem;">
                <a href="{{ route('home') }}" class="btn-primary">Kembali ke Halaman Utama</a>
            </div>
        </div>
    </main>

</body>
</html>
