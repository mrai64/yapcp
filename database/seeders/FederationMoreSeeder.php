<?php

namespace Database\Seeders;

use App\Models\FederationMore;
use Illuminate\Database\Seeder;

class FederationMoreSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // run after FederationMoresReferencedTableSeeder
        // run after FederationSeeder
        FederationMore::factory()->create([
            'federation_id' => 'FIAP',
            'referenced' => 'user_contact_mores',
            'field_name' => 'fiapCardId', //    may change ?personal number?
            'field_label' => 'Card Id', //  may change ?personal number?
            'field_validation_rules' => 'required|string|size:6|regex:/^[0-9]+$/',
            'field_default_value' => '000000',
            'field_suggest' => 'Only 6 digit leading zeroes',
        ]);
        FederationMore::factory()->create([
            'federation_id' => 'FIAP',
            'referenced' => 'user_contact_mores',
            'field_name' => 'fiapProfileNumber', //
            'field_label' => 'FIAP Profile Number',
            'field_validation_rules' => 'required|string|size:10|regex:/^FP-[0-9]{7}$/',
            'field_default_value' => 'FP-0000000',
            'field_suggest' => "FIAP Profile number, FP and a 7 digit code, united by a trait. It's not FIAP Card Id",
        ]);
        FederationMore::factory()->create([
            'federation_id' => 'FIAP',
            'referenced' => 'user_contact_mores',
            'field_name' => 'fiapDistinctions',
            'field_label' => 'FIAP Distinction(s)',
            'field_validation_rules' => 'string|max:255',
            'field_default_value' => '',
            'field_suggest' => 'List of distinction(s) from FIAP, all uppercase, and separated by space',
        ]);
        // FIAF
        FederationMore::factory()->create([
            'federation_id' => 'FIAF',
            'referenced' => 'user_contact_mores',
            'field_name' => 'fiafCardId',
            'field_label' => "Card Id",
            'field_validation_rules' => 'required|string|size:6|regex:/^0[0-9]{5}$/',
            'field_default_value' => '000000',
            'field_suggest' => 'Only 6 digit leading zeroes',
        ]);
        FederationMore::factory()->create([
            'federation_id' => 'FIAF',
            'referenced' => 'user_contact_mores',
            'field_name' => 'italianTaxId',
            'field_label' => 'Italian Tax Id',
            'field_validation_rules' => 'required|string|size:16|regex:/^(X{16})|[A-Z]{6}[0-9LMNPQRSTUV]{2}[ABCDEHLMPRST][0-9LMNPQRSTUV]{2}[A-Z][0-9LMNPQRSTUV]{3}[A-Z]$/',
            'field_default_value' => 'XXXXXXXXXXXXXXXX',
            'field_suggest' => 'Even 16 chars in italian tax id form or sixteen X',
        ]);
        FederationMore::factory()->create([
            'federation_id' => 'FIAF',
            'referenced' => 'user_work_mores',
            'field_name' => 'fiafFirstAdmitYear',
            'field_label' => 'First admit year',
            'field_validation_rules' => 'required|string|size:4|regex:/^[0-9]+$/',
            'field_default_value' => '2024',
            'field_suggest' => 'Year of first admission, in 4 digit form',
        ]);
        FederationMore::factory()->create([
            'federation_id' => 'FIAF',
            'referenced' => 'user_contact_mores',
            'field_name' => 'fiafDistinctions',
            'field_label' => 'FIAF Distinction(s)',
            'field_validation_rules' => 'string|max:255',
            'field_default_value' => '',
            'field_suggest' => 'List of distinction(s) from FIAF, uppercase and separated by space',
        ]);
    }
}
