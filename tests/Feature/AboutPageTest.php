<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AboutPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitors_can_open_about_from_the_home_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('href="'.route('about').'"', false)
            ->assertDontSee('/#tentang');

        $this->get('/tentang-kami')
            ->assertOk()
            ->assertViewIs('about')
            ->assertSeeTextInOrder(['Ngangkot membantu', 'Visi', 'Misi', 'Sumber data dan atribusi'])
            ->assertSeeText('Transport for Bandung (FDTB)')
            ->assertSeeText('CC BY-NC')
            ->assertSee('https://linktr.ee/tfbandung')
            ->assertSee('https://www.openstreetmap.org/copyright')
            ->assertSee('https://leafletjs.com/')
            ->assertSee('https://nominatim.org/')
            ->assertSee('https://project-osrm.org/')
            ->assertDontSeeText('Kebijakan privasi')
            ->assertDontSeeText('Versi');
    }

    public function test_signed_in_passengers_can_return_to_their_dashboard_from_about(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'passenger']))
            ->get(route('about'))
            ->assertOk()
            ->assertSee('href="'.route('passenger.dashboard').'"', false)
            ->assertSee('action="'.route('logout').'"', false);
    }
}
