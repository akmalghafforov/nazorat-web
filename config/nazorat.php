<?php

return [
    // Addressee printed at the top right of the Usage and Import/Export forms.
    'addressee' => [
        'position' => env('NAZORAT_ADDRESSEE_POSITION', 'Ба сардори Сарраёсати Хадамоти назорати давлатии тандурустӣ ва ҳифзи иҷтимоии аҳолӣ дар в.Суғд'),
        'name' => env('NAZORAT_ADDRESSEE_NAME', 'Мавлонзода А.Ҳ.'),
    ],

    'backup' => [
        'path' => env('BACKUP_PATH', storage_path('backups')),
        'keep_days' => (int) env('BACKUP_KEEP_DAYS', 30),
    ],
];
