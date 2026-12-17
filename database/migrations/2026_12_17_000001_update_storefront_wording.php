<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('categories')->where('description', 'Danh mục sản phẩm mẫu.')->update(['description' => null]);
        DB::table('products')->where('sku', 'like', 'AT-%')
            ->where('description', 'Sản phẩm minh họa dùng trong đồ án. Hình ảnh và giá bán là dữ liệu mô phỏng.')
            ->update(['description' => '']);
        DB::table('consultations')->where('seed_key', 'catalog-demo-consultation')
            ->where('subject', 'Yêu cầu tư vấn mô phỏng')->update(['subject' => 'Yêu cầu tư vấn dược sĩ']);

        $orders = DB::table('orders')->whereIn('seed_key', ['catalog-demo-order-1', 'catalog-demo-order-2']);
        (clone $orders)->where('recipient', 'Khách mô phỏng')->update(['recipient' => 'Khách hàng']);
        (clone $orders)->where('address', 'Địa chỉ mô phỏng')->update(['address' => 'Chưa cập nhật địa chỉ giao hàng']);
        DB::table('order_status_updates')->whereIn('order_id', $orders->select('id'))
            ->where('note', 'Đơn hàng được tạo để minh họa.')->update(['note' => null]);

        DB::table('stock_movements')->where('note', 'Lô, ngày hạn dùng và số lượng mô phỏng cho đồ án.')
            ->update(['note' => 'Nhập tồn kho ban đầu.']);
        DB::table('stock_movements')->where('note', 'Nhập hàng mô phỏng cho các sản phẩm liên quan trong Góc sức khỏe.')
            ->update(['note' => 'Bổ sung tồn kho cho danh mục Góc sức khỏe.']);

        $promotion = DB::table('promotions')->where('code', 'ANTAMDEMO');
        (clone $promotion)->where('name', 'Ưu đãi An Tâm (demo)')->update(['name' => 'Ưu đãi An Tâm']);
        if (! DB::table('promotions')->where('code', 'ANTAM10')->exists()) {
            $promotion->update(['code' => 'ANTAM10']);
        }
    }

    public function down(): void
    {
        // Preserve copy edits and promotion codes that may have been used since this update.
    }
};
