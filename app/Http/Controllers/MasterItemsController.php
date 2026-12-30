<?php

namespace App\Http\Controllers;

use App\Models\KategoriItem;
use App\Models\MasterItem;
use App\Support\SimpleXlsxWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;

class MasterItemsController extends Controller
{
    private const SUPPLIERS = ['Tokopaedi', 'Bukulapuk', 'TokoBagas', 'E Commurz', 'Blublu'];
    private const JENIS = ['Obat', 'Alkes', 'Matkes', 'Umum', 'ATK'];

    public function index()
    {
        return view('master_items.index.index');
    }

    public function search(Request $request)
    {
        $query = MasterItem::query()->with('kategoris');

        if ($request->filled('kode')) {
            $query->where('kode', $request->kode);
        }

        if ($request->filled('nama')) {
            $query->where('nama', 'LIKE', '%' . $request->nama . '%');
        }

        if ($request->filled('hargamin')) {
            $query->where('harga_beli', '>=', $request->hargamin);
        }

        if ($request->filled('hargamax')) {
            $query->where('harga_beli', '<=', $request->hargamax);
        }

        $data = $query->orderBy('id')->get()->map(function (MasterItem $item) {
            return [
                'id' => $item->id,
                'kode' => $item->kode,
                'nama' => $item->nama,
                'jenis' => $item->jenis,
                'harga_beli' => $item->harga_beli,
                'laba' => $item->laba,
                'supplier' => $item->supplier,
                'foto' => $item->foto,
                'foto_url' => $item->foto_url,
                'kategori' => $item->kategoris->pluck('nama')->implode(', '),
                'harga_jual' => $item->harga_jual,
            ];
        });

        return response()->json([
            'status' => 200,
            'data' => $data,
        ]);
    }

    public function formView($method, $id = 0)
    {
        if ($method == 'new') {
            $item = new MasterItem();
        } else {
            $item = MasterItem::with('kategoris')->findOrFail($id);
        }

        return view('master_items.form.index', [
            'item' => $item,
            'method' => $method,
            'kategoris' => KategoriItem::orderBy('nama')->get(),
        ]);
    }

    public function singleView($kode)
    {
        $data = MasterItem::with('kategoris')->where('kode', $kode)->firstOrFail();

        return view('master_items.single.index', [
            'data' => $data,
        ]);
    }

    public function formSubmit(Request $request, $method, $id = 0)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'harga_beli' => ['required', 'integer', 'min:0'],
            'laba' => ['required', 'integer', 'min:0'],
            'supplier' => ['required', Rule::in(self::SUPPLIERS)],
            'jenis' => ['required', Rule::in(self::JENIS)],
            'foto' => ['nullable', 'image', 'mimes:jpeg,jpg,png,gif,webp', 'max:2048'],
            'kategori_ids' => ['nullable', 'array'],
            'kategori_ids.*' => ['integer', 'exists:kategori_items,id'],
        ]);

        if ($method == 'new') {
            $item = new MasterItem();
            $item->kode = $this->generateKode();
        } else {
            $item = MasterItem::findOrFail($id);
        }

        $item->nama = $validated['nama'];
        $item->harga_beli = $validated['harga_beli'];
        $item->laba = $validated['laba'];
        $item->supplier = $validated['supplier'];
        $item->jenis = $validated['jenis'];
        $item->foto = $this->storeFoto($request, $item->foto);
        $item->save();

        $item->kategoris()->sync($validated['kategori_ids'] ?? []);

        return redirect('master-items');
    }

    public function delete($id)
    {
        $item = MasterItem::findOrFail($id);
        $this->deleteFoto($item->foto);
        $item->kategoris()->detach();
        $item->delete();

        return redirect('master-items');
    }

    public function exportExcel()
    {
        $items = MasterItem::with('kategoris')->orderBy('id')->get();

        $rows = [];
        foreach ($items as $index => $item) {
            $rows[] = [
                $index + 1,
                $item->kategoris->pluck('nama')->implode(', '),
                $item->nama,
                $item->supplier,
                $item->harga_beli,
                $item->laba,
                $item->harga_jual,
            ];
        }

        $binary = SimpleXlsxWriter::build(
            ['No', 'Nama kategori', 'Nama items', 'Nama supplier', 'Harga', 'Laba', 'Harga jual'],
            $rows
        );

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="master-items.xlsx"',
            'Content-Length' => strlen($binary),
        ]);
    }

    public function updateRandomData()
    {
        $data = MasterItem::get();
        foreach ($data as $item) {
            $kode = $item->id;
            $kode = str_pad($kode, 5, '0', STR_PAD_LEFT);

            $item->harga_beli = rand(100, 1000000);
            $item->laba = rand(10, 99);
            $item->kode = $kode;
            $item->supplier = $this->getRandomSupplier();
            $item->jenis = $this->getRandomJenis();
            $item->save();
        }
    }

    private function generateKode(): string
    {
        $nextId = ((int) MasterItem::withTrashed()->max('id')) + 1;

        do {
            $kode = str_pad((string) $nextId, 5, '0', STR_PAD_LEFT);
            $nextId++;
        } while (MasterItem::withTrashed()->where('kode', $kode)->exists());

        return $kode;
    }

    private function storeFoto(Request $request, ?string $oldFoto = null): ?string
    {
        if (!$request->hasFile('foto')) {
            return $oldFoto;
        }

        $directory = public_path('uploads/master_items');
        File::ensureDirectoryExists($directory);

        $file = $request->file('foto');
        $filename = uniqid('item_', true) . '.' . $file->getClientOriginalExtension();
        $file->move($directory, $filename);

        if (!empty($oldFoto) && $oldFoto !== $filename) {
            $this->deleteFoto($oldFoto);
        }

        return $filename;
    }

    private function deleteFoto(?string $foto): void
    {
        if (empty($foto)) {
            return;
        }

        $path = public_path('uploads/master_items/' . $foto);
        if (File::exists($path)) {
            File::delete($path);
        }
    }

    private function getRandomSupplier()
    {
        $array = self::SUPPLIERS;
        $random = rand(0, 4);
        return $array[$random];
    }

    private function getRandomJenis()
    {
        $array = self::JENIS;
        $random = rand(0, 4);
        return $array[$random];
    }
}
