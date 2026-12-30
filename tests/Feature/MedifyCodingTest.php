<?php

namespace Tests\Feature;

use App\Models\KategoriItem;
use App\Models\MasterItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

class MedifyCodingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        File::deleteDirectory(public_path('uploads/master_items'));
        File::ensureDirectoryExists(public_path('uploads/master_items'));
    }

    protected function tearDown(): void
    {
        File::ensureDirectoryExists(public_path('uploads/master_items'));
        parent::tearDown();
    }

    public function test_price_filters_accept_min_max_both_and_zero()
    {
        MasterItem::factory()->create(['nama' => 'Gratis', 'harga_beli' => 0, 'kode' => '00001']);
        MasterItem::factory()->create(['nama' => 'Murah', 'harga_beli' => 50, 'kode' => '00002']);
        MasterItem::factory()->create(['nama' => 'Mahal', 'harga_beli' => 200, 'kode' => '00003']);

        $this->getJson('/master-items/search?hargamin=50')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['nama' => 'Murah'])
            ->assertJsonFragment(['nama' => 'Mahal']);

        $this->getJson('/master-items/search?hargamax=50')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['nama' => 'Gratis'])
            ->assertJsonFragment(['nama' => 'Murah']);

        $this->getJson('/master-items/search?hargamin=50&hargamax=200')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['nama' => 'Murah'])
            ->assertJsonFragment(['nama' => 'Mahal']);

        $this->getJson('/master-items/search?hargamin=0')
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $this->getJson('/master-items/search?hargamax=0')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['nama' => 'Gratis']);
    }

    public function test_master_item_crud_photo_and_kategori_sync()
    {
        $obat = KategoriItem::factory()->create(['nama' => 'Obat Keras', 'kode' => 'KAT-001']);
        $alkes = KategoriItem::factory()->create(['nama' => 'Alkes', 'kode' => 'KAT-002']);

        $create = $this->post('/master-items/form/new', [
            'nama' => 'Paracetamol',
            'harga_beli' => 1000,
            'laba' => 10,
            'supplier' => 'Tokopaedi',
            'jenis' => 'Obat',
            'kategori_ids' => [$obat->id, $alkes->id],
            'foto' => UploadedFile::fake()->image('paracetamol.jpg'),
        ]);

        $create->assertRedirect('/master-items');

        $item = MasterItem::with('kategoris')->first();
        $this->assertNotNull($item);
        $this->assertSame('00001', $item->kode);
        $this->assertNotEmpty($item->foto);
        $this->assertFileExists(public_path('uploads/master_items/' . $item->foto));
        $this->assertEqualsCanonicalizing(['Obat Keras', 'Alkes'], $item->kategoris->pluck('nama')->all());

        $this->get('/master-items/view/' . $item->kode)
            ->assertOk()
            ->assertSee('Paracetamol')
            ->assertSee('Obat Keras')
            ->assertSee('Alkes')
            ->assertSee($item->foto);

        $oldFoto = $item->foto;

        $this->post('/master-items/form/edit/' . $item->id, [
            'nama' => 'Paracetamol 500mg',
            'harga_beli' => 1500,
            'laba' => 20,
            'supplier' => 'Bukulapuk',
            'jenis' => 'Obat',
            'kategori_ids' => [$obat->id],
        ])->assertRedirect('/master-items');

        $item->refresh();
        $this->assertSame($oldFoto, $item->foto);
        $this->assertFileExists(public_path('uploads/master_items/' . $oldFoto));
        $this->assertSame(['Obat Keras'], $item->kategoris()->pluck('nama')->all());

        $this->post('/master-items/form/edit/' . $item->id, [
            'nama' => 'Paracetamol 500mg',
            'harga_beli' => 1500,
            'laba' => 20,
            'supplier' => 'Bukulapuk',
            'jenis' => 'Obat',
            'kategori_ids' => [$obat->id],
            'foto' => UploadedFile::fake()->image('baru.png'),
        ])->assertRedirect('/master-items');

        $item->refresh();
        $this->assertNotSame($oldFoto, $item->foto);
        $this->assertFileDoesNotExist(public_path('uploads/master_items/' . $oldFoto));
        $this->assertFileExists(public_path('uploads/master_items/' . $item->foto));

        $this->get('/master-items/form/edit/' . $item->id)
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee($item->foto);

        $this->get('/master-items')->assertOk()->assertSee('Download Excel')->assertSee('Kategori Items');
    }

    public function test_kode_is_not_reused_after_soft_delete()
    {
        $this->post('/master-items/form/new', [
            'nama' => 'Item A',
            'harga_beli' => 100,
            'laba' => 10,
            'supplier' => 'Tokopaedi',
            'jenis' => 'Umum',
        ])->assertRedirect('/master-items');

        $first = MasterItem::first();
        $this->get('/master-items/delete/' . $first->id)->assertRedirect('/master-items');

        $this->post('/master-items/form/new', [
            'nama' => 'Item B',
            'harga_beli' => 200,
            'laba' => 10,
            'supplier' => 'Blublu',
            'jenis' => 'ATK',
        ])->assertRedirect('/master-items');

        $second = MasterItem::first();
        $this->assertSame('00002', $second->kode);
        $this->assertNotSame($first->kode, $second->kode);
    }

    public function test_kategori_crud_filter_pdf_and_navbar()
    {
        $this->get('/kategori-items')->assertOk()->assertSee('Kategori Items')->assertSee('Master Items');

        $this->post('/kategori-items/form/new', [
            'nama' => 'Vitamin',
            'kode' => 'VIT-01',
        ])->assertRedirect('/kategori-items');

        $kategori = KategoriItem::first();
        $this->assertSame('Vitamin', $kategori->nama);

        $item = MasterItem::factory()->create(['nama' => 'Vitamin C', 'kode' => '00010']);
        $kategori->masterItems()->attach($item->id);

        $this->getJson('/kategori-items/search?nama=Vita')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['kode' => 'VIT-01']);

        $this->getJson('/kategori-items/search?kode=VIT')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->get('/kategori-items/view/VIT-01')
            ->assertOk()
            ->assertSee('Vitamin')
            ->assertSee('VIT-01')
            ->assertSee('Vitamin C')
            ->assertSee('Download PDF')
            ->assertSee('Edit')
            ->assertSee('Delete');

        $pdf = $this->get('/kategori-items/pdf/VIT-01');
        $pdf->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $html = view('kategori_items.pdf', [
            'kategori' => $kategori->fresh('masterItems'),
            'printedAt' => now('Asia/Jakarta'),
        ])->render();
        $this->assertStringContainsString('Vitamin', $html);
        $this->assertStringContainsString('VIT-01', $html);
        $this->assertStringContainsString('Vitamin C', $html);
        $this->assertStringContainsString('WIB', $html);
        $this->assertStringContainsString('Dicetak pada:', $html);

        $this->post('/kategori-items/form/edit/' . $kategori->id, [
            'nama' => 'Vitamin Anak',
            'kode' => 'VIT-01',
        ])->assertRedirect('/kategori-items');

        $this->assertSame('Vitamin Anak', $kategori->fresh()->nama);

        $this->get('/kategori-items/delete/' . $kategori->id)->assertRedirect('/kategori-items');
        $this->assertDatabaseMissing('kategori_items', ['id' => $kategori->id]);
    }

    public function test_master_items_excel_export_has_required_columns()
    {
        $kategoriA = KategoriItem::factory()->create(['nama' => 'Obat']);
        $kategoriB = KategoriItem::factory()->create(['nama' => 'Generik']);
        $item = MasterItem::factory()->create([
            'nama' => 'Amoxicillin',
            'supplier' => 'TokoBagas',
            'harga_beli' => 1000,
            'laba' => 10,
        ]);
        $item->kategoris()->sync([$kategoriA->id, $kategoriB->id]);

        $response = $this->get('/master-items/export');
        $response->assertOk();
        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $response->headers->get('content-type')
        );

        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($tmp, $response->getContent());

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($tmp) === true);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tmp);

        $this->assertNotFalse($sheet);
        $this->assertStringContainsString('No', $sheet);
        $this->assertStringContainsString('Nama kategori', $sheet);
        $this->assertStringContainsString('Nama items', $sheet);
        $this->assertStringContainsString('Nama supplier', $sheet);
        $this->assertStringContainsString('Harga', $sheet);
        $this->assertStringContainsString('Laba', $sheet);
        $this->assertStringContainsString('Harga jual', $sheet);
        $this->assertStringContainsString('Amoxicillin', $sheet);
        $this->assertStringContainsString('TokoBagas', $sheet);
        $this->assertTrue(
            str_contains($sheet, 'Obat, Generik') || str_contains($sheet, 'Generik, Obat')
        );
        $this->assertStringContainsString('1100', $sheet);
    }

    public function test_missing_records_return_not_found()
    {
        $this->get('/master-items/view/tidak-ada')->assertNotFound();
        $this->get('/master-items/form/edit/999')->assertNotFound();
        $this->get('/kategori-items/view/tidak-ada')->assertNotFound();
        $this->get('/kategori-items/pdf/tidak-ada')->assertNotFound();
    }

    public function test_validation_errors_are_shown()
    {
        $this->from('/master-items/form/new')
            ->post('/master-items/form/new', [])
            ->assertRedirect('/master-items/form/new')
            ->assertSessionHasErrors(['nama', 'harga_beli', 'laba', 'supplier', 'jenis']);

        $this->from('/kategori-items/form/new')
            ->post('/kategori-items/form/new', [])
            ->assertRedirect('/kategori-items/form/new')
            ->assertSessionHasErrors(['nama', 'kode']);
    }
}
