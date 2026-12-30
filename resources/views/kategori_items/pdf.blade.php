<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kategori {{ $kategori->nama }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #222;
        }
        h2 {
            margin-bottom: 8px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
        }
        th, td {
            border: 1px solid #444;
            padding: 6px 8px;
            text-align: left;
        }
        th {
            background: #f2f2f2;
        }
        .meta td {
            border: none;
            padding: 2px 0;
        }
        .footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            font-size: 11px;
            border-top: 1px solid #444;
            padding-top: 6px;
        }
    </style>
</head>
<body>
    <h2>Kategori Items</h2>
    <table class="meta">
        <tr>
            <td style="width: 140px;"><strong>Nama Kategori</strong></td>
            <td>: {{ $kategori->nama }}</td>
        </tr>
        <tr>
            <td><strong>Kode Kategori</strong></td>
            <td>: {{ $kategori->kode }}</td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Kode</th>
                <th>Nama Items</th>
                <th>Supplier</th>
                <th>Harga Beli</th>
                <th>Harga Jual</th>
            </tr>
        </thead>
        <tbody>
            @forelse($kategori->masterItems as $index => $item)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $item->kode }}</td>
                <td>{{ $item->nama }}</td>
                <td>{{ $item->supplier }}</td>
                <td>{{ $item->harga_beli }}</td>
                <td>{{ $item->harga_jual }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="6">Tidak ada item pada kategori ini.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Dicetak pada: {{ $printedAt->format('d-m-Y H:i:s') }} WIB
    </div>
</body>
</html>
