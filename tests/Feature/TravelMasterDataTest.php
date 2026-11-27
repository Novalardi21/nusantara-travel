<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Member;
use App\Models\OperatorLoket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TravelMasterDataTest extends TestCase
{
    use RefreshDatabase;

    public static function resources(): array
    {
        return [
            'kota asal' => ['kota-asal', 'kota_asal', 'id_kota_asal', ['nm_kota_asal' => 'Solo'], ['nm_kota_asal' => 'Surakarta']],
            'kota tujuan' => ['kota-tujuan', 'kota_tujuan', 'id_kota_tujuan', ['nm_kota_tujuan' => 'Solo'], ['nm_kota_tujuan' => 'Surakarta']],
            'armada' => ['armada', 'kendaraan', 'id_mobil',
                ['jenis_mobil' => 'HiAce', 'nomor_polisi' => 'B 1234 AB', 'warna_mobil' => 'Putih'],
                ['jenis_mobil' => 'Innova', 'nomor_polisi' => 'B 5678 CD', 'warna_mobil' => 'Hitam']],
        ];
    }

    #[DataProvider('resources')]
    public function test_admin_can_create_read_edit_and_delete_unused_data(string $type, string $table, string $key, array $input, array $updated): void
    {
        $this->actingAs(Admin::factory()->make(), 'admin');
        $this->get(route('operations.master.index', $type))->assertOk()->assertSee('Belum ada data.');
        $this->post(route('operations.master.store', $type), [...$input, $key => 999])
            ->assertRedirect(route('operations.master.index', $type))->assertSessionHasNoErrors();
        $this->assertDatabaseHas($table, [...$input, $key => 1]);
        $params = ['type' => $type, 'record' => 1];
        $this->get(route('operations.master.edit', $params))->assertOk()->assertSee('Simpan Perubahan');
        $this->put(route('operations.master.update', $params), $updated)->assertSessionHasNoErrors();
        $this->put(route('operations.master.update', $params), $updated)->assertSessionHasNoErrors();
        $this->assertDatabaseHas($table, [...$updated, $key => 1]);
        $this->get(route('operations.master.index', $type))->assertOk()->assertSee(reset($updated));
        $this->delete(route('operations.master.destroy', $params))->assertRedirect(route('operations.master.index', $type));
        $this->assertDatabaseCount($table, 0);
    }

    #[DataProvider('resources')]
    public function test_guests_members_and_operators_cannot_manage_master_data(string $type, string $table, string $key, array $input, array $updated): void
    {
        $id = DB::table($table)->insertGetId($input, $key);
        $params = ['type' => $type, 'record' => $id];
        $requests = [
            ['get', route('operations.master.index', $type)],
            ['get', route('operations.master.edit', $params)],
            ['post', route('operations.master.store', $type)],
            ['put', route('operations.master.update', $params)],
            ['delete', route('operations.master.destroy', $params)],
        ];
        foreach ($requests as [$method, $url]) {
            $this->{$method}($url)->assertRedirect(route('login'));
        }
        $this->actingAs(Member::factory()->make(), 'member');
        foreach ($requests as [$method, $url]) {
            $this->{$method}($url)->assertRedirect(route('login'));
        }
        $this->actingAs(OperatorLoket::factory()->make(), 'operator');
        foreach ($requests as [$method, $url]) {
            $this->{$method}($url)->assertForbidden();
        }
        $this->assertDatabaseCount($table, 1);
        $this->assertDatabaseHas($table, $input);
        $this->get(route('operations.dashboard'))->assertOk()
            ->assertDontSee(route('operations.master.index', $type), false);
    }

    #[DataProvider('resources')]
    public function test_records_used_by_schedules_cannot_be_deleted(string $type, string $table, string $key, array $input, array $updated): void
    {
        $schedule = DB::table('jadwal')->where('id_jadwal', $this->createTravelSchedule())->first();
        $this->actingAs(Admin::factory()->make(), 'admin');
        $this->delete(route('operations.master.destroy', ['type' => $type, 'record' => $schedule->{$key}]))
            ->assertSessionHasErrors(['record' => 'Data ini masih digunakan oleh jadwal dan tidak dapat dihapus.']);
        $this->assertDatabaseHas($table, [$key => $schedule->{$key}]);
        $this->assertDatabaseCount('jadwal', 1);
        $this->get(route('operations.master.index', $type))->assertOk()->assertSee('Digunakan');
    }

    #[DataProvider('resources')]
    public function test_required_duplicate_and_overlong_values_are_rejected(string $type, string $table, string $key, array $input, array $updated): void
    {
        $this->actingAs(Admin::factory()->make(), 'admin');
        $url = route('operations.master.store', $type);
        $field = $type === 'armada' ? 'nomor_polisi' : array_key_first($input);
        $this->post($url, [])->assertSessionHasErrors(array_keys($input));
        $this->post($url, [...$input, $field => str_repeat('x', 28)])->assertSessionHasErrors($field);
        $this->assertDatabaseCount($table, 0);
        $this->post($url, $input)->assertSessionHasNoErrors();
        $this->post($url, $input)->assertSessionHasErrors($field);
        $this->post($url, $updated)->assertSessionHasNoErrors();
        $this->put(route('operations.master.update', ['type' => $type, 'record' => 1]), $updated)->assertSessionHasErrors($field);
        $this->assertDatabaseCount($table, 2);
        $this->assertDatabaseHas($table, $input);
    }

    #[DataProvider('resources')]
    public function test_search_and_pagination_work_for_each_resource(string $type, string $table, string $key, array $input, array $updated): void
    {
        $field = $type === 'armada' ? 'nomor_polisi' : array_key_first($input);
        foreach (range(1, 12) as $number) {
            DB::table($table)->insert([...$input, $field => sprintf('TEST %02d', $number)]);
        }
        $this->actingAs(Admin::factory()->make(), 'admin');
        $this->get(route('operations.master.index', ['type' => $type, 'cari' => 'TEST 07']))
            ->assertOk()->assertSee('TEST 07')->assertDontSee('TEST 08');
        $this->get(route('operations.master.index', ['type' => $type, 'cari' => 'TEST']))
            ->assertOk()->assertSee('cari=TEST&amp;page=2', false);
    }

    public function test_unknown_resources_missing_records_and_unsafe_display_values_are_handled(): void
    {
        $this->actingAs(Admin::factory()->make(), 'admin');
        $this->get('/data-master/member')->assertNotFound();
        $this->post('/data-master/admin', [])->assertNotFound();
        $params = ['type' => 'kota-asal', 'record' => 999];
        $this->get(route('operations.master.edit', $params))->assertNotFound();
        $this->put(route('operations.master.update', $params), ['nm_kota_asal' => 'Solo'])->assertNotFound();
        $this->delete(route('operations.master.destroy', $params))->assertNotFound();
        $this->post(route('operations.master.store', 'kota-asal'), ['nm_kota_asal' => '<script>alert(1)</script>'])
            ->assertSessionHasNoErrors();
        $this->get(route('operations.master.index', 'kota-asal'))->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_vehicle_plates_are_normalized_before_duplicate_validation(): void
    {
        $this->actingAs(Admin::factory()->make(), 'admin');
        $input = ['jenis_mobil' => 'HiAce', 'nomor_polisi' => 'b 1234 ab', 'warna_mobil' => 'Putih'];
        $this->post(route('operations.master.store', 'armada'), $input)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('kendaraan', ['nomor_polisi' => 'B 1234 AB']);
        $this->post(route('operations.master.store', 'armada'), $input)->assertSessionHasErrors('nomor_polisi');

        $this->assertDatabaseCount('kendaraan', 1);
    }
}
