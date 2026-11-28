<x-ui.halaman :judul="$heading" :deskripsi="$description">
    <x-slot:aksi><button class="btn btn-primary" type="button" data-add><x-ui.ikon nama="plus" /> {{ $addLabel }}</button></x-slot:aksi>
</x-ui.halaman>
<div class="panel" data-module="{{ $module }}">
    <div class="toolbar">
        <label class="search-field"><x-ui.ikon nama="search" /><input type="search" data-search aria-label="{{ $search }}" placeholder="{{ $search }}"></label>
        @if ($module === 'training')
            <label class="inline-field">Jenis data <select data-filter><option value="">Semua</option><option>Ilustrasi proposal</option><option>Tambahan demo</option></select></label>
        @endif
    </div>
    <div class="table-scroll" data-rows></div>
    <p class="table-footer" data-total aria-live="polite"></p>
</div>
<x-ui.dialog />
