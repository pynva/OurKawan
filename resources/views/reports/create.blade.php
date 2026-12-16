@extends('layouts.app')

@section('title', 'Buat laporan')

@section('content')
<div class="form-page">
    <a class="back-link" href="{{ route('reports.index') }}">← Kembali ke ruang publik</a>
    <div class="form-intro"><span class="eyebrow">LAPORKAN UNTUK PERUBAHAN</span><h1>Apa yang perlu <span class="text-accent">diperbaiki?</span></h1><p>Ceritakan masalah fasilitas atau pelayanan publik yang Anda temui. Laporan akan tampil tanpa nama pelapor.</p></div>
    <form class="form-card" method="POST" action="{{ route('reports.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="form-section-heading"><span class="step-number">01</span><div><strong>Ceritakan masalahnya</strong><span>Jelaskan dengan singkat dan jelas.</span></div></div>
        <div class="form-field">
            <label for="title">Judul laporan <span class="required">*</span></label>
            <input id="title" name="title" value="{{ old('title') }}" maxlength="160" placeholder="Contoh: Lampu jalan mati di Jalan Melati" required>
            @error('title')<span class="field-error">{{ $message }}</span>@enderror
        </div>
        <div class="form-field">
            <label for="description">Deskripsi keluhan <span class="required">*</span></label>
            <textarea id="description" name="description" rows="5" minlength="20" maxlength="5000" placeholder="Apa yang terjadi? Sejak kapan? Siapa yang terdampak?" required>{{ old('description') }}</textarea>
            <span class="field-hint">Minimal 20 karakter. Jangan sertakan data pribadi sensitif.</span>
            @error('description')<span class="field-error">{{ $message }}</span>@enderror
        </div>
        <div class="form-field">
            <label for="category_id">Kategori <span class="required">*</span></label>
            <select id="category_id" name="category_id" required>
                <option value="">Pilih kategori yang sesuai</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            @error('category_id')<span class="field-error">{{ $message }}</span>@enderror
        </div>

        <div class="form-section-heading form-section-spaced"><span class="step-number">02</span><div><strong>Di mana lokasinya?</strong><span>Lokasi yang akurat mempercepat tindak lanjut.</span></div></div>
        <div class="form-field">
            <label for="address">Alamat atau patokan <span class="required">*</span></label>
            <input id="address" name="address" value="{{ old('address') }}" maxlength="255" placeholder="Contoh: Jl. Melati, dekat halte..." required>
            @error('address')<span class="field-error">{{ $message }}</span>@enderror
        </div>
        <div class="coordinate-row">
            <div class="form-field">
                <label for="latitude">Latitude <span class="optional">(opsional)</span></label>
                <input id="latitude" name="latitude" value="{{ old('latitude') }}" type="number" step="any" min="-90" max="90" placeholder="-6.200000">
                @error('latitude')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="form-field">
                <label for="longitude">Longitude <span class="optional">(opsional)</span></label>
                <input id="longitude" name="longitude" value="{{ old('longitude') }}" type="number" step="any" min="-180" max="180" placeholder="106.816666">
                @error('longitude')<span class="field-error">{{ $message }}</span>@enderror
            </div>
        </div>
        <p class="field-error coordinate-error" id="coordinate-error" role="alert" aria-live="polite"></p>
        <button class="button button-outline button-small" type="button" id="location-button">◎ Gunakan lokasi saya</button>
        <p class="field-hint" id="location-feedback" aria-live="polite">Latitude harus antara −90 dan 90, longitude antara −180 dan 180.</p>

        <div class="form-section-heading form-section-spaced"><span class="step-number">03</span><div><strong>Tambahkan dokumentasi</strong><span>Foto membantu petugas memahami kondisi.</span></div></div>
        <label class="upload-box" for="photo">
            <span class="upload-icon">↑</span><strong>Pilih foto laporan</strong><span>JPG, PNG, atau WEBP · Maksimal 5 MB</span>
            <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="photo-help photo-error">
        </label>
        <span class="field-hint" id="photo-help">Foto belum dipilih.</span>
        <span class="field-error" id="photo-error" role="alert" aria-live="polite">@error('photo'){{ $message }}@enderror</span>
        <div class="photo-preview" id="photo-preview" hidden>
            <img id="photo-preview-image" alt="Pratinjau foto laporan">
            <div class="photo-preview-details"><strong id="photo-file-name"></strong><span id="photo-file-size"></span></div>
            <button class="button button-quiet button-small" id="remove-photo" type="button">Hapus foto</button>
        </div>
        <p class="privacy-hint">Dengan mengirim laporan, alamat dan isi laporan akan terlihat publik. Nama serta email Anda tidak akan ditampilkan.</p>
        <button class="button button-primary button-wide submit-report" type="submit">Kirim laporan <span aria-hidden="true">→</span></button>
    </form>
</div>
<script>
    const latitudeInput = document.getElementById('latitude');
    const longitudeInput = document.getElementById('longitude');
    const coordinateError = document.getElementById('coordinate-error');

    function validateCoordinates() {
        latitudeInput.setCustomValidity('');
        longitudeInput.setCustomValidity('');

        if (latitudeInput.value && (Number(latitudeInput.value) < -90 || Number(latitudeInput.value) > 90)) {
            latitudeInput.setCustomValidity('Latitude harus berada antara -90 dan 90.');
        }

        if (longitudeInput.value && (Number(longitudeInput.value) < -180 || Number(longitudeInput.value) > 180)) {
            longitudeInput.setCustomValidity('Longitude harus berada antara -180 dan 180. Periksa kembali koordinat yang dimasukkan.');
        }

        if (latitudeInput.value && !longitudeInput.value) {
            longitudeInput.setCustomValidity('Isi longitude jika latitude diisi.');
        } else if (longitudeInput.value && !latitudeInput.value) {
            latitudeInput.setCustomValidity('Isi latitude jika longitude diisi.');
        }

        const invalidInput = [latitudeInput, longitudeInput].find((input) => !input.validity.valid);
        coordinateError.textContent = invalidInput ? invalidInput.validationMessage : '';
        latitudeInput.setAttribute('aria-invalid', String(!latitudeInput.validity.valid));
        longitudeInput.setAttribute('aria-invalid', String(!longitudeInput.validity.valid));

        return !invalidInput;
    }

    latitudeInput.addEventListener('input', validateCoordinates);
    longitudeInput.addEventListener('input', validateCoordinates);
    validateCoordinates();

    document.getElementById('location-button').addEventListener('click', function () {
        const feedback = document.getElementById('location-feedback');
        if (!navigator.geolocation) {
            feedback.textContent = 'Browser ini tidak mendukung lokasi GPS.';
            return;
        }
        feedback.textContent = 'Meminta lokasi perangkat...';
        navigator.geolocation.getCurrentPosition(
            function (position) {
                document.getElementById('latitude').value = position.coords.latitude.toFixed(7);
                document.getElementById('longitude').value = position.coords.longitude.toFixed(7);
                validateCoordinates();
                feedback.textContent = 'Koordinat berhasil diisi. Periksa kembali alamat sebelum mengirim.';
            },
            function () {
                feedback.textContent = 'Lokasi tidak dapat diakses. Periksa izin lokasi atau isi koordinat secara manual.';
            },
            { enableHighAccuracy: true, timeout: 10000 }
        );
    });

    const photoInput = document.getElementById('photo');
    const photoPreview = document.getElementById('photo-preview');
    const photoPreviewImage = document.getElementById('photo-preview-image');
    const photoHelp = document.getElementById('photo-help');
    const photoError = document.getElementById('photo-error');
    let photoPreviewUrl = null;

    photoInput.addEventListener('change', function () {
        const photo = photoInput.files[0];
        photoInput.setCustomValidity('');
        photoError.textContent = '';

        if (photoPreviewUrl) {
            URL.revokeObjectURL(photoPreviewUrl);
            photoPreviewUrl = null;
        }

        if (!photo) {
            photoPreview.hidden = true;
            photoHelp.textContent = 'Foto belum dipilih.';
            return;
        }

        if (!['image/jpeg', 'image/png', 'image/webp'].includes(photo.type)) {
            photoInput.setCustomValidity('Pilih foto berformat JPG, PNG, atau WEBP.');
            photoError.textContent = photoInput.validationMessage;
            photoInput.reportValidity();
            photoInput.value = '';
            photoPreview.hidden = true;
            photoHelp.textContent = 'Foto belum dipilih.';
            return;
        }

        if (photo.size > 5 * 1024 * 1024) {
            photoInput.setCustomValidity('Ukuran foto maksimal 5 MB.');
            photoError.textContent = photoInput.validationMessage;
            photoInput.reportValidity();
            photoInput.value = '';
            photoPreview.hidden = true;
            photoHelp.textContent = 'Foto belum dipilih.';
            return;
        }

        photoPreviewUrl = URL.createObjectURL(photo);
        photoPreviewImage.src = photoPreviewUrl;
        document.getElementById('photo-file-name').textContent = photo.name;
        document.getElementById('photo-file-size').textContent = `${(photo.size / 1024 / 1024).toFixed(2)} MB`;
        photoPreview.hidden = false;
        photoHelp.textContent = 'Foto terpilih dan akan dikirim bersama laporan.';
    });

    document.getElementById('remove-photo').addEventListener('click', function () {
        photoInput.value = '';
        photoInput.setCustomValidity('');
        photoError.textContent = '';
        photoHelp.textContent = 'Foto belum dipilih.';
        photoPreview.hidden = true;

        if (photoPreviewUrl) {
            URL.revokeObjectURL(photoPreviewUrl);
            photoPreviewUrl = null;
        }
    });
</script>
@endsection
