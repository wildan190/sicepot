            {{-- KPI CARDS: STATUS PERTUMBUHAN & STUNTING --}}
            <div>
                <div class="flex items-center justify-between mb-2.5">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-success animate-pulse"></span>
                        <h3 class="text-xs font-bold text-ant-title uppercase tracking-wider">Status Stunting &
                            Pertumbuhan</h3>
                        <span class="text-[11px] text-ant-secondary font-normal">(Sinkronisasi Realtime &
                            Create/Update)</span>
                    </div>
                    <button @click="showGuideModal = true" type="button"
                        class="ant-btn ant-btn-text ant-btn-sm text-success">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Penjelasan Indikator</span>
                    </button>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    {{-- Total Balita (Bulan 1 s/d 12 - Tanpa Filter Bulan) --}}
                    <!-- <div
                        class="bg-white rounded-ant-lg border border-ant-split shadow-ant-card p-4 col-span-1 relative group">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="ant-statistic-title font-semibold uppercase tracking-wide">Total Balita</p>
                                <span class="text-[10px] text-success-600 font-medium">(Bulan 1 - 12)</span>
                            </div>
                            <button type="button" @click="showGuideModal = true"
                                class="p-1 rounded-full text-ant-secondary hover:text-success-600 hover:bg-ant-split transition cursor-pointer"
                                title="Klik untuk penjelasan detail indikator">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </button>
                        </div>
                        <p class="ant-statistic-content mt-1"
                            x-text="stats.totalBalitaAllMonths ?? '{{ $totalBalitaAllMonths }}'"></p>
                        <p class="text-xs text-ant-secondary mt-1"
                            x-text="'(' + (stats.totalPengukuranAllMonths ?? '{{ $totalPengukuranAllMonths }}') + ' total rekaman)'">
                        </p>
                    </div> -->
                    {{-- Kasus Stunting Aktif (Pendek + Sangat Pendek) --}}
                    <div
                        class="bg-danger-50 rounded-ant-lg border border-danger-100 shadow-ant-card p-4 col-span-1 relative group">
                        <div class="flex items-center justify-between">
                            <p class="ant-statistic-title font-semibold uppercase tracking-wide text-danger">Kasus Stunting</p>
                            <button type="button" @click="showGuideModal = true"
                                class="p-1 rounded-full text-danger-400 hover:text-danger-600 hover:bg-danger-100 transition cursor-pointer"
                                title="Klik untuk penjelasan detail indikator">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </button>
                        </div>
                        <p class="ant-statistic-content mt-1 text-danger"
                            x-text="stats.stuntingTotal ?? '{{ $stuntingTotal }}'"></p>
                        <p class="text-xs text-danger-400 mt-1">Pendek + Sangat Pendek</p>
                    </div>
                    {{-- Sangat Pendek --}}
                    <div
                        class="bg-danger-50 rounded-ant-lg border border-danger-200 shadow-ant-card p-4 relative group">
                        <div class="flex items-center justify-between">
                            <p class="ant-statistic-title font-semibold uppercase tracking-wide text-danger">Sangat Pendek</p>
                            <button type="button" @click="showGuideModal = true"
                                class="p-1 rounded-full text-danger-500 hover:text-danger-700 hover:bg-danger-100 transition cursor-pointer"
                                title="Klik untuk penjelasan detail indikator">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </button>
                        </div>
                        <p class="ant-statistic-content mt-1 text-danger"
                            x-text="stats.sangatPendekCount ?? '{{ $sangatPendekCount }}'"></p>
                        <p class="text-xs text-danger-500 mt-1">TB/U: Sangat Pendek</p>
                    </div>
                    {{-- Pendek --}}
                    <div
                        class="bg-warning-50 rounded-ant-lg border border-warning-100 shadow-ant-card p-4 relative group">
                        <div class="flex items-center justify-between">
                            <p class="ant-statistic-title font-semibold uppercase tracking-wide text-warning-600">Pendek</p>
                            <button type="button" @click="showGuideModal = true"
                                class="p-1 rounded-full text-warning-500 hover:text-warning-700 hover:bg-warning-100 transition cursor-pointer"
                                title="Klik untuk penjelasan detail indikator">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </button>
                        </div>
                        <p class="ant-statistic-content mt-1 text-warning-600"
                            x-text="stats.pendekCount ?? '{{ $pendekCount }}'"></p>
                        <p class="text-xs text-warning-500 mt-1">TB/U: Pendek</p>
                    </div>
                </div>
            </div>

            {{-- KPI: STATUS GIZI ANTROPOMETRI (TB/U, BB/U, BB/TB) --}}
            <div>
                <div class="flex items-center justify-between mb-2.5">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-primary"></span>
                        <h3 class="text-xs font-bold text-ant-title uppercase tracking-wider">Status Gizi Antropometri
                        </h3>
                        <span class="text-[11px] text-ant-secondary font-normal">(Indeks TB/U, BB/U &amp; BB/TB)</span>
                    </div>
                    <button @click="showGuideModal = true" type="button"
                        class="ant-btn ant-btn-text ant-btn-sm text-primary">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Penjelasan Indikator</span>
                    </button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">

                    {{-- TB/U (Stunting) --}}
                    <div class="bg-danger-50 rounded-ant-lg border border-danger-100 shadow-ant-card p-4 relative group">
                        <div class="flex items-center justify-between">
                            <p class="ant-statistic-title font-semibold uppercase tracking-wide text-danger">TB/U ·
                                Stunting</p>
                            <button type="button" @click="showGuideModal = true"
                                class="p-1 rounded-full text-danger-400 hover:text-danger-600 hover:bg-danger-100 transition cursor-pointer"
                                title="Klik untuk penjelasan detail indikator">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </button>
                        </div>
                        <p class="ant-statistic-content mt-1 text-danger"
                            x-text="(stats.pendekCount ?? {{ $pendekCount }}) + (stats.sangatPendekCount ?? {{ $sangatPendekCount }})"></p>
                        <p class="text-xs text-danger-400 mt-1">Total Pendek + Sangat Pendek</p>
                        <div class="mt-2 flex flex-wrap gap-1.5 text-[11px]">
                            <span class="px-1.5 py-0.5 rounded bg-white/70 text-success-600 font-medium">Normal <b
                                    x-text="stats.normalCount ?? '{{ $normalCount }}'"></b></span>
                            <span class="px-1.5 py-0.5 rounded bg-white/70 text-warning-600 font-medium">Pendek <b
                                    x-text="stats.pendekCount ?? '{{ $pendekCount }}'"></b></span>
                            <span class="px-1.5 py-0.5 rounded bg-white/70 text-danger-600 font-medium">Sgt Pendek <b
                                    x-text="stats.sangatPendekCount ?? '{{ $sangatPendekCount }}'"></b></span>
                        </div>
                    </div>

                    {{-- BB/U (Underweight) --}}
                    <div
                        class="bg-warning-50 rounded-ant-lg border border-warning-100 shadow-ant-card p-4 relative group">
                        <div class="flex items-center justify-between">
                            <p class="ant-statistic-title font-semibold uppercase tracking-wide text-warning-600">BB/U ·
                                Underweight</p>
                            <button type="button" @click="showGuideModal = true"
                                class="p-1 rounded-full text-warning-500 hover:text-warning-700 hover:bg-warning-100 transition cursor-pointer"
                                title="Klik untuk penjelasan detail indikator">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </button>
                        </div>
                        <p class="ant-statistic-content mt-1 text-warning-600"
                            x-text="(stats.bbuKurangCount ?? {{ $bbuKurangCount }}) + (stats.bbuSangatKurangCount ?? {{ $bbuSangatKurangCount }})"></p>
                        <p class="text-xs text-warning-500 mt-1">Total Gizi Kurang + Sangat Kurang</p>
                        <div class="mt-2 flex flex-wrap gap-1.5 text-[11px]">
                            <span class="px-1.5 py-0.5 rounded bg-white/70 text-success-600 font-medium">Gizi Baik <b
                                    x-text="stats.bbuGiziBaikCount ?? '{{ $bbuGiziBaikCount }}'"></b></span>
                            <span class="px-1.5 py-0.5 rounded bg-white/70 text-warning-600 font-medium">Kurang <b
                                    x-text="stats.bbuKurangCount ?? '{{ $bbuKurangCount }}'"></b></span>
                            <span class="px-1.5 py-0.5 rounded bg-white/70 text-danger-600 font-medium">Sgt Kurang <b
                                    x-text="stats.bbuSangatKurangCount ?? '{{ $bbuSangatKurangCount }}'"></b></span>
                            <span class="px-1.5 py-0.5 rounded bg-white/70 text-primary-600 font-medium">Risiko/Lebih <b
                                    x-text="(stats.bbuRisikoLebihCount ?? {{ $bbuRisikoLebihCount }}) + (stats.bbuLebihCount ?? {{ $bbuLebihCount }}) + (stats.bbuObesitasCount ?? {{ $bbuObesitasCount }})"></b></span>
                        </div>
                    </div>

                    {{-- BB/TB (Wasting) --}}
                    <div
                        class="bg-primary-50 rounded-ant-lg border border-primary-100 shadow-ant-card p-4 relative group">
                        <div class="flex items-center justify-between">
                            <p class="ant-statistic-title font-semibold uppercase tracking-wide text-primary-600">BB/TB
                                · Wasting</p>
                            <button type="button" @click="showGuideModal = true"
                                class="p-1 rounded-full text-primary-400 hover:text-primary-600 hover:bg-primary-100 transition cursor-pointer"
                                title="Klik untuk penjelasan detail indikator">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </button>
                        </div>
                        <p class="ant-statistic-content mt-1 text-primary-600"
                            x-text="stats.bbtbGiziKurangCount ?? '{{ $bbtbGiziKurangCount }}'"></p>
                        <p class="text-xs text-primary-400 mt-1">Total Gizi Kurang (Wasting)</p>
                        <div class="mt-2 flex flex-wrap gap-1.5 text-[11px]">
                            <span class="px-1.5 py-0.5 rounded bg-white/70 text-success-600 font-medium">Normal <b
                                    x-text="stats.bbtbGiziBaikCount ?? '{{ $bbtbGiziBaikCount }}'"></b></span>
                            <span class="px-1.5 py-0.5 rounded bg-white/70 text-warning-600 font-medium">Gizi Kurang <b
                                    x-text="stats.bbtbGiziKurangCount ?? '{{ $bbtbGiziKurangCount }}'"></b></span>
                            <span class="px-1.5 py-0.5 rounded bg-white/70 text-primary-600 font-medium">Gizi Lebih <b
                                    x-text="stats.bbtbGiziLebihCount ?? '{{ $bbtbGiziLebihCount }}'"></b></span>
                            <span class="px-1.5 py-0.5 rounded bg-white/70 text-danger-600 font-medium">Obesitas <b
                                    x-text="stats.bbtbObesitasCount ?? '{{ $bbtbObesitasCount }}'"></b></span>
                        </div>
                    </div>
                </div>
            </div>
