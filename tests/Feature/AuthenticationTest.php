<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\PasswordResetLinkNotification;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_always_creates_a_pelanggan_with_a_hashed_password(): void
    {
        Notification::fake();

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
        Notification::assertSentTo(
            $user,
            PasswordResetLinkNotification::class,
            function (PasswordResetLinkNotification $notification) use ($user): bool {
                $message = $notification->toMail($user);

                $this->assertSame(
                    route('password.reset', ['token' => $notification->token, 'email' => $user->email]),
                    $message->viewData['resetUrl']
                );
                $this->assertSame('emails.password-reset-link', $message->view);
                $this->assertSame($user->name, $message->viewData['name']);

                return true;
            }
        );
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

    public function test_registration_succeeds_when_reset_email_delivery_fails(): void
    {
        Notification::shouldReceive('send')
            ->once()
            ->andThrow(new TransportException('SMTP unavailable'));

        $this->post(route('register.store'), [
            'name' => 'Pelanggan Baru',
            'email' => 'pelanggan@example.com',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
        ])
            ->assertRedirect(route('home'))
            ->assertSessionHas('status', 'Akun berhasil dibuat, tetapi email reset password gagal dikirim. Silakan minta tautan baru melalui halaman Lupa password.');

        $this->assertDatabaseHas('users', ['email' => 'pelanggan@example.com']);
        $this->assertAuthenticated();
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
                PasswordResetLinkNotification::class,
                function (PasswordResetLinkNotification $notification) use (&$token): bool {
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

    public function test_google_login_registers_a_verified_profile_as_a_pelanggan(): void
    {
        $redirectUri = route('login.google.callback');
        config([
            'services.google.client_id' => 'google-client-id',
            'services.google.client_secret' => 'google-client-secret',
            'services.google.redirect' => $redirectUri,
        ]);
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'google-access-token',
            ]),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'google-user-123',
                'email' => 'google.customer@example.com',
                'email_verified' => true,
                'name' => 'Google Customer',
            ]),
        ]);

        $redirectResponse = $this->get(route('login.google'))
            ->assertRedirectContains('https://accounts.google.com/o/oauth2/v2/auth');
        $state = session('google_oauth_state');
        $this->assertIsString($state);

        $this->get(route('login.google.callback', ['code' => 'authorization-code', 'state' => $state]))
            ->assertRedirect(route('home'));

        $user = User::query()->where('email', 'google.customer@example.com')->firstOrFail();
        $this->assertSame('Pelanggan', $user->role);
        $this->assertSame('google-user-123', $user->google_id);
        $this->assertNotNull($user->email_verified_at);
        $this->assertAuthenticatedAs($user);
        Http::assertSent(function (ClientRequest $request) use ($redirectUri): bool {
            return $request->url() === 'https://oauth2.googleapis.com/token'
                && $request['client_id'] === 'google-client-id'
                && $request['redirect_uri'] === $redirectUri;
        });
    }

    public function test_google_login_links_a_matching_existing_email_without_changing_the_account_role(): void
    {
        $existingUser = User::factory()->admin()->create([
            'email' => 'existing@example.com',
            'google_id' => null,
        ]);
        config([
            'services.google.client_id' => 'google-client-id',
            'services.google.client_secret' => 'google-client-secret',
            'services.google.redirect' => route('login.google.callback'),
        ]);
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'google-access-token',
            ]),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'google-user-existing',
                'email' => 'existing@example.com',
                'email_verified' => true,
                'name' => 'Existing Google User',
            ]),
        ]);

        $this->get(route('login.google'));
        $state = session('google_oauth_state');

        $this->get(route('login.google.callback', ['code' => 'authorization-code', 'state' => $state]))
            ->assertRedirect(route('admin.dashboard'));

        $this->assertSame(1, User::query()->where('email', 'existing@example.com')->count());
        $this->assertSame('google-user-existing', $existingUser->fresh()->google_id);
        $this->assertSame('Admin', $existingUser->fresh()->role);
        $this->assertAuthenticatedAs($existingUser);
    }

    public function test_google_login_rejects_an_unverified_email(): void
    {
        config([
            'services.google.client_id' => 'google-client-id',
            'services.google.client_secret' => 'google-client-secret',
            'services.google.redirect' => route('login.google.callback'),
        ]);
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'google-access-token',
            ]),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'google-user-123',
                'email' => 'unverified@example.com',
                'email_verified' => false,
                'name' => 'Unverified User',
            ]),
        ]);

        $this->get(route('login.google'));
        $state = session('google_oauth_state');

        $this->get(route('login.google.callback', ['code' => 'authorization-code', 'state' => $state]))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'unverified@example.com']);
    }

    public function test_google_login_rejects_an_invalid_state_before_contacting_google(): void
    {
        Http::fake();

        $this->get(route('login.google.callback', [
            'code' => 'authorization-code',
            'state' => 'invalid-state',
        ]))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        Http::assertNothingSent();
    }
}
