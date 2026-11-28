<?php

namespace Tests\Feature;

use App\Http\Controllers\ZonaIntegritasController;
use App\Jobs\SendWhatsappNotificationJob;
use App\Models\ZonaIntegritasPengaduan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ZonaIntegritasPengaduanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        Http::preventStrayRequests();
    }

    public function test_public_pengaduan_form_links_to_the_current_privacy_notice(): void
    {
        $noticeUrl = route('privacy-notice.show');
        $contactEmail = config('privacy-notice.contact_email');

        $this->get(route('zona-integritas.index', ['tab' => 'pengaduan']))
            ->assertOk()
            ->assertSee('href="'.$noticeUrl.'" target="_blank"', false)
            ->assertSee('name="privacy_notice_accepted" type="checkbox" value="1"', false)
            ->assertSee('name="privacy_notice_version" value="'.config('privacy-notice.version').'"', false)
            ->assertSeeText('Saya dapat menarik persetujuan ini sewaktu-waktu melalui email')
            ->assertSee('href="mailto:'.$contactEmail.'"', false);

        $this->get($noticeUrl)
            ->assertOk()
            ->assertSeeText('PEMBERITAHUAN PELINDUNGAN DATA PRIBADI')
            ->assertSeeText('Terakhir diperbarui:')
            ->assertSee('datetime="'.config('privacy-notice.updated_at').'"', false)
            ->assertSeeText('1. Identitas Pengendali Data Pribadi')
            ->assertSeeText('Narahubung Pejabat/Petugas Pelindungan Data Pribadi: '.$contactEmail.'/082275747214.')
            ->assertDontSeeText('Data pribadi yang bersifat spesifik (apabila ada)')
            ->assertSeeText('2 tahun sebagai arsip aktif dan 3 tahun sebagai arsip inaktif')
            ->assertSeeText('Data pribadi tidak dibagikan kepada pihak lain sesuai ketentuan peraturan perundang-undangan.')
            ->assertSee('href="mailto:'.$contactEmail.'"', false)
            ->assertSeeText('10. Perubahan Pemberitahuan');
    }

    public function test_pengaduan_submission_creates_first_number_and_default_status(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-05-22 09:00:00', 'Asia/Jakarta'));
        Storage::fake('local');

        $this->post(route('zona-integritas.pengaduan.store'), [
            ...$this->validPayload(),
            'privacy_notice_accepted_at' => '2020-01-01 00:00:00',
        ])
            ->assertRedirect(route('zona-integritas.index', ['tab' => 'pengaduan']))
            ->assertSessionHas('pengaduan_success_nomor', '20260500001');

        $this->assertDatabaseHas('zona_integritas_pengaduans', [
            'nomor_pengaduan' => '20260500001',
            'sequence' => 500001,
            'tahun_pengaduan' => 2026,
            'status' => ZonaIntegritasPengaduan::STATUS_DITERIMA,
            'privacy_notice_version' => config('privacy-notice.version'),
            'privacy_notice_accepted_at' => '2026-05-22 02:00:00',
        ]);

        Carbon::setTestNow();
    }

    public function test_pengaduan_submission_requires_privacy_notice_consent_before_creating_ticket_or_storing_attachment(): void
    {
        Storage::fake('local');
        $payload = $this->validPayload();
        unset($payload['privacy_notice_accepted']);

        $this->from(route('zona-integritas.index', ['tab' => 'pengaduan']))
            ->post(route('zona-integritas.pengaduan.store'), [
                ...$payload,
                'bukti_dukung' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('zona-integritas.index', ['tab' => 'pengaduan']))
            ->assertSessionHasErrors('privacy_notice_accepted');

        $this->assertDatabaseCount('zona_integritas_pengaduans', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
        Queue::assertNothingPushed();
    }

    public function test_pengaduan_submission_requires_consent_to_the_current_privacy_notice_version(): void
    {
        $this->from(route('zona-integritas.index', ['tab' => 'pengaduan']))
            ->post(route('zona-integritas.pengaduan.store'), [
                ...$this->validPayload(),
                'privacy_notice_version' => 'obsolete',
            ])
            ->assertRedirect(route('zona-integritas.index', ['tab' => 'pengaduan']))
            ->assertSessionHasErrors('privacy_notice_version');

        $this->assertDatabaseCount('zona_integritas_pengaduans', 0);
    }

    public function test_pengaduan_number_keeps_global_sequence_across_years(): void
    {
        Carbon::setTestNow(Carbon::parse('2027-01-02 09:00:00', 'Asia/Jakarta'));

        DB::table('zona_integritas_pengaduan_sequences')
            ->where('id', 1)
            ->update(['last_sequence' => 500011]);

        $this->post(route('zona-integritas.pengaduan.store'), $this->validPayload())
            ->assertSessionHas('pengaduan_success_nomor', '20270500012');

        $this->assertDatabaseHas('zona_integritas_pengaduans', [
            'nomor_pengaduan' => '20270500012',
            'sequence' => 500012,
            'tahun_pengaduan' => 2027,
        ]);

        Carbon::setTestNow();
    }

    public function test_pengaduan_submission_rejects_file_larger_than_five_mb(): void
    {
        $this->from(route('zona-integritas.index', ['tab' => 'pengaduan']))
            ->post(route('zona-integritas.pengaduan.store'), [
                ...$this->validPayload(),
                'bukti_dukung' => UploadedFile::fake()->create('bukti.pdf', 5121, 'application/pdf'),
            ])
            ->assertRedirect(route('zona-integritas.index', ['tab' => 'pengaduan']))
            ->assertSessionHasErrors(['bukti_dukung']);

        $this->assertDatabaseCount('zona_integritas_pengaduans', 0);
    }

    public function test_komplain_submission_success_with_contact_and_without_pelanggaran(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-14 10:00:00', 'Asia/Jakarta'));
        Storage::fake('local');

        $this->post(route('zona-integritas.pengaduan.store'), [
            ...$this->privacyConsentPayload(),
            'nama' => 'Pelanggan Layanan',
            'email' => 'pelanggan@example.com',
            'telepon' => '081234567890',
            'jenis_pengaduan' => ZonaIntegritasPengaduan::JENIS_KOMPLAIN,
            'judul' => 'Keterlambatan Pengujian Sampel Air',
            'uraian' => 'Hasil pengujian sampel air terlambat lebih dari 7 hari kerja.',
            'website' => '',
        ])
            ->assertRedirect(route('zona-integritas.index', ['tab' => 'pengaduan']))
            ->assertSessionHas('pengaduan_success_nomor', '20260500001');

        $this->assertDatabaseHas('zona_integritas_pengaduans', [
            'nomor_pengaduan' => '20260500001',
            'nama' => 'Pelanggan Layanan',
            'email' => 'pelanggan@example.com',
            'telepon' => '081234567890',
            'jenis_pengaduan' => ZonaIntegritasPengaduan::JENIS_KOMPLAIN,
            'jenis_pelanggan' => null,
            'nama_dilaporkan' => null,
            'judul' => 'Keterlambatan Pengujian Sampel Air',
        ]);

        Carbon::setTestNow();
    }

    public function test_komplain_submission_requires_email_and_telepon(): void
    {
        $this->from(route('zona-integritas.index', ['tab' => 'pengaduan']))
            ->post(route('zona-integritas.pengaduan.store'), [
                ...$this->privacyConsentPayload(),
                'nama' => 'Pelanggan Layanan',
                'jenis_pengaduan' => ZonaIntegritasPengaduan::JENIS_KOMPLAIN,
                'judul' => 'Keterlambatan Sertifikasi',
                'uraian' => 'Uraian komplain layanan yang cukup panjang.',
                'website' => '',
            ])
            ->assertRedirect(route('zona-integritas.index', ['tab' => 'pengaduan']))
            ->assertSessionHasErrors([
                'email' => 'Email pelapor wajib diisi untuk komplain layanan.',
                'telepon' => 'Nomor handphone / WhatsApp wajib diisi untuk komplain layanan.',
            ]);

        $this->assertDatabaseCount('zona_integritas_pengaduans', 0);
    }

    public function test_komplain_submission_rejects_uraian_less_than_ten_chars_with_friendly_indonesian_message(): void
    {
        $this->from(route('zona-integritas.index', ['tab' => 'pengaduan']))
            ->post(route('zona-integritas.pengaduan.store'), [
                ...$this->privacyConsentPayload(),
                'nama' => 'Pelanggan Layanan',
                'email' => 'pelanggan@example.com',
                'telepon' => '081234567890',
                'jenis_pengaduan' => ZonaIntegritasPengaduan::JENIS_KOMPLAIN,
                'judul' => 'Keterlambatan Layanan',
                'uraian' => 'singkat',
                'website' => '',
            ])
            ->assertRedirect(route('zona-integritas.index', ['tab' => 'pengaduan']))
            ->assertSessionHasErrors([
                'uraian' => 'Uraian laporan minimal harus berisi 10 karakter.',
            ]);

        $this->assertDatabaseCount('zona_integritas_pengaduans', 0);
    }

    public function test_submission_requires_jenis_pengaduan_selection(): void
    {
        $this->from(route('zona-integritas.index', ['tab' => 'pengaduan']))
            ->post(route('zona-integritas.pengaduan.store'), [
                ...$this->privacyConsentPayload(),
                'nama' => 'Pelanggan Layanan',
                'jenis_pengaduan' => '',
                'judul' => 'Judul Laporan',
                'uraian' => 'Uraian laporan yang cukup panjang.',
                'website' => '',
            ])
            ->assertRedirect(route('zona-integritas.index', ['tab' => 'pengaduan']))
            ->assertSessionHasErrors([
                'jenis_pengaduan' => 'Jenis laporan wajib dipilih.',
            ]);

        $this->assertDatabaseCount('zona_integritas_pengaduans', 0);
    }

    public function test_pengaduan_pelanggaran_requires_jenis_pelanggan_and_nama_dilaporkan(): void
    {
        $this->from(route('zona-integritas.index', ['tab' => 'pengaduan']))
            ->post(route('zona-integritas.pengaduan.store'), [
                ...$this->privacyConsentPayload(),
                'nama' => 'Pelapor',
                'jenis_pengaduan' => ZonaIntegritasPengaduan::JENIS_PENGADUAN,
                'judul' => 'Laporan Pelanggaran',
                'uraian' => 'Uraian pengaduan pelanggaran yang cukup panjang.',
                'website' => '',
            ])
            ->assertRedirect(route('zona-integritas.index', ['tab' => 'pengaduan']))
            ->assertSessionHasErrors(['jenis_pelanggan', 'nama_dilaporkan']);

        $this->assertDatabaseCount('zona_integritas_pengaduans', 0);
    }

    public function test_komplain_sanitizes_and_discards_pelanggaran_and_nama_dilaporkan(): void
    {
        $this->post(route('zona-integritas.pengaduan.store'), [
            ...$this->privacyConsentPayload(),
            'nama' => 'Pelanggan Layanan',
            'email' => 'pelanggan@example.com',
            'telepon' => '081234567890',
            'jenis_pengaduan' => ZonaIntegritasPengaduan::JENIS_KOMPLAIN,
            'jenis_pelanggan' => 'pelanggaran-sop',
            'nama_dilaporkan' => 'Petugas Loket',
            'judul' => 'Komplain Layanan UPP',
            'uraian' => 'Uraian kendala layanan yang dilaporkan.',
            'website' => '',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('zona_integritas_pengaduans', [
            'jenis_pengaduan' => ZonaIntegritasPengaduan::JENIS_KOMPLAIN,
            'jenis_pelanggan' => null,
            'nama_dilaporkan' => null,
        ]);
    }

    public function test_lacak_pengaduan_displays_status_and_result(): void
    {
        $pengaduan = ZonaIntegritasPengaduan::create([
            'nomor_pengaduan' => '20260500001',
            'tahun_pengaduan' => 2026,
            'sequence' => 500001,
            'nama' => 'Pelapor',
            'jenis_pengaduan' => ZonaIntegritasPengaduan::JENIS_PENGADUAN,
            'jenis_pelanggan' => 'pelanggaran-sop',
            'nama_dilaporkan' => 'Terlapor',
            'judul' => 'Pengaduan SOP',
            'uraian' => 'Uraian pengaduan yang lengkap.',
            'status' => ZonaIntegritasPengaduan::STATUS_SELESAI,
            'hasil_teks' => 'Pengaduan telah ditindaklanjuti.',
        ]);

        $view = app(ZonaIntegritasController::class)->index(Request::create('/zona-integritas', 'GET', [
            'tab' => 'pengaduan',
            'lacak_nomor' => $pengaduan->nomor_pengaduan,
        ]));

        $this->assertSame('lacak', $view->getData()['initialPengaduanTab']);
        $this->assertSame($pengaduan->nomor_pengaduan, $view->getData()['trackedPengaduan']->nomor_pengaduan);
        $this->assertSame('Pengaduan selesai', $view->getData()['trackedPengaduan']->status_label);
        $this->assertSame('Pengaduan telah ditindaklanjuti.', $view->getData()['trackedPengaduan']->hasil_teks);
    }

    public function test_pengaduan_submission_dispatches_whatsapp_notification_job_to_all_recipients(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-05-22 09:00:00', 'Asia/Jakarta'));
        Storage::fake('local');
        Queue::fake();

        Config::set('services.whatsapp.recipients', ['081234567890', '089876543210']);

        $this->post(route('zona-integritas.pengaduan.store'), $this->validPayload())
            ->assertRedirect(route('zona-integritas.index', ['tab' => 'pengaduan']))
            ->assertSessionHas('pengaduan_success_nomor', '20260500001');

        Queue::assertPushed(SendWhatsappNotificationJob::class, 2);

        Queue::assertPushed(SendWhatsappNotificationJob::class, function (SendWhatsappNotificationJob $job): bool {
            return $job->phoneNumber === '081234567890'
                && str_contains($job->message, '#20260500001')
                && str_contains($job->message, 'Pengaduan Pelanggaran')
                && str_contains($job->message, '/admin/zona-integritas/zona-integritas-pengaduans/');
        });

        Queue::assertPushed(SendWhatsappNotificationJob::class, function (SendWhatsappNotificationJob $job): bool {
            return $job->phoneNumber === '089876543210';
        });

        Carbon::setTestNow();
    }

    public function test_komplain_submission_dispatches_whatsapp_notification_with_contact_details(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-14 10:00:00', 'Asia/Jakarta'));
        Storage::fake('local');
        Queue::fake();

        Config::set('services.whatsapp.recipients', ['081234567890']);

        $this->post(route('zona-integritas.pengaduan.store'), [
            ...$this->privacyConsentPayload(),
            'nama' => 'Pelanggan Layanan',
            'email' => 'pelanggan@example.com',
            'telepon' => '081234567890',
            'jenis_pengaduan' => ZonaIntegritasPengaduan::JENIS_KOMPLAIN,
            'judul' => 'Keterlambatan Pengujian Sampel Air',
            'uraian' => 'Hasil pengujian sampel air terlambat lebih dari 7 hari kerja.',
            'website' => '',
        ])
            ->assertRedirect(route('zona-integritas.index', ['tab' => 'pengaduan']))
            ->assertSessionHas('pengaduan_success_nomor', '20260500001');

        Queue::assertPushed(SendWhatsappNotificationJob::class, 1);

        Queue::assertPushed(SendWhatsappNotificationJob::class, function (SendWhatsappNotificationJob $job): bool {
            return $job->phoneNumber === '081234567890'
                && str_contains($job->message, 'Komplain Layanan')
                && str_contains($job->message, 'Pelanggan Layanan')
                && str_contains($job->message, 'pelanggan@example.com')
                && str_contains($job->message, '081234567890');
        });

        Carbon::setTestNow();
    }

    /**
     * @return array<string, string>
     */
    private function validPayload(): array
    {
        return [
            ...$this->privacyConsentPayload(),
            'nama' => 'Pelapor',
            'jenis_pengaduan' => ZonaIntegritasPengaduan::JENIS_PENGADUAN,
            'jenis_pelanggan' => 'pelanggaran-sop',
            'nama_dilaporkan' => 'Terlapor',
            'judul' => 'Pengaduan SOP',
            'uraian' => 'Uraian pengaduan yang lengkap.',
            'website' => '',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function privacyConsentPayload(): array
    {
        return [
            'privacy_notice_accepted' => '1',
            'privacy_notice_version' => config('privacy-notice.version'),
        ];
    }
}
