<form method="POST" enctype="multipart/form-data">
    @csrf

    @if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    @if($method == 'edit')
    <div class="form-group">
        <label>Kode Barang</label>
        <input type="text" class="form-control" name="kode_barang" required readonly value="{{ old('kode_barang', $item->kode ?? '') }}">
    </div>
    @endif

    <div class="form-group">
        <label>Nama</label>
        <input type="text" class="form-control @error('nama') is-invalid @enderror" name="nama" required value="{{ old('nama', $item->nama ?? '') }}">
        @error('nama')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="form-group">
        <label>Harga Beli</label>
        <input type="number" class="form-control @error('harga_beli') is-invalid @enderror" name="harga_beli" required value="{{ old('harga_beli', $item->harga_beli ?? '') }}">
        @error('harga_beli')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="form-group">
        <label>Laba (dalam persen)</label>
        <input type="number" class="form-control @error('laba') is-invalid @enderror" name="laba" required value="{{ old('laba', $item->laba ?? '') }}">
        @error('laba')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    @php $selected = old('supplier', $item->supplier ?? ''); @endphp
    <div class="form-group">
        <label>Supplier</label>
        <select class="form-control @error('supplier') is-invalid @enderror" required name="supplier">
            <option @if($selected == '') selected @endif value="">--Pilih--</option>
            <option @if($selected == 'Tokopaedi') selected @endif>Tokopaedi</option>
            <option @if($selected == 'Bukulapuk') selected @endif>Bukulapuk</option>
            <option @if($selected == 'TokoBagas') selected @endif>TokoBagas</option>
            <option @if($selected == 'E Commurz') selected @endif>E Commurz</option>
            <option @if($selected == 'Blublu') selected @endif>Blublu</option>
        </select>
        @error('supplier')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    @php $selected = old('jenis', $item->jenis ?? ''); @endphp
    <div class="form-group">
        <label>Jenis</label>
        <select class="form-control @error('jenis') is-invalid @enderror" required name="jenis">
            <option @if($selected == '') selected @endif value="">--Pilih--</option>
            <option @if($selected == 'Obat') selected @endif>Obat</option>
            <option @if($selected == 'Alkes') selected @endif>Alkes</option>
            <option @if($selected == 'Matkes') selected @endif>Matkes</option>
            <option @if($selected == 'Umum') selected @endif>Umum</option>
            <option @if($selected == 'ATK') selected @endif>ATK</option>
        </select>
        @error('jenis')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="form-group mt-2">
        <label>Foto</label>
        @if(!empty($item->foto))
        <div class="mb-2">
            <img src="{{ $item->foto_url }}" alt="Foto {{ $item->nama }}" style="max-height: 140px;" class="img-thumbnail">
        </div>
        @endif
        <input type="file" class="form-control @error('foto') is-invalid @enderror" name="foto" accept="image/*">
        @error('foto')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    @php
        $selectedKategoriIds = collect(old('kategori_ids', isset($item) && $item->relationLoaded('kategoris') ? $item->kategoris->pluck('id')->all() : []))->map(fn ($id) => (int) $id);
    @endphp
    <div class="form-group mt-2">
        <label>Kategori</label>
        @forelse($kategoris as $kategori)
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="kategori_ids[]" value="{{ $kategori->id }}" id="kategori-{{ $kategori->id }}"
                @if($selectedKategoriIds->contains($kategori->id)) checked @endif>
            <label class="form-check-label" for="kategori-{{ $kategori->id }}">
                {{ $kategori->nama }} ({{ $kategori->kode }})
            </label>
        </div>
        @empty
        <div class="text-muted">Belum ada kategori. Tambahkan kategori terlebih dahulu.</div>
        @endforelse
        @error('kategori_ids')
        <div class="text-danger">{{ $message }}</div>
        @enderror
    </div>

    <button class="btn btn-primary mt-3">Submit</button>
</form>
