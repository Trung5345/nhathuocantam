<?php

namespace Database\Seeders;

use App\Models\Article;
use Illuminate\Database\Seeder;

class ArticleSeeder extends Seeder
{
    public function run(): void
    {
        $expandedBodies = require database_path('data/health-article-bodies.php');

        foreach ([
            [
                'ho-hap',
                'Hô hấp',
                'Chuẩn bị thông tin khi hỏi dược sĩ về triệu chứng hô hấp',
                'Ghi lại thời điểm bắt đầu triệu chứng và những sản phẩm bạn đang dùng để dễ trao đổi.',
                'Khi gửi yêu cầu tư vấn, bạn có thể ghi rõ điều muốn hỏi, thông tin trên nhãn hoặc đơn đã được cấp. Tránh đưa thông tin sức khỏe cá nhân vào nội dung công khai. Mục tư vấn trong An Tâm chỉ chia sẻ tệp với tài khoản được phân quyền.',
                <<<'BODY'
                Ghi lại triệu chứng bạn nhận thấy, thời điểm bắt đầu và những thay đổi kể từ đó. Nếu triệu chứng xuất hiện vào một thời điểm hoặc trong một hoàn cảnh cụ thể, ghi thêm chi tiết ấy để dược sĩ hiểu câu hỏi của bạn.

                Lập danh sách thuốc và sản phẩm bạn đang dùng. Nếu có nhãn hoặc đơn đã được cấp, hãy đối chiếu tên sản phẩm và hàm lượng rồi ghi lại đúng như trên nhãn. Ghi thêm những thông tin liên quan mà bạn muốn dược sĩ lưu ý, chẳng hạn dị ứng thuốc đã biết.

                Nêu câu hỏi cụ thể khi gửi yêu cầu tư vấn. Bạn có thể đính kèm ảnh rõ của nhãn hoặc đơn thuốc nếu tài liệu đó liên quan đến câu hỏi. Khi cần trao đổi thêm, mở lại yêu cầu trong mục Tư vấn của tài khoản.
                BODY,
            ],
            [
                'tieu-hoa',
                'Tiêu hóa',
                'Cách tìm nguồn tham khảo trên trang sản phẩm',
                'Xem số đăng ký và đường dẫn bản ghi nguồn trước khi sử dụng thông tin trên trang.',
                'Mỗi bản ghi có nguồn đã đối chiếu sẽ hiển thị liên kết ở phần thông tin sản phẩm. Nếu ô thành phần, cách dùng hoặc chống chỉ định ghi cần bổ sung, hãy đối chiếu tờ hướng dẫn theo đúng sản phẩm hoặc hỏi dược sĩ.',
                <<<'BODY'
                Mở trang của sản phẩm cần tra cứu rồi tìm phần thông tin sản phẩm. Nếu bản ghi có số đăng ký hoặc mã định danh, hãy dùng mã đó cùng tên đầy đủ để đối chiếu.

                Mở liên kết nguồn nếu có. So sánh tên sản phẩm, hoạt chất, hàm lượng, dạng bào chế và thị trường ghi trên bản ghi với thông tin trên bao bì hoặc tờ hướng dẫn bạn đang có.

                Nếu một mục ghi “Cần bổ sung” hoặc bạn thấy thông tin khác nhau giữa các nguồn, hãy ghi rõ mục cần kiểm tra và gửi câu hỏi kèm tên, quy cách hoặc ảnh bao bì để dược sĩ biết bạn đang tra cứu sản phẩm nào.
                BODY,
            ],
            [
                'da-lieu',
                'Da liễu',
                'Đọc tên, quy cách và mã sản phẩm trên bao bì',
                'Đối chiếu nhãn hàng với tên đầy đủ và quy cách để phân biệt các phiên bản tương tự.',
                'Trước khi gửi câu hỏi, có thể ghi lại tên đầy đủ, mã sản phẩm và quy cách đang xem. Bao bì có thể được cập nhật. Với sản phẩm chưa có ảnh, trang hiển thị hình giữ chỗ và dẫn đến nguồn dữ liệu khi có.',
                <<<'BODY'
                Đọc tên đầy đủ trên mặt trước bao bì, gồm nhãn hàng, dòng sản phẩm và tên phiên bản nếu có. Kiểm tra dung tích, khối lượng hoặc số lượng trong hộp để phân biệt những sản phẩm có tên gần giống nhau.

                Tìm mã vạch hoặc mã sản phẩm nếu bao bì có in. Khi tìm trên An Tâm, bạn có thể dùng tên đầy đủ hoặc SKU hiển thị trên website. So sánh các trường thông tin tương ứng trên trang sản phẩm và bao bì.

                Nếu ảnh trên trang khác với bao bì bạn có hoặc trang đang hiển thị ảnh giữ chỗ, hãy mở liên kết nguồn nếu có. Khi gửi câu hỏi, kèm ảnh mặt trước và phần nhãn chứa tên, quy cách hoặc mã để người trả lời dễ đối chiếu.
                BODY,
            ],
            [
                'co-xuong-khop',
                'Cơ xương khớp',
                'Theo dõi và trao đổi về đơn thuốc đã được cấp',
                'Dùng mục gửi đơn thuốc để đính kèm bản rõ và mô tả câu hỏi.',
                'Tệp đơn thuốc chỉ có chủ yêu cầu và dược sĩ được phân quyền xem. Bạn có thể mở lịch sử tư vấn để kiểm tra phản hồi hoặc bổ sung nội dung khi dược sĩ đề nghị.',
                <<<'BODY'
                Sau khi đăng nhập, chọn gửi câu hỏi cho dược sĩ. Ghi rõ phần nào trong đơn bạn muốn hỏi. Nếu đính kèm đơn thuốc, kiểm tra để ảnh hoặc bản quét có đủ trang, rõ chữ và đúng tài liệu cần trao đổi.

                Sau khi gửi, mở mục Tư vấn trong tài khoản rồi chọn yêu cầu vừa tạo để xem trạng thái. Khi dược sĩ đề nghị làm rõ, bạn có thể bổ sung thông tin ngay trong yêu cầu đó để giữ nguyên nội dung trao đổi trước đó.

                Chủ yêu cầu và dược sĩ được phân quyền có thể xem tệp đơn thuốc đính kèm. Nếu muốn hỏi tiếp về phản hồi, hãy ghi lại tên thuốc hoặc phần dặn dò bạn cần làm rõ.
                BODY,
            ],
        ] as [$slug, $topic, $title, $excerpt, $originalBody, $previousBody]) {
            $body = $expandedBodies[$slug];
            $article = Article::firstOrCreate(
                ['slug' => $slug],
                compact('topic', 'title', 'excerpt', 'body') + ['published' => true],
            );

            // Upgrade only the original sample content, preserving editorial changes.
            if (in_array($article->body, [$originalBody, $previousBody], true)) {
                Article::whereKey($article->id)->where('body', $article->body)->update(['body' => $body]);
            }
        }

        foreach (require database_path('data/seasonal-health-guides.php') as $slug => $guide) {
            Article::firstOrCreate(['slug' => $slug], $guide + ['published' => true]);
        }

        foreach (config('health-news') as $slug => $news) {
            Article::firstOrCreate(
                ['slug' => $slug],
                array_intersect_key($news, array_flip(['topic', 'title', 'excerpt', 'body'])) + ['published' => true],
            );
        }
    }
}
