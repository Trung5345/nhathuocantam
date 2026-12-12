<?php

namespace Database\Seeders;

use App\Models\Consultation;
use App\Models\User;
use Illuminate\Database\Seeder;

class ConsultationSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }
        $customer = User::where('email', 'user@antam.test')->where('role', 'user')->first();
        if (! $customer) {
            return;
        }
        $key = ['seed_key' => 'catalog-demo-consultation'];
        if (! Consultation::where($key)->exists()) {
            Consultation::unguarded(fn () => Consultation::updateOrCreate($key, [
                'user_id' => $customer->id,
                'subject' => 'Yêu cầu tư vấn mô phỏng',
                'message' => 'Yêu cầu mẫu dùng để trình diễn quy trình tiếp nhận. Không chứa thông tin sức khỏe cá nhân.',
            ]));
        }
    }
}
