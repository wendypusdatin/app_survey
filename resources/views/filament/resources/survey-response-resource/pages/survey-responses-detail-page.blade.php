<x-filament-panels::page>
    @php
        $responses = $this->filteredResponses;
        $hasScoring = $this->hasScoring;
        $questions = $survey->questions;
        $totalAll = \App\Models\SurveyResponse::where('survey_id', $survey->id)->count();
        $totalOfficial = \App\Models\SurveyResponse::where('survey_id', $survey->id)->where('is_test', false)->count();
        $totalTest = \App\Models\SurveyResponse::where('survey_id', $survey->id)->where('is_test', true)->count();
    @endphp

    <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <a href="{{ \App\Filament\Resources\SurveyResponseResource::getUrl('index') }}" class="text-sm font-medium text-primary-600 hover:underline">
                    ← Kembali ke Daftar Instrumen
                </a>
                <h2 class="mt-1 text-xl font-bold text-gray-900 dark:text-white">{{ $survey->title }}</h2>
                <p class="text-sm text-gray-500">
                    Total Pertanyaan: <strong>{{ $questions->count() }} item</strong>
                    @if($hasScoring && $survey->assessmentStandard)
                        • Standar Penilaian: <strong>{{ $survey->assessmentStandard->name }}</strong>
                    @else
                        • Mode: <strong>Survei Non-Skor (Distribusi & Persentase)</strong>
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" wire:click="$set('testFilter', 'all')"
                    class="rounded-lg px-3 py-1.5 text-xs font-semibold {{ $testFilter === 'all' ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-700' }}">
                    Semua ({{ $totalAll }})
                </button>
                <button type="button" wire:click="$set('testFilter', 'official')"
                    class="rounded-lg px-3 py-1.5 text-xs font-semibold {{ $testFilter === 'official' ? 'bg-emerald-600 text-white' : 'bg-gray-100 text-gray-700' }}">
                    Resmi ({{ $totalOfficial }})
                </button>
                <button type="button" wire:click="$set('testFilter', 'test')"
                    class="rounded-lg px-3 py-1.5 text-xs font-semibold {{ $testFilter === 'test' ? 'bg-amber-600 text-white' : 'bg-gray-100 text-gray-700' }}">
                    Uji Coba ({{ $totalTest }})
                </button>
            </div>
        </div>
    </div>

    <div class="overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <table class="w-full text-left text-sm">
            <thead class="border-b bg-gray-50 text-xs uppercase text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                <tr>
                    <th class="sticky left-0 z-10 bg-gray-50 px-3 py-3 dark:bg-gray-800">#</th>
                    <th class="sticky left-8 z-10 min-w-[200px] bg-gray-50 px-3 py-3 dark:bg-gray-800">Responden & Waktu</th>
                    <th class="px-3 py-3">Status</th>
                    @if($hasScoring)
                        <th class="px-3 py-3">Skor & Predikat</th>
                    @endif
                    <th class="px-3 py-3">Aksi</th>
                    @foreach($questions as $idx => $q)
                        <th class="min-w-[210px] border-l px-3 py-3 font-medium" title="{{ $q->question_text }}">
                            <div class="text-[11px] font-bold text-primary-600">#{{ $idx + 1 }} • {{ $q->typeDefinition?->name ?? $q->question_type }}</div>
                            <div class="line-clamp-2 text-xs text-gray-700 dark:text-gray-200">{{ $q->question_text }}</div>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                @forelse($responses as $rIdx => $resp)
                    @php $ansByQ = $resp->answers->keyBy('question_id'); @endphp
                    <tr class="hover:bg-gray-50/80 dark:hover:bg-gray-800/60">
                        <td class="sticky left-0 z-10 bg-white px-3 py-3 font-semibold dark:bg-gray-900">{{ $rIdx + 1 }}</td>
                        <td class="sticky left-8 z-10 bg-white px-3 py-3 dark:bg-gray-900">
                            <div class="font-semibold text-gray-900 dark:text-white">{{ $resp->respondent_name ?: 'Anonim' }}</div>
                            <div class="text-xs text-gray-500">{{ optional($resp->submitted_at)->format('d M Y H:i') }}</div>
                        </td>
                        <td class="px-3 py-3">
                            <button type="button" wire:click="toggleTestStatus({{ $resp->id }})"
                                class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $resp->is_test ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                                {{ $resp->is_test ? 'Uji Coba' : 'Resmi' }}
                            </button>
                        </td>
                        @if($hasScoring)
                            <td class="px-3 py-3">
                                <span class="font-bold">{{ number_format((float) $resp->total_score, 2) }}</span>
                                @if($resp->assessment_result)
                                    <span class="ml-1 rounded bg-blue-100 px-2 py-0.5 text-xs font-semibold text-blue-800">{{ $resp->assessment_result }}</span>
                                @endif
                            </td>
                        @endif
                        <td class="whitespace-nowrap px-3 py-3">
                            <button type="button" wire:click="openDetail({{ $resp->id }})"
                                class="rounded-lg bg-primary-50 px-2.5 py-1 text-xs font-semibold text-primary-700 hover:bg-primary-100">
                                🔍 Lembar Utuh
                            </button>
                            <button type="button" wire:click="deleteResponse({{ $resp->id }})" wire:confirm="Hapus respons ini?"
                                class="ml-1 rounded-lg bg-red-50 px-2 py-1 text-xs font-semibold text-red-600 hover:bg-red-100">
                                Hapus
                            </button>
                        </td>
                        @foreach($questions as $q)
                            <td class="border-l px-3 py-3 text-xs text-gray-700 dark:text-gray-300">
                                {{ $this->formatAnswerLabel($q, $ansByQ->get($q->id)) }}
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $questions->count() + ($hasScoring ? 5 : 4) }}" class="px-4 py-8 text-center text-gray-500">
                            Belum ada data respons pada filter ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($this->selectedResponse)
        @php
            $detailResp = $this->selectedResponse;
            $detailAns = $detailResp->answers->keyBy('question_id');
        @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl dark:bg-gray-900">
                <div class="flex items-start justify-between border-b pb-4">
                    <div>
                        <span class="rounded bg-primary-100 px-2 py-0.5 text-xs font-bold text-primary-700">LEMBAR JAWABAN UTUH</span>
                        <h3 class="mt-1 text-lg font-bold text-gray-900 dark:text-white">{{ $detailResp->respondent_name ?: 'Responden Anonim' }}</h3>
                        <p class="text-xs text-gray-500">
                            Dikirim: {{ optional($detailResp->submitted_at)->format('d M Y H:i:s') }}
                            @if($hasScoring)
                                • Total Skor: <strong>{{ number_format((float) $detailResp->total_score, 2) }}</strong> ({{ $detailResp->assessment_result ?: '-' }})
                            @endif
                        </p>
                    </div>
                    <button type="button" wire:click="closeDetail" class="rounded-lg bg-gray-100 px-3 py-1.5 text-sm font-semibold text-gray-700 hover:bg-gray-200">
                        ✕ Tutup
                    </button>
                </div>

                <div class="mt-4 space-y-3">
                    @foreach($questions as $idx => $q)
                        <div class="rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                            <div class="text-xs font-semibold text-primary-600">#{{ $idx + 1 }} • {{ $q->typeDefinition?->name ?? $q->question_type }}</div>
                            <div class="mt-0.5 text-sm font-medium text-gray-900 dark:text-white">{{ $q->question_text }}</div>
                            <div class="mt-2 rounded bg-gray-50 px-3 py-2 text-sm font-semibold text-gray-800 dark:bg-gray-800 dark:text-gray-200">
                                {{ $this->formatAnswerLabel($q, $detailAns->get($q->id)) }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
</x-filament-panels::page>
