<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_always_creates_a_pelanggan_with_a_hashed_password(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Registrasi Pelanggan')
            ->assertDontSee('name="role"', false);

        $this->post(route('register.store'), [
            'name' => 'Pelanggan Baru',
            'email' => 'pelanggan@example.com',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
            'role' => 'Admin',
        ])->assertRedirect(route('home'));

        $user = User::where('email', 'pelanggan@example.com')->firstOrFail();
        $this->assertSame('Pelanggan', $user->role);
        $this->assertTrue(Hash::check('secure-password', $user->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_validates_unique_email_and_password_confirmation(): void
    {
        User::factory()->create(['email' => 'used@example.com']);

        $this->from(route('register'))
            ->post(route('register.store'), [
                'name' => 'Pelanggan',
                'email' => 'used@example.com',
                'password' => 'secure-password',
                'password_confirmation' => 'different-password',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_admin_login_redirects_to_admin_and_displays_name_and_role(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'Admin DulAuto',
            'email' => 'admin@example.com',
            'password' => Hash::make('admin-password'),
        ]);

        $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'admin-password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Admin DulAuto')
            ->assertSee('Admin');
    }

    public function test_pelanggan_login_redirects_home_and_displays_name_and_role(): void
    {
        $customer = User::factory()->create([
            'name' => 'Rina Pelanggan',
            'email' => 'rina@example.com',
            'password' => Hash::make('customer-password'),
        ]);

        $this->post(route('login.store'), [
            'email' => $customer->email,
            'password' => 'customer-password',
        ])->assertRedirect(route('home'));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Rina Pelanggan')
            ->assertSee('Pelanggan');
    }

    public function test_authenticated_user_can_logout(): void
    {
        $users = [
            User::factory()->create(),
            User::factory()->admin()->create(),
        ];

        foreach ($users as $user) {
            $this->actingAs($user)
                ->post(route('logout'))
                ->assertRedirect(route('home'));

            $this->assertGuest();
        }

        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_admin_pages_require_admin_role(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->get(route('barang.index'))
            ->assertForbidden();
    }

    public function test_unregistered_dashboard_url_does_not_exist(): void
    {
        $this->get('/dashboard')->assertNotFound();
    }

    public function test_user_can_request_a_reset_link_and_reset_their_password(): void
    {
        $users = [
            User::factory()->create([
                'email' => 'reset-customer@example.com',
                'password' => Hash::make('old-password'),
            ]),
            User::factory()->admin()->create([
                'email' => 'reset-admin@example.com',
                'password' => Hash::make('old-password'),
            ]),
        ];
        Notification::fake();

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Lupa password')
            ->assertSee(asset('guest/images/dulauto.png'));

        foreach ($users as $index => $user) {
            $this->post(route('password.email'), ['email' => $user->email])
                ->assertSessionHas('status', __(Password::RESET_LINK_SENT));

            $token = null;
            Notification::assertSentTo(
                $user,
                ResetPassword::class,
                function (ResetPassword $notification) use (&$token): bool {
                    $token = $notification->token;

                    return true;
                }
            );
            $this->assertIsString($token);

            $this->get(route('password.reset', [
                'token' => $token,
                'email' => $user->email,
            ]))
                ->assertOk()
                ->assertSee('Buat password baru');

            $newPassword = "new-secure-password-{$index}";

            $this->post(route('password.store'), [
                'token' => $token,
                'email' => $user->email,
                'password' => $newPassword,
                'password_confirmation' => $newPassword,
            ])->assertRedirect(route('login'));

            $this->assertTrue(Hash::check($newPassword, $user->fresh()->password));
        }
    }

    public function test_admin_seeder_uses_environment_config_and_is_idempotent(): void
    {
        config([
            'dulauto.admin.name' => 'Admin Seeder',
            'dulauto.admin.email' => 'seed-admin@example.com',
            'dulauto.admin.password' => 'seed-admin-password',
        ]);

        $this->seed(AdminSeeder::class);
        $admin = User::where('email', 'seed-admin@example.com')->firstOrFail();

        $this->assertSame('Admin', $admin->role);
        $this->assertSame('Admin Seeder', $admin->name);
        $this->assertTrue(Hash::check('seed-admin-password', $admin->password));

        $admin->update(['password' => Hash::make('changed-password')]);
        $this->seed(AdminSeeder::class);

        $this->assertSame(1, User::where('email', 'seed-admin@example.com')->count());
        $this->assertTrue(Hash::check('changed-password', $admin->fresh()->password));
    }

    public function test_login_rejects_invalid_credentials(): void
    {
        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => 'missing@example.com',
                'password' => 'wrong-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
    }
}
