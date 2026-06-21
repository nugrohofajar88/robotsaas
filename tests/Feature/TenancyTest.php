<?php

namespace Tests\Feature;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Tenant;
use App\Support\Tenancy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TenancyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Tabel + model domain contoh untuk menguji global scope.
        Schema::create('widgets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('title');
            $table->timestamps();
        });
    }

    public function test_global_scope_mengisolasi_data_antar_tenant(): void
    {
        $tenancy = app(Tenancy::class);
        $a = Tenant::create(['name' => 'A', 'slug' => 'a', 'status' => 'active']);
        $b = Tenant::create(['name' => 'B', 'slug' => 'b', 'status' => 'active']);

        $tenancy->run($a, fn () => Widget::create(['title' => 'Punya A']));
        $tenancy->run($b, fn () => Widget::create(['title' => 'Punya B']));

        // Tanpa konteks tenant: lihat semua (mis. peran admin/webhook resolver).
        $this->assertSame(2, Widget::count());

        // Dalam konteks A: hanya data A.
        $tenancy->run($a, function () {
            $this->assertSame(1, Widget::count());
            $this->assertSame('Punya A', Widget::first()->title);
        });

        // Dalam konteks B: hanya data B.
        $tenancy->run($b, function () {
            $this->assertSame('Punya B', Widget::first()->title);
        });
    }

    public function test_tenant_id_terisi_otomatis_saat_create(): void
    {
        $tenancy = app(Tenancy::class);
        $a = Tenant::create(['name' => 'A', 'slug' => 'a', 'status' => 'active']);

        $widget = $tenancy->run($a, fn () => Widget::create(['title' => 'X']));

        $this->assertSame($a->id, $widget->tenant_id);
    }
}

class Widget extends Model
{
    use BelongsToTenant;

    protected $table = 'widgets';

    protected $fillable = ['title', 'tenant_id'];
}
