# Nhà thuốc An Tâm

Đồ án Laravel 12 mô phỏng nhà thuốc trực tuyến với bốn vai trò. Khách chưa đăng nhập có thể xem, tìm sản phẩm và chuẩn bị giỏ hàng. Khách hàng đăng nhập để đặt hàng, theo dõi đơn và gửi yêu cầu tư vấn đơn thuốc.

## Chạy trên máy

Trên máy đang làm đồ án, mở terminal trong thư mục `an-tam` và chạy `.\serve.cmd`. Lệnh dùng PHP của Laragon kể cả khi terminal chưa có PHP trong PATH. Mở `http://127.0.0.1:8000` sau khi thấy địa chỉ server.

### Thông báo thời gian thực

Khi cài mới, chạy `composer install`, `php artisan migrate` và `php artisan reverb:install` trong terminal có PHP. Lệnh Reverb tạo khóa cục bộ và bật `BROADCAST_CONNECTION=reverb`.

Chạy `.\websocket.cmd` trong terminal thứ hai cùng với `.\serve.cmd`. Chuông thông báo có trên cả bốn vai trò. Từng tài khoản nhận sự kiện trên kênh riêng và có thể mở lại thông báo đã lưu. Khi mất kết nối WebSocket, chuông vẫn tải thông báo khi mở và kiểm tra định kỳ trong tab đang hoạt động.

### Xác nhận email khi đăng ký

Bật `REGISTER_EMAIL_VERIFICATION=true` trong `.env` và cấu hình `MAIL_MAILER=smtp` cùng máy chủ, cổng, tài khoản SMTP và địa chỉ gửi. Sau khi đổi cấu hình, chạy `php artisan config:clear`. Khi bật, tài khoản chỉ được tạo sau khi nhập đúng mã 6 chữ số trong email. Mã có hiệu lực trong 10 phút. Môi trường demo mặc định để xác nhận ở trạng thái tắt. Khi thử với `MAIL_MAILER=log`, Laravel ghi thư vào log cục bộ.

Để dùng Gmail, bật xác minh hai bước và tạo [Mật khẩu ứng dụng Google](https://myaccount.google.com/apppasswords) cho tài khoản gửi. Điền thông tin dưới đây vào `.env` trên máy chạy ứng dụng.

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=dia-chi-gui@gmail.com
MAIL_PASSWORD=MAT_KHAU_UNG_DUNG
MAIL_FROM_ADDRESS=dia-chi-gui@gmail.com
REGISTER_EMAIL_VERIFICATION=true
```

Nhập mật khẩu ứng dụng 16 ký tự liền nhau vào `MAIL_PASSWORD`. Cấu hình SMTP này cũng gửi liên kết quên mật khẩu. Nếu người nhận mở liên kết trên máy khác, dùng địa chỉ trang web họ truy cập được trong `APP_URL`.

### Nâng cấp cơ sở dữ liệu hiện có

Trong terminal có PHP, chạy migration bổ sung rồi tạo các tài khoản demo còn thiếu.

```cmd
php artisan migrate
php artisan db:seed --class=DemoAccountSeeder
```

Nếu terminal báo không tìm thấy `php`, thay `php` bằng `"C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe"` khi dùng `cmd`, hoặc chạy trong Laragon Terminal. Migration giữ các hàng dữ liệu sẵn có. Kho cũ được hiển thị là tồn chưa theo lô. Đơn hàng cũ hiển thị trạng thái “Đơn trước nâng cấp” vì dữ liệu cũ chưa có lịch sử xử lý.

### Cài đặt trên máy khác

Yêu cầu PHP 8.3 trở lên, Composer và các extension PHP thông dụng của Laravel. Bật `pdo_sqlite` để chạy cơ sở dữ liệu mẫu và `gd` nếu chạy bài kiểm thử tải ảnh. Bootstrap được lưu trong `public`, vì vậy không cần chạy npm để mở bản demo.

```powershell
cd C:\LTMNM\DA\an-tam
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
if (-not (Test-Path database\database.sqlite)) { New-Item database\database.sqlite -ItemType File }
# Chỉ chạy lần đầu nếu APP_KEY trong .env chưa có giá trị.
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Mở `http://127.0.0.1:8000`. Nếu dùng Laragon và lệnh `php` chưa có trên PATH, mở Laragon Terminal hoặc thêm đường dẫn PHP trong phiên PowerShell hiện tại.

```powershell
$env:Path = 'C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64;' + $env:Path
php artisan serve
```

Báo cáo và ảnh minh chứng của bản đồ án ban đầu nằm trong thư mục `docs`. Mở `docs/bao-cao.html` để xem bản có thể chỉnh sửa.

## Tài khoản mẫu

Mở `/dang-nhap`. Các tài khoản demo mới dùng chung mật khẩu `AnTamDemo123!`. Chạy lại seeder giữ mật khẩu và vai trò đã được chỉnh sửa của tài khoản hiện có.

| Vai trò | Email | Dashboard | Chức năng chính |
| --- | --- | --- | --- |
| Quản trị viên | `admin@antam.test` | `/quan-tri` | CRUD sản phẩm, danh mục, mã giảm giá, tạo tài khoản nội bộ, đổi vai trò và xem thống kê |
| Khách hàng | `user@antam.test` | `/tai-khoan` | Giỏ hàng, đặt đơn, lịch sử trạng thái, gửi đơn thuốc và đọc phản hồi |
| Dược sĩ | `pharmacist@antam.test` | `/duoc-si` | Lọc yêu cầu tư vấn, tải tệp đơn thuốc và gửi phản hồi |
| Nhân viên | `staff@antam.test` | `/nhan-vien` | Xử lý đơn, nhập xuất kho, chỉnh số lô và hạn dùng, xem nhật ký kho |

Tài khoản mẫu chỉ được tạo trong môi trường `local` hoặc `testing`. Đăng ký qua giao diện luôn tạo vai trò `user`. Admin có thể thay đổi vai trò của tài khoản khác. Tỉnh, thành phố được gợi ý bằng Province Open API và lưu bộ nhớ đệm 24 giờ. Bạn vẫn có thể nhập tay khi mạng gián đoạn.

## Quy trình nghiệp vụ

- **Khuyến mãi.** Admin tạo mã phần trăm, đặt khoảng ngày và bật mã. User nhập một mã tại bước đặt hàng. Máy chủ kiểm tra hiệu lực theo giờ Việt Nam và lưu mã, số tiền giảm vào đơn.
- **Tư vấn.** User gửi nội dung và có thể đính kèm PDF, JPG, PNG hoặc WebP. Dược sĩ kiểm tra rồi gửi phản hồi. Tệp được lưu trong `storage/app/private/prescriptions` và người tải phải qua Policy. Dữ liệu trình diễn dùng đơn thuốc mẫu.
- **Đơn hàng.** Staff chuyển đơn theo thứ tự chờ xác nhận, đã xác nhận, đang giao, hoàn tất. Có thể hủy trước khi giao và phải ghi lý do. Khách xem lịch sử trạng thái trong chi tiết đơn.
- **Kho.** Staff nhập lô với hạn dùng, xuất hàng và đính chính thông tin lô kèm lý do. Khi đặt đơn, hệ thống dùng lô còn hạn có hạn gần nhất trước rồi dùng tồn chưa theo lô. Hủy đơn trả lại đúng nguồn tồn. Lô hết hạn bị chặn khi đặt đơn và khi chuyển đơn sang đang giao.

## Địa chỉ giao hàng

Khách chọn tỉnh hoặc thành phố, rồi chọn phường, xã hoặc đặc khu theo tỉnh đã chọn. Số nhà, tên đường hoặc thôn, ấp được nhập ở ô địa chỉ chi tiết. Đơn cũ tiếp tục hiển thị địa chỉ đã lưu.

Danh mục rút gọn lưu tại `database/data/shipping-divisions.json` gồm mã, tên và quan hệ địa phương. Nguồn [Địa Chỉ Việt](https://diachiviet.com/du-lieu-mo/) theo [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/), phản ánh dữ liệu đến 20/09/2026. Danh sách dùng được khi máy chạy demo thiếu kết nối Internet.

## Danh mục có nguồn

Tệp `database/data/catalog.json` chứa 248 bản ghi có URL nguồn và ngày đối chiếu. Đợt đối chiếu 11/12/2026 gồm 110 thuốc không kê đơn từ dữ liệu Cục Quản lý Dược, 3 thuốc không kê đơn có giá tham khảo, 3 mẫu thuốc không kê đơn ở thị trường nước ngoài, 3 thuốc kê đơn đối chiếu theo Long Châu, 82 thuốc kê đơn từ dữ liệu NDC Hoa Kỳ, 40 sản phẩm chăm sóc cá nhân từ Open Beauty Facts và 5 thiết bị từ Omron. Bản ghi nước ngoài dùng để tra cứu theo thị trường ghi trên sản phẩm. Tên, mã, hoạt chất, hàm lượng và dạng bào chế được đưa vào khi đối chiếu được với nguồn. Công dụng, cách dùng và chống chỉ định chờ bổ sung.

Hai bản ghi tra cứu trong Góc sức khỏe được đối chiếu ngày 16/12/2026 theo [Lifebuoy Việt Nam](https://www.lifebuoy.vn/p/nuoc-rua-tay-lifebuoy-cong-thuc-vitamin-bao-ve-vuot-troi-10-chai-450g.html/08934868166344) và [Enesis](https://enesis.com/product/soffell-vn/). Ảnh minh họa khẩu trang của [kaboompics trên Pexels](https://www.pexels.com/photo/set-of-medical-protective-face-masks-4197564/).

Ảnh sản phẩm trong Góc sức khỏe lấy từ [LOTTE Mart cho Lifebuoy 450 g](https://www.lottemart.vn/vi-gvp/product/lifebuoy-hand-wash-vitamin-formula-super-protect-450g-8934868166344-p45951), [Thuốc Nhanh cho Soffell hương cam 80 ml](https://thuocnhanh.vn/san-pham/xit-xua-muoi-soffell-huong-cam-chai-80ml-chai-%201001934869) và trang hãng của [Omron MC-246](https://www.omronhealthcare-ap.com/vn/product/383-mc-246) và [Omron MC-720](https://www.omronhealthcare-ap.com/vn/product/387-mc-720).

Giá tham khảo mới được ghi theo đơn vị trên nguồn ngày 11/12/2026, gồm [Panadol Extra theo viên](https://nhathuoclongchau.com.vn/thuoc/panadol-extra-do-500mg-180v-sanofi-16965.html), [Efferalgan theo vỉ](https://www.pharmacity.vn/vien-nen-sui-bot-efferalgan-eff-500mg-dieu-tri-dau-dau-dau-rang-sot-nhuc-moi-co-4-vi-x-4-vien.html) và [Oresol 245 Domesco theo hộp](https://nhathuoclongchau.com.vn/thuoc/oresol-245-domesco-20-goi-33612.html). Ba bản ghi dùng để tra cứu. Giá chăm sóc cá nhân trong tệp là giá mô phỏng. Danh mục cho phép kết hợp từ khóa, nhiều thương hiệu và khoảng giá. Khi lọc giá, sản phẩm cần có giá để xuất hiện trong kết quả.

Các ảnh được kiểm tra nằm trong `storage/app/public/products`, kích thước 640 × 640 và định dạng WebP. Ảnh Open Beauty Facts ghi công **Open Beauty Facts contributors**, theo [CC BY-SA 3.0](https://creativecommons.org/licenses/by-sa/3.0/). Ảnh được thêm nền để chuẩn hóa tỷ lệ rồi nén. Dữ liệu trích từ Open Beauty Facts được ghi nguồn riêng theo [ODbL 1.0](https://opendatacommons.org/licenses/odbl/1-0/), với nội dung từng bản ghi theo [DbCL 1.0](https://opendatacommons.org/licenses/dbcl/1-0/). Các trang hiển thị ảnh từ Laravel Storage qua route ảnh của sản phẩm. Các sản phẩm chưa có ảnh hợp lệ hiển thị ảnh giữ chỗ.

Thuốc kê đơn và sản phẩm chưa xác minh phân loại bị chặn ở bước thêm giỏ, cập nhật giỏ và tạo đơn. Trong đợt nhập này, thuốc từ danh mục công bố chưa được mở đặt mua. Dữ liệu tồn kho, số lô, hạn dùng và đơn hàng do seeder tạo là dữ liệu mô phỏng. Giá ghi rõ là giá mô phỏng, giá tham khảo kèm ngày thu thập, hoặc chưa có giá.

Ba ảnh bao bì hoặc vật chứa của [Panadol 500 mg](https://commons.wikimedia.org/wiki/File:Panadol_500_mg.jpg), [Diclofenac AL Schmerzgel](https://commons.wikimedia.org/wiki/File:Diclofenac_Schmerzgel_1.jpg) và [Ibuprofen Safeway](https://commons.wikimedia.org/wiki/File:Bottle_of_Ibuprofen_tablets_with_cap_removed_and_tablets_in_front.jpg) lấy từ Wikimedia Commons. Giấy phép, tác giả và thay đổi của từng ảnh được ghi trong mục thông tin sản phẩm.

### Nạp lại dữ liệu và nhập tệp riêng

```cmd
php artisan migrate
php artisan db:seed --class=CatalogSeeder
php artisan catalog:import duong-dan\san-pham.csv
php artisan catalog:import duong-dan\san-pham.json
```

JSON dùng một mảng đối tượng. CSV dùng UTF-8 và dòng đầu là tên cột. Sao chép cấu trúc từ `database/data/catalog.json`. Các trường cần có là `sku`, `name`, `category`, `product_type`, `source_url`, `source_checked_on`, `unit`, `price` và `price_kind`. Phân loại chấp nhận `otc`, `prescription`, `non_drug` và `unverified`. Dùng `price=0` với `price_kind=missing`. Giá `reference` phải kèm `price_collected_on`. Ngày dùng định dạng `YYYY-MM-DD`.

Nếu có ảnh được phép sử dụng, đặt WebP 640 × 640 (tối đa 1 MB) dưới `storage/app/public/products`. Điền đường dẫn `image` dạng `products/ten-anh.webp`, cùng `image_source_url`, `image_license` và `image_credit`. Import cập nhật theo SKU và giữ tồn kho. Tệp có dòng lỗi được hoàn tác toàn bộ.

Để bổ sung ảnh cho sản phẩm đã có, dùng `php artisan catalog:import anh.json --photos-only`. Tệp chỉ cần `sku`, `image`, `image_license` và `image_credit`. Điền `image_source_url` nếu có URL ảnh gốc. Lệnh chấp nhận CSV hoặc JSON, bỏ qua sản phẩm đã có ảnh và chỉ cập nhật thông tin ảnh.

## Kiểm thử

```powershell
php artisan test
```

Kiểm thử dùng SQLite trong bộ nhớ. Các bài test bao gồm đăng nhập và quyền của cả bốn vai trò, bảo mật tệp đơn thuốc, đơn hàng và kho theo lô, kiểm soát hạn dùng, mã giảm giá, tìm kiếm, CRUD, tải ảnh và cơ chế dự phòng khi API tỉnh thành lỗi.

## Giao diện An Tâm

Chạy `php artisan migrate` và `php artisan db:seed --class=StorefrontSeeder` để bổ sung dữ liệu giao diện cho cơ sở hiện hữu. Các thư viện giao diện và Be Vietnam Pro nằm trong `public/vendor-ui`.

- Cửa hàng có tìm kiếm gợi ý, menu nhiều cấp, bộ lọc, giỏ hàng AJAX, xác nhận đơn mô phỏng COD, hồ sơ và lịch sử. Đơn vị bán bổ sung được quy đổi sang đơn vị tồn kho gốc.
- Admin quản lý thương hiệu, nhà cung cấp, sản phẩm, danh mục, bài viết, tài khoản, đơn hàng, kho, khuyến mãi và xem báo cáo doanh thu.
- Dược sĩ tiếp nhận yêu cầu, xem ảnh hoặc PDF từ route riêng tư, yêu cầu bổ sung và gửi phản hồi. Nhân viên quản lý đơn, lô, hạn dùng và xử lý yêu cầu đổi trả. Đổi trả ghi nhận kết quả xử lý. Hoàn tiền và nhập hàng trả lại cần nghiệp vụ riêng.
- Nhóm bệnh lý dùng để tra cứu. Danh mục chỉ hiển thị sản phẩm đã được gắn nhóm trong quản trị với đường dẫn nguồn tham chiếu.

## Thuyết trình khoảng 4 phút

1. **30 giây.** Giới thiệu hai vai trò và mối quan hệ một-nhiều giữa Danh mục và Sản phẩm.
2. **60 giây.** Tìm “khau trang”, quay về trang chủ và chuyển trang. Thêm một sản phẩm vào giỏ để thấy số lượng đổi tại chỗ. Đăng nhập User, nhập số điện thoại mẫu `0900000000`, địa chỉ mẫu và đặt hàng. Mở lịch sử đơn.
3. **90 giây.** Đăng nhập Admin, thêm danh mục rồi tạo sản phẩm trong danh mục đó. Thử bỏ trống trường bắt buộc, tải ảnh và sửa giá. Thử xóa danh mục còn sản phẩm. Xóa sản phẩm rồi xóa danh mục.
4. **60 giây.** Mở giao diện mobile, giải thích middleware Admin, transaction tại checkout và API tỉnh thành. Dùng ERD và Use Case trong báo cáo để mô tả cách các phần liên kết.

### Câu hỏi vấn đáp

- **Phân quyền được kiểm tra ở đâu?** Nhóm route quản trị dùng cả `auth` và middleware `Admin`. User truy cập URL quản trị nhận HTTP 403.
- **Vì sao chặn xóa danh mục còn sản phẩm?** Khóa ngoại bảo toàn quan hệ giữa hai bảng. Sản phẩm cần được chuyển danh mục hoặc xóa trước.
- **Vì sao đơn cũ vẫn có giá đúng khi sửa hay xóa sản phẩm?** `order_items` lưu tên, giá và số lượng tại thời điểm đặt. Xóa sản phẩm chỉ đặt `product_id` của dòng đơn thành NULL.
- **AJAX dùng ở đâu?** `fetch` gửi form thêm giỏ hàng kèm CSRF token. JSON trả về số lượng mới để cập nhật trên thanh điều hướng. Khi thiếu JavaScript, form tiếp tục hoạt động với chuyển hướng.
- **Laravel xử lý hết hàng thế nào?** Đặt hàng kiểm tra lại tồn và chỉ trừ khi số lượng còn đủ. Tạo đơn và trừ kho nằm trong cùng transaction, nên khi một dòng thất bại thì mọi thay đổi của đơn đó được hoàn tác.

## Ảnh minh họa

Admin có thể thay ảnh của hai slide trong mục **Ảnh trang chủ**. Ảnh mặc định dùng theo [giấy phép Pexels](https://www.pexels.com/license/).

- Slide giới thiệu dùng ảnh nhà thuốc của [Abdul batin](https://www.pexels.com/photo/professional-pharmacist-in-modern-drugstore-space-for-text-13119976/), lưu tại `public/images/hero-pharmacy.jpg`.
- Slide theo dõi sức khỏe dùng ảnh đo huyết áp của [Yaroslav Shuraev](https://www.pexels.com/photo/adult-woman-monitoring-the-man-s-blood-pressure-8088867/), lưu tại `public/images/hero-home-monitor.jpg`.
- Slide ưu đãi dùng ảnh của [Nataliya Vaitkevich](https://www.pexels.com/photo/small-bottles-and-pills-7526067/), lưu tại `public/images/campaign-offer.webp`.
- Slide tư vấn đơn thuốc dùng ảnh của [cottonbro studio](https://www.pexels.com/photo/an-elderly-woman-looking-at-the-product-she-is-holding-while-standing-beside-a-woman-in-white-uniform-8657366/), lưu tại `public/images/campaign-care.webp`.

Mục truy cập nhanh dùng ảnh chụp [viết đơn thuốc](https://www.pexels.com/photo/a-man-writing-a-prescription-13060576/) và [giao hàng](https://www.pexels.com/photo/people-carrying-delivery-boxes-4440884/) từ Pexels, cùng ảnh của hai slide ưu đãi và tư vấn.

Ô Góc sức khỏe dùng [ảnh chụp đo huyết áp của Gustavo Fring](https://www.pexels.com/photo/a-man-sitting-at-a-table-checking-a-woman-s-blood-pressure-7446761/) từ Pexels.

<details>
<summary>Lệnh tạo ảnh sản phẩm bằng ImageGen</summary>

**public/images/product-samples.webp**

> Perfect 2 by 2 contact sheet of four independent premium pharmacy ecommerce photographs in a perfectly aligned grid. Square image, every quadrant is its own separate square studio photo with a very pale warm white seamless background, no borders and absolutely no text or readable type. Subjects centered inside each quadrant with generous margins, never crossing quadrant boundaries. Top left white teal pharmacy medicine box with a silver blister strip; top right small white vitamin jar, orange cap and a couple of orange vitamin tablets; bottom left lavender and white skincare tube set; bottom right a white and turquoise digital thermometer in front of rolled gauze and a blank white medical carton. Photoreal, isolated product packshot, soft shadows, premium catalog photography, clean color palette.

</details>

## Tóm tắt nội bộ ca tư vấn bằng AI

Dùng Ollama chạy trên cùng máy với PHP. Khởi động Ollama với biến môi trường
`OLLAMA_NO_CLOUD=1` và tải một mô hình chạy cục bộ. Cấu hình tên mô hình trong
`OLLAMA_CONSULTATION_MODEL` ở `.env`, rồi chạy `php artisan config:clear`.
Để trống giá trị để ẩn nút. Dược sĩ đang phụ trách bấm **Tạo bản tóm tắt** trong
chi tiết ca. Bản nháp dùng phần chữ của yêu cầu và trao đổi, hiển thị trong nội bộ,
không gửi cho khách và không lưu vào lịch sử. Dùng ca giả lập khi trình diễn.
