<?php

use App\Http\Controllers\Admin\WebsiteModerationController;
use App\Http\Controllers\Admin\BlogPostController as AdminBlogPostController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\PaymentManagementController;
use App\Http\Controllers\Admin\PaymentSettingsController;
use App\Http\Controllers\Admin\SeoProviderSettingsController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\PublisherQrCodeModerationController;
use App\Http\Controllers\Admin\ArticleController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\WriterManagementController;
use App\Http\Controllers\Advertiser\CheckoutController;
use App\Http\Controllers\Advertiser\WalletController;
use App\Http\Controllers\Advertiser\ManualUpiPaymentController;
use App\Http\Controllers\Advertiser\WebsiteFavoriteController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\IndustryPageController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\OrderMessageController;
use App\Http\Controllers\OrderArticleController;
use App\Http\Controllers\OrderFinancialController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\Publisher\WebsiteController;
use App\Http\Controllers\Publisher\DashboardController as PublisherDashboardController;
use App\Http\Controllers\Publisher\CustomQrCodeController;
use App\Http\Controllers\Publisher\SupportController as PublisherSupportController;
use App\Http\Controllers\Publisher\PaymentController as PublisherPaymentController;
use App\Http\Controllers\PublisherQrCodeImageController;
use App\Models\Website;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
foreach (array_keys(config('industries')) as $industrySlug) {
    Route::get("/{$industrySlug}-link-building-sites", [IndustryPageController::class, 'show'])
        ->defaults('slug', $industrySlug)
        ->name("industries.{$industrySlug}");
}
Route::get('/marketplace', [MarketplaceController::class, 'index'])->name('marketplace.index');
Route::get('/marketplace/{website}', [MarketplaceController::class, 'show'])->name('marketplace.show');
Route::get('/publisher-qr-codes/{publisherQrCode}/image', [PublisherQrCodeImageController::class, 'show'])->name('publisher-qr-codes.image');
Route::get('/services', PublicPageController::class)->defaults('page', 'services')->name('services');
Route::get('/about-us', PublicPageController::class)->defaults('page', 'about')->name('about-us');
Route::get('/link-marketplace', [MarketplaceController::class, 'index'])->name('link-marketplace');
Route::get('/contact-us', [ContactController::class, 'create'])->name('contact-us');
Route::get('/guest-post-service', PublicPageController::class)->defaults('page', 'guest-post')->name('guest-post-service');
Route::get('/niche-edits', PublicPageController::class)->defaults('page', 'niche-edits')->name('niche-edits');
Route::get('/pr-website', PublicPageController::class)->defaults('page', 'pr-website')->name('pr-website');
Route::get('/pr-package', PublicPageController::class)->defaults('page', 'pr-package')->name('pr-package');
Route::get('/seo-service', PublicPageController::class)->defaults('page', 'seo-service')->name('seo-service');
Route::get('/app-development-service', PublicPageController::class)->defaults('page', 'app-development')->name('app-development-service');
Route::get('/content-writing', PublicPageController::class)->defaults('page', 'content-writing')->name('content-writing');
Route::get('/how-it-works', PublicPageController::class)->defaults('page', 'how-it-works')->name('how-it-works');
Route::get('/pricing', PublicPageController::class)->defaults('page', 'pricing')->name('pricing');
Route::get('/about', PublicPageController::class)->defaults('page', 'about')->name('about');
Route::get('/faqs', PublicPageController::class)->defaults('page', 'faqs')->name('faqs');
Route::get('/blog/sitemap.xml', [BlogController::class, 'sitemap'])->name('blog.sitemap');
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');
Route::get('/robots.txt', fn () => response(
    "User-agent: *\nDisallow:\n\nSitemap: ".url('/blog/sitemap.xml')."\n",
    200,
    ['Content-Type' => 'text/plain; charset=UTF-8'],
))->name('robots');
Route::get('/contact', [ContactController::class, 'create'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:5,1')->name('contact.store');
Route::get('/privacy', PublicPageController::class)->defaults('page', 'privacy')->name('privacy');
Route::get('/disclaimer', PublicPageController::class)->defaults('page', 'disclaimer')->name('disclaimer');
Route::get('/terms', PublicPageController::class)->defaults('page', 'terms')->name('terms');
Route::get('/refund-policy', PublicPageController::class)->defaults('page', 'refund-policy')->name('refund-policy');
Route::get('/cookie-policy', PublicPageController::class)->defaults('page', 'cookie-policy')->name('cookie-policy');

Route::get('/dashboard', [DashboardController::class, 'redirect'])
    ->middleware(['auth', 'active', 'verified'])
    ->name('dashboard');

Route::middleware(['auth', 'active', 'verified', 'role:advertiser'])->prefix('advertiser')->name('advertiser.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'show'])->name('dashboard');
    Route::get('/orders', [OrderMessageController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderMessageController::class, 'show'])->name('orders.show');
    Route::get('/favorites', [WebsiteFavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/favorites/{website}', [WebsiteFavoriteController::class, 'store'])->name('favorites.store');
    Route::delete('/favorites/{website}', [WebsiteFavoriteController::class, 'destroy'])->name('favorites.destroy');
    Route::get('/checkout/{website}', fn (Website $website) => redirect()->route('marketplace.show', $website))
        ->name('checkout.start');
    Route::post('/checkout/{website}', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/orders/{order}/success', [CheckoutController::class, 'success'])->name('checkout.success');
    Route::get('/orders/{order}/cancel', [CheckoutController::class, 'cancel'])->name('checkout.cancel');
    Route::post('/orders/{order}/razorpay/verify', [CheckoutController::class, 'verifyRazorpayPayment'])
        ->middleware('throttle:10,1')
        ->name('checkout.razorpay.verify');
    Route::post('/orders/{order}/manual-upi', [ManualUpiPaymentController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('checkout.manual-upi.store');
    Route::get('/orders/{order}/razorpay/checkout', [CheckoutController::class, 'razorpayCheckout'])
        ->name('checkout.razorpay');
    Route::get('/wallet', [WalletController::class, 'index'])->name('wallet.index');
    Route::post('/wallet/deposits', [WalletController::class, 'deposit'])
        ->middleware('throttle:5,1')
        ->name('wallet.deposits.store');
    Route::post('/wallet/deposits/{walletTransaction}/verify', [WalletController::class, 'verifyDeposit'])
        ->middleware('throttle:10,1')
        ->name('wallet.deposits.verify');
    Route::post('/wallet/deposits/{walletTransaction}/cancel', [WalletController::class, 'cancelDeposit'])
        ->name('wallet.deposits.cancel');
    Route::get('/wallet/deposits/{walletTransaction}/checkout', [WalletController::class, 'resumeDeposit'])
        ->name('wallet.deposits.checkout');
});

Route::middleware(['auth', 'active', 'verified', 'role:advertiser'])->prefix('advertiser')->name('advertiser.')->group(function () {
    Route::post('/orders/{order}/article/resubmit', [OrderArticleController::class, 'resubmit'])
        ->name('orders.article.resubmit');
    Route::post('/orders/{order}/work/approve', [OrderFinancialController::class, 'approveWork'])->name('orders.work.approve');
    Route::post('/orders/{order}/work/revision', [OrderFinancialController::class, 'requestRevision'])->name('orders.work.revision');
    Route::post('/orders/{order}/dispute', [OrderFinancialController::class, 'raiseDispute'])->name('orders.dispute');
});

Route::middleware(['auth', 'active', 'verified', 'role:publisher'])->prefix('publisher')->name('publisher.')->group(function () {
    Route::post('/custom-qr-code', [CustomQrCodeController::class, 'store'])->name('qr-code.store');
    Route::post('/orders/{order}/work/submit', [OrderFinancialController::class, 'submitWork'])->name('orders.work.submit');
    Route::delete('/custom-qr-code', [CustomQrCodeController::class, 'destroy'])->name('qr-code.destroy');
    Route::get('/custom-qr-code/image', [CustomQrCodeController::class, 'image'])->name('qr-code.image');
    Route::patch('/orders/{order}/article/{article}/review', [OrderArticleController::class, 'review'])
        ->name('orders.article.review');
    Route::get('/payments', [PublisherPaymentController::class, 'index'])->name('payments.index');
    Route::post('/payments/payouts', [PublisherPaymentController::class, 'requestPayout'])
        ->middleware('throttle:5,1')
        ->name('payments.payouts.store');
});

Route::post('/stripe/webhook', [CheckoutController::class, 'webhook'])->name('stripe.webhook');
Route::post('/razorpay/webhook', [CheckoutController::class, 'razorpayWebhook'])->name('razorpay.webhook');

Route::middleware(['auth', 'active', 'verified', 'role:publisher'])->prefix('publisher')->name('publisher.')->group(function () {
    Route::get('/dashboard', PublisherDashboardController::class)->name('dashboard');
    Route::get('/orders', [OrderMessageController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderMessageController::class, 'show'])->name('orders.show');
    Route::get('/support', [PublisherSupportController::class, 'index'])->name('support.index');
    Route::post('/support', [PublisherSupportController::class, 'store'])->middleware('throttle:5,1')->name('support.store');
    Route::get('/websites', [WebsiteController::class, 'index'])->name('websites.index');
    Route::get('/websites/create', [WebsiteController::class, 'create'])->name('websites.create');
    Route::match(['POST', 'PUT'], '/websites/preview', [WebsiteController::class, 'preview'])->name('websites.preview');
    Route::post('/websites/seo/check', [WebsiteController::class, 'checkAndFetch'])
        ->middleware('throttle:5,1')
        ->name('websites.seo.check');
    Route::get('/websites/seo/fetches/{fetchUuid}', [WebsiteController::class, 'fetchStatus'])
        ->middleware('throttle:60,1')
        ->name('websites.seo.status');
    Route::post('/websites', [WebsiteController::class, 'store'])->name('websites.store');
    Route::get('/websites/{website}/edit', [WebsiteController::class, 'edit'])->name('websites.edit');
    Route::put('/websites/{website}', [WebsiteController::class, 'update'])->name('websites.update');
    Route::post('/websites/{website}/seo/refresh', [WebsiteController::class, 'refreshSeo'])->middleware('throttle:3,1')->name('websites.seo.refresh');
    Route::post('/websites/{website}/verify', [WebsiteController::class, 'verify'])->middleware('throttle:5,1')->name('websites.verify');
    Route::patch('/websites/{website}/availability', [WebsiteController::class, 'updateAvailability'])->name('websites.availability');
});

Route::middleware(['auth', 'active', 'verified', 'role:advertiser,publisher'])->group(function () {
    Route::post('/notifications/{notification}/open', [OrderMessageController::class, 'openNotification'])
        ->name('order-messages.notifications.open');
    Route::get('/orders/{order}/messages', [OrderMessageController::class, 'messages'])->name('orders.messages.list');
    Route::post('/orders/{order}/messages', [OrderMessageController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('orders.messages.store');
    Route::get('/orders/{order}/article/document', [OrderArticleController::class, 'document'])->name('orders.article.document');
    Route::get('/orders/{order}/article/image', [OrderArticleController::class, 'image'])->name('orders.article.image');
    Route::get('/orders/{order}/messages/{message}/attachment', [OrderMessageController::class, 'download'])
        ->name('orders.messages.download');
});

Route::middleware(['auth', 'active', 'verified', 'role:content_writer'])->prefix('writer')->name('writer.')->group(function () {
    Route::get('/dashboard', [ArticleController::class, 'writerDashboard'])->name('dashboard');
});

Route::middleware(['auth', 'active', 'verified', 'role:seo_manager'])->prefix('seo')->name('seo.')->group(function () {
    Route::get('/dashboard', [ArticleController::class, 'seoDashboard'])->name('dashboard');
});

Route::middleware(['auth', 'active', 'verified', 'role:admin,super_admin,seo_manager,content_writer'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/articles', [ArticleController::class, 'index'])->name('articles.index');
    Route::get('/articles/create', [ArticleController::class, 'create'])->name('articles.create');
    Route::post('/articles', [ArticleController::class, 'store'])->name('articles.store');
    Route::get('/articles/{article}/edit', [ArticleController::class, 'edit'])->name('articles.edit');
    Route::put('/articles/{article}', [ArticleController::class, 'update'])->name('articles.update');
    Route::post('/articles/{article}/submit', [ArticleController::class, 'submit'])->name('articles.submit');
    Route::post('/articles/{article}/review', [ArticleController::class, 'review'])->name('articles.review')->middleware('role:admin,super_admin,seo_manager');
    Route::post('/articles/{article}/publish', [ArticleController::class, 'publish'])->name('articles.publish')->middleware('role:admin,super_admin');
});

Route::middleware(['auth', 'active', 'verified', 'role:admin,super_admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');
    Route::get('/publisher-qr-codes', [PublisherQrCodeModerationController::class, 'index'])->name('publisher-qr-codes.index');
    Route::get('/publisher-qr-codes/{publisherQrCode}/image', [PublisherQrCodeModerationController::class, 'image'])->name('publisher-qr-codes.image');
    Route::patch('/publisher-qr-codes/{publisherQrCode}', [PublisherQrCodeModerationController::class, 'update'])->name('publisher-qr-codes.update');
    Route::get('/payments', [PaymentManagementController::class, 'index'])->name('payments.index');
    Route::get('/payments/manual-upi/{submission}/screenshot', [PaymentManagementController::class, 'manualPaymentScreenshot'])->name('payments.manual-upi.screenshot');
    Route::patch('/payments/manual-upi/{submission}', [PaymentManagementController::class, 'reviewManualPayment'])->name('payments.manual-upi.review');
    Route::patch('/payments/payouts/{payout}', [PaymentManagementController::class, 'updatePayout'])->name('payments.payouts.update');
    Route::patch('/payments/orders/{order}/approve', [PaymentManagementController::class, 'approveOrder'])->name('payments.orders.approve');
    Route::patch('/payments/orders/{order}/retry', [PaymentManagementController::class, 'retryOrderPayout'])->name('payments.orders.retry');
    Route::post('/payments/orders/{order}/refund', [PaymentManagementController::class, 'refundOrder'])->name('payments.orders.refund');
    Route::patch('/payments/orders/{order}/dispute', [PaymentManagementController::class, 'resolveDispute'])->name('payments.orders.dispute');
    Route::patch('/payments/publishers/{profile}/verify', [PaymentManagementController::class, 'verifyPublisherPayout'])->name('payments.publishers.verify');
    Route::patch('/payments/earnings/{earning}/complete', [PaymentManagementController::class, 'completeOrder'])->name('payments.earnings.complete');
    Route::get('/payment-settings', [PaymentSettingsController::class, 'edit'])->name('payments.settings.edit');
    Route::put('/payment-settings', [PaymentSettingsController::class, 'update'])->name('payments.settings.update');
    Route::get('/seo-settings', [SeoProviderSettingsController::class, 'edit'])->name('seo.settings.edit');
    Route::put('/seo-settings', [SeoProviderSettingsController::class, 'update'])->name('seo.settings.update');
    Route::post('/seo-settings/{provider}/test', [SeoProviderSettingsController::class, 'testConnection'])
        ->middleware('throttle:5,1')
        ->name('seo.settings.test');
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit.index');
    Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [UserManagementController::class, 'show'])->name('users.show');
    Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
    Route::patch('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');
    Route::get('/writers', [WriterManagementController::class, 'index'])->name('writers.index');
    Route::post('/writers', [WriterManagementController::class, 'store'])->name('writers.store');
    Route::patch('/writers/{user}/role', [WriterManagementController::class, 'updateRole'])->name('writers.role');
    Route::get('/websites', [WebsiteModerationController::class, 'index'])->name('websites.index');
    Route::patch('/websites/{website}/review', [WebsiteModerationController::class, 'update'])->name('websites.review');
    Route::get('/websites/seo/fetches/{fetchUuid}', [WebsiteController::class, 'fetchStatus'])
        ->middleware('throttle:60,1')
        ->name('websites.seo.status');
    Route::get('/websites/{website}/edit', [WebsiteController::class, 'edit'])->name('websites.edit');
    Route::put('/websites/{website}', [WebsiteController::class, 'update'])->name('websites.update');
    Route::match(['POST', 'PUT'], '/websites/preview', [WebsiteController::class, 'preview'])->name('websites.preview');
    Route::post('/websites/{website}/seo/refresh', [WebsiteController::class, 'refreshSeo'])->middleware('throttle:3,1')->name('websites.seo.refresh');
    Route::post('/websites/{website}/verify', [WebsiteController::class, 'verify'])->middleware('throttle:5,1')->name('websites.verify');
    Route::get('/blog', [AdminBlogPostController::class, 'index'])->name('blog.index');
    Route::get('/blog/create', [AdminBlogPostController::class, 'create'])->name('blog.create');
    Route::post('/blog', [AdminBlogPostController::class, 'store'])->name('blog.store');
    Route::get('/blog/{post}/edit', [AdminBlogPostController::class, 'edit'])->name('blog.edit');
    Route::put('/blog/{post}', [AdminBlogPostController::class, 'update'])->name('blog.update');
    Route::delete('/blog/{post}', [AdminBlogPostController::class, 'destroy'])->name('blog.destroy');
});

Route::middleware(['auth', 'active', 'verified'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/switch-role', [ProfileController::class, 'switchRole'])
        ->middleware('role:advertiser,publisher')
        ->name('profile.switch-role');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
