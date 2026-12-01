<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Support\CssdSchema;
use Tests\TestCase;

class DistribusiReadyTest extends TestCase
{
    use CssdSchema;

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->withoutVite();
        $this->buatSchema();
        $this->actingAs(User::factory()->create(['role' => 'user_cssd']));
    }

    public function test_list_barang_ready_menampilkan_tanggal_penerimaan_dan_proses_terakhir(): void
    {
        $bmhp = DB::table('master_bmhp')->insertGetId(['nama' => 'CPAP Uji', 'max_reuse' => 5, 'metode_steril' => 'DTT']);
        $diterima = DB::table('cssd_items')->insertGetId([
            'bmhp_id' => $bmhp, 'kode_unik' => 'CPAP-1', 'status' => 'READY', 'last_unit' => 'IGD',
            'tanggal_steril_terakhir' => '2026-11-29', 'tanggal_expire_steril' => '2027-05-29',
        ]);
        $belumPernah = DB::table('cssd_items')->insertGetId([
            'bmhp_id' => $bmhp, 'kode_unik' => 'CPAP-2', 'status' => 'READY', 'last_unit' => 'IGD',
        ]);
        foreach (['2026-10-01', '2026-11-28'] as $tanggal) {
            DB::table('cssd_masuk_logs')->insert([
                'cssd_item_id' => $diterima, 'unit_asal' => 'IGD', 'tanggal_masuk' => $tanggal, 'petugas' => 'CSSD Uji',
            ]);
        }

        $data = collect($this->getJson('/operasional/item-data?draw=1&status=READY&last_unit=IGD')->assertOk()->json('data'))
            ->keyBy('id');

        $this->assertSame('2026-11-28', $data[$diterima]['tanggal_penerimaan']);
        $this->assertSame('2026-11-29', $data[$diterima]['tanggal_steril_terakhir']);
        $this->assertNull($data[$belumPernah]['tanggal_penerimaan']);

        $this->get('/barang-keluar')->assertOk()->assertSee('Tgl Penerimaan / Proses');
    }
}
