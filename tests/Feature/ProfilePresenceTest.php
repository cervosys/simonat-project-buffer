<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilePresenceTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function admin(array $a = []): User
    {
        return User::factory()->create(array_merge(['role' => 'admin', 'is_active' => true], $a));
    }

    private function member(array $a = []): User
    {
        return User::factory()->create(array_merge(['role' => 'user', 'is_active' => true], $a));
    }

    public function test_profile_page_renders_for_user_and_admin_and_shows_flash(): void
    {
        foreach ([$this->member(['name' => 'Lala Test']), $this->admin(['name' => 'Bos Admin'])] as $u) {
            $this->actingAs($u)->get('/profil')->assertOk()->assertSee($u->name)->assertSee($u->username);
        }
        $this->actingAs($this->member())->withSession(['success' => 'Foto profil berhasil diperbarui.'])
            ->get('/profil')->assertSee('Foto profil berhasil diperbarui.');
    }

    public function test_profile_requires_login(): void
    {
        $this->get('/profil')->assertRedirect(route('login'));
    }

    public function test_navbar_has_single_profile_link_and_single_logout(): void
    {
        $html = $this->actingAs($this->member())->get('/profil')->getContent();
        $this->assertSame(1, substr_count($html, 'Lihat Profil'));
        $this->assertSame(1, substr_count($html, 'Keluar / Logout'));
    }

    public function test_avatar_upload_replace_delete(): void
    {
        Storage::fake('avatars');
        $u = $this->member();

        $this->actingAs($u)->post('/profil/avatar', ['avatar' => UploadedFile::fake()->image('a.jpg')])->assertSessionHas('success');
        $first = $u->fresh()->avatar;
        Storage::disk('avatars')->assertExists($first);

        $this->actingAs($u)->post('/profil/avatar', ['avatar' => UploadedFile::fake()->image('b.png')]);
        Storage::disk('avatars')->assertMissing($first);

        $this->actingAs($u)->post('/profil/avatar', ['avatar' => UploadedFile::fake()->create('x.pdf', 5, 'application/pdf')])
            ->assertSessionHasErrors('avatar');

        $this->actingAs($u)->delete('/profil/avatar');
        $this->assertNull($u->fresh()->avatar);
    }

    public function test_uploaded_avatar_is_really_reachable_without_storage_link(): void
    {
        // Tanpa fake: tulis ke disk asli, lalu pastikan file ada di public/ dan URL-nya dipakai di halaman.
        $u = $this->member();
        $this->actingAs($u)->post('/profil/avatar', ['avatar' => UploadedFile::fake()->image('a.jpg', 200, 200)]);

        $u = $u->fresh();
        $file = public_path('uploads/avatars/' . $u->avatar);
        $this->assertFileExists($file);
        $this->assertGreaterThan(0, filesize($file));
        $this->assertSame(asset('uploads/avatars/' . $u->avatar), $u->avatar_url);
        $this->actingAs($u)->get('/profil')->assertSee($u->avatar_url, false);

        $this->actingAs($u)->delete('/profil/avatar');
        $this->assertFileDoesNotExist($file);
    }

    public function test_missing_avatar_file_falls_back_to_icon_not_broken_image(): void
    {
        $u = $this->member(['avatar' => 'avatars/sudah-hilang.jpg']);
        $this->assertNull($u->avatar_url);
        $this->actingAs($u)->get('/profil')->assertOk()->assertDontSee('sudah-hilang', false);
    }

    public function test_page_visit_records_last_seen(): void
    {
        $u = $this->member();
        $this->actingAs($u)->get('/profil')->assertOk();
        $this->assertTrue($u->fresh()->isOnline());
    }

    public function test_window_and_labels(): void
    {
        Carbon::setTestNow('2026-12-01 10:00:00');
        $this->assertTrue(User::factory()->make(['last_seen_at' => now()->subMinutes(4)])->isOnline());
        $this->assertFalse(User::factory()->make(['last_seen_at' => now()->subMinutes(6)])->isOnline());

        $idle = User::factory()->make(['last_seen_at' => now()->subHours(2)]);
        $this->assertSame('Offline', $idle->presence_label);
        $this->assertSame('Terakhir aktif 2 jam yang lalu', $idle->presence_detail);
        $this->assertSame('Belum pernah login', User::factory()->make(['last_seen_at' => null])->presence_detail);
    }

    public function test_login_logout_flow(): void
    {
        $u = $this->member(['username' => 'ani', 'password' => 'rahasia123']);

        $this->post('/login', ['username' => 'ani', 'password' => 'rahasia123']);
        $this->assertTrue($u->fresh()->isOnline());

        $this->post('/logout');
        $f = $u->fresh();
        $this->assertNotNull($f->last_seen_at);
        $this->assertFalse($f->isOnline());
        $this->assertStringStartsWith('Terakhir aktif', $f->presence_detail);

        $this->post('/login', ['username' => 'ani', 'password' => 'rahasia123']);
        $this->assertTrue($u->fresh()->isOnline());
    }

    public function test_inactive_account_cannot_login_and_is_never_online(): void
    {
        $u = $this->member(['username' => 'off', 'password' => 'rahasia123', 'is_active' => false]);
        $this->post('/login', ['username' => 'off', 'password' => 'rahasia123'])->assertSessionHas('error');
        $this->assertGuest();
        $this->assertFalse($u->fresh()->isOnline());
    }

    public function test_heartbeat(): void
    {
        $u = $this->member(['last_seen_at' => now()->subMinutes(10)]);
        $this->actingAs($u)->postJson('/heartbeat')->assertNoContent();
        $this->assertTrue($u->fresh()->isOnline());

        auth()->logout();
        $this->postJson('/heartbeat')->assertUnauthorized();
    }

    public function test_admin_list_status_column(): void
    {
        $admin = $this->admin();
        $this->member(['name' => 'Aktif Satu', 'last_seen_at' => now()->subMinute()]);
        $this->member(['name' => 'Lama Satu', 'last_seen_at' => now()->subHours(3)]);
        $this->member(['name' => 'Baru Logout', 'last_seen_at' => now()->subMinutes(2), 'logged_out_at' => now()]);

        $html = $this->actingAs($admin)->get('/admin/crud_akun')->assertOk()->getContent();

        $this->assertStringContainsString('Terakhir aktif 3 jam yang lalu', $html);
        $this->assertStringContainsString('Terakhir aktif baru saja', $html);
        $this->assertStringNotContainsString('Belum pernah login', $html);
        $this->assertMatchesRegularExpression('/id="online-total"[^>]*>2</', $html); // admin + Aktif Satu
    }

    public function test_status_endpoint_admin_only(): void
    {
        $admin = $this->admin();
        $on = $this->member(['last_seen_at' => now()->subMinute()]);
        $off = $this->member(['last_seen_at' => now()->subDay()]);

        $this->actingAs($this->member())->getJson('/admin/crud_akun/status?ids=1')->assertRedirect();

        $this->actingAs($admin)->getJson("/admin/crud_akun/status?ids={$on->id},{$off->id},abc")
            ->assertOk()
            ->assertJsonPath("users.{$on->id}.online", true)
            ->assertJsonPath("users.{$off->id}.detail", 'Terakhir aktif 1 hari yang lalu')
            ->assertJsonCount(2, 'users');
    }
}
