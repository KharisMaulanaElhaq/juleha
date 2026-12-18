<?php

use App\Models\LegalDocument;

return [

    /*
    |--------------------------------------------------------------------------
    | Navigasi Header & Menu Mobile
    |--------------------------------------------------------------------------
    */

    'header' => [
        'brand' => [
            'aria_label' => 'Beranda',
            'route' => 'home',
        ],

        'items' => [
            [
                'key' => 'tentang',
                'label' => 'Tentang',
                'active_routes' => ['tentang', 'pengurus'],
                'children' => [
                    [
                        'label' => 'Profil dan Visi-Misi',
                        'route' => 'tentang',
                        'active_routes' => ['tentang'],
                    ],
                    [
                        'label' => 'Susunan Pengurus',
                        'route' => 'pengurus',
                        'active_routes' => ['pengurus'],
                    ],
                    [
                        'label' => 'Legalitas',
                        'route' => 'tentang',
                        'fragment' => '#legalitas',
                        'condition' => 'about_legalitas',
                    ],
                ],
            ],
            [
                'key' => 'program',
                'label' => 'Program',
                'active_routes' => ['program.*', 'layanan-biaya'],
                'children' => [
                    [
                        'label' => 'Daftar Program',
                        'route' => 'program.index',
                        'active_routes' => ['program.*'],
                    ],
                    [
                        'label' => 'Layanan dan Biaya',
                        'route' => 'layanan-biaya',
                        'active_routes' => ['layanan-biaya'],
                    ],
                ],
            ],
            [
                'key' => 'informasi',
                'label' => 'Informasi',
                'active_routes' => ['berita.*', 'galeri', 'faq'],
                'children' => [
                    [
                        'label' => 'Berita',
                        'route' => 'berita.index',
                        'active_routes' => ['berita.*'],
                    ],
                    [
                        'label' => 'Galeri',
                        'route' => 'galeri',
                        'active_routes' => ['galeri'],
                    ],
                    [
                        'label' => 'FAQ',
                        'route' => 'faq',
                        'active_routes' => ['faq'],
                    ],
                ],
            ],
            [
                'key' => 'kontak',
                'label' => 'Kontak',
                'route' => 'kontak',
                'active_routes' => ['kontak'],
            ],
        ],

        'actions' => [
            'guest' => [
                'label' => 'Masuk',
                'route' => 'login',
            ],
            'auth' => [
                'label' => 'Dashboard',
                'participant_route' => 'dashboard',
                'admin_path' => '/admin',
            ],
            'primary_cta' => [
                'label' => 'Jadwal Kegiatan',
                'route' => 'bimtek.index',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Navigasi Footer (4 Kolom Desktop, 2 Kolom Mobile)
    |--------------------------------------------------------------------------
    */

    'footer' => [
        'columns' => [
            [
                'key' => 'organisasi',
                'title' => 'Organisasi',
                'accent' => 'brand-accent',
                'items' => [
                    [
                        'label' => 'Tentang',
                        'route' => 'tentang',
                    ],
                    [
                        'label' => 'Susunan Pengurus',
                        'route' => 'pengurus',
                    ],
                ],
            ],
            [
                'key' => 'layanan',
                'title' => 'Layanan',
                'accent' => 'brand-dark',
                'items' => [
                    [
                        'label' => 'Program',
                        'route' => 'program.index',
                    ],
                    [
                        'label' => 'Layanan dan Biaya',
                        'route' => 'layanan-biaya',
                    ],
                    [
                        'label' => 'Jadwal Kegiatan',
                        'route' => 'bimtek.index',
                    ],
                ],
            ],
            [
                'key' => 'bantuan',
                'title' => 'Bantuan',
                'accent' => 'brand-accent',
                'items' => [
                    [
                        'label' => 'FAQ',
                        'route' => 'faq',
                    ],
                    [
                        'label' => 'Kontak',
                        'route' => 'kontak',
                    ],
                    [
                        'label' => 'Verifikasi Sertifikat',
                        'route' => 'certificate.verify',
                    ],
                    [
                        'label' => 'Hak atas Data',
                        'route' => 'data-rights.create',
                        'check_route' => true,
                    ],
                ],
            ],
            [
                'key' => 'hukum',
                'title' => 'Hukum',
                'accent' => 'brand-dark',
                'items' => [
                    [
                        'label' => 'Kebijakan Privasi',
                        'route' => 'kebijakan-privasi',
                        'legal_slug' => LegalDocument::SLUG_KEBIJAKAN_PRIVASI,
                    ],
                    [
                        'label' => 'Syarat dan Ketentuan',
                        'route' => 'syarat-ketentuan',
                        'legal_slug' => LegalDocument::SLUG_SYARAT_KETENTUAN,
                    ],
                    [
                        'label' => 'Kebijakan Pembayaran',
                        'route' => 'kebijakan-pembayaran',
                        'legal_slug' => LegalDocument::SLUG_KEBIJAKAN_PEMBAYARAN,
                    ],
                    [
                        'label' => 'Penyimpanan di Perangkat',
                        'route' => 'penyimpanan-perangkat',
                        'legal_slug' => LegalDocument::SLUG_PENYIMPANAN_PERANGKAT,
                    ],
                    [
                        'label' => 'Disclaimer',
                        'route' => 'disclaimer',
                        'legal_slug' => LegalDocument::SLUG_DISCLAIMER,
                    ],
                    [
                        'label' => 'Hak Cipta dan Atribusi',
                        'route' => 'hak-cipta',
                        'legal_slug' => LegalDocument::SLUG_HAK_CIPTA,
                    ],
                ],
            ],
        ],
    ],

];
