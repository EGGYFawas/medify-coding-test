<?php

namespace App\Http\Controllers;

use App\Models\KategoriItem;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KategoriItemsController extends Controller
{
    public function index()
    {
        return view('kategori_items.index.index');
    }

    public function search(Request $request)
    {
        $query = KategoriItem::query();

        if ($request->filled('kode')) {
            $query->where('kode', 'LIKE', '%' . $request->kode . '%');
        }

        if ($request->filled('nama')) {
            $query->where('nama', 'LIKE', '%' . $request->nama . '%');
        }

        $data = $query->orderBy('id')->get(['id', 'kode', 'nama']);

        return response()->json([
            'status' => 200,
            'data' => $data,
        ]);
    }

    public function formView($method, $id = 0)
    {
        if ($method == 'new') {
            $item = new KategoriItem();
        } else {
            $item = KategoriItem::findOrFail($id);
        }

        return view('kategori_items.form.index', [
            'item' => $item,
            'method' => $method,
        ]);
    }

    public function singleView($kode)
    {
        $data = KategoriItem::with('masterItems')->where('kode', $kode)->firstOrFail();

        return view('kategori_items.single.index', [
            'data' => $data,
        ]);
    }

    public function formSubmit(Request $request, $method, $id = 0)
    {
        if ($method == 'new') {
            $item = new KategoriItem();
            $uniqueKode = Rule::unique('kategori_items', 'kode');
        } else {
            $item = KategoriItem::findOrFail($id);
            $uniqueKode = Rule::unique('kategori_items', 'kode')->ignore($item->id);
        }

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'kode' => ['required', 'string', 'max:255', $uniqueKode],
        ]);

        $item->nama = $validated['nama'];
        $item->kode = $validated['kode'];
        $item->save();

        return redirect('kategori-items');
    }

    public function delete($id)
    {
        $item = KategoriItem::findOrFail($id);
        $item->masterItems()->detach();
        $item->delete();

        return redirect('kategori-items');
    }

    public function downloadPdf($kode)
    {
        $kategori = KategoriItem::with('masterItems')->where('kode', $kode)->firstOrFail();
        $printedAt = now('Asia/Jakarta');

        $pdf = Pdf::loadView('kategori_items.pdf', [
            'kategori' => $kategori,
            'printedAt' => $printedAt,
        ]);

        return $pdf->download('kategori-' . $kategori->kode . '.pdf');
    }
}
