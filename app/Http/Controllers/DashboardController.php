<?php

namespace App\Http\Controllers;

use App\Models\MemberFact;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DashboardController extends Controller
{
    public function index()
    {
        return view('dashboard', ['member' => auth()->user(), 'facts' => auth()->user()->facts, 'posts' => auth()->user()->posts]);
    }

    public function posts()
    {
        return view('dashboard.posts', [
            'member' => auth()->user(),
            'posts' => auth()->user()->posts()
                ->withCount('comments')
                ->with(['rootComments.member', 'rootComments.replies.member'])
                ->get(),
            'validNicknames' => \App\Models\Member::pluck('nickname')
                ->map(fn ($value) => strtolower($value))
                ->all(),
        ]);
    }

    private function image(Request $request, string $key, int $max, bool $required = true)
    {
        $uploadedFile = $request->file($key);
        $clientExtension = strtolower($uploadedFile?->getClientOriginalExtension() ?? '');
        $rules = [
            $required ? 'required' : 'nullable',
            'file',
            "max:$max",
        ];

        // PHP's fileinfo does not reliably identify HEIC/HEIF on every server.
        // The bucket still restricts accepted MIME types, while other formats
        // continue to use Laravel's content-based MIME validation.
        if (! in_array($clientExtension, ['heic', 'heif'], true)) {
            $rules[] = 'mimes:jpeg,jpg,png,webp';
        }

        $request->validate([
            $key => $rules,
        ], [
            "$key.required" => 'Gambar wajib dipilih.',
            "$key.image" => 'File harus berupa gambar.',
            "$key.mimes" => 'Format gambar harus JPEG, PNG, WebP, HEIC, atau HEIF.',
            "$key.max" => 'Ukuran gambar maksimal 5 MB.',
            "$key.uploaded" => 'Gambar gagal diunggah. Coba lagi.',
        ]);

        if (! $request->hasFile($key)) {
            return null;
        }

        $file = $request->file($key);
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        $name = 'members/'.auth()->id().'/'.Str::uuid().'.'.$extension;
        $mime = $file->getMimeType();
        if (in_array($extension, ['heic', 'heif'], true)) {
            $mime = 'image/'.$extension;
        }

        try {
            $contents = file_get_contents($file->getRealPath());
            if ($contents === false) {
                throw new \RuntimeException('Unable to read uploaded image.');
            }

            $stored = Storage::disk('media')->put($name, $contents, [
                'ContentType' => $mime,
            ]);
        } catch (\Throwable $exception) {
            report($exception);
            throw ValidationException::withMessages([$key => 'Gambar gagal diunggah. Coba lagi.']);
        }

        if (! $stored) {
            throw ValidationException::withMessages([$key => 'Gambar gagal diunggah. Coba lagi.']);
        }

        return $name;
    }

    public function photo(Request $request)
    {
        $member = auth()->user();
        $path = $this->image($request, 'photo', 5120);
        if ($member->photo_path) {
            Storage::disk('media')->delete($member->photo_path);
        }$member->update(['photo_path' => $path]);

        return back()->with('success', 'Foto profil sudah diperbarui.')
            ->with('success_action', 'profile-photo');
    }

    public function deletePhoto()
    {
        $member = auth()->user();
        if ($member->photo_path) {
            Storage::disk('media')->delete($member->photo_path);
        }$member->update(['photo_path' => null]);

        return back()->with('success', 'Foto profil dihapus.')
            ->with('success_action', 'profile-photo');
    }

    public function fact(Request $request)
    {
        $data = $request->validate(['label' => 'required|string|max:40', 'value' => 'required|string|max:300']);
        $count = auth()->user()->facts()->count();
        abort_if($count >= 20, 422, 'Batas info sudah mencapai 20.');
        auth()->user()->facts()->create($data + ['position' => $count]);

        return back()->with('success', 'Info ditambahkan.')
            ->with('success_action', 'fact');
    }

    public function updateFact(Request $request, MemberFact $fact)
    {
        abort_unless($fact->member_id === auth()->id(), 403);

        $data = $request->validate([
            'label' => 'required|string|max:40',
            'value' => 'required|string|max:300',
        ]);

        $fact->update($data);

        return back()->with('success', 'Info berhasil diperbarui.')
            ->with('success_action', 'fact-update');
    }

    public function deleteFact(MemberFact $fact)
    {
        abort_unless($fact->member_id === auth()->id(), 403);
        $fact->delete();

        return back()->with('success', 'Info dihapus.')
            ->with('success_action', 'fact');
    }

    public function post(Request $request)
    {
        $data = $request->validate(['caption' => 'nullable|string|max:280']);
        $data['image_path'] = $this->image($request, 'image', 5120);
        auth()->user()->posts()->create($data);

        return back()->with('success', 'Postingan diunggah.')
            ->with('success_action', 'post-upload');
    }

    public function updatePost(Request $request, Post $post)
    {
        abort_unless($post->member_id === auth()->id(), 403);

        $data = $request->validate(['caption' => 'nullable|string|max:280']);
        $post->update($data);

        return back()->with('success', 'Postingan berhasil diperbarui.')
            ->with('success_action', 'post-update');
    }

    public function deletePost(Post $post)
    {
        abort_unless($post->member_id === auth()->id(), 403);
        Storage::disk('media')->delete($post->image_path);
        $post->delete();

        $redirect = request('return_to') === 'dashboard'
            ? redirect()->route('dashboard.posts')
            : (request('return_to') === 'profile' && request('nickname')
                ? redirect()->route('profile', request('nickname'))
                : back());

        return $redirect->with('success', 'Postingan dihapus.')
            ->with('success_action', 'post-upload');
    }

    public function password(Request $request)
    {
        $data = $request->validate(['current_password' => 'required', 'password' => 'required|string|min:8|confirmed'], ['password.min' => 'Password baru minimal 8 karakter.', 'password.confirmed' => 'Konfirmasi password tidak sama.']);
        if (! Hash::check($data['current_password'], auth()->user()->password)) {
            return back()->withErrors(['current_password' => 'Password lama salah.']);
        }auth()->user()->update(['password' => Hash::make($data['password'])]);
        $request->session()->regenerate();

        return back()->with('success', 'Password sudah diganti.')
            ->with('success_action', 'password');
    }
}
