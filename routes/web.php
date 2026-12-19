<?php

use App\Http\Controllers\Api\AiSuggestController;
use App\Http\Controllers\Api\DbdController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PdfController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TrackingController;
use App\Http\Controllers\WebhookController;
use App\Http\Middleware\EnsureCompanyIsSet;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
    ]);
})->name('home');

// Demo account: POST only so crawlers following links never create accounts
Route::post('/demo', [DemoController::class, 'create'])
    ->name('demo')
    ->middleware('throttle:demo');
Route::get('/demo', fn () => redirect('/'));

// Public pages
Route::get('/pricing', function () {
    return Inertia::render('Pricing');
})->name('pricing');

// Omise webhook (no auth, no CSRF)
Route::post('/webhooks/omise', [WebhookController::class, 'omise'])
    ->name('webhooks.omise')
    ->withoutMiddleware([VerifyCsrfToken::class]);

// Public Invoice Sharing — rate limited to 100 req/min per IP
Route::get('invoice/share/{token}', [InvoiceController::class, 'showPublic'])
    ->name('invoices.show_public')
    ->middleware('throttle:share-public');
Route::get('invoice/share/{token}/preview', [PdfController::class, 'previewPublic'])
    ->name('invoices.preview_public')
    ->middleware('throttle:share-public');
Route::get('tracking/pixel/{token}.gif', [TrackingController::class, 'pixel'])->name('tracking.pixel');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/company/wizard', [CompanyController::class, 'wizard'])->name('company.wizard');
    Route::post('/company/wizard', [CompanyController::class, 'store'])->name('company.store');

    Route::middleware([EnsureCompanyIsSet::class])->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

        // Clients
        Route::resource('clients', ClientController::class);

        // Products
        Route::resource('products', ProductController::class);

        // Invoices
        Route::post('invoices/{invoice}/duplicate', [InvoiceController::class, 'duplicate'])->name('invoices.duplicate');
        Route::post('invoices/{invoice}/share', [InvoiceController::class, 'share'])->name('invoices.share');
        Route::post('invoices/{invoice}/send', [InvoiceController::class, 'sendByEmail'])->name('invoices.send');
        Route::post('invoices/{invoice}/mark-as-paid', [InvoiceController::class, 'markAsPaid'])->name('invoices.mark_as_paid');
        Route::resource('invoices', InvoiceController::class);

        // PDF — download limited to 5 req/min per user
        Route::get('invoices/{invoice}/download', [PdfController::class, 'download'])
            ->name('invoices.download')
            ->middleware('throttle:pdf-generate');
        Route::get('invoices/{invoice}/preview', [PdfController::class, 'preview'])->name('invoices.preview');
        Route::post('invoices/preview', [PdfController::class, 'previewDraft'])->name('invoices.preview_draft');

        // API
        Route::get('/api/dbd/lookup/{tax_id}', [DbdController::class, 'lookup'])->name('api.dbd.lookup');
        Route::post('/api/ai/suggest-items', [AiSuggestController::class, 'suggest'])->name('api.ai.suggest');
        Route::get('/api/clients/{clientId}/top-items', [AiSuggestController::class, 'clientTopItems'])->name('api.clients.top-items');
        Route::get('/api/invoices/next-number', [InvoiceController::class, 'nextNumber'])->name('api.invoices.next-number');

        // Billing
        Route::get('/settings/billing', [BillingController::class, 'index'])->name('settings.billing');
        Route::post('/settings/billing/upgrade', [BillingController::class, 'upgrade'])->name('settings.billing.upgrade');
        Route::post('/settings/billing/cancel', [BillingController::class, 'cancel'])->name('settings.billing.cancel');

        // Settings
        Route::get('/settings/company', [SettingsController::class, 'company'])->name('settings.company');
        Route::post('/settings/company', [SettingsController::class, 'updateCompany'])->name('settings.company.update');
        Route::get('/settings/invoice', [SettingsController::class, 'invoice'])->name('settings.invoice');
        Route::patch('/settings/invoice', [SettingsController::class, 'updateInvoice'])->name('settings.invoice.update');
        Route::get('/settings/account', [SettingsController::class, 'account'])->name('settings.account');
        Route::patch('/settings/account', [SettingsController::class, 'updateAccount'])->name('settings.account.update');
        Route::put('/settings/account/password', [SettingsController::class, 'updatePassword'])->name('settings.account.password');
        Route::delete('/settings/account', [SettingsController::class, 'deleteAccount'])->name('settings.account.delete');
        Route::get('/settings/account/export', [SettingsController::class, 'exportData'])->name('settings.account.export');
    });
});

require __DIR__.'/auth.php';
