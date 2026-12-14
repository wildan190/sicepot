        <!-- PAGE HEADER -->
        <div class="bg-white border-b border-ant-split">
            <div class="max-w-7xl mx-auto py-5 px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div>
                        <h2 class="ant-page-title flex items-center gap-2.5">
                            <span class="p-2 rounded-ant bg-primary-50 text-primary border border-primary-100">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z">
                                    </path>
                                </svg>
                            </span>
                            Sinergi gerakan aksi peduli ibu hamil di wilayah
                        </h2>
                        <p class="ant-page-subtitle">Satu data bergerak bersama selamatkan ibu
                            hamil di wilayah</p>
                    </div>
                    <div class="flex flex-wrap items-center justify-start gap-2 md:justify-end">
                        <!-- Ekspor Excel -->
                        <a :href="`{{ route('anc.export.excel') }}?kabupaten=${encodeURIComponent(selectedKabupaten)}&kelurahan=${encodeURIComponent(selectedKelurahan)}&bulan=${encodeURIComponent(selectedBulan)}&search=${encodeURIComponent(searchQuery)}`"
                            title="Unduh Rekapitulasi Data Excel"
                            class="ant-btn ant-btn-default">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                </path>
                            </svg>
                            <span>Ekspor</span>
                        </a>

                        @can('import-data')
                        <!-- Import Excel / CSV -->
                        <button @click="showImportModal = true" type="button" title="Import Data Excel atau CSV"
                            class="ant-btn ant-btn-default">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12">
                                </path>
                            </svg>
                            <span>Import</span>
                        </button>
                        @endcan

                        @can('create-data')
                        <!-- Tambah Data -->
                        <button @click="openAddModal()" type="button" title="Tambah Data Baru"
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
                                <!-- Laporan Eksekutif SPM Dinkes -->
                                <a :href="`{{ route('anc.report.executive') }}?kabupaten=${encodeURIComponent(selectedKabupaten)}&kelurahan=${encodeURIComponent(selectedKelurahan)}&bulan=${encodeURIComponent(selectedBulan)}`"
                                    target="_blank" class="ant-dropdown-item"
                                    title="Cetak Ringkasan Eksekutif SPM Dinkes">
                                    <svg class="h-4 w-4 shrink-0 text-ant-secondary" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                        </path>
                                    </svg>
                                    <span>Laporan SPM</span>
                                </a>

                                <!-- Uji Coba Suara Sirine H-1 -->
                                <button @click="testSirineAudio()" type="button" class="ant-dropdown-item w-full text-left"
                                    title="Uji Coba Suara Sirine Peringatan H-1">
                                    <svg class="h-4 w-4 shrink-0 text-ant-secondary" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z">
                                        </path>
                                    </svg>
                                    <span>Tes Sirine</span>
                                </button>

                                @can('manage-settings')
                                <!-- Uji Coba Alert Kelahiran (PieSocket WebSocket) -->
                                <button @click="triggerTestBirthAlert()" :disabled="isTestingBirthAlert" type="button"
                                    class="ant-dropdown-item w-full text-left"
                                    title="Kirim Sinyal Uji Coba WebSocket Alert Kelahiran ke HP & Desktop">
                                    <svg class="h-4 w-4 shrink-0 text-ant-secondary" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9">
                                        </path>
                                    </svg>
                                    <span x-show="!isTestingBirthAlert">Tes Alert Kelahiran</span>
                                    <span x-show="isTestingBirthAlert">Mengirim...</span>
                                </button>
                                @endcan

                                @can('import-data')
                                <!-- Unduh Template Import -->
                                <a href="{{ route('anc.import.template') }}" class="ant-dropdown-item"
                                    title="Unduh Template Import (semua kolom)">
                                    <svg class="h-4 w-4 shrink-0 text-ant-secondary" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                        </path>
                                    </svg>
                                    <span>Unduh Template</span>
                                </a>
                                @endcan

                                @can('clear-data')
                                <div class="my-1 h-px bg-ant-split"></div>
                                <!-- Clear All Data -->
                                <button @click="showClearAllModal = true" type="button"
                                    class="ant-dropdown-item w-full text-left text-danger hover:bg-danger-50"
                                    title="Hapus Seluruh Data ANC">
                                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                    </svg>
                                    <span>Clear All Data</span>
                                </button>
                                @endcan
                            </x-slot>
                        </x-dropdown>
                    </div>
                </div>
            </div>
        </div>

        <!-- MAIN DASHBOARD CONTENT -->
        <div class="py-6 bg-ant-layout min-h-screen">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
