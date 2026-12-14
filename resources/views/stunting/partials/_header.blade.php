
        {{-- PAGE HEADER --}}
        <div class="bg-white border-b border-ant-split">
            <div class="w-full py-5 px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div>
                        <h2 class="ant-page-title flex items-center gap-2.5">
                            <span class="p-2 rounded-ant bg-success-50 text-success border border-success-100">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 8c-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4-1.79-4-4-4zm0-6C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2z" />
                                </svg>
                            </span>
                            Dashboard Pemantauan Balita Stunting
                        </h2>
                        <p class="ant-page-subtitle">GERCEP PENTING — Gerakan Cepat Percepatan
                            Intervensi Stunting</p>
                    </div>
                    <div class="flex flex-wrap items-center justify-start gap-2 md:justify-end">
                        <!-- Ekspor Excel -->
                        <a :href="'{{ route('stunting.export.excel') }}?desa=' + encodeURIComponent(selectedDesa || '') + '&bulan=' + encodeURIComponent(selectedBulan || '') + '&tahun=' + encodeURIComponent(selectedTahun || '') + '&search=' + encodeURIComponent(searchQuery || '')"
                            class="ant-btn ant-btn-default"
                            title="Ekspor Data ke Format Excel">
                            <svg class="w-3.5 h-3.5 shrink-0 text-success-600" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                </path>
                            </svg>
                            <span>Ekspor</span>
                        </a>

                        @can('import-data')
                        <!-- Import Excel / SQL -->
                        <button @click="showImportModal = true" type="button" title="Import Data Excel (e-PPGBM) atau Dump SQL"
                            class="ant-btn ant-btn-success">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                            </svg>
                            <span>Import</span>
                        </button>
                        @endcan

                        @can('create-data')
                        <!-- Tambah Data -->
                        <button @click="openAddModal()" type="button" title="Tambah Data Balita Baru"
                            class="ant-btn ant-btn-primary">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                    d="M12 4v16m8-8H4"></path>
                            </svg>
                            <span>Tambah Data</span>
                        </button>
                        @endcan

                        <!-- Aksi Lainnya -->
                        <x-dropdown align="right" width="w-56">
                            <x-slot name="trigger">
                                <button type="button" class="ant-btn ant-btn-default" title="Aksi lainnya"
                                    aria-label="Aksi lainnya">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                            d="M12 5h.01M12 12h.01M12 19h.01"></path>
                                    </svg>
                                </button>
                            </x-slot>

                            <x-slot name="content">
                                <!-- Panduan Indikator & Sistem Upsert -->
                                <button @click="showGuideModal = true" type="button"
                                    class="ant-dropdown-item w-full text-left"
                                    title="Petunjuk Indikator & Mekanisme Realtime">
                                    <svg class="h-4 w-4 shrink-0 text-ant-secondary" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>Panduan Indikator</span>
                                </button>

                                <!-- Ekspor SQL -->
                                <a :href="'{{ route('stunting.export.sql') }}?desa=' + encodeURIComponent(selectedDesa || '') + '&bulan=' + encodeURIComponent(selectedBulan || '') + '&tahun=' + encodeURIComponent(selectedTahun || '') + '&search=' + encodeURIComponent(searchQuery || '')"
                                    class="ant-dropdown-item"
                                    title="Ekspor Data ke Format SQL (.sql)">
                                    <svg class="h-4 w-4 shrink-0 text-ant-secondary" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4" />
                                    </svg>
                                    <span>Ekspor SQL</span>
                                </a>

                                <!-- Laporan Eksekutif SPM Stunting -->
                                <a :href="'{{ route('stunting.report.executive') }}?desa=' + encodeURIComponent(selectedDesa || '') + '&bulan=' + encodeURIComponent(selectedBulan || '') + '&tahun=' + encodeURIComponent(selectedTahun || '')"
                                    target="_blank" class="ant-dropdown-item"
                                    title="Cetak Ringkasan Eksekutif SPM Dinkes Stunting">
                                    <svg class="h-4 w-4 shrink-0 text-ant-secondary" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                        </path>
                                    </svg>
                                    <span>Laporan SPM</span>
                                </a>

                                @can('import-data')
                                <!-- Unduh Template Import -->
                                <a href="{{ route('stunting.import.template') }}" class="ant-dropdown-item"
                                    title="Unduh Template Import (semua kolom)">
                                    <svg class="h-4 w-4 shrink-0 text-ant-secondary" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span>Unduh Template</span>
                                </a>
                                @endcan

                                @can('clear-data')
                                <div class="my-1 h-px bg-ant-split"></div>
                                <!-- Clear Data Massive -->
                                <button @click="openClearMassiveModal()" type="button"
                                    class="ant-dropdown-item w-full text-left text-danger hover:bg-danger-50"
                                    title="Kosongkan Semua Data Balita Stunting">
                                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16">
                                        </path>
                                    </svg>
                                    <span>Clear Data</span>
                                </button>
                                @endcan
                            </x-slot>
                        </x-dropdown>
                    </div>
                </div>
            </div>
        </div>

        <div class="w-full py-6 px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- FILTER BAR --}}
            <div class="bg-white rounded-ant-lg border border-ant-split shadow-ant-card p-4">
                <div class="flex flex-wrap gap-3 items-end">
                    <div class="flex-1 min-w-[150px]">
                        <label class="ant-label">Desa / Kelurahan</label>
                        <select x-model="selectedDesa" @change="applyFilters()"
                            class="ant-select">
                            <option value="">Semua Desa</option>
                            @foreach ($desaList as $d)
                                <option value="{{ $d }}" @selected($selectedDesa === $d)>{{ $d }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex-1 min-w-[130px]">
                        <label class="ant-label">Bulan</label>
                        <select x-model="selectedBulan" @change="applyFilters()"
                            class="ant-select">
                            @foreach(['01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April', '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus', '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'] as $num => $name)
                                <option value="{{ $num }}" @selected($selectedBulan === $num)>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex-1 min-w-[100px]">
                        <label class="ant-label">Tahun</label>
                        <select x-model="selectedTahun" @change="applyFilters()"
                            class="ant-select">
                            @foreach ($yearList as $yr)
                                <option value="{{ $yr }}" @selected($selectedTahun == $yr)>{{ $yr }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex-1 min-w-[180px]">
                        <label class="ant-label">Cari Nama / NIK</label>
                        <input x-model="searchQuery" @input.debounce.400ms="applyFilters()" type="text"
                            placeholder="Nama atau NIK..."
                            class="ant-input">
                    </div>
                    <button @click="clearFilters()"
                        class="flex-none ant-btn ant-btn-default">
                        Reset
                    </button>
                </div>
            </div>
