<?php

use App\Exports\BusinessesExport;
use App\Http\Controllers\Api\EventCheckInController;
use App\Http\Controllers\Api\ReviewScrapperController;
use App\Http\Controllers\Auth\DeleteAccountController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BusinessClaimController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\BusinessExportController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\Dashboard\TestimonialController;
use App\Http\Controllers\DashboardBusinessController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventsController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderDashboardController;
use App\Http\Controllers\OrderInvoiceController;
use App\Http\Controllers\OrderTrackingController;
use App\Http\Controllers\Partner\AuthController as PartnerAuthController;
use App\Http\Controllers\Partner\OrderController as PartnerOrderController;
use App\Http\Controllers\PayoutDashboardController;
use App\Http\Controllers\PickupHandoverController;
use App\Http\Controllers\ProductDashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProsperityExpoRegistrationController;
use App\Http\Controllers\QrLinkDownloadController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\StripeWebhookController;
use Illuminate\Support\Facades\Route;
use Maatwebsite\Excel\Facades\Excel;

/*
|--------------------------------------------------------------------------
| Public pages
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'home'])->name('home');
Route::get('/store-and-restaurant', [HomeController::class, 'storeandrestaurant'])->name('tokorestoran');

Route::get('/business/{slug}', [BusinessController::class, 'show'])->name('business.show');
Route::get('/business/{slug}/menu', [BusinessController::class, 'menu'])->name('business.menu');

Route::get('/news', [NewsController::class, 'index'])->name('news.index');
Route::get('/news/{slug}', [NewsController::class, 'show'])->name('news.show');
Route::get('/events/{slug}', [EventsController::class, 'show'])->name('events.show');

Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');

// Legal pages; operator details come from config/legal.php.
Route::view('/terms', 'legal.terms')->name('legal.terms');
Route::view('/privacy', 'legal.privacy')->name('legal.privacy');
Route::view('/refund-policy', 'legal.refunds')->name('legal.refunds');

// Demo sites only: authors and licences of the demo photos (DemoSeeder).
Route::get('/image-credits', function () {
    abort_unless(config('app.demo'), 404);
    $credits = json_decode((string) file_get_contents(database_path('seeders/Demo/images/credits.json')), true);

    return view('demo.image-credits', ['credits' => $credits]);
})->name('demo.image-credits');

// Prosperity Expo registration. The QR code is a UUID, so the ticket
// pages are reachable only by the participant who received the link.
Route::prefix('prosperity-expo')->name('prosperity-expo.')->group(function () {
    Route::get('/', [ProsperityExpoRegistrationController::class, 'create'])->name('create');
    Route::post('/', [ProsperityExpoRegistrationController::class, 'store'])->middleware('throttle:10,1')->name('store');
    Route::get('/thank-you/{qr_code}', [ProsperityExpoRegistrationController::class, 'thankYou'])->name('thankyou');
    Route::get('/download/{qr_code}', [ProsperityExpoRegistrationController::class, 'downloadPdf'])->name('download');
});

// Stripe webhook (signature-verified, CSRF exempt in bootstrap/app.php).
Route::post('/stripe/webhook', StripeWebhookController::class)->name('stripe.webhook');

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'register']);

    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');

    Route::get('/auth/google', [GoogleController::class, 'redirectToGoogle'])->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleController::class, 'handleGoogleCallback'])->name('google.callback');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

// Old URLs from when customer accounts were called "testimonial users".
Route::permanentRedirect('/testimonial/login', '/login');
Route::permanentRedirect('/testimonial/register', '/register');

/*
|--------------------------------------------------------------------------
| Any signed-in user
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])->middleware(['signed:relative', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])->middleware('throttle:6,1')->name('verification.send');

    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile/update', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/account/delete', [DeleteAccountController::class, 'show'])->name('account.delete');
    Route::delete('/account', [DeleteAccountController::class, 'destroy'])->middleware('throttle:6,1')->name('account.destroy');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/latest', [NotificationController::class, 'latest'])->name('notifications.latest');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

    Route::post('/chat/{chat}/send', [ChatController::class, 'send'])->name('chat.send');

    // Cart (JSON endpoints used by the menu page)
    Route::get('/cart', [CartController::class, 'getCart'])->name('cart.get');
    Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
    Route::post('/cart/update/{rowId}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/remove/{rowId}', [CartController::class, 'remove'])->name('cart.remove');
    Route::get('/cart/item/{rowId}', [CartController::class, 'getCartItem'])->name('cart.item');

    Route::get('/orders', [OrderTrackingController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}/tracking', [OrderTrackingController::class, 'tracking'])->name('orders.tracking');
    Route::get('/orders/{order}/invoice', OrderInvoiceController::class)->name('orders.invoice');
    Route::get('/order/success/{order}', [CheckoutController::class, 'success'])->name('order.success');
});

/*
|--------------------------------------------------------------------------
| Customer
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'check.role:customer'])->group(function () {
    Route::get('/chat/customer', [ChatController::class, 'customerIndex'])->name('chat.customer');

    Route::post('/testimonial/{testimonial}/like', [TestimonialController::class, 'like'])->name('testimonial.like');
    Route::put('/testimonial/{testimonial}', [TestimonialController::class, 'update'])->name('testimonial.update');
    Route::delete('/testimonial/{testimonial}', [TestimonialController::class, 'destroy'])->name('testimonial.destroy');

    // Review of a delivered order (URL kept for the existing orders page form).
    Route::post('/partner/orders/review', [OrderTrackingController::class, 'storeReview'])->name('partner.orders.review.store');

    // A confirmed email is needed to list or claim a business.
    Route::middleware('verified')->group(function () {
        Route::get('/register-business', [BusinessController::class, 'create'])->name('business.register');
        Route::post('/register-business', [BusinessController::class, 'store'])->name('business.register.store');
        Route::get('/claim-business', [BusinessClaimController::class, 'create'])->name('business.claim');
        Route::post('/claim-business', [BusinessClaimController::class, 'store'])->name('business.claim.store');
    });
});

// Checkout needs a confirmed email (browsing and the cart don't).
Route::middleware(['auth', 'verified', 'check.role:customer,seller,superadmin'])->group(function () {
    Route::get('/cart/validate/{business}', [CartController::class, 'validateCart'])->name('cart.validate');
    Route::get('/checkout/{business}', [CheckoutController::class, 'showCheckout'])->name('checkout.show');
    Route::post('/checkout/process', [CheckoutController::class, 'checkout'])->name('checkout.process');
    Route::post('/shipping/calculate', [CheckoutController::class, 'calculateShipping'])->name('shipping.calculate');
    Route::post('/checkout/voucher', [CheckoutController::class, 'voucher'])->middleware('throttle:20,1')->name('checkout.voucher');
});

/*
|--------------------------------------------------------------------------
| Seller dashboard
|--------------------------------------------------------------------------
*/

Route::prefix('dashboard')->name('dashboard')->middleware(['auth', 'idle.logout:120', 'check.role:seller'])->group(function () {
    Route::get('/', [DashboardController::class, 'dashboard'])->name('');
    Route::delete('/', [BusinessController::class, 'destroy'])->name('.destroy');
    Route::get('/export', [DashboardController::class, 'export'])->name('.export');

    Route::get('/business', [DashboardBusinessController::class, 'index'])->name('.business');
    Route::put('/business', [DashboardBusinessController::class, 'update'])->name('.business.update');
    Route::patch('/business/visibility', [DashboardBusinessController::class, 'visibility'])->name('.business.visibility');

    Route::get('/product', [ProductDashboardController::class, 'index'])->name('.product');
    Route::get('/product/create', [ProductDashboardController::class, 'create'])->name('.product.create');
    Route::post('/product', [ProductDashboardController::class, 'store'])->name('.product.store');
    Route::delete('/product/{id}', [ProductDashboardController::class, 'destroy'])->name('.product.destroy');
    Route::get('/dashboard/product/{id}/edit', [ProductDashboardController::class, 'edit'])->name('.product.edit');
    Route::put('/dashboard/product/{id}', [ProductDashboardController::class, 'update'])->name('.product.update');
    Route::post('/dashboard/product/toggle-sell', [ProductDashboardController::class, 'toggleSell'])->name('.product.toggle-sell');

    Route::post('/product/option-group', [ProductDashboardController::class, 'storeOptionGroup'])->name('.product.optionGroup.store');
    Route::put('/product/option-group/{id}', [ProductDashboardController::class, 'updateOptionGroup'])->name('.product.optionGroup.update');
    Route::delete('/product/option-group/{id}', [ProductDashboardController::class, 'destroyOptionGroup'])->name('.product.optionGroup.destroy');

    Route::post('/product/category', [ProductDashboardController::class, 'storeCategory'])->name('.product.category.store');
    Route::put('/product/category/{id}', [ProductDashboardController::class, 'updateCategory'])->name('.product.category.update');
    Route::delete('/product/category/{id}', [ProductDashboardController::class, 'destroyCategory'])->name('.product.category.destroy');

    Route::get('/orders', [OrderDashboardController::class, 'index'])->name('.orders');
    Route::get('/dashboard/orders/shipping', [OrderDashboardController::class, 'shipping'])->name('.orders.shipping');
    Route::patch('/dashboard/orders/shipping', [OrderDashboardController::class, 'updateShipping'])->name('.orders.shipping.update');
    Route::get('/orders/{id}', [OrderDashboardController::class, 'show'])->name('.orders.show');
    Route::patch('/orders/{order}/status', [OrderDashboardController::class, 'updateStatus'])->name('.orders.updateStatus');
    Route::patch('/orders/{order}/approve', [OrderDashboardController::class, 'approve'])->name('.orders.approve');
    Route::patch('/orders/{order}/reject', [OrderDashboardController::class, 'reject'])->name('.orders.reject');

    // Virtual stores' orders collected at this store.
    Route::get('/pickups', [PickupHandoverController::class, 'index'])->name('.pickups');
    Route::patch('/pickups/{order}/collected', [PickupHandoverController::class, 'collected'])->name('.pickups.collected');

    Route::get('/payouts', [PayoutDashboardController::class, 'index'])->name('.payouts');
    Route::put('/payouts/details', [PayoutDashboardController::class, 'updateDetails'])->name('.payouts.details');

    Route::get('/testimonial', [TestimonialController::class, 'index'])->name('.testimonial');
    Route::post('/testimonial/{testimonial}/reply', [TestimonialController::class, 'reply'])->name('.testimonial.reply');
    Route::post('/testimonial/{testimonial}/like', [TestimonialController::class, 'like'])->name('.testimonial.like');
});

Route::get('/chat/seller', [ChatController::class, 'sellerIndex'])
    ->middleware(['auth', 'check.role:seller'])
    ->name('chat.seller');

/*
|--------------------------------------------------------------------------
| Delivery partner portal
|--------------------------------------------------------------------------
*/

Route::prefix('partner')->name('partner.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [PartnerAuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [PartnerAuthController::class, 'login'])->name('login.submit');
    });

    Route::middleware(['auth', 'check.role:partner'])->group(function () {
        Route::post('/logout', [PartnerAuthController::class, 'logout'])->name('logout');
        Route::get('/orders', [PartnerOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [PartnerOrderController::class, 'show'])->name('orders.show');
        Route::patch('/orders/{order}/status', [PartnerOrderController::class, 'updateStatus'])->name('orders.status');
    });
});

Route::get('/chat/partner', [ChatController::class, 'partnerIndex'])
    ->middleware(['auth', 'check.role:partner'])
    ->name('chat.partner');

/*
|--------------------------------------------------------------------------
| Admin-only downloads (linked from the Filament panel)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'can:access-admin'])->group(function () {
    Route::get('/export-businesses', fn () => Excel::download(new BusinessesExport, 'businesses.xlsx'))->name('export-businesses');
    Route::get('/export-business-pdf/{id}', [BusinessExportController::class, 'exportSinglePdf'])->name('export-business.pdf.single');
    Route::get('/businesses/export-all-pdf', [BusinessExportController::class, 'exportAllPdf'])->name('export-all-businesses-pdf');
    Route::get('/export-businesses-word-zip', [BusinessExportController::class, 'exportWordZip'])->name('export-businesses-word-zip');
    Route::get('/export-businesses-pdf', [BusinessExportController::class, 'exportPdf'])->name('export-businesses-pdf');

    Route::get('/export/payouts', [ExportController::class, 'exportPayouts'])->name('export.payouts');
    Route::get('/export/revenue', [ExportController::class, 'exportRevenue'])->name('export.revenue');
    Route::get('/export/orders', [ExportController::class, 'exportOrders'])->name('export.orders');
    Route::get('/export/messages', [ExportController::class, 'exportMessages'])->name('export.messages');

    Route::get('/qr-download/{id}', [QrLinkDownloadController::class, 'download'])->name('qr.download');

    // Used by the Filament "QR Check-In" page.
    Route::post('/admin/event-check-in/{qrCode}', [EventCheckInController::class, 'check'])->name('event.check-in');

    Route::get('/review-scrapper/{reviewScrapper}/download', [ReviewScrapperController::class, 'downloadJson'])->name('api.review-scrapper.download');
    Route::post('/review-scrapper/download-multiple', [ReviewScrapperController::class, 'downloadMultipleJson'])->name('api.review-scrapper.download-multiple');
});
