<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\CategoryField;
use Illuminate\Database\Seeder;

class ZoomCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Buat kategori untuk tiket zoom
        $zoomCategory = Category::create([
            'name' => 'Peminjaman Ruang Rapat Zoom',
            'type' => 'zoom_meeting',
            'assigned_roles' => ['admin_layanan', 'teknisi_zoom'],
        ]);

        // Buat field-field dinamis untuk kategori zoom
        $fields = [
            [
                'label' => 'Judul Rapat',
                'field_type' => 'text',
                'required' => true,
            ],
            [
                'label' => 'Topik Kegiatan / Deskripsi',
                'field_type' => 'textarea',
                'required' => true,
            ],
            [
                'label' => 'Tanggal Rapat',
                'field_type' => 'date',
                'required' => true,
            ],
            [
                'label' => 'Jam Mulai',
                'field_type' => 'time',
                'required' => true,
            ],
            [
                'label' => 'Jam Selesai',
                'field_type' => 'time',
                'required' => true,
            ],
            [
                'label' => 'Jumlah Peserta',
                'field_type' => 'number',
                'required' => true,
            ],
            [
                'label' => 'Co-Hosts / Moderator',
                'field_type' => 'text',
                'required' => false,
            ],
        ];

        foreach ($fields as $field) {
            CategoryField::create([
                'category_id' => $zoomCategory->id,
                'label' => $field['label'],
                'field_type' => $field['field_type'],
                'required' => $field['required'],
            ]);
        }
    }
}
