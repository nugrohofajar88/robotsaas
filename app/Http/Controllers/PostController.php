<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Services\Ai\CaptionGenerator;
use App\Services\Meta\TenantContentPublisher;
use App\Support\Tenancy;
use App\Support\TenantCredentials;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function index(TenantCredentials $creds)
    {
        return view('compose', [
            'posts' => Post::latest()->limit(20)->get(),
            'hasFacebook' => $creds->has('facebook'),
            'hasInstagram' => $creds->has('instagram'),
        ]);
    }

    public function generate(Request $request, CaptionGenerator $ai, Tenancy $tenancy): RedirectResponse
    {
        $data = $request->validate(['prompt' => ['required', 'string', 'max:1000']]);

        $res = $ai->generate($data['prompt'], $tenancy->current()?->name);

        if (! $res['ok']) {
            return redirect()->route('compose')
                ->with('prompt', $data['prompt'])
                ->with('error_caption', $res['error']);
        }

        return redirect()->route('compose')
            ->with('prompt', $data['prompt'])
            ->with('generated', $res['caption']);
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
