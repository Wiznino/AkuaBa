<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminFundraisingController;
use App\Http\Controllers\AdminMediaController;
use App\Http\Controllers\AdminOutreachBroadcastController;
use App\Http\Controllers\EquipmentSponsorshipController;
use App\Http\Controllers\OutreachSubscriptionController;
use App\Http\Controllers\PartnershipInquiryController;
use App\Http\Controllers\VolunteerRegistrationController;
use App\Http\Middleware\EnsureAdmin;
use App\Models\EquipmentSponsorship;
use App\Models\FundraisingProgress;
use App\Models\MediaItem;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome', [
        'slides' => MediaItem::published()
            ->where('media_type', 'image')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(),
        'resources' => MediaItem::published()
            ->where('media_type', 'document')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(),
        'videos' => MediaItem::published()
            ->where('media_type', 'video')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit(3)
            ->get(),
        'fundraisingProgress' => FundraisingProgress::query()->find(1),
        'fundraisingTarget' => FundraisingProgress::TARGET_AMOUNT,
        'hasMediaLibrary' => MediaItem::exists(),
    ]);
})->name('home');

Route::post('/outreach-signup', [OutreachSubscriptionController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('outreach.subscribe');

Route::get('/outreach/unsubscribe/{subscriber}', [OutreachSubscriptionController::class, 'showUnsubscribe'])
    ->middleware('signed')
    ->name('outreach.unsubscribe');

Route::post('/outreach/unsubscribe/{subscriber}', [OutreachSubscriptionController::class, 'unsubscribe'])
    ->middleware('signed')
    ->name('outreach.unsubscribe.confirm');

Route::post('/volunteer-signup', [VolunteerRegistrationController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('volunteer.register');

Route::post('/partnership-inquiries', [PartnershipInquiryController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('partnership-inquiries.store');

Route::post('/equipment-sponsorships', [EquipmentSponsorshipController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('equipment-sponsorships.store');

Route::view('/sign-up', 'outreach-signup')->name('outreach.signup');

Route::get('/videos', function () {
    return view('videos', [
        'videos' => MediaItem::published()
            ->where('media_type', 'video')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(),
    ]);
})->name('videos.index');

Route::get('/information/{page}', function (string $page) {
    $pages = config('information_pages');
    abort_unless(array_key_exists($page, $pages), 404);

    $pageData = $pages[$page];

    if (in_array($page, ['support', 'sponsor-equipment'], true)) {
        $pageData['points'] = EquipmentSponsorship::EQUIPMENT_OPTIONS;
    }

    return view('information', ['page' => $pageData, 'pageSlug' => $page]);
})->name('information.show');

Route::get('/admin/setup', [AdminAuthController::class, 'setup'])->name('admin.setup');
Route::post('/admin/setup', [AdminAuthController::class, 'storeAdmin'])->name('admin.setup.store');
Route::get('/admin/login', [AdminAuthController::class, 'login'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'authenticate'])->name('admin.authenticate');
Route::post('/admin/logout', [AdminAuthController::class, 'logout'])->middleware(EnsureAdmin::class)->name('admin.logout');

Route::middleware(EnsureAdmin::class)->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminMediaController::class, 'index'])->name('dashboard');
    Route::patch('/fundraising-progress', [AdminFundraisingController::class, 'update'])->name('fundraising-progress.update');
    Route::post('/outreach-broadcasts', [AdminOutreachBroadcastController::class, 'store'])->name('outreach.broadcast');
    Route::delete('/volunteers/{volunteerRegistration}', [VolunteerRegistrationController::class, 'destroy'])->name('volunteers.destroy');
    Route::delete('/partnership-inquiries/{partnershipInquiry}', [PartnershipInquiryController::class, 'destroy'])->name('partnership-inquiries.destroy');
    Route::delete('/equipment-sponsorships/{equipmentSponsorship}', [EquipmentSponsorshipController::class, 'destroy'])->name('equipment-sponsorships.destroy');
    Route::post('/media', [AdminMediaController::class, 'store'])->name('media.store');
    Route::patch('/media/{mediaItem}', [AdminMediaController::class, 'update'])->name('media.update');
    Route::delete('/media/{mediaItem}', [AdminMediaController::class, 'destroy'])->name('media.destroy');
});
