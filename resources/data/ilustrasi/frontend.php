<?php

$lines = file(__DIR__.'/data-latih.csv', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
$columns = str_getcsv(array_shift($lines), escape: '');
$training = array_map(static function (string $line) use ($columns): array {
    $row = array_combine($columns, str_getcsv($line, escape: ''));
    $row['id'] = 'ilustrasi-'.$row['no'];
    $row['source'] = 'Ilustrasi proposal';
    unset($row['no']);

    return $row;
}, $lines);

return [
    'farm' => asset('images/kebun.jpg'),
    'credits' => [
        'farm' => 'https://commons.wikimedia.org/wiki/File:Banana_plantation_-_Flickr_-_exfordy.jpg',
        'diseases' => 'https://pmc.ncbi.nlm.nih.gov/articles/PMC10562173/#tbl2',
    ],
    'diseases' => [
        ['id' => 'sigatoka', 'name' => 'Sigatoka', 'description' => 'Bercak gelap pada helaian daun dapat membesar dan menyatu.', 'image' => asset('images/sigatoka.gif')],
        ['id' => 'pestalotiopsis', 'name' => 'Pestalotiopsis', 'description' => 'Bercak kecokelatan dapat meluas pada permukaan daun.', 'image' => asset('images/pestalotiopsis.gif')],
        ['id' => 'cordana', 'name' => 'Cordana', 'description' => 'Bercak membulat dapat berubah menjadi cokelat seiring perkembangan gejala.', 'image' => asset('images/cordana.gif')],
    ],
    'attributes' => [
        ['id' => 'a1', 'code' => 'A1', 'name' => 'Curah hujan dalam satu minggu', 'short' => 'Curah hujan', 'type' => 'Kategorikal', 'options' => ['Rendah', 'Sedang', 'Tinggi'], 'unit' => 'mm', 'help' => 'Satuan mm. Batas setiap kategori belum ditetapkan pakar.'],
        ['id' => 'a2', 'code' => 'A2', 'name' => 'Jenis pisang', 'short' => 'Jenis pisang', 'type' => 'Kategorikal', 'options' => ['Kepok', 'Ambon', 'Raja'], 'unit' => '', 'help' => ''],
        ['id' => 'a3', 'code' => 'A3', 'name' => 'Luas kebun', 'short' => 'Luas kebun', 'type' => 'Kategorikal', 'options' => ['Sempit', 'Sedang', 'Luas'], 'unit' => 'ha', 'help' => 'Satuan ha. Batas setiap kategori belum ditetapkan pakar.'],
        ['id' => 'a4', 'code' => 'A4', 'name' => 'Jumlah tanaman terdampak', 'short' => 'Tanaman terdampak', 'type' => 'Numerik', 'options' => [], 'unit' => 'batang', 'help' => 'Masukkan jumlah dalam satuan batang.'],
        ['id' => 'a5', 'code' => 'A5', 'name' => 'Jarak antartanaman', 'short' => 'Jarak tanam', 'type' => 'Kategorikal', 'options' => ['Rapat', 'Sedang', 'Renggang'], 'unit' => 'm', 'help' => 'Satuan m. Batas setiap kategori belum ditetapkan pakar.'],
        ['id' => 'a6', 'code' => 'A6', 'name' => 'Kecepatan penyebaran', 'short' => 'Penyebaran', 'type' => 'Kategorikal', 'options' => ['Lambat', 'Sedang', 'Cepat'], 'unit' => '', 'help' => 'Satuan dan batas setiap kategori belum ditetapkan pakar.'],
        ['id' => 'a7', 'code' => 'A7', 'name' => 'Penyakit', 'short' => 'Penyakit', 'type' => 'Kategorikal', 'options' => ['Sigatoka', 'Pestalotiopsis', 'Cordana'], 'unit' => '', 'help' => ''],
    ],
    'priorities' => [
        'Tinggi' => ['action' => 'Penanganan segera', 'description' => 'Serangan berat atau menyebar cepat.'],
        'Sedang' => ['action' => 'Penanganan terjadwal', 'description' => 'Serangan terbatas yang perlu dikendalikan.'],
        'Rendah' => ['action' => 'Pemantauan rutin', 'description' => 'Serangan ringan dan lambat menyebar.'],
    ],
    'training' => $training,
];
