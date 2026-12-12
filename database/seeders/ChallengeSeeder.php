<?php

namespace Database\Seeders;

use App\Models\Challenge;
use Illuminate\Database\Seeder;

class ChallengeSeeder extends Seeder
{
    public function run(): void
    {
        Challenge::create([
            'title' => 'Level 1: Sistem E-Commerce Asas',
            'difficulty' => 'Beginner',
            'description' => 'Bina dua table: users dan orders. Pastikan setiap order dipautkan kepada user melalui Foreign Key (user_id).',
            'erd_mermaid' => "erDiagram\n    users ||--o{ orders : places\n    users {\n        int id PK\n        varchar email UK\n    }\n    orders {\n        int id PK\n        int user_id FK\n        decimal total_amount\n    }",
            'expected_schema' => [
                'tables' => [
                    'users' => [
                        'columns' => [
                            'id' => ['type' => 'int', 'nullable' => 'NO', 'key' => 'PRI'],
                            'email' => ['type' => 'varchar', 'nullable' => 'NO', 'key' => 'UNI'],
                        ],
                    ],
                    'orders' => [
                        'columns' => [
                            'id' => ['type' => 'int', 'nullable' => 'NO', 'key' => 'PRI'],
                            'user_id' => ['type' => 'int', 'nullable' => 'NO', 'key' => 'MUL'],
                            'total_amount' => ['type' => 'decimal', 'nullable' => 'NO', 'key' => ''],
                        ],
                        'foreign_keys' => [
                            'user_id' => ['references_table' => 'users', 'references_column' => 'id'],
                        ],
                    ],
                ],
            ],
        ]);
    }
}