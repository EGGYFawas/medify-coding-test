<form method="POST">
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

    <div class="form-group">
        <label>Nama</label>
        <input type="text" class="form-control @error('nama') is-invalid @enderror" name="nama" required value="{{ old('nama', $item->nama ?? '') }}">
        @error('nama')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="form-group mt-2">
        <label>Kode</label>
        <input type="text" class="form-control @error('kode') is-invalid @enderror" name="kode" required value="{{ old('kode', $item->kode ?? '') }}">
        @error('kode')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <button class="btn btn-primary mt-3">Submit</button>
</form>
