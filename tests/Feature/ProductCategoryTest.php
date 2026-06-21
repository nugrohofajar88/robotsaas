<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductCategoryTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::create(['name' => 'a', 'slug' => 'a', 'status' => 'active']);
        $user = User::create(['name' => 'U', 'email' => 'u@test.id', 'password' => 'password']);
        $this->tenant->users()->attach($user, ['role' => 'owner']);
        $user->forceFill(['current_tenant_id' => $this->tenant->id])->save();
        $this->actingAs($user);
    }

    public function test_tambah_kategori(): void
    {
        $this->post('/categories', ['name' => 'Minuman'])->assertRedirect();

        $this->assertDatabaseHas('categories', ['tenant_id' => $this->tenant->id, 'name' => 'Minuman']);
    }

    public function test_kategori_unik_per_tenant(): void
    {
        app(Tenancy::class)->run($this->tenant, fn () => Category::create(['name' => 'Minuman']));

        $this->from(route('categories.index'))
            ->post('/categories', ['name' => 'Minuman'])
            ->assertSessionHasErrors('name');
    }

    public function test_tambah_produk(): void
    {
        $cat = app(Tenancy::class)->run($this->tenant, fn () => Category::create(['name' => 'Makanan']));

        $this->post('/products', [
            'nama_produk' => 'Nasi Goreng', 'harga' => 25000, 'qty' => 10,
            'keterangan' => 'pedas', 'category_id' => $cat->id,
        ])->assertRedirect(route('products.index'));

        $this->assertDatabaseHas('products', [
            'tenant_id' => $this->tenant->id, 'nama_produk' => 'Nasi Goreng',
            'harga' => 25000, 'qty' => 10, 'category_id' => $cat->id,
        ]);
    }

    public function test_update_dan_hapus_produk(): void
    {
        $p = app(Tenancy::class)->run($this->tenant, fn () => Product::create([
            'nama_produk' => 'Teh', 'harga' => 5000, 'qty' => 3,
        ]));

        $this->put("/products/{$p->id}", ['nama_produk' => 'Teh Manis', 'harga' => 6000, 'qty' => 5])
            ->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', ['id' => $p->id, 'nama_produk' => 'Teh Manis', 'harga' => 6000]);

        $this->delete("/products/{$p->id}")->assertRedirect();
        $this->assertDatabaseMissing('products', ['id' => $p->id]);
    }

    public function test_isolasi_produk_antar_tenant(): void
    {
        // Produk milik tenant lain.
        $b = Tenant::create(['name' => 'b', 'slug' => 'b', 'status' => 'active']);
        $other = app(Tenancy::class)->run($b, fn () => Product::create([
            'nama_produk' => 'Rahasia B', 'harga' => 1, 'qty' => 1,
        ]));

        // Tenant A tak melihatnya di index.
        $this->get('/products')->assertOk()->assertDontSee('Rahasia B');

        // Tenant A tak bisa edit/hapus produk B.
        $this->get("/products/{$other->id}/edit")->assertNotFound();
        $this->delete("/products/{$other->id}")->assertNotFound();
    }

    public function test_tambah_produk_dengan_foto(): void
    {
        Storage::fake('public_uploads');

        $this->post('/products', [
            'nama_produk' => 'Sepatu', 'harga' => 100000, 'qty' => 2,
            'image' => UploadedFile::fake()->image('sepatu.jpg'),
        ])->assertRedirect(route('products.index'));

        $p = app(Tenancy::class)->run($this->tenant, fn () => Product::first());
        $this->assertNotNull($p->image_path);
        $this->assertStringContainsString('products/'.$this->tenant->id.'/', $p->image_path);
        Storage::disk('public_uploads')->assertExists($p->image_path);
    }

    public function test_update_mengganti_foto_dan_hapus_lama(): void
    {
        Storage::fake('public_uploads');
        Storage::disk('public_uploads')->put('products/'.$this->tenant->id.'/lama.jpg', 'x');
        $p = app(Tenancy::class)->run($this->tenant, fn () => Product::create([
            'nama_produk' => 'A', 'harga' => 1, 'qty' => 1,
            'image_path' => 'products/'.$this->tenant->id.'/lama.jpg',
        ]));

        $this->put("/products/{$p->id}", [
            'nama_produk' => 'A', 'harga' => 1, 'qty' => 1,
            'image' => UploadedFile::fake()->image('baru.png'),
        ])->assertRedirect();

        Storage::disk('public_uploads')->assertMissing('products/'.$this->tenant->id.'/lama.jpg');
        $this->assertNotSame('products/'.$this->tenant->id.'/lama.jpg', $p->fresh()->image_path);
    }

    public function test_nama_produk_wajib(): void
    {
        $this->from(route('products.create'))
            ->post('/products', ['harga' => 1000, 'qty' => 1])
            ->assertSessionHasErrors('nama_produk');
    }
}
