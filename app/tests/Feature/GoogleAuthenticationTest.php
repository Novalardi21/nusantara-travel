<?php

namespace Tests\Feature;

use App\Models\Member;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

class GoogleAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('member', function (Blueprint $table): void {
            $table->increments('id_member');
            $table->string('nama', 100);
            $table->string('alamat', 100);
            $table->string('telepon', 20);
            $table->enum('jen_kelamin', ['L', 'P']);
            $table->string('username', 20)->unique();
            $table->string('password', 255);
            $table->boolean('google_only')->default(false);
            $table->string('email')->nullable()->unique();
            $table->string('google_id')->nullable()->unique();
        });

        Schema::create('operator_loket', function (Blueprint $table): void {
            $table->increments('id_opr');
            $table->string('user', 50)->unique();
            $table->string('password', 255);
            $table->string('nama', 100);
        });
    }

    public function test_authenticated_member_can_link_a_verified_google_account(): void
    {
        $member = Member::factory()->create();
        $this->mockGoogleUser($this->googleUser('google-sub-1', 'member@example.com'));

        $this->actingAs($member, 'member')->get(route('google.callback'))
            ->assertRedirect(route('profile'))
            ->assertSessionHas('status', 'Akun Google berhasil ditautkan.');

        $this->assertDatabaseHas('member', [
            'id_member' => $member->id_member,
            'email' => 'member@example.com',
            'google_id' => 'google-sub-1',
        ]);
    }

    public function test_linked_google_account_can_sign_in_to_its_member(): void
    {
        $member = Member::factory()->create([
            'email' => 'linked@example.com',
            'google_id' => 'google-sub-2',
        ]);
        $this->mockGoogleUser($this->googleUser('google-sub-2', 'linked@example.com'));

        $this->get(route('google.callback'))->assertRedirect(route('booking'));

        $this->assertAuthenticatedAs($member, 'member');
    }

    public function test_new_google_account_must_complete_member_profile_before_signing_in(): void
    {
        $this->mockGoogleUser($this->googleUser('google-sub-3', 'new@example.com'));

        $this->get(route('google.callback'))
            ->assertRedirect(route('google.profile.create'))
            ->assertSessionHas('google.pending_member.email', 'new@example.com');

        $this->get(route('google.profile.create'))
            ->assertOk()
            ->assertSee('new@example.com');

        $this->post(route('google.profile.store'), [
            'nama' => 'Google Member',
            'alamat' => 'Bandung',
            'telepon' => '081234567890',
            'jen_kelamin' => 'P',
            'username' => 'google_member',
        ])->assertRedirect(route('booking'));

        $this->assertDatabaseHas('member', [
            'email' => 'new@example.com',
            'google_id' => 'google-sub-3',
            'username' => 'google_member',
            'google_only' => true,
        ]);
        $this->assertAuthenticated('member');
    }

    public function test_google_email_does_not_automatically_link_an_existing_member(): void
    {
        $member = Member::factory()->create([
            'email' => 'existing@example.com',
            'google_id' => null,
        ]);
        $this->mockGoogleUser($this->googleUser('google-sub-4', 'existing@example.com'));

        $this->get(route('google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest('member');
        $this->assertDatabaseHas('member', [
            'id_member' => $member->id_member,
            'google_id' => null,
        ]);
    }

    public function test_unverified_google_email_is_rejected(): void
    {
        $this->mockGoogleUser(GoogleUser::fake([
            'id' => 'google-sub-5',
            'name' => 'Google Member',
            'email' => 'unverified@example.com',
            'email_verified' => false,
        ]));

        $this->get(route('google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest('member');
        $this->assertDatabaseCount('member', 0);
    }

    public function test_google_account_linked_to_another_member_cannot_be_reused(): void
    {
        $member = Member::factory()->create();
        Member::factory()->create([
            'email' => 'linked@example.com',
            'google_id' => 'google-sub-6',
        ]);
        $this->mockGoogleUser($this->googleUser('google-sub-6', 'linked@example.com'));

        $this->actingAs($member, 'member')->get(route('google.callback'))
            ->assertRedirect(route('profile'))
            ->assertSessionHasErrors('google');

        $this->assertDatabaseHas('member', [
            'id_member' => $member->id_member,
            'google_id' => null,
        ]);
    }

    private function mockGoogleUser(GoogleUser $user): void
    {
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->once()->andReturn($user);

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);
    }

    private function googleUser(string $id, string $email): GoogleUser
    {
        return GoogleUser::fake([
            'id' => $id,
            'name' => 'Google Member',
            'email' => $email,
            'email_verified' => true,
            'verified_email' => true,
        ]);
    }
}
