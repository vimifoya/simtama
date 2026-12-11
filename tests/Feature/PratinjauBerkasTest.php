<?php

namespace Tests\Feature;

use App\Models\Unduhan;
use App\Services\PenyimpananBerkas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** PDF/gambar tampil di halaman pratinjau dulu; jenis lain langsung diunduh; HTML tidak pernah inline. */
class PratinjauBerkasTest extends TestCase
{
    use RefreshDatabase;

    protected function unduhan(string $nama, string $mime): Unduhan
    {
        Storage::fake('berkas_lokal');
        $b = app(PenyimpananBerkas::class)->simpan(UploadedFile::fake()->create($nama, 10, $mime), 'publik');

        return Unduhan::create(['judul' => 'Berkas '.$nama, 'berkas_id' => $b->id]);
    }

    public function test_pdf_tampil_di_halaman_pratinjau_dengan_tombol_unduh(): void
    {
        $u = $this->unduhan('panduan.pdf', 'application/pdf');

        $this->get(route('unduh.show', $u))->assertOk()->assertViewIs('berkas.pratinjau')
            ->assertSee('Berkas panduan.pdf')->assertSee(route('unduh.show', [$u, 'unduh' => 1]), false);
        $this->assertSame(1, $u->fresh()->jumlah_unduh);

        $inline = $this->get(route('unduh.show', [$u, 'tampil' => 1]))->assertOk();
        $this->assertStringStartsWith('inline', $inline->headers->get('Content-Disposition'));
        $this->assertSame('application/pdf', $inline->headers->get('Content-Type'));

        $this->get(route('unduh.show', [$u, 'unduh' => 1]))->assertDownload('panduan.pdf');
        $this->assertSame(1, $u->fresh()->jumlah_unduh);
    }

    public function test_gambar_dipratinjau(): void
    {
        $u = $this->unduhan('poster.png', 'image/png');
        $this->get(route('unduh.show', $u))->assertOk()->assertViewHas('jenis', 'gambar');
    }

    public function test_docx_langsung_diunduh(): void
    {
        $u = $this->unduhan('templat.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $this->get(route('unduh.show', $u))->assertDownload('templat.docx');
        $this->assertSame(1, $u->fresh()->jumlah_unduh);
    }

    public function test_html_tidak_pernah_dikirim_inline(): void
    {
        $u = $this->unduhan('jahat.html', 'text/html');
        $r = $this->get(route('unduh.show', [$u, 'tampil' => 1]));
        $this->assertStringStartsWith('attachment', $r->headers->get('Content-Disposition'));
    }
}
