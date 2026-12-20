<span class="pilih-berkas" x-data="{ berkas: '' }">
    <span>Pilih berkas</span>
    <span x-text="berkas || 'Belum dipilih'"></span>
    <input type="file" name="{{ $nama }}" accept="{{ $tipe }}" aria-label="{{ $label }}"
        @change="berkas = $event.target.files[0]?.name || ''">
</span>
