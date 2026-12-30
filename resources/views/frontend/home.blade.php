<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $setting->site_title }}</title>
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
<body id="top">

    <header class="site-header {{ $setting->sticky_header ? 'is-sticky' : '' }}">
        <div class="container header-inner">
            <a href="{{ route('home') }}" class="brand-box">
                @if($setting->logo_path)
                    <img src="{{ asset('storage/' . $setting->logo_path) }}" alt="Logo" class="brand-logo">
                @else
                    <div class="brand-fallback">S</div>
                @endif
                <div>
                    <div class="brand-title">{{ $setting->site_title }}</div>
                    @if($setting->site_subtitle)
                        <div class="brand-subtitle">{{ $setting->site_subtitle }}</div>
                    @endif
                </div>
            </a>

            @if(!empty($setting->header_menus))
                <nav class="nav-menu">
                    @foreach($setting->header_menus as $menu)
                        <a href="{{ $menu['url'] ?? '#' }}">{{ $menu['label'] ?? '' }}</a>
                    @endforeach
                </nav>
            @endif

            @if($setting->show_login_button)
                <a href="{{ url('/admin') }}" class="btn-outline">Login Operator</a>
            @endif
        </div>
    </header>

    <section class="hero-section">
        <div class="hero-inner">
            @if($setting->hero_badge)
                <span class="hero-badge">{{ $setting->hero_badge }}</span>
            @endif

            <h1 class="hero-title">{{ $setting->hero_title }}</h1>

            @if($setting->hero_description)
                <p class="hero-desc">{{ $setting->hero_description }}</p>
            @endif

            @if($setting->show_short_code_box)
                <form action="{{ route('portal.resolve_code') }}" method="POST" class="shortcode-form">
                    @csrf
                    <input
                        type="text"
                        name="short_code"
                        maxlength="16"
                        placeholder="Masukkan Kode Akses / Short Code..."
                        class="shortcode-input"
                        required
                    >
                    <button type="submit" class="btn-primary">Buka Link</button>
                </form>
                @error('short_code')
                    <p style="margin-top: 0.5rem; font-size: 0.8rem; color: #fde68a; font-weight: 600;">{{ $message }}</p>
                @enderror
            @endif
        </div>
    </section>

    @if($setting->show_statistics_counter)
        <div class="stats-wrapper">
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number">{{ $stats['active_surveys'] }}</div>
                    <div class="stat-label">Instrumen Publik Aktif</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">{{ number_format($stats['total_responses']) }}</div>
                    <div class="stat-label">Total Partisipasi Responden</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">{{ $stats['total_modules'] }}</div>
                    <div class="stat-label">Kategori Modul Aktif</div>
                </div>
            </div>
        </div>
    @endif
    <main id="katalog" class="container main-content">
        <div class="section-header">
            <div>
                <h2 class="section-title">Katalog Instrumen Publik</h2>
                <p class="section-subtitle">Pilih kategori atau instrumen di bawah ini untuk mulai mengisi kuesioner.</p>
            </div>

            <form method="GET" action="{{ route('home') }}#katalog" class="search-form">
                @if($selectedModule !== '')
                    <input type="hidden" name="modul" value="{{ $selectedModule }}">
                @endif
                <input
                    type="text"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari judul instrumen..."
                    class="search-input"
                >
                <button type="submit" class="btn-primary">Cari</button>
                @if($search !== '' || $selectedModule !== '')
                    <a href="{{ route('home') }}#katalog" class="btn-outline">Reset</a>
                @endif
            </form>
        </div>

        @if($activeFilterModules->count() > 1)
            <div class="filter-tabs">
                <a href="{{ route('home', ['q' => $search ?: null]) }}#katalog" class="filter-tab {{ $selectedModule === '' ? 'active' : '' }}">
                    Semua Kategori
                </a>
                @foreach($activeFilterModules as $modTab)
                    <a href="{{ route('home', ['modul' => $modTab->code, 'q' => $search ?: null]) }}#katalog" class="filter-tab {{ $selectedModule === $modTab->code ? 'active' : '' }}">
                        {{ $modTab->name }}
                    </a>
                @endforeach
            </div>
        @endif

        @if(empty($groupedSections))
            <div class="empty-box">
                <p>Belum ada instrumen publik yang aktif saat ini.</p>
            </div>
        @else
            <div class="module-stack">
                @foreach($groupedSections as $section)
                    @php
                        $mod = $section['module'];
                        $items = $section['items'];
                        $totalCount = $section['total_count'];
                    @endphp

                    <section class="module-box">
                        <div class="module-box-header">
                            <div>
                                <div class="module-title-row">
                                    <span class="module-dot"></span>
                                    <h3 class="module-title">{{ $mod->name }}</h3>
                                    <span class="module-count">{{ $totalCount }} Instrumen</span>
                                </div>
                                @if($mod->description)
                                    <p class="section-subtitle" style="margin-top: 0.25rem;">{{ $mod->description }}</p>
                                @endif
                            </div>

                            @if($totalCount > $items->count() && $selectedModule === '')
                                <a href="{{ route('home', ['modul' => $mod->code]) }}#katalog" style="font-size: 0.85rem; font-weight: 700; color: var(--color-primary);">
                                    Lihat Semua ({{ $totalCount }}) →
                                </a>
                            @endif
                        </div>

                        <div class="grid-two-col">
                            @foreach($items as $item)
                                <div class="survey-card">
                                    <div>
                                        <div class="card-meta-top">
                                            <span class="badge-group">{{ $item->group?->name ?? $mod->name }}</span>
                                            <span style="font-size: 0.75rem; color: #64748b;">
                                                {{ $item->period_label ? $item->period_label . ' • ' : '' }}{{ $item->questions_count }} Pertanyaan
                                            </span>
                                        </div>

                                        <h4 class="card-title">{{ $item->title }}</h4>
                                        <p class="card-desc">
                                            {{ $item->description ?: 'Silakan klik tombol Mulai Isi untuk berpartisipasi dalam pengisian instrumen ini.' }}
                                        </p>
                                    </div>

                                    <div class="card-footer">
                                        <span>
                                            @if($item->ends_at)
                                                Batas: <strong>{{ $item->ends_at->format('d M Y') }}</strong>
                                            @else
                                                Kode: <strong>{{ $item->short_code }}</strong>
                                            @endif
                                        </span>
                                        <a href="{{ route('survey.fill', ['shortCode' => $item->short_code]) }}" class="btn-primary">
                                            Mulai Isi →
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        @endif

        @if(!empty($setting->info_cards))
            <section id="informasi" class="info-section">
                <div class="grid-three-col">
                    @foreach($setting->info_cards as $card)
                        <div class="info-card">
                            <h4>{{ $card['title'] ?? '' }}</h4>
                            <p>{{ $card['description'] ?? '' }}</p>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </main>

    <footer id="footer" class="site-footer">
        <div class="container footer-grid">
            <div>
                <div class="brand-title" style="margin-bottom: 0.5rem;">{{ $setting->site_title }}</div>
                <p class="section-subtitle">{{ $setting->footer_about }}</p>
            </div>

            <div>
                <div class="footer-heading">Tautan Cepat</div>
                @if(!empty($setting->footer_links))
                    <ul class="footer-list">
                        @foreach($setting->footer_links as $link)
                            <li><a href="{{ $link['url'] ?? '#' }}">{{ $link['label'] ?? '' }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div>
                <div class="footer-heading">Kontak & Layanan</div>
                <ul class="footer-list">
                    @if($setting->contact_address)
                        <li>Alamat: {{ $setting->contact_address }}</li>
                    @endif
                    @if($setting->contact_email)
                        <li>Email: {{ $setting->contact_email }}</li>
                    @endif
                    @if($setting->contact_phone)
                        <li>Telepon: {{ $setting->contact_phone }}</li>
                    @endif
                    @if($setting->service_hours)
                        <li>Jam Layanan: {{ $setting->service_hours }}</li>
                    @endif
                </ul>
            </div>
        </div>

        <div class="container footer-bottom">
            {{ $setting->footer_text }}
        </div>
    </footer>

</body>
</html>
