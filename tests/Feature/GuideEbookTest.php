<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GuideEbookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    public function test_guest_is_redirected_to_login_when_accessing_guide(): void
    {
        $this->get(route('guide.index'))
            ->assertRedirect(route('login'));
    }

    public function test_all_authenticated_roles_can_access_guide_page(): void
    {
        $roles = ['super_admin', 'manager_spi', 'auditor', 'auditee'];

        foreach ($roles as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('guide.index'))
                ->assertStatus(200)
                ->assertInertia(fn (Assert $page) => $page->component('Guide/Index'));
        }
    }

    public function test_guest_is_redirected_to_login_when_downloading_guide_pdf(): void
    {
        $this->get(route('guide.pdf'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_download_guide_pdf(): void
    {
        foreach (['super_admin', 'auditee'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $response = $this->actingAs($user)
                ->get(route('guide.pdf'));

            $response->assertStatus(200);
            $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
            $this->assertStringContainsString('attachment', (string) $response->headers->get('content-disposition'));
            $this->assertStringContainsString(
                'E-Book_Panduan_Sistem_Dewan_Komisaris_PT_BSP.pdf',
                (string) $response->headers->get('content-disposition')
            );

            $this->assertDatabaseHas('activity_logs', [
                'user_id' => $user->id,
                'action' => 'DOWNLOAD_GUIDE_PDF',
            ]);
        }
    }
}
