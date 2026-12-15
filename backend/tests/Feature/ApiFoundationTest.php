<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use PDOException;
use Tests\TestCase;

class ApiFoundationTest extends TestCase
{
    public function test_health_endpoint_reports_database_connectivity(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertExactJson(['data' => ['status' => 'ok']]);
    }

    public function test_health_endpoint_returns_a_safe_error_when_database_is_unavailable(): void
    {
        DB::shouldReceive('connection')->once()->andThrow(new PDOException('connection details'));

        $this->getJson('/api/v1/health')
            ->assertServiceUnavailable()
            ->assertExactJson(['message' => 'Database sedang tidak tersedia.']);
    }

    public function test_unknown_api_routes_return_json_even_without_an_accept_header(): void
    {
        $this->get('/api/v1/missing')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Data atau endpoint tidak tersedia.']);
    }

    public function test_api_validation_errors_keep_field_messages(): void
    {
        Route::post('/api/v1/test-validation', function (Request $request) {
            $request->validate(['title' => ['required', 'string']]);
        });

        $this->postJson('/api/v1/test-validation', [])
            ->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors' => ['title']]);
    }

    public function test_api_cors_allows_only_configured_origins(): void
    {
        $this->options('/api/v1/health', [], [
            'Origin' => 'http://localhost:5173',
            'Access-Control-Request-Method' => 'GET',
            'Access-Control-Request-Headers' => 'authorization',
        ])->assertNoContent()->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173');

        $this->get('/api/v1/health', ['Origin' => 'https://unlisted.example'])
            ->assertHeaderMissing('Access-Control-Allow-Origin');
    }
}
