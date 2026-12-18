<?php

namespace Database\Seeders;

use App\Models\ApiClient;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * The "Mock EHR" client for the simulated FHIR API (step 5). Its key comes from
 * config('cnas.demo_api_key'); only the SHA-256 hash is stored (SDD 4.2).
 */
class ApiClientSeeder extends Seeder
{
    public function run(): void
    {
        ApiClient::updateOrCreate(['name' => 'Mock EHR'], [
            'api_key_hash' => ApiClient::hashKey(config('cnas.demo_api_key')),
            'is_active' => true,
            'created_by' => User::where('email', 'admin@hospital.demo')->value('id'),
        ]);
    }
}
