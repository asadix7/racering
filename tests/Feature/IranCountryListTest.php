<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class IranCountryListTest extends TestCase
{
    use DatabaseTransactions;

    public function test_country_list_only_exposes_iran(): void
    {
        DB::table('countries')->insert([
            'code' => 'ZZ',
            'name' => 'Unsupported country',
            'phonecode' => 999,
        ]);

        $this->getJson(route('api.countries'))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonCount(1, 'countries')
            ->assertJsonPath('countries.0.code', 'IR');
    }
}
