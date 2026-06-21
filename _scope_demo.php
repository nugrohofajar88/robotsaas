use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use App\Models\Concerns\BelongsToTenant;
use App\Support\Tenancy;

Schema::dropIfExists('_scope_demo');
Schema::create('_scope_demo', function (Blueprint $t) {
    $t->id(); $t->unsignedBigInteger('tenant_id'); $t->string('title'); $t->timestamps();
});
$model = new class extends Illuminate\Database\Eloquent\Model {
    use BelongsToTenant;
    protected $table = '_scope_demo';
    protected $fillable = ['title','tenant_id'];
};
$tc = app(Tenancy::class);
$tA = App\Models\Tenant::firstOrCreate(['slug'=>'demo'],['name'=>'Demo Tenant','status'=>'active']);
$tB = App\Models\Tenant::firstOrCreate(['slug'=>'demo-b'],['name'=>'Tenant B','status'=>'active']);
$tc->run($tA, fn() => $model->newInstance()->fill(['title'=>'Punya A'])->save());
$tc->run($tB, fn() => $model->newInstance()->fill(['title'=>'Punya B'])->save());
fwrite(STDERR, "TANPA konteks (admin)  => ".$model->newQuery()->count()." baris\n");
$tc->run($tA, fn() => fwrite(STDERR,"Sebagai Tenant A       => ".$model->newQuery()->count()." baris: ".$model->newQuery()->pluck('title')->implode(', ')."\n"));
$tc->run($tB, fn() => fwrite(STDERR,"Sebagai Tenant B       => ".$model->newQuery()->count()." baris: ".$model->newQuery()->pluck('title')->implode(', ')."\n"));
$tc->run($tA, function() use($model){ $model->newInstance()->fill(['title'=>'Auto-isi'])->save(); $r=$model->newQuery()->where('title','Auto-isi')->first(); fwrite(STDERR,"Auto-isi tenant_id (konteks A) => tenant_id=".$r->tenant_id."\n"); });
Schema::dropIfExists('_scope_demo');
fwrite(STDERR,"Tabel demo dibersihkan.\n");
