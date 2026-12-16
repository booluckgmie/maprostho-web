<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

use App\Http\Controllers\Api\MembershipCheckController;
use App\Http\Controllers\ConferenceRegistrationController;
use App\Http\Controllers\PublicPageController;

Route::get('/', [PublicPageController::class, 'home'])->name('home');
Route::get('about', fn () => app(PublicPageController::class)->page('about'))->name('about');
Route::get('contact', fn () => app(PublicPageController::class)->page('contact'))->name('contact');
Route::get('membership', fn () => app(PublicPageController::class)->page('membership'))->name('membership');
Route::get('map-care', fn () => app(PublicPageController::class)->page('map-care'))->name('map-care');
Route::get('privacy', fn () => app(PublicPageController::class)->page('privacy'))->name('privacy');
Route::get('president', fn () => app(PublicPageController::class)->page('president'))->name('president');
Route::get('executive-council', fn () => app(PublicPageController::class)->page('executive-council'))->name('executive-council');
Route::get('agm-report', fn () => app(PublicPageController::class)->page('agm-report'))->name('agm-report');
Route::get('icaard', fn () => app(PublicPageController::class)->page('icaard'))->name('icaard');
Route::get('news', [PublicPageController::class, 'news'])->name('news');
Route::get('news/{post}', [PublicPageController::class, 'newsShow'])->name('news.show');
Route::get('events', [PublicPageController::class, 'events'])->name('events');
Route::get('events/{event}', [PublicPageController::class, 'eventShow'])->name('events.show');
Route::get('conferences', [PublicPageController::class, 'conferences'])->name('conferences');

Route::get('conferences/{conference:slug}/register', [ConferenceRegistrationController::class, 'create'])->name('conference.register');
Route::post('conferences/{conference:slug}/register', [ConferenceRegistrationController::class, 'store'])
    ->middleware('throttle:10,1')->name('conference.register.store');
Route::get('registration/thanks/{payment:uuid}', [ConferenceRegistrationController::class, 'thanks'])->name('conference.registration.thanks');
Route::get('registration/done/{registration}', [ConferenceRegistrationController::class, 'done'])->name('conference.registration.done');

// Legacy API used by the conference site: identical path, hardened behaviour.
Route::match(['get', 'post'], 'api/check_membership.php', MembershipCheckController::class)
    ->middleware('throttle:20,1'); // CSRF-exempt via validateCsrfTokens(except:) in bootstrap/app.php

// Legacy URLs -> new URLs (301). See docs/route-parity.md.
foreach ([
    'index.php' => '/', 'm.index.php' => '/', 'about.php' => '/about', 'ecom.php' => '/executive-council', 'contact.php' => '/contact',
    'requirements.php' => '/membership', 'map_care.php' => '/map-care', 'icaard.php' => '/icaard',
    'news.php' => '/news', 'news-full.php' => '/news', 'events.php' => '/events', 'event-full.php' => '/events',
    'agm2021.php' => '/conferences', 'agm2023.php' => '/conferences', 'agm2024.php' => '/conferences',
    'agm2025.php' => '/conferences', 'agm2025-old.php' => '/conferences', 'gallery.php' => '/conferences',
    'newsletter2026.php' => '/news', 'webinar_haleon.php' => '/events',
    'auth/login.php' => '/login', 'auth/register.php' => '/register', 'auth/logout.php' => '/login',
    'auth/forgotpassword.php' => '/forgot-password',
] as $from => $to) {
    Route::get($from, fn () => redirect($to, 301));
}

Route::get('dashboard', \App\Http\Controllers\DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');

// Billplz webhook: new path + legacy paths (a 301 would drop the POST body, so these are real routes).
Route::post('webhooks/billplz', \App\Http\Controllers\BillplzCallbackController::class)->name('billplz.callback');
foreach (['auth/callback.php', 'admin/callback.php', 'agm2025/callback.php'] as $legacy) {
    Route::post($legacy, \App\Http\Controllers\BillplzCallbackController::class);
}

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
