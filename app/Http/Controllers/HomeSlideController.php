<?php

namespace App\Http\Controllers;

use App\Models\HomeSlide;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class HomeSlideController extends Controller
{
    public function index()
    {
        return view('admin.home-slides', [
            'slides' => HomeSlide::SLOTS,
            'uploads' => HomeSlide::orderBy('slide')->get()->keyBy('slide'),
        ]);
    }

    public function image(string $slide)
    {
        $path = HomeSlide::find($slide)?->image_path;
        $disk = Storage::disk('local');
        $headers = ['Cache-Control' => 'no-cache', 'X-Content-Type-Options' => 'nosniff'];

        if ($path && $disk->exists($path)) {
            return $disk->response($path, headers: $headers);
        }

        abort_unless(isset(HomeSlide::SLOTS[$slide]), 404);

        return response()->file(public_path(HomeSlide::SLOTS[$slide][1]), $headers);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'carousel' => ['required', Rule::in(array_keys(HomeSlide::GROUPS))],
            'title' => ['required', 'string', 'max:100'],
        ]);
        $path = $this->storeImage($request);

        try {
            HomeSlide::create($data + ['slide' => 'banner-'.Str::ulid(), 'image_path' => $path]);
        } catch (Throwable $error) {
            Storage::disk('local')->delete($path);

            throw $error;
        }

        return back()->with('success', 'Đã thêm slide '.$data['title'].'.');
    }

    public function update(Request $request, string $slide)
    {
        $default = HomeSlide::SLOTS[$slide] ?? null;
        $path = $this->storeImage($request);

        try {
            $previous = DB::transaction(function () use ($slide, $default, $path) {
                if ($default) {
                    HomeSlide::query()->insertOrIgnore(['slide' => $slide, 'image_path' => $path]);
                }

                $record = HomeSlide::lockForUpdate()->findOrFail($slide);
                $previous = $record->image_path;
                $record->update(['image_path' => $path]);

                return $previous;
            }, 3);
        } catch (Throwable $error) {
            Storage::disk('local')->delete($path);

            throw $error;
        }
        if ($previous !== $path) {
            Storage::disk('local')->delete($previous);
        }

        return back()->with('success', 'Đã thay ảnh slide.');
    }

    public function destroy(string $slide)
    {
        $path = DB::transaction(function () use ($slide) {
            $record = HomeSlide::lockForUpdate()->findOrFail($slide);
            $record->delete();

            return $record->image_path;
        }, 3);
        Storage::disk('local')->delete($path);

        return back()->with('success', isset(HomeSlide::SLOTS[$slide]) ? 'Đã khôi phục banner mặc định.' : 'Đã xóa slide.');
    }

    private function storeImage(Request $request): string
    {
        $data = $request->validate([
            'slide_image' => ['bail', 'required', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp,avif', 'dimensions:min_width=1,min_height=1'],
        ], [
            'slide_image.mimes' => 'Chọn ảnh JPG, PNG, WebP hoặc AVIF.',
            'slide_image.dimensions' => 'Không đọc được kích thước ảnh slide. Hãy chọn tệp ảnh khác.',
        ]);
        $path = $data['slide_image']->store('home-slides', 'local');
        if ($path === false) {
            throw ValidationException::withMessages(['slide_image' => 'Không thể lưu ảnh slide. Vui lòng thử lại.']);
        }

        return $path;
    }
}
