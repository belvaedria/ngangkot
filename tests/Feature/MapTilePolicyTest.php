<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MapTilePolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_osm_tiles_send_only_the_site_origin_even_with_a_same_origin_site_policy(): void
    {
        // Leaflet applies this option to tile images before assigning their src.
        foreach (['/', '/passenger/home', '/passenger/trayek', '/trayek/GB-ST-14'] as $path) {
            $this->get($path)->assertOk()
                ->assertSeeInOrder([
                    "L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {",
                    "referrerPolicy: 'strict-origin'",
                ], false)
                ->assertSee('https://www.openstreetmap.org/copyright', false);
        }
    }
}
