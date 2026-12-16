<?php

namespace App\Http\Controllers;

use App\Models\HomeSlide;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class HomeSlideController extends Controller
{
    public function index()
    {
        return view('admin.home-slides', ['slides' => HomeSlide::SLOTS]);
    }

    public function image(string $slide)
    {
        abort_unless(isset(HomeSlide::SLOTS[$slide]), 404);
        $path = HomeSlide::find($slide)?->image_path;
        $disk = Storage::disk('local');
        $headers = ['Cache-Control' => 'no-cache', 'X-Content-Type-Options' => 'nosniff'];

        if ($path && $disk->exists($path)) {
            return $disk->response($path, headers: $headers);
        }

        return response()->file(public_path(HomeSlide::SLOTS[$slide][1]), $headers);
    }

    public function update(Request $request, string $slide)
    {
        abort_unless(isset(HomeSlide::SLOTS[$slide]), 404);
        $data = $request->validate([
            'slide_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
        $disk = Storage::disk('local');
        $path = $data['slide_image']->store('home-slides', 'local');
        if ($path === false) {
            throw ValidationException::withMessages(['slide_image' => 'Không thể lưu ảnh slide. Vui lòng thử lại.']);
        }

        try {
            $previous = HomeSlide::find($slide)?->image_path;
            HomeSlide::upsert([['slide' => $slide, 'image_path' => $path]], ['slide'], ['image_path']);
        } catch (Throwable $error) {
            $disk->delete($path);

            throw $error;
        }
        if ($previous) {
            $disk->delete($previous);
        }

        return back()->with('success', 'Đã thay ảnh slide '.HomeSlide::SLOTS[$slide][0].'.');
    }
}
