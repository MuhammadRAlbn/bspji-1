@php
    use Illuminate\Support\Carbon;

    $updatedAt = Carbon::parse(config('privacy-notice.updated_at'))->locale('id');
    $contactEmail = config('privacy-notice.contact_email');
@endphp

<x-layouts.app title="Pemberitahuan Pelindungan Data Pribadi - BSPJI Banda Aceh"
    description="Pemberitahuan pemrosesan data pribadi untuk layanan pengaduan Zona Integritas BSPJI Banda Aceh."
    bodyClass="bg-slate-50">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto max-w-3xl px-6 py-12 sm:py-16">
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-950 sm:text-5xl">
                PEMBERITAHUAN PELINDUNGAN DATA PRIBADI
            </h1>
            <p class="mt-3 text-sm font-semibold text-orange-700">SITUS WEB BSPJI BANDA ACEH</p>
            <p class="mt-4 text-sm text-slate-600">
                Terakhir diperbarui: <time datetime="{{ $updatedAt->toDateString() }}">{{ $updatedAt->isoFormat('D MMMM YYYY') }}</time>
            </p>
            <p class="mt-6 max-w-prose leading-7 text-slate-700">
                Balai Standardisasi dan Pelayanan Jasa Industri (BSPJI) Banda Aceh, Kementerian Perindustrian,
                berkomitmen melindungi data pribadi Anda sesuai Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan
                Data Pribadi. Pemberitahuan ini menjelaskan bagaimana data pribadi Anda diproses dalam Situs Web BSPJI
                Banda Aceh.
            </p>
        </div>
    </header>

    <article class="mx-auto max-w-3xl divide-y divide-slate-200 px-6 py-4 text-base leading-7 text-slate-700 sm:py-8 [&_h2]:mb-3 [&_h2]:text-lg [&_h2]:font-bold [&_h2]:text-slate-950 [&_section]:py-6">
        <section>
            <h2>1. Identitas Pengendali Data Pribadi</h2>
            <p>
                Pengendali Data Pribadi adalah Kementerian Perindustrian c.q. Balai Standardisasi dan Pelayanan Jasa
                Industri (BSPJI) Banda Aceh, beralamat di Jl. Cut Nyak Dhien No. 377, Lamtemeun Timur, Kecamatan Jaya
                Baru, Kota Banda Aceh, Aceh. Narahubung Pejabat/Petugas Pelindungan Data Pribadi: {{ $contactEmail }}/082275747214.
            </p>
        </section>

        <section>
            <h2>2. Data Pribadi yang Dikumpulkan</h2>
            <ul class="list-disc space-y-2 pl-5">
                <li>Data pribadi yang bersifat umum: nama pelapor, email, nomor telepon atau WhatsApp, nama pihak yang dilaporkan, dan data pribadi yang dicantumkan dalam laporan atau lampiran.</li>
                <li>
                    Data yang dikumpulkan secara otomatis: cookie sesi dan pengamanan formulir, alamat IP, informasi
                    peramban, serta informasi kunjungan halaman melalui layanan analitik. Widget percakapan dapat
                    menggunakan cookie dan penyimpanan peramban.
                </li>
            </ul>
        </section>

        <section>
            <h2>3. Dasar Pemrosesan</h2>
            <p>
                Pemrosesan data pribadi dilakukan berdasarkan pelaksanaan tugas dalam rangka kepentingan umum dan pelayanan publik,
                sebagaimana diatur dalam Pasal 20 Undang-Undang Nomor 27 Tahun 2022.
            </p>
        </section>

        <section>
            <h2>4. Tujuan Pemrosesan</h2>
            <ul class="list-disc space-y-2 pl-5">
                <li>Menerima dan mencatat laporan.</li>
                <li>Memeriksa laporan dan menghubungi pelapor apabila diperlukan.</li>
                <li>Menindaklanjuti laporan dan menyediakan pelacakan status pengaduan.</li>
            </ul>
        </section>

        <section>
            <h2>5. Jangka Waktu Penyimpanan</h2>
            <p>
                Data pribadi disimpan selama 2 tahun sebagai arsip aktif dan 3 tahun sebagai arsip inaktif atau selama
                diperlukan untuk memenuhi tujuan pemrosesan dan ketentuan retensi arsip yang berlaku, dan selanjutnya
                dimusnahkan atau dianonimkan.
            </p>
        </section>

        <section>
            <h2>6. Pengungkapan kepada Pihak Lain</h2>
            <p>
                Data pribadi tidak dibagikan kepada pihak lain sesuai ketentuan peraturan perundang-undangan.
            </p>
        </section>

        <section>
            <h2>7. Pengamanan Data Pribadi</h2>
            <p>
                Kami menerapkan langkah pengamanan teknis dan organisasi, antara lain penggunaan HTTPS, autentikasi akun
                petugas, pembatasan akses berdasarkan peran, penyimpanan lampiran bukti di lokasi nonpublik, validasi data
                dan berkas, serta pengamanan dan pembatasan frekuensi pengiriman formulir, untuk mencegah akses,
                pengungkapan, perubahan, atau penghilangan data pribadi secara tidak sah.
            </p>
        </section>

        <section>
            <h2>8. Hak Subjek Data Pribadi</h2>
            <p>Sesuai Undang-Undang Nomor 27 Tahun 2022, Anda berhak antara lain untuk:</p>
            <ul class="mt-3 list-disc space-y-2 pl-5">
                <li>memperoleh informasi tentang pemrosesan data pribadi Anda;</li>
                <li>mengakses dan memperoleh salinan data pribadi Anda;</li>
                <li>melengkapi, memperbarui, dan/atau memperbaiki data pribadi Anda;</li>
                <li>mengakhiri pemrosesan, menghapus, dan/atau memusnahkan data pribadi Anda;</li>
                <li>menarik kembali persetujuan pemrosesan data pribadi;</li>
                <li>mengajukan keberatan atas pengambilan keputusan yang hanya didasarkan pada pemrosesan otomatis;</li>
                <li>menunda atau membatasi pemrosesan data pribadi; dan</li>
                <li>hak lainnya sesuai ketentuan peraturan perundang-undangan.</li>
            </ul>
        </section>

        <section id="permohonan-hak" class="scroll-mt-24">
            <h2>9. Cara Mengajukan Permohonan</h2>
            <p>
                Permohonan pelaksanaan hak Subjek Data dapat diajukan melalui email
                <a href="mailto:{{ $contactEmail }}" class="font-semibold text-orange-800 underline underline-offset-2 hover:text-orange-950">{{ $contactEmail }}</a>.
                Permohonan akan ditindaklanjuti sesuai tenggat yang berlaku untuk masing-masing jenis permohonan
                berdasarkan ketentuan peraturan perundang-undangan.
            </p>
        </section>

        <section>
            <h2>10. Perubahan Pemberitahuan</h2>
            <p>
                Pemberitahuan ini dapat diperbarui sewaktu-waktu. Perubahan akan diumumkan melalui Situs Web BSPJI Banda Aceh.
            </p>
        </section>
    </article>
</x-layouts.app>
