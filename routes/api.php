<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MainCategoryController;
use App\Http\Controllers\Api\SubCategoryController;
use App\Http\Controllers\Api\TrainersProfileController;
use App\Http\Controllers\Api\HallController;
use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\TrainingBagsTrainerProfileController;
use App\Http\Controllers\Api\TrainingBagController;
use App\Http\Controllers\Api\TrainingProvidersProfileController;
use App\Http\Controllers\Api\TrainingProvidersServiceController;
use App\Http\Controllers\Api\OtherServiceProviderController;
use App\Http\Controllers\Api\OtherServiceController;
use App\Http\Controllers\Api\HallsProfileController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\PolicyController;
use App\Http\Controllers\PaymentCallbackController;
use App\Http\Controllers\NegotiationController;
use App\Http\Controllers\Api\FeeController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\WhatsAppWebhookController;
use App\Http\Controllers\AdminCollectionController;


   Route::middleware('auth:sanctum')->get('/SubscriptionrequestTrainer', [SubscriptionController::class, 'indexrequestTrainer']);


Route::middleware('auth:sanctum')->post('/request-trainer', [SubscriptionController::class, 'requestTrainer']);

Route::post('/subscription/{subscription}/pay', [SubscriptionController::class, 'processSubscriptionPayment'])
    ->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->post('/subscription/{id}/decision', [SubscriptionController::class, 'trainerDecision']);

Route::post('/whatsapp/send', [WhatsAppWebhookController::class, 'sendMessageFromRequest']);

Route::middleware('auth:sanctum')->get('/moyasar/payments', [PaymentCallbackController::class, 'getMoyasarPayments']);
Route::get('/user/{userId}/subscriptions', [SubscriptionController::class, 'getUserSubscriptions']);

Route::get('/subscriptions', [SubscriptionController::class, 'getAllSubscriptions'])->middleware('auth:sanctum');

Route::get('collections/pending', [AdminCollectionController::class, 'pending']);
Route::get('collections/non-pending', [AdminCollectionController::class, 'nonPending']);

Route::get('/trainer-hall-reservations', [\App\Http\Controllers\Api\HallController::class, 'getTrainerHallReservations']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/negotiations/between-users', [NegotiationController::class, 'getBetweenUsers']);
});
Route::get('public-user-profile/{id}', [AuthController::class, 'getUserWithProfileById']);

Route::middleware('auth:sanctum')->get('/me', [AuthController::class, 'getAuthenticatedUserWithProfile']);

// Public routes (No authentication needed for these initial actions)
Route::post('/register', [AuthController::class, 'register']);
Route::post('/register_user', [AuthController::class, 'register_user']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/password/reset', [AuthController::class, 'resetPassword']);

// Resource routes for common CRUD operations
Route::apiResource('main-categories', MainCategoryController::class);
Route::apiResource('sub-categories', SubCategoryController::class);
Route::apiResource('trainers-profiles', TrainersProfileController::class);
Route::apiResource('halls', HallController::class);
Route::apiResource('courses', CourseController::class);
Route::apiResource('training-bags-trainers-profiles', TrainingBagsTrainerProfileController::class);
Route::apiResource('training-bags', TrainingBagController::class);
Route::apiResource('training-providers-profiles', TrainingProvidersProfileController::class);
Route::apiResource('training-providers-services', TrainingProvidersServiceController::class);
Route::apiResource('other-service-providers', OtherServiceProviderController::class);
Route::apiResource('other-services', OtherServiceController::class);

// Specific route for deleting previous projects (if needed separately from provider update/delete)
Route::delete('other-service-providers/previous-projects/{id}', [OtherServiceProviderController::class, 'destroyPreviousProject']);


Route::middleware('auth:sanctum')->put('/change-role/{id}', [AuthController::class, 'changeUserRole']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/user/profile', [AuthController::class, 'updateProfile']);
    Route::delete('/user/account', [AuthController::class, 'deleteAccount']);
Route::get('/users', [AuthController::class, 'getAllUsers']);
Route::get('/users/{id}', [AuthController::class, 'getUserById']);
});

Route::post('/google/token', [AuthController::class, 'loginWithGoogle']);


Route::get('sub-categories/{Id}', [SubCategoryController::class, 'getSubCategoriesByMainCategory']);

Route::post('/halls/{hall}', [HallController::class, 'update']);
Route::post('sub-categories/{sub_category}', [SubCategoryController::class, 'update']);
Route::post('training-providers-profiles/{id}', [TrainingProvidersProfileController::class, 'update']);


Route::post('training-bags-trainer-profiles/{trainingBagsTrainerProfile}', [TrainingBagsTrainerProfileController::class, 'update']);

Route::middleware('auth:sanctum')->get('/pending-users', [AuthController::class, 'getPendingUsersWithRole']);

Route::middleware('auth:sanctum')->post('/users/{id}/change-status', [AuthController::class, 'changeUserStatus']);
Route::middleware('auth:sanctum')->get('/users/by-status', [AuthController::class, 'getUsersByStatus']);

Route::delete('/users/{id}', [AuthController::class, 'deleteUserById'])->middleware('auth:sanctum');



Route::prefix('hall-profiles')->group(function () {
    Route::get('/', [HallsProfileController::class, 'index']);         // عرض جميع الملفات
    Route::post('/', [HallsProfileController::class, 'store']);        // إنشاء ملف جديد
    Route::get('{hallProfile}', [HallsProfileController::class, 'show']);  // عرض ملف محدد
    Route::post('{hallProfile}', [HallsProfileController::class, 'update']); // تحديث ملف
    Route::delete('{hallProfile}', [HallsProfileController::class, 'destroy']); // حذف ملف
});


Route::middleware('auth:sanctum')->group(function () {
    Route::post('/subscribe', [SubscriptionController::class, 'subscribe']);
    Route::get('/my-subscriptions', [SubscriptionController::class, 'mySubscriptions']);
 Route::post('/unsubscribe/{userId}', [SubscriptionController::class, 'unsubscribe']);
    Route::post('/subscribe/payment', [SubscriptionController::class, 'subscribeWithPayment']);

      Route::post('/fees', [FeeController::class, 'store']);

});
Route::post('/service-subscribers', [SubscriptionController::class, 'serviceSubscribers']);
  Route::get('/fees', [FeeController::class, 'show']);

Route::post('trainers-profile/{trainersProfile}', [TrainersProfileController::class, 'update']);

Route::post('other-service-providers/{otherServiceProvider}', [OtherServiceProviderController::class, 'update']);




Route::get('hall-profiles/halls/{id}', [HallsProfileController::class, 'halls']);
Route::get('other-services/provider/{providerId}', [OtherServiceController::class, 'getServicesByProvider']);


Route::get('training-providers-services/profile/{id}', [TrainingProvidersServiceController::class, 'getByProfileId']);

Route::get('courses/trainer/{trainerId}', [CourseController::class, 'getCoursesByTrainer']);

Route::get('training-bags/trainer/{trainerId}', [TrainingBagController::class, 'getBagsByTrainer']);




Route::post('/subscribers-by-profile', [SubscriptionController::class, 'subscribersByProfileId']);


  Route::get('policies/{id}', [PolicyController::class, 'show']);
 Route::get('/policies', [PolicyController::class, 'index']);
Route::middleware('auth:sanctum')->group(function () {
Route::prefix('policies')->group(function () {

    Route::post('/', [PolicyController::class, 'store']);       // إنشاء سياسة
    Route::put('/{id}', [PolicyController::class, 'update']);   // تحديث سياسة
    Route::delete('/{id}', [PolicyController::class, 'destroy']);// حذف سياسة
});
});


Route::middleware('auth:sanctum')->group(function () {
    Route::post('/halls-book', [HallController::class, 'bookHallWithPayment']);
});
// routes/api.php
Route::get('/halls/{id}/reservations', [HallController::class, 'getHallReservations']);



Route::any('/hall-reservation-webhook', [HallController::class, 'hallReservationWebhook']);

Route::prefix('admin')->group(function () {
    Route::get('/collection-summary', [AdminCollectionController::class, 'index']);
    Route::post('/collection-summary', [AdminCollectionController::class, 'store']);
    Route::get('/collection-summary/{id}', [AdminCollectionController::class, 'show']);

    Route::delete('/collection-summary/{id}', [AdminCollectionController::class, 'destroy']);
});
Route::middleware(['auth:sanctum'])->group(function () {
    Route::post('/admin/collection-summary/{id}', [AdminCollectionController::class, 'update']);
});



Route::middleware(['auth:sanctum'])->group(function () {
    Route::delete('/payments/delete-by-owner/{ownerId}', [PaymentCallbackController::class, 'deletePaymentsForOwnedServices']);
});

Route::any('/payment/callback', [PaymentCallbackController::class, 'handleCallback']);

Route::get('payments', [\App\Http\Controllers\PaymentCallbackController::class, 'getAllPayments']);
Route::get('payments/{id}', [\App\Http\Controllers\PaymentCallbackController::class, 'getUserPaymentsById']);


Route::any('/handleWebhook', [SubscriptionController ::class, 'handleWebhook']);


Route::middleware('auth:sanctum')->group(function () {
    Route::post('/negotiations', [NegotiationController::class, 'store']);
    Route::post('/negotiations/{negotiation}/offers', [NegotiationController::class, 'addOffer']);
    Route::patch('/negotiations/{negotiation}/status', [NegotiationController::class, 'updateStatus']);
    Route::get('/negotiations/{negotiation}', [NegotiationController::class, 'show']);
    Route::get('/negotiations', [NegotiationController::class, 'index']);
    Route::get('/negotiations/provider/{providerId}', [NegotiationController::class, 'providerNegotiations']);
    Route::delete('/negotiations/{negotiation}', [NegotiationController::class, 'destroy']);
    Route::post('/negotiations/{negotiationId}/restore', [NegotiationController::class, 'restore']);
});



 Route::get('/getServiceDetails', [SubscriptionController::class, 'getServiceDetails']);

Route::get('/payments/owned-services/{ownerId}', [PaymentCallbackController::class, 'getPaymentsForOwnedServices']);


Route::middleware('auth:sanctum')->group(function () {
    Route::post('/user/payment', [PaymentCallbackController::class, 'simpleUserPayment']);
    Route::post('admin-collections/{id}/update-status-and-delete', [AdminCollectionController::class, 'updateStatusAndDeletePayments']);

});

Route::any('/handleSimpleUserPayment', [PaymentCallbackController::class, 'handleSimpleUserPayment']);



Route::prefix('contact')->group(function () {
    Route::post('/', [ContactController::class, 'store']);      // إرسال رسالة
    Route::get('/', [ContactController::class, 'index']);       // عرض كل الرسائل
    Route::get('/{id}', [ContactController::class, 'show']);    // عرض رسالة محددة
    Route::delete('/{id}', [ContactController::class, 'destroy']); // حذف رسالة
});
Route::post('/contact/request-profit', [ContactController::class, 'requestProfit']);
Route::get('/contact/profit-requests', [ContactController::class, 'getProfitRequests']);


