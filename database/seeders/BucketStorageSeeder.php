<?php

namespace Database\Seeders;

use App\Models\Bucket;
use App\Models\Folder;
use Illuminate\Database\Seeder;

class BucketStorageSeeder extends Seeder
{
    public function run(): void
    {
        $structure = [
            [
                'name' => 'bucket-akademik',
                'purpose' => 'Penyimpanan data mahasiswa',
                'folders' => [
                    'Data_Mahasiswa',
                    'Data Nilai',
                    'Kartu_Rencana_Studi',
                    'Transkrip_Nilai',
                ],
            ],
            [
                'name' => 'bucket-dosen',
                'purpose' => 'Penyimpanan data dosen',
                'folders' => [
                    'Data Dosen',
                    'RPS',
                    'Materi_Pengajaran',
                ],
            ],
            [
                'name' => 'bucket-materi',
                'purpose' => 'Penyimpanan materi perkuliahan',
                'folders' => [
                    'Pertemuan_01_07',
                    'Pertemuan_08_14',
                ],
            ],
            [
                'name' => 'bucket-administrasi',
                'purpose' => 'Dokumen administrasi',
                'folders' => [
                    'Surat_Keputusan',
                    'Berita_Acara',
                ],
            ],
            [
                'name' => 'bucket-arsip',
                'purpose' => 'Penyimpanan arsip akademik',
                'folders' => [
                    'Arsip_Semester_Ganjil',
                    'Arsip_Semester_Genap',
                ],
            ],
        ];

        foreach ($structure as $item) {
            $bucket = Bucket::firstOrCreate(
                ['name' => $item['name']],
                ['purpose' => $item['purpose']]
            );

            foreach ($item['folders'] as $folderName) {
                Folder::firstOrCreate([
                    'bucket_id' => $bucket->id,
                    'parent_id' => null,
                    'name' => $folderName,
                ]);
            }
        }
    }
}