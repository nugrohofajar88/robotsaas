<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Product;
use App\Services\Ai\CaptionGenerator;
use App\Services\Ai\ImageGenerator;
use App\Services\Meta\TenantContentPublisher;
use App\Support\ProductCatalog;
use App\Support\Tenancy;
use App\Support\TenantCredentials;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PostController extends Controller
{
    public function index(TenantCredentials $creds)
    {
        return view('compose', [
            'posts' => Post::latest()->limit(20)->get(),
            'products' => Product::orderBy('nama_produk')->get(),
            'hasFacebook' => $creds->has('facebook'),
            'hasInstagram' => $creds->has('instagram'),
        ]);
    }

    public function generate(Request $request, CaptionGenerator $ai, Tenancy $tenancy): RedirectResponse
    {
        $data = $request->validate([
            'prompt' => ['nullable', 'required_without:product_id', 'string', 'max:1000'],
            'product_id' => ['nullable', 'integer'],
        ]);

        $tenant = $tenancy->current();

        $productLine = null;
        if (! empty($data['product_id'])) {
            $product = Product::with('category')->find($data['product_id']); // ter-scope tenant
            $productLine = $product ? ProductCatalog::line($product) : null;
        }

        $res = $ai->generate(
            $data['prompt'] ?? 'Buat caption promosi yang menarik.',
            $tenant?->brandName(),
            $tenant?->brand_description,
            $tenant?->brand_persona,
            $productLine,
        );

        if (! $res['ok']) {
            return redirect()->route('compose')
                ->with('prompt', $data['prompt'])
                ->with('error_caption', $res['error']);
        }

        return redirect()->route('compose')
            ->with('prompt', $data['prompt'])
            ->with('product_id', $data['product_id'] ?? null)
            ->with('generated', $res['caption'])
            ->with('image_url', session('image_url'))       // jaga gambar yang sudah dibuat
            ->with('image_prompt', session('image_prompt'));
    }

    public function generateImage(Request $request, ImageGenerator $ai, Tenancy $tenancy): RedirectResponse
    {
        $data = $request->validate([
            'image_prompt' => ['required', 'string', 'max:1000'],
            'aspect' => ['nullable', 'in:1:1,4:3,3:4,16:9,9:16'],
        ]);

        $res = $ai->generate($data['image_prompt'], $tenancy->id(), $data['aspect'] ?? '1:1');

        $redirect = redirect()->route('compose')
            ->with('prompt', session('prompt'))
            ->with('generated', session('generated'))
            ->with('image_prompt', $data['image_prompt']);

        return $res['ok']
            ? $redirect->with('image_url', $res['url'])
            : $redirect->with('error_image', $res['error']);
    }

    public function uploadImage(Request $request, Tenancy $tenancy): RedirectResponse
    {
        $request->validate([
            'image_file' => ['required', 'image', 'max:8192'], // maks 8MB (batas IG)
        ]);

        $disk = 'public_uploads';
        $dir = 'posts/'.($tenancy->id() ?: 'shared');
        $path = $request->file('image_file')->storePublicly($dir, $disk);

        return redirect()->route('compose')
            ->with('prompt', session('prompt'))
            ->with('generated', session('generated'))
            ->with('image_url', Storage::disk($disk)->url($path));
    }

    public function store(Request $request, TenantContentPublisher $publisher, TenantCredentials $creds): RedirectResponse
    {
        $data = $request->validate([
            'caption' => ['required', 'string', 'max:2200'],
            'image_url' => ['nullable', 'url'],
            'platforms' => ['required', 'array', 'min:1'],
            'platforms.*' => ['in:facebook,instagram'],
        ]);

        $post = Post::create([
            'caption' => $data['caption'],
            'image_url' => $data['image_url'] ?? null,
            'platforms' => $data['platforms'],
            'status' => 'pending',
        ]);

        $result = [];
        $allOk = true;

        if (in_array('facebook', $data['platforms'], true)) {
            $fb = $creds->for('facebook');
            $res = $fb
                ? $publisher->publishFacebook($fb, $data['caption'], $data['image_url'] ?? null)
                : ['ok' => false, 'error' => 'Facebook belum tersambung'];
            $result['facebook'] = $res;
            $res['ok'] ? $post->fb_post_id = $res['id'] ?? null : $allOk = false;
        }

        if (in_array('instagram', $data['platforms'], true)) {
            $ig = $creds->for('instagram');
            $res = $ig
                ? $publisher->publishInstagram($ig, $data['caption'], $data['image_url'] ?? null)
                : ['ok' => false, 'error' => 'Instagram belum tersambung'];
            $result['instagram'] = $res;
            $res['ok'] ? $post->ig_post_id = $res['id'] ?? null : $allOk = false;
        }

        $post->status = $allOk ? 'published' : 'failed';
        $post->result = $result;
        $post->save();

        return redirect()->route('compose')->with(
            'status',
            $allOk ? 'Berhasil diposting.' : 'Sebagian/seluruh posting gagal — lihat detail di bawah.'
        );
    }
}
