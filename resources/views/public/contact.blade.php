@extends('layouts.public', ['activeNav' => 'contact'])

@section('title', 'Kontak')
@section('meta_description', 'Informasi alamat resmi, nomor telepon, email resmi, jam operasional, dan peta lokasi UPTD Puskesmas Sukamaju.')

@section('content')
    <x-public.breadcrumb
        title="Kontak &amp; Lokasi"
        description="Informasi alamat resmi, saluran komunikasi, jam operasional, serta panduan lokasi UPTD Puskesmas Sukamaju."
        :items="[['label' => 'Kontak']]"
    />

    <section class="pk-section" aria-labelledby="contactMainHeading">
        <div class="pulih-container">
            <x-public.section-heading
                eyebrow="Hubungi Kami"
                eyebrow-icon="bi-telephone-fill"
                heading-id="contactMainHeading"
                title="Saluran Resmi UPTD Puskesmas Sukamaju"
                description="Seluruh rincian alamat, nomor telepon, email, dan koordinat peta resmi ditampilkan berdasarkan data terverifikasi pengelola UPTD Puskesmas Sukamaju."
                :split="true"
            >
                <span class="pk-placeholder-note">
                    <i class="bi bi-shield-check" aria-hidden="true"></i>
                    <span>Tanpa data fiktif — siap diisi data resmi</span>
                </span>
            </x-public.section-heading>

            <div class="row g-4 align-items-stretch">
                {{-- Kolom Kiri: Detail Kontak Resmi --}}
                <div class="col-lg-5">
                    <x-public.info-card icon="bi-hospital-fill" title="Informasi Resmi Puskesmas" :accent="true">
                        <div class="d-flex flex-column gap-3">
                            <div class="pk-contact-item">
                                <span class="pulih-icon-badge pulih-badge-indigo pulih-icon-badge--sm" aria-hidden="true">
                                    <i class="bi bi-geo-alt-fill"></i>
                                </span>
                                <div>
                                    <div class="fw-bold pulih-text-primary mb-1">Alamat Puskesmas</div>
                                    <p class="small mb-0 pk-placeholder-value">
                                        [Jalan / Nomor, Kelurahan/Desa Sukamaju, Kecamatan ..., Kabupaten/Kota ..., Kode Pos ...]
                                    </p>
                                </div>
                            </div>

                            <div class="pk-contact-item">
                                <span class="pulih-icon-badge pulih-badge-indigo pulih-icon-badge--sm" aria-hidden="true">
                                    <i class="bi bi-telephone-fill"></i>
                                </span>
                                <div>
                                    <div class="fw-bold pulih-text-primary mb-1">Nomor Telepon Resmi</div>
                                    <p class="small mb-0 pk-placeholder-value">
                                        [Nomor telepon layanan / informasi resmi UPTD Puskesmas Sukamaju]
                                    </p>
                                </div>
                            </div>

                            <div class="pk-contact-item">
                                <span class="pulih-icon-badge pulih-badge-indigo pulih-icon-badge--sm" aria-hidden="true">
                                    <i class="bi bi-envelope-fill"></i>
                                </span>
                                <div>
                                    <div class="fw-bold pulih-text-primary mb-1">Email Resmi</div>
                                    <p class="small mb-0 pk-placeholder-value">
                                        [Alamat email resmi institusi apabila tersedia]
                                    </p>
                                </div>
                            </div>

                            <div class="pk-contact-item">
                                <span class="pulih-icon-badge pulih-badge-indigo pulih-icon-badge--sm" aria-hidden="true">
                                    <i class="bi bi-clock-fill"></i>
                                </span>
                                <div>
                                    <div class="fw-bold pulih-text-primary mb-1">Jam Operasional</div>
                                    <ul class="small mb-0 ps-3 pk-placeholder-value">
                                        <li>Senin – Kamis: [Jam operasional resmi]</li>
                                        <li>Jumat: [Jam operasional Jumat resmi]</li>
                                        <li>Sabtu: [Jam operasional Sabtu / sesuai ketetapan]</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </x-public.info-card>
                </div>

                {{-- Kolom Kanan: Formulir Pertanyaan / Saran Masyarakat --}}
                <div class="col-lg-7">
                    <x-public.info-card icon="bi-chat-left-text-fill" title="Formulir Pertanyaan &amp; Masukan Layanan">
                        <p class="small pulih-text-secondary mb-4">
                            Sampaikan pertanyaan umum terkait informasi pelayanan atau masukan peningkatan mutu UPTD Puskesmas Sukamaju. Untuk kondisi gawat darurat medis, harap segera menuju fasilitas kesehatan terdekat.
                        </p>

                        <div id="contactFormFeedback" class="pulih-alert pulih-alert--success mb-4 pk-is-hidden" role="status">
                            <span class="pulih-icon-badge pulih-badge-success pulih-icon-badge--sm flex-shrink-0" aria-hidden="true">
                                <i class="bi bi-check-circle-fill"></i>
                            </span>
                            <div>
                                <div class="fw-bold mb-1">Formulir Tervalidasi</div>
                                <p class="small mb-0">
                                    Terima kasih atas pesan Anda. Setelah saluran backend resmi diaktifkan oleh pengelola UPTD Puskesmas Sukamaju, pesan Anda akan diteruskan kepada petugas informasi.
                                </p>
                            </div>
                        </div>

                        <div id="contactFormError" class="pulih-alert pulih-alert--danger mb-4 pk-is-hidden" role="alert">
                            <span class="pulih-icon-badge pulih-badge-danger pulih-icon-badge--sm flex-shrink-0" aria-hidden="true">
                                <i class="bi bi-exclamation-triangle-fill"></i>
                            </span>
                            <div>
                                <div class="fw-bold mb-1">Mohon lengkapi data yang diperlukan</div>
                                <p class="small mb-0" data-pk-contact-error-text>
                                    Pastikan nama lengkap, topik pertanyaan, dan isi pesan sudah diisi dengan benar.
                                </p>
                            </div>
                        </div>

                        <form id="publicContactForm" data-pk-contact-form novalidate>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="contactName" class="pulih-field-label">
                                        Nama Lengkap <span class="text-danger">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        id="contactName"
                                        name="nama"
                                        class="form-control pulih-form-control"
                                        placeholder="Masukkan nama lengkap Anda"
                                        required
                                    >
                                </div>

                                <div class="col-md-6">
                                    <label for="contactEmail" class="pulih-field-label">
                                        Email / Kontak Balasan
                                    </label>
                                    <input
                                        type="email"
                                        id="contactEmail"
                                        name="email"
                                        class="form-control pulih-form-control"
                                        placeholder="nama@contoh.com (opsional)"
                                    >
                                </div>

                                <div class="col-12">
                                    <label for="contactTopic" class="pulih-field-label">
                                        Topik Informasi <span class="text-danger">*</span>
                                    </label>
                                    <select id="contactTopic" name="topik" class="form-select pulih-form-control" required>
                                        <option value="">Pilih topik pertanyaan...</option>
                                        <option value="jadwal">Informasi Jadwal Pelayanan</option>
                                        <option value="layanan">Persyaratan &amp; Jenis Layanan</option>
                                        <option value="pulih">Bantuan Portal Pasien PULIH</option>
                                        <option value="saran">Saran &amp; Masukan Mutu Layanan</option>
                                    </select>
                                </div>

                                <div class="col-12">
                                    <label for="contactMessage" class="pulih-field-label">
                                        Pesan <span class="text-danger">*</span>
                                    </label>
                                    <textarea
                                        id="contactMessage"
                                        name="pesan"
                                        rows="4"
                                        class="form-control pulih-form-control"
                                        placeholder="Tuliskan pertanyaan atau masukan Anda secara ringkas dan jelas..."
                                        required
                                    ></textarea>
                                </div>

                                <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-3 pt-1">
                                    <span class="small pulih-text-muted">Kolom bertanda (*) wajib diisi.</span>
                                    <button type="submit" class="btn-pulih-primary">
                                        <i class="bi bi-send-fill" aria-hidden="true"></i>
                                        <span>Kirim Pesan</span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </x-public.info-card>
                </div>
            </div>
        </div>
    </section>

    {{-- Peta Lokasi Puskesmas --}}
    <section class="pk-section pk-section--white" aria-labelledby="mapLocationHeading">
        <div class="pulih-container">
            <x-public.section-heading
                eyebrow="Peta Lokasi"
                eyebrow-icon="bi-map-fill"
                heading-id="mapLocationHeading"
                title="Lokasi UPTD Puskesmas Sukamaju"
                description="Area penyematan peta lokasi resmi (Google Maps / OpenStreetMap) sesuai titik koordinat resmi UPTD Puskesmas Sukamaju."
            />

            <div class="pk-map-placeholder">
                <span class="pulih-icon-badge pulih-badge-indigo mb-3" aria-hidden="true">
                    <i class="bi bi-geo-alt-fill fs-4"></i>
                </span>
                <h3 class="h5 fw-bold pulih-text-primary mb-2">Slot Peta Lokasi Resmi UPTD Puskesmas Sukamaju</h3>
                <p class="pulih-text-secondary mb-3" style="max-width: 54ch;">
                    Peta interaktif belum menampilkan titik koordinat agar tidak menggunakan lokasi fiktif. Pengelola dapat menyematkan <code>&lt;iframe&gt;</code> peta resmi dengan koordinat UPTD Puskesmas Sukamaju pada kontainer ini.
                </p>
                <span class="pk-placeholder-note">
                    <i class="bi bi-pin-map-fill" aria-hidden="true"></i>
                    <span>Menunggu Koordinat Resmi UPTD Puskesmas Sukamaju</span>
                </span>
            </div>
        </div>
    </section>
@endsection
