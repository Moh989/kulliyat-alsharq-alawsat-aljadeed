<?php

namespace Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     *
     * @return void
     */
    public function test_the_application_returns_a_successful_response()
    {
        // The homepage must render when ERP is unavailable, without contacting it during tests.
        cache()->forget('api_analysis_data');
        Http::fake(fn () => throw new ConnectionException('Simulated ERP outage.'));
        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
