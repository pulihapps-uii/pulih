@extends('layouts.public', ['activeNav' => 'services'])

@section('title', 'Layanan Kesehatan')
@section('meta_description', 'Daftar layanan kesehatan, penjelasan setiap layanan, persyaratan pelayanan, dan jadwal pelayanan UPTD Puskesmas Sukamaju.')

@php
    use Illuminate\Support\Facades\Route;
    $patientLoginUrl = Route::has('patient.login') ? route('patient.login') : url('/login');
    $contactUrl = Route::has('public.contact') ? route('public.contact') : url('/kontak');
@endphp

@section('content')
    <x-public.breadcrumb
        title="Layanan Kesehatan"
        description="Informasi daftar layanan kesehatan, penjelasan tiap unit layanan, persyaratan pendaftaran, dan jadwal pelayanan di UPTD Puskesmas Sukamaju."
        :items="[['label' => 'Layanan Kesehatan']]"
    />

    {{-- 1. Daftar & Pencarian Layanan Kesehatan --}}
    <section id="daftar-layanan" class="pk-section" aria-labelledby="serviceListHeading" data-pk-filter-scope>
        <div class="pulih-container">
            <x-public.section-heading
                eyebrow="Daftar Pelayanan"
                eyebrow-icon="bi-heart-pulse-fill"
                heading-id="serviceListHeading"
                title="Jenis Layanan Kesehatan"
                description="Gunakan kotak pencarian atau pilih kategori di bawah ini untuk menemukan informasi layanan yang Anda butuhkan dengan cepat."
            />

            {{-- Search Bar + Category Filters --}}
            <div class="pulih-card p-3 p-md-4 mb-4">
                <div class="row g-3 align-items-center">
                    <div class="col-lg-5">
                        <label for="serviceSearchInput" class="visually-hidden">Cari layanan kesehatan</label>
                        <div class="pulih-search-box">
                            <i class="bi bi-search pulih-text-muted" aria-hidden="true"></i>
                            <input
                                type="search"
                                id="serviceSearchInput"
                                class="pulih-search-input"
                                placeholder="Cari layanan (mis. Poli Umum, PTM, KIA, Lab)..."
                                data-pk-filter-search
                            >
                        </div>
                    </div>

                    <div class="col-lg-7">
                        <div class="pk-filter-bar" role="group" aria-label="Filter kategori layanan">
                            <button type="button" class="pk-filter-chip is-active" data-pk-filter-btn="all" aria-pressed="true">
                                Semua Layanan
                            </button>
                            <button type="button" class="pk-filter-chip" data-pk-filter-btn="pemeriksaan" aria-pressed="false">
                                Pemeriksaan
                            </button>
                            <button type="button" class="pk-filter-chip" data-pk-filter-btn="ptm" aria-pressed="false">
                                PTM &amp; PULIH
                            </button>
                            <button type="button" class="pk-filter-chip" data-pk-filter-btn="kia" aria-pressed="false">
                                KIA &amp; Imunisasi
                            </button>
                            <button type="button" class="pk-filter-chip" data-pk-filter-btn="penunjang" aria-pressed="false">
                                Penunjang &amp; Edukasi
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Service Cards Grid --}}
            <div class="row g-4" data-pk-filter-grid>
                <div class="col-md-6 col-lg-4" data-pk-filter-col>
                    <x-public.service-card
                        icon="bi-clipboard2-pulse-fill"
                        title="Poli Pemeriksaan Umum"
                        category="Pemeriksaan"
                        category-key="pemeriksaan"
                        description="Pelayanan pemeriksaan kesehatan umum, konsultasi keluhan penyakit akut maupun kronis, pengobatan dasar, serta surat keterangan kesehatan sesuai ketentuan."
                        schedule="[Sesuai jadwal poli umum]"
                        :link-url="'#persyaratan-pelayanan'"
                        link-label="Lihat syarat"
                    />
                </div>

                <div class="col-md-6 col-lg-4" data-pk-filter-col>
                    <x-public.service-card
                        icon="bi-activity"
                        title="Pelayanan PTM & Kontrol PULIH"
                        category="PTM & PULIH"
                        category-key="ptm"
                        status-label="Terintegrasi PULIH"
                        status-tone="success"
                        description="Pemantauan rutin Penyakit Tidak Menular (seperti hipertensi dan diabetes melitus) disertai pencatatan jadwal kontrol berkala dan pengingat resmi via email melalui sistem PULIH."
                        schedule="[Sesuai jadwal layanan PTM]"
                        :link-url="$patientLoginUrl"
                        link-label="Portal Pasien"
                    />
                </div>

                <div class="col-md-6 col-lg-4" data-pk-filter-col>
                    <x-public.service-card
                        icon="bi-emoji-smile-fill"
                        title="Poli Kesehatan Gigi & Mulut"
                        category="Pemeriksaan"
                        category-key="pemeriksaan"
                        description="Pemeriksaan kondisi gigi dan jaringan mulut, konseling kesehatan gigi keluarga, serta tindakan perawatan gigi tingkat pertama."
                        schedule="[Sesuai jadwal poli gigi]"
                        :link-url="'#persyaratan-pelayanan'"
                        link-label="Lihat syarat"
                    />
                </div>

                <div class="col-md-6 col-lg-4" data-pk-filter-col>
                    <x-public.service-card
                        icon="bi-people-fill"
                        title="Kesehatan Ibu, Anak & KB (KIA/KB)"
                        category="KIA & Imunisasi"
                        category-key="kia"
                        description="Pemeriksaan kehamilan rutin, layanan pascasalin, pemantauan tumbuh kembang bayi dan balita, serta konsultasi dan pelayanan Keluarga Berencana."
                        schedule="[Sesuai jadwal KIA/KB]"
                        :link-url="'#persyaratan-pelayanan'"
                        link-label="Lihat syarat"
                    />
                </div>

                <div class="col-md-6 col-lg-4" data-pk-filter-col>
                    <x-public.service-card
                        icon="bi-shield-check"
                        title="Pelayanan Imunisasi"
                        category="KIA & Imunisasi"
                        category-key="kia"
                        description="Pelayanan imunisasi dasar dan lanjutan sesuai program kesehatan pemerintah dengan pendampingan petugas kesehatan."
                        schedule="[Sesuai jadwal imunisasi]"
                        :link-url="'#jadwal-pelayanan'"
                        link-label="Lihat jadwal"
                    />
                </div>

                <div class="col-md-6 col-lg-4" data-pk-filter-col>
                    <x-public.service-card
                        icon="bi-capsule-pill"
                        title="Pelayanan Kefarmasian"
                        category="Penunjang"
                        category-key="penunjang"
                        description="Penyerahan obat berdasarkan resep tenaga medis Puskesmas dilengkapi informasi dosis, cara penggunaan, dan penyimpanan obat."
                        schedule="[Mengikuti jam pelayanan]"
                        :link-url="'#jadwal-pelayanan'"
                        link-label="Lihat jadwal"
                    />
                </div>

                <div class="col-md-6 col-lg-4" data-pk-filter-col>
                    <x-public.service-card
                        icon="bi-eyedropper"
                        title="Laboratorium Dasar"
                        category="Penunjang"
                        category-key="penunjang"
                        description="Pemeriksaan laboratorium klinis dasar atas rujukan internal poli untuk membantu penegakan diagnosis dan evaluasi pengobatan."
                        schedule="[Sesuai jam pelayanan lab]"
                        :link-url="'#jadwal-pelayanan'"
                        link-label="Lihat jadwal"
                    />
                </div>

                <div class="col-md-6 col-lg-4" data-pk-filter-col>
                    <x-public.service-card
                        icon="bi-megaphone-fill"
                        title="Konseling Gizi & Promosi Kesehatan"
                        category="Penunjang"
                        category-key="penunjang"
                        description="Edukasi pola makan sehat, pencegahan penyakit berbasis perilaku hidup bersih dan sehat (PHBS), serta konseling kesehatan keluarga."
                        schedule="[Sesuai jadwal konseling]"
                        :link-url="$contactUrl"
                        link-label="Tanya petugas"
                    />
                </div>
            </div>

            {{-- Empty state when live filter finds nothing --}}
            <div class="pulih-card p-4 text-center mt-4 pk-is-hidden" data-pk-filter-empty role="status">
                <i class="bi bi-search fs-2 text-primary mb-2 d-block" aria-hidden="true"></i>
                <h3 class="h5 fw-bold mb-1">Layanan tidak ditemukan</h3>
                <p class="pulih-text-secondary mb-3">Coba ubah kata kunci pencarian atau pilih kategori "Semua Layanan".</p>
                <button type="button" class="btn-pulih-soft" data-pk-filter-reset>
                    <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                    <span>Tampilkan Semua Layanan</span>
                </button>
            </div>
        </div>
    </section>

    {{-- 2. Informasi Persyaratan Pelayanan --}}
    <section id="persyaratan-pelayanan" class="pk-section pk-section--white" aria-labelledby="requirementsHeading">
        <div class="pulih-container">
            <x-public.section-heading
                eyebrow="Persiapan Kunjungan"
                eyebrow-icon="bi-file-earmark-check-fill"
                heading-id="requirementsHeading"
                title="Persyaratan Pelayanan"
                description="Siapkan dokumen berikut sebelum melakukan pendaftaran di loket UPTD Puskesmas Sukamaju agar proses layanan berlangsung lebih cepat dan tertib."
            />

            <div class="row g-4">
                <div class="col-md-6 col-lg-4">
                    <x-public.info-card icon="bi-person-vcard-fill" title="Pasien Umum / Baru" :accent="true">
                        <ul class="mb-0 ps-3 d-flex flex-column gap-2 pulih-text-secondary">
                            <li>Membawa identitas diri resmi (KTP / KK / KIA untuk anak).</li>
                            <li>Mengambil nomor atau menuju loket pendaftaran sesuai arahan petugas.</li>
                            <li>Menyampaikan riwayat alergi obat atau riwayat penyakit bila ada.</li>
                            <li>[Ketentuan biaya/retribusi sesuai peraturan daerah yang berlaku].</li>
                        </ul>
                    </x-public.info-card>
                </div>

                <div class="col-md-6 col-lg-4">
                    <x-public.info-card icon="bi-card-checklist" title="Peserta Jaminan Kesehatan" :accent="true">
                        <ul class="mb-0 ps-3 d-flex flex-column gap-2 pulih-text-secondary">
                            <li>Membawa kartu identitas resmi (KTP / KK) yang sesuai data kepesertaan.</li>
                            <li>Menunjukkan kartu kepesertaan jaminan kesehatan aktif (fisik atau digital).</li>
                            <li>Memastikan status fasilitas kesehatan tingkat pertama sesuai ketentuan yang berlaku.</li>
                        </ul>
                    </x-public.info-card>
                </div>

                <div class="col-md-12 col-lg-4">
                    <x-public.info-card icon="bi-calendar2-check-fill" title="Pasien Kontrol Rutin (PULIH)" badge="PTM" badge-tone="success" :tinted="true">
                        <ul class="mb-3 ps-3 d-flex flex-column gap-2 pulih-text-secondary">
                            <li>Registrasi awal dilakukan langsung oleh petugas administrasi saat kunjungan.</li>
                            <li>Membawa buku kontrol dan sisa obat rutin yang sedang dikonsumsi.</li>
                            <li>Menyampaikan alamat email aktif untuk menerima pengingat jadwal kontrol resmi.</li>
                        </ul>
                        <a href="{{ $patientLoginUrl }}" class="btn-pulih-primary w-100">
                            <span>Cek Jadwal di Portal PULIH</span>
                        </a>
                    </x-public.info-card>
                </div>
            </div>
        </div>
    </section>

    {{-- 3. Jadwal Pelayanan Lengkap --}}
    <section id="jadwal-pelayanan" class="pk-section" aria-labelledby="serviceScheduleHeading">
        <div class="pulih-container">
            <x-public.section-heading
                eyebrow="Waktu Pelayanan"
                eyebrow-icon="bi-clock-fill"
                heading-id="serviceScheduleHeading"
                title="Jadwal Pelayanan UPTD Puskesmas Sukamaju"
                description="Tabel jadwal operasional pelayanan rawat jalan dan unit penunjang. Jam pelayanan resmi mengikuti ketetapan pimpinan UPTD Puskesmas Sukamaju."
                :split="true"
            >
                <span class="pk-placeholder-note">
                    <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                    <span>Slot jadwal diisi data SK resmi Puskesmas</span>
                </span>
            </x-public.section-heading>

            <div class="pulih-card overflow-hidden">
                <div class="table-responsive">
                    <table class="table pk-schedule-table">
                        <thead>
                            <tr>
                                <th scope="col">Hari</th>
                                <th scope="col">Loket Pendaftaran</th>
                                <th scope="col">Pelayanan Poli &amp; Penunjang</th>
                                <th scope="col">Catatan Resmi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="fw-bold pulih-text-primary">Senin – Kamis</td>
                                <td class="pk-placeholder-value">[Jam pendaftaran resmi]</td>
                                <td class="pk-placeholder-value">[Jam pelayanan poli resmi]</td>
                                <td>Poli Umum, Gigi, KIA/KB, PTM/PULIH, Lab, Farmasi</td>
                            </tr>
                            <tr>
                                <td class="fw-bold pulih-text-primary">Jumat</td>
                                <td class="pk-placeholder-value">[Jam pendaftaran Jumat resmi]</td>
                                <td class="pk-placeholder-value">[Jam pelayanan Jumat resmi]</td>
                                <td>Menyesuaikan ketentuan jam kerja hari Jumat</td>
                            </tr>
                            <tr>
                                <td class="fw-bold pulih-text-primary">Sabtu</td>
                                <td class="pk-placeholder-value">[Jam pendaftaran Sabtu / sesuai SK]</td>
                                <td class="pk-placeholder-value">[Jam pelayanan Sabtu / sesuai SK]</td>
                                <td>[Diisi status pelayanan hari Sabtu sesuai SK resmi]</td>
                            </tr>
                            <tr>
                                <td class="fw-bold pulih-text-primary">Minggu &amp; Hari Libur Nasional</td>
                                <td colspan="2" class="pk-placeholder-value">[Informasi penutupan layanan rawat jalan / layanan khusus bila tersedia]</td>
                                <td><span class="pulih-pill-badge pulih-badge-warning small">Cek Pengumuman</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
@endsection
