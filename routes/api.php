<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\BankAccountController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderUserController;
use App\Http\Controllers\PasswordRecoveryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductPromotionController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\SizeController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\CategoryProductController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DeliveryAddressController;
use App\Http\Controllers\PaymentMethodController;
use App\Http\Controllers\ShippingCostController;
use App\Http\Controllers\ReportController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// public  routes
Route::post('/client-login', [AuthController::class, 'clientLogin']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/login-with-google', [AuthController::class, 'loginWithGoogle']);
Route::post('/password/recover', [PasswordRecoveryController::class, 'recoverPassword']);
Route::post('/password/validate-verification-code', [PasswordRecoveryController::class, 'validateVerificationCode']);
Route::post('/password/change', [PasswordRecoveryController::class, 'changePassword']);
Route::post('register-client', [AuthController::class, 'registerClient']);
Route::post('verify-client', [AuthController::class, 'verifyClient']);
//Promotions
Route::get('/public/promotions', [PromotionController::class, 'getActivePromotions']);
//Products
Route::get('/public/newest-products', [ProductController::class, 'getNewestProducts']);
Route::get('/public/trending-products', [ProductController::class, 'getTrendingProducts']);
Route::get('/public/categories', [CategoryController::class, 'getActiveCategories']);
Route::get('/public/products/related', [ProductController::class, 'getRelatedProducts']);
Route::get('/public/products/{id}', [ProductController::class, 'getProductDetails']);
Route::get('/public/products', [ProductController::class, 'getProducts']);

//Sizes 
Route::get('/sizes/active', [SizeController::class, 'getActiveSizes']);

//Shipping Costs
Route::get('/public/shipping-costs', [ShippingCostController::class, 'getPublicShippingCosts']);

//Contact
Route::post('/contact', [ContactController::class, 'sendContactMessage']);

// Reviews CRUD
Route::get('/reviews', [App\Http\Controllers\ReviewController::class, 'index']);
Route::get('/reviews/{id}', [App\Http\Controllers\ReviewController::class, 'show']);
Route::get('/public/products/{product_id}/reviews', [App\Http\Controllers\ReviewController::class, 'getByProduct']);

// protected by client token
Route::middleware(['auth:api'])->group(function () {

    //Profile
    Route::post('/delivery-addresses', [DeliveryAddressController::class, 'store']);
    Route::put('/users/profile', [UserController::class, 'updateProfile']);
    Route::put('/users/update-password', [AuthController::class, 'updatePassword']);
    Route::get('/users/profile', [UserController::class, 'getProfile']);
    Route::put('/delivery-addresses/{id}', [DeliveryAddressController::class, 'update']);
    Route::get('/ordersClients', [OrderUserController::class, 'index']);
    Route::get('/ordersClients/active', [OrderUserController::class, 'getOrderActive']);
    Route::post('/ordersClients/favorites/{id}', [OrderUserController::class, 'toggleFavoriteProduct']);
    Route::get('/ordersClients/favorites', [OrderUserController::class, 'getFavoritePoducts']);
    Route::get('/payment-methods/user', [PaymentMethodController::class, 'showUserMethod']);
    Route::post('/ordersClients/create', [OrderUserController::class, 'createNewOrder']);
    Route::get('/ordersClients/{id}', [OrderUserController::class, 'show']);
    // Review del usuario autenticado por producto
    Route::get('/products/{product_id}/my-review', [App\Http\Controllers\ReviewController::class, 'getMyReview']);
    Route::post('/reviews', [App\Http\Controllers\ReviewController::class, 'store']);
    Route::delete('/reviews/{id}', [App\Http\Controllers\ReviewController::class, 'destroy']);
    Route::put('/reviews/{id}', [App\Http\Controllers\ReviewController::class, 'update']);



});

// protected routes by admin token
Route::middleware(['auth:api', 'admin.token'])->group(function () {
    //Products
    Route::get('/products', [ProductController::class, 'index']);
    Route::post('/products', [ProductController::class, 'store']);
    Route::get('/products/{id}', [ProductController::class, 'show']);
    Route::patch('/products/{id}', [ProductController::class, 'update']);
    Route::patch('/products/{id}/deactivate', [ProductController::class, 'deactivate']);
    Route::patch('/products/{id}/activate', [ProductController::class, 'activate']);
    //Categories
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::post('/categories', [CategoryController::class, 'store']);
    Route::get('/categories/{id}', [CategoryController::class, 'show']);
    Route::patch('/categories/{id}', [CategoryController::class, 'update']);
    Route::patch('/categories/{id}/deactivate', [CategoryController::class, 'deactivate']);
    Route::patch('/categories/{id}/activate', [CategoryController::class, 'activate']);
    //Categories Products
    Route::post('/categories/products/filter', action: [CategoryProductController::class, 'getProductsByCategories']);

    //Sizes
    Route::get('/sizes', [SizeController::class, 'index']);
    Route::post('/sizes', [SizeController::class, 'store']);
    Route::get('/sizes/{id}', [SizeController::class, 'show']);
    Route::patch('/sizes/{id}', [SizeController::class, 'update']);
    Route::patch('/sizes/{id}/deactivate', [SizeController::class, 'deactivate']);
    Route::patch('/sizes/{id}/activate', [SizeController::class, 'activate']);
    //Promotions
    Route::get('/promotions', [PromotionController::class, 'index']);
    Route::post('/promotions', [PromotionController::class, 'store']);
    Route::get('/promotions/{id}', [PromotionController::class, 'show']);
    Route::patch('/promotions/{id}', [PromotionController::class, 'update']);
    Route::patch('/promotions/{id}/deactivate', [PromotionController::class, 'deactivate']);
    Route::patch('/promotions/{id}/activate', [PromotionController::class, 'activate']);
    //Orders
    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{id}', [OrderController::class, 'show']);
    Route::patch('/orders/{id}', [OrderController::class, 'update']);
    //Product-Promotions
    Route::post('/product-promotions', [ProductPromotionController::class, 'assignPromotionsToProducts']);
    Route::put('/product-promotions/{promotionId}', [ProductPromotionController::class, 'update']);
    //Users
    Route::post('/register', [UserController::class, 'register']);
    Route::get('/users/{id}', [UserController::class, 'show']);
    Route::get('/users', [UserController::class, 'index']);
    Route::put('/users/{id}/deactivate', [UserController::class, 'deactivate']);
    Route::put('/users/{id}', [UserController::class, 'update']);
    //Payment Methods and Bank accounts
    Route::get('/payment-methods', [PaymentMethodController::class, 'index']);
    Route::get('/bank-accounts', [BankAccountController::class, 'index']);
    Route::patch('/payment-methods/{id}/toggle-status', [PaymentMethodController::class, 'toggleStatus']);
    Route::patch('/bank-accounts/{id}/toggle-status', [BankAccountController::class, 'toggleStatus']);
    Route::patch('/bank-accounts/{id}/set-default', [BankAccountController::class, 'setDefault']);
    Route::post('/payment-methods/add', [PaymentMethodController::class, 'addMethod']);
    Route::post('/bank-accounts', [BankAccountController::class, 'store']);
    Route::put('/payment-methods/update/{id}', [PaymentMethodController::class, 'updateMethod']);
    //Shipping Costs
    Route::get('/admin/shipping-costs', [ShippingCostController::class, 'getAllShippingCosts']);
    Route::put('/admin/shipping-costs/update-all', [ShippingCostController::class, 'updateAllShippingCosts']);
    Route::get('/admin/shipping-costs/{id}', [ShippingCostController::class, 'getShippingCost']);
    Route::put('/admin/shipping-costs/{id}', [ShippingCostController::class, 'updateShippingCost']);
    
    //Reports
    Route::get('/admin/reports/sales', [ReportController::class, 'salesReport']);
    Route::get('/admin/reports/best-selling-products', [ReportController::class, 'bestSellingProducts']);
    Route::get('/admin/reports/new-users', [ReportController::class, 'newUsersReport']);
    Route::get('/admin/reports/frequent-users', [ReportController::class, 'frequentUsersReport']);
    Route::get('/admin/reports/dashboard-summary', [ReportController::class, 'dashboardSummary']);
});
