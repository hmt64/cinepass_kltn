<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class NewsDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('tin_tuc')) {
            $this->command?->warn('Bảng tin_tuc chưa tồn tại. Chạy: php artisan migrate');

            return;
        }

        if (DB::table('tin_tuc')->count() > 0) {
            $this->command?->info('Đã có tin trong tin_tuc — bỏ qua seed demo (xóa bảng hoặc xóa hết bài nếu muốn chạy lại).');

            return;
        }

        $hasImg = Schema::hasColumn('tin_tuc', 'img');

        $articles = [
            [
                'tieu_de' => 'Ưu đãi cuối tuần: vé 2D chỉ từ 55.000đ',
                'trich_dan' => 'Áp dụng suất trước 12h và sau 22h từ thứ Sáu đến Chủ nhật tại tất cả cụm rạp CinePass.',
                'noi_dung' => "Chương trình diễn ra trong tháng 4/2026.\n\n- Mỗi khách tối đa 4 vé / giao dịch.\n- Không áp dụng đồng thời voucher khác.\n- Chi tiết tại quầy vé hoặc hotline hỗ trợ.",
                'days_ago' => 0,
            ],
            [
                'tieu_de' => 'CinePass ra mắt app đặt vé thử nghiệm',
                'trich_dan' => 'Giao diện mới, chọn ghế nhanh hơn và lưu lịch sử vé trong tài khoản.',
                'noi_dung' => "Phiên bản beta mở cho một số khu vực.\n\nBạn có thể đặt vé qua web như hiện tại; app sẽ bổ sung thanh toán ví điện tử ở bản chính thức.",
                'days_ago' => 1,
            ],
            [
                'tieu_de' => 'Suất chiếu sớm: bom tấn cuối năm',
                'trich_dan' => 'Mở bán vé sớm 48h cho hội viên — đăng ký email tại quầy để nhận mã ưu tiên.',
                'noi_dung' => "Danh sách phim và giờ chiếu sẽ cập nhật trên trang Phim sắp chiếu.\n\nLưu ý: số lượng vé suất sớm có hạn.",
                'days_ago' => 2,
            ],
            [
                'tieu_de' => 'Lễ hội phim ngắn CinePass x Học viện Điện ảnh',
                'trich_dan' => 'Miễn phí vào cửa ngày 15/3 — đăng ký tại fanpage chính thức.',
                'noi_dung' => "Chương trình gồm chiếu phim ngắn và giao lưu đạo diễn trẻ.\n\nĐịa điểm: Trung tâm chiếu phim quốc gia (Hà Nội).",
                'days_ago' => 8,
            ],
            [
                'tieu_de' => 'Combo bắp nước size L giảm 20% thứ Ba hàng tuần',
                'trich_dan' => 'Áp dụng khi mua kèm vé xem cùng ngày — tự động giảm tại quầy.',
                'noi_dung' => "Thứ Ba hàng tuần trong năm 2026.\n\nKhông hoàn tiền combo đã in bill. Cảm ơn bạn đã đồng hành cùng CinePass!",
                'days_ago' => 20,
            ],
        ];

        foreach ($articles as $a) {
            $t = now()->subDays((int) $a['days_ago']);
            $row = [
                'tieu_de' => $a['tieu_de'],
                'trich_dan' => $a['trich_dan'],
                'noi_dung' => $a['noi_dung'],
                'created_at' => $t,
                'updated_at' => $t,
            ];
            if ($hasImg) {
                $row['img'] = null;
            }
            DB::table('tin_tuc')->insert($row);
        }

        $this->command?->info('Đã thêm '.count($articles).' bài tin demo (không có ảnh — có thể sửa trong Admin để upload).');
    }
}
