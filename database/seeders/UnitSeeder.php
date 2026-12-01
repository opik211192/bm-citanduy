<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;

/**
 * Struktur organisasi BBWS Citanduy.
 * Format: ['nama' => ..., 'unit' => [ ...unit di bawahnya... ]]
 * Aman dijalankan berulang (tidak membuat data ganda).
 */
class UnitSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'nama' => 'Kepala Balai Besar Wilayah Sungai Citanduy',
                'unit' => [
                    [
                        'nama' => 'Kepala Bagian Umum dan Tata Usaha',
                        'unit' => [
                            ['nama' => 'Arsiparis Ahli Madya'],
                            ['nama' => 'Ketua Tim Pelaksanaan Urusan Kepegawaian'],
                            ['nama' => 'Ketua Tim Pelaksanaan Urusan Pengelolaan BMN'],
                            ['nama' => 'Ketua Tim Pelaksanaan Urusan Keuangan'],
                            ['nama' => 'Ketua Tim Pelaksanaan Urusan Hukum dan Komunikasi Publik'],
                        ],
                    ],
                    [
                        'nama' => 'Kepala Bidang Keterpaduan Pembangunan Infrastruktur Sumber Daya Air',
                        'unit' => [
                            ['nama' => 'Ketua Tim Pelaks. Urusan WRDC, SISDA, dan MR'],
                            ['nama' => 'Ketua Tim Pelaksanaan Urusan Program'],
                            ['nama' => 'Ketua Tim Pelaksanaan Urusan Perencanaan Umum'],
                        ],
                    ],
                    [
                        'nama' => 'Kepala Bidang Pelaksanaan',
                        'unit' => [
                            ['nama' => 'Ketua Tim Pelaksanaan Urusan PJSA'],
                            ['nama' => 'Ketua Tim Pelaksanaan Urusan PJPA'],
                        ],
                    ],
                    [
                        'nama' => 'Kepala Bidang OP',
                        'unit' => [
                            ['nama' => 'Ketua Tim Pelaksanaan Urusan Perencanaan OP'],
                            ['nama' => 'Ketua Tim Pelaksanaan Urusan Pelaksanaan OP'],
                        ],
                    ],

                    // SATKER BALAI BESAR WILAYAH SUNGAI CITANDUY
                    [
                        'nama' => 'Kepala Satker Balai Besar Wilayah Sungai Citanduy',
                        'unit' => [
                            ['nama' => 'Pejabat Penandatangan SPM'],
                            ['nama' => 'Pgs. Bendahara Pengeluaran'],
                            ['nama' => 'PPK Ketatalaksanaan'],
                            ['nama' => 'PPK Perencanaan dan Program'],
                            ['nama' => 'PPK Penatagunaan SDA'],
                            ['nama' => 'PPK Sungai dan Pantai I'],
                        ],
                    ],

                    // SNVT PJSA
                    [
                        'nama' => 'Kepala SNVT PJSA Citanduy',
                        'unit' => [
                            ['nama' => 'Pejabat Penandatangan SPM'],
                            ['nama' => 'Bendahara Pengeluaran'],
                            ['nama' => 'PPK Sungai dan Pantai II'],
                        ],
                    ],

                    // SNVT PJPA
                    [
                        'nama' => 'Kepala SNVT PJPA Citanduy',
                        'unit' => [
                            ['nama' => 'Pejabat Penandatangan SPM'],
                            ['nama' => 'Bendahara Pengeluaran'],
                            ['nama' => 'PPK Irigasi dan Rawa I'],
                            ['nama' => 'PPK Irigasi dan Rawa II'],
                            ['nama' => 'PPK Air Tanah dan Air Baku'],
                        ],
                    ],

                    // SNVT PEMBANGUNAN BENDUNGAN
                    [
                        'nama' => 'Kepala SNVT Pembangunan Bendungan',
                        'unit' => [
                            ['nama' => 'Pgs. Pejabat Penandatangan SPM'],
                            ['nama' => 'Bendahara Pengeluaran'],
                            ['nama' => 'PPK Perencanaan Bendungan'],
                            ['nama' => 'PPK Bendungan Leuwikeris'],
                        ],
                    ],

                    // SATKER OP
                    [
                        'nama' => 'Kepala Satker OP Sumber Daya Air Citanduy',
                        'unit' => [
                            ['nama' => 'Pejabat Penandatangan SPM'],
                            ['nama' => 'Bendahara Pengeluaran'],
                            ['nama' => 'PPK OP Sumber Daya Air I'],
                            ['nama' => 'PPK OP Sumber Daya Air II'],
                            ['nama' => 'Pgs. PPK OP Sumber Daya Air III'],
                            ['nama' => 'PPK OP Pemanfaatan Irigasi Air Tanah'],
                        ],
                    ],
                ],
            ],
        ];

        $this->simpan($data, null);
    }

    private function simpan(array $units, ?int $parentId): void
    {
        foreach ($units as $urutan => $item) {
            $unit = Unit::updateOrCreate(
                ['nama' => $item['nama'], 'parent_id' => $parentId],
                ['urutan' => $urutan + 1]
            );

            if (!empty($item['unit'])) {
                $this->simpan($item['unit'], $unit->id);
            }
        }
    }
}
