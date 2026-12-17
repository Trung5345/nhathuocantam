<?php

use App\Http\Controllers\AdminAccountController;
use App\Http\Controllers\AdminCategoryController;
use App\Http\Controllers\AdminProductController;
use App\Http\Controllers\AdminPromotionController;
use App\Http\Controllers\AdminResourceController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\ConsultationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeSlideController;
use App\Http\Controllers\OrderReturnController;
use App\Http\Controllers\OrderTrackingController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PharmacistCatalogController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StaffInventoryController;
use App\Http\Controllers\WebNotificationController;
use App\Http\Controllers\WorkScheduleController;
use App\Http\Middleware\RequireWorkShift;
use Illuminate\Support\Facades\Route;

Route::get('/', [CatalogController::class, 'index'])->name('home');
Route::get('/anh-trang-chu/{slide}', [HomeSlideController::class, 'image'])->name('home.slide-image');
Route::get('/san-pham', [CatalogController::class, 'index'])->name('products.index');
Route::get('/goi-y-san-pham', [CatalogController::class, 'suggestions'])->middleware('throttle:90,1')->name('products.suggestions');
Route::get('/san-pham/{product}', [CatalogController::class, 'show'])->name('products.show');
Route::get('/anh-san-pham/{product}', [CatalogController::class, 'image'])->name('product-image');
Route::get('/anh-san-pham/{product}/{photo}', [CatalogController::class, 'galleryImage'])->name('product-gallery-image');
Route::get('/goc-suc-khoe', [ArticleController::class, 'index'])->name('articles.index');
Route::get('/goc-suc-khoe/{article}/anh-bia', [ArticleController::class, 'cover'])->name('articles.cover');
Route::get('/goc-suc-khoe/{article:slug}', [ArticleController::class, 'show'])->name('articles.show');

Route::middleware('guest')->group(function () {
    Route::view('/dang-nhap', 'auth.form')->name('login');
    Route::post('/dang-nhap', [AuthController::class, 'login'])->middleware('throttle:8,1')->name('login.store');
    Route::view('/dang-ky', 'auth.form')->name('register');
    Route::post('/dang-ky', [AuthController::class, 'register'])->middleware('throttle:8,1,register')->block(30, 10)->name('register.store');
    Route::get('/dang-ky/xac-nhan', [AuthController::class, 'showVerification'])->name('register.verify');
    Route::post('/dang-ky/xac-nhan', [AuthController::class, 'verifyRegistration'])->middleware('throttle:10,1,register-verify')->block(30, 10)->name('register.confirm');
    Route::post('/dang-ky/gui-lai-ma', [AuthController::class, 'resendRegistrationCode'])->middleware('throttle:4,1,register-resend')->block(30, 10)->name('register.resend');
    Route::view('/quen-mat-khau', 'auth.forgot-password')->name('password.request');
    Route::post('/quen-mat-khau', [PasswordController::class, 'sendLink'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/dat-lai-mat-khau/{token}', [PasswordController::class, 'showReset'])->name('password.reset');
    Route::post('/dat-lai-mat-khau', [PasswordController::class, 'reset'])->middleware('throttle:6,1')->name('password.update');
});

Route::middleware('role:guest,user')->group(function () {
    Route::get('/gio-hang', [CartController::class, 'index'])->name('cart.index');
    Route::post('/gio-hang/{product}', [CartController::class, 'add'])->name('cart.add')->block();
    Route::patch('/gio-hang/{product}', [CartController::class, 'update'])->name('cart.update')->block();
    Route::delete('/gio-hang/{id}', [CartController::class, 'remove'])->whereNumber('id')->name('cart.remove')->block();
});

Route::post('/dang-xuat', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('/bang-dieu-khien', [DashboardController::class, 'redirectToRole'])->middleware('auth')->name('dashboard');
Route::middleware('auth')->group(function () {
    Route::get('/ho-so', [ProfileController::class, 'show'])->name('profile.show');
    Route::patch('/ho-so', [ProfileController::class, 'update'])->middleware('role:admin,user')->name('profile.update');
    Route::patch('/ho-so/mat-khau', [PasswordController::class, 'change'])->middleware(['role:admin,user', 'throttle:8,1'])->name('profile.password.update');
    Route::get('/thong-bao', [WebNotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/thong-bao/da-doc', [WebNotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::patch('/thong-bao/{id}/da-doc', [WebNotificationController::class, 'read'])->whereUuid('id')->name('notifications.read');
});

Route::middleware(['auth', 'role:user'])->group(function () {
    Route::get('/tai-khoan', [DashboardController::class, 'customer'])->name('user.dashboard');
    Route::get('/dat-hang', [CartController::class, 'checkout'])->name('checkout');
    Route::post('/dat-hang/ap-dung-ma', [CartController::class, 'previewPromotion'])->name('checkout.promotion');
    Route::post('/dat-hang', [CartController::class, 'place'])->name('orders.store')->block();
    Route::get('/tinh-thanh', [CartController::class, 'provinces'])->middleware('throttle:30,1')->name('provinces');
    Route::get('/tinh-thanh/{province}/phuong-xa', [CartController::class, 'wards'])
        ->where('province', '[0-9]{2}')->middleware('throttle:60,1')->name('provinces.wards');
    Route::get('/don-hang', [CartController::class, 'orders'])->name('orders.index');
    Route::get('/don-hang/{order}', [OrderTrackingController::class, 'show'])->name('orders.show');
    Route::get('/don-hang/{order}/thanh-cong', [OrderTrackingController::class, 'success'])->name('orders.success');
    Route::post('/don-hang/{order}/huy', [OrderTrackingController::class, 'cancel'])->name('orders.cancel');
    Route::post('/don-hang/{order}/doi-tra', [OrderReturnController::class, 'store'])->name('orders.returns.store');
    Route::get('/tu-van', [ConsultationController::class, 'index'])->name('consultations.index');
    Route::view('/tu-van/gui', 'consultations.create')->name('consultations.create');
    Route::post('/tu-van', [ConsultationController::class, 'store'])->name('consultations.store');
    Route::get('/tu-van/{consultation}', [ConsultationController::class, 'show'])->name('consultations.show');
    Route::post('/tu-van/{consultation}/bo-sung', [ConsultationController::class, 'supplement'])->name('consultations.supplement');
});

Route::get('/tu-van/{consultation}/tep', [ConsultationController::class, 'download'])
    ->middleware(['auth', 'role:user,pharmacist'])->name('consultations.attachment');
Route::get('/tu-van/{consultation}/xem-tep', [ConsultationController::class, 'preview'])
    ->middleware(['auth', 'role:user,pharmacist'])->name('consultations.preview');
Route::get('/tu-van/{consultation}/bo-sung/{message}/tep', [ConsultationController::class, 'downloadSupplement'])
    ->middleware(['auth', 'role:user,pharmacist'])->scopeBindings()->name('consultations.supplement.attachment');

Route::prefix('quan-tri')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/', [DashboardController::class, 'admin'])->name('dashboard');
    Route::get('/anh-trang-chu', [HomeSlideController::class, 'index'])->name('home-slides.index');
    Route::post('/anh-trang-chu', [HomeSlideController::class, 'store'])->name('home-slides.store');
    Route::put('/anh-trang-chu/{slide}', [HomeSlideController::class, 'update'])->name('home-slides.update');
    Route::delete('/anh-trang-chu/{slide}', [HomeSlideController::class, 'destroy'])->name('home-slides.destroy');
    Route::get('/bao-cao', [DashboardController::class, 'report'])->name('report');
    Route::get('/bao-cao.csv', [DashboardController::class, 'exportRevenue'])->name('report.export');
    Route::resources([
        'brands' => AdminResourceController::class,
        'suppliers' => AdminResourceController::class,
        'articles' => AdminResourceController::class,
    ], ['except' => 'show', 'parameters' => ['brands' => 'record', 'suppliers' => 'record', 'articles' => 'record']]);
    Route::get('/don-hang', [OrderTrackingController::class, 'index'])->name('orders.index');
    Route::get('/don-hang/{order}', [OrderTrackingController::class, 'show'])->name('orders.show');
    Route::patch('/don-hang/{order}', [OrderTrackingController::class, 'update'])->name('orders.update');
    Route::get('/kho', [StaffInventoryController::class, 'index'])->name('inventory.index');
    Route::get('/kho/{product}', [StaffInventoryController::class, 'show'])->name('inventory.show');
    Route::post('/kho/{product}/nhap', [StaffInventoryController::class, 'receive'])->name('inventory.receive');
    Route::post('/kho/{product}/xuat', [StaffInventoryController::class, 'issue'])->name('inventory.issue');
    Route::scopeBindings()->group(function () {
        Route::get('/kho/{product}/lo/{batch}/sua', [StaffInventoryController::class, 'editBatch'])->name('inventory.batches.edit');
        Route::patch('/kho/{product}/lo/{batch}', [StaffInventoryController::class, 'updateBatch'])->name('inventory.batches.update');
    });
    Route::resource('products', AdminProductController::class)->except('show');
    Route::resource('categories', AdminCategoryController::class)->except('show');
    Route::resource('khuyen-mai', AdminPromotionController::class)->parameters(['khuyen-mai' => 'promotion'])
        ->names('promotions')->except('show');
    Route::get('/tai-khoan', [AdminAccountController::class, 'index'])->name('accounts.index');
    Route::get('/tai-khoan/nhat-ky-phan-quyen', [AdminAccountController::class, 'roleChanges'])->name('accounts.role-changes');
    Route::get('/tai-khoan/tao', [AdminAccountController::class, 'create'])->name('accounts.create');
    Route::post('/tai-khoan', [AdminAccountController::class, 'store'])->name('accounts.store');
    Route::patch('/tai-khoan/{account}', [AdminAccountController::class, 'update'])->name('accounts.update');
    Route::get('/tai-khoan/{account}/ho-so', [AdminAccountController::class, 'editWorkProfile'])->name('accounts.profile.edit');
    Route::patch('/tai-khoan/{account}/ho-so', [AdminAccountController::class, 'updateWorkProfile'])->name('accounts.profile.update');
    Route::resource('lich-lam-viec', WorkScheduleController::class)->parameters(['lich-lam-viec' => 'shift'])
        ->names('schedule')->except('show');
});

Route::prefix('duoc-si')->name('pharmacist.')->middleware(['auth', 'role:pharmacist', RequireWorkShift::class])->group(function () {
    Route::get('/', [DashboardController::class, 'pharmacist'])->name('dashboard');
    Route::get('/lich-lam-viec', [WorkScheduleController::class, 'index'])->name('schedule.index');
    Route::get('/tra-cuu', [PharmacistCatalogController::class, 'index'])->name('catalog.index');
    Route::get('/tra-cuu/{product}', [PharmacistCatalogController::class, 'show'])->name('catalog.show');
    Route::get('/tu-van', [ConsultationController::class, 'index'])->name('consultations.index');
    Route::get('/tu-van/{consultation}', [ConsultationController::class, 'show'])->name('consultations.show');
    Route::patch('/tu-van/{consultation}', [ConsultationController::class, 'respond'])->name('consultations.respond');
    Route::post('/tu-van/{consultation}/tiep-nhan', [ConsultationController::class, 'claim'])->name('consultations.claim');
    Route::post('/tu-van/{consultation}/tom-tat', [ConsultationController::class, 'summarize'])->middleware('throttle:4,1')->name('consultations.summarize');
    Route::post('/tu-van/{consultation}/tra-ca', [ConsultationController::class, 'release'])->name('consultations.release');
    Route::post('/tu-van/{consultation}/yeu-cau-bo-sung', [ConsultationController::class, 'requestInformation'])->name('consultations.request-info');
});

Route::prefix('nhan-vien')->name('staff.')->middleware(['auth', 'role:staff', RequireWorkShift::class])->group(function () {
    Route::get('/', [DashboardController::class, 'staff'])->name('dashboard');
    Route::get('/lich-lam-viec', [WorkScheduleController::class, 'index'])->name('schedule.index');
    Route::get('/doi-tra', [OrderReturnController::class, 'index'])->name('returns.index');
    Route::patch('/doi-tra/{orderReturn}', [OrderReturnController::class, 'update'])->name('returns.update');
    Route::get('/don-hang', [OrderTrackingController::class, 'index'])->name('orders.index');
    Route::get('/don-hang/{order}', [OrderTrackingController::class, 'show'])->name('orders.show');
    Route::patch('/don-hang/{order}', [OrderTrackingController::class, 'update'])->name('orders.update');
    Route::get('/kho', [StaffInventoryController::class, 'index'])->name('inventory.index');
    Route::get('/kho/{product}', [StaffInventoryController::class, 'show'])->name('inventory.show');
    Route::post('/kho/{product}/nhap', [StaffInventoryController::class, 'receive'])->name('inventory.receive');
    Route::post('/kho/{product}/xuat', [StaffInventoryController::class, 'issue'])->name('inventory.issue');
    Route::scopeBindings()->group(function () {
        Route::get('/kho/{product}/lo/{batch}/sua', [StaffInventoryController::class, 'editBatch'])
            ->can('perform-work')->name('inventory.batches.edit');
        Route::patch('/kho/{product}/lo/{batch}', [StaffInventoryController::class, 'updateBatch'])->name('inventory.batches.update');
    });
});
