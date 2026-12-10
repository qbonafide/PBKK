@props(['nama'])
@error($nama)
    <div class="invalid-feedback d-block" id="{{ $nama }}-error">{{ $message }}</div>
@enderror
