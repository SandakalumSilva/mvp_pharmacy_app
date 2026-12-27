<?php

use App\Http\Controllers\BranchController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\MedicineController;
use App\Http\Controllers\ProductBatchController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\PurchaseItemController;
use App\Http\Controllers\PurchasePaymentController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('auth/login');
})->middleware('guest');

Route::get('/dashboard', function () {
    return view('app/dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::prefix('branch')->middleware(['auth'])->controller(BranchController::class)->group(
    function () {
        Route::get('/', 'getAllBranch')->name('branch.all');
        Route::post('/add', 'addBranch')->name('branch.add');
        Route::get('/edit/{branch}', 'editBranch')->name('branch.edit');
        Route::put('/update/{branch}', 'updateBranch')->name('branch.update');
        Route::get('/delete/{branch}', 'deleteBranch')->name('branch.delete');
    }
);

Route::prefix('role')->middleware((['auth']))->controller(RoleController::class)->group(
    function () {
        Route::get('/', 'getAllRole')->name('role.all');
        Route::post('/add', 'addRole')->name('role.add');
        Route::get('/edit/{role}', 'roleEdit')->name('role.edit');
        Route::put('/update/{role}', 'roleUpdate')->name('role.update');
        Route::get('/delete/{role}', 'deleteRole')->name('role.delete');
    }
);

Route::prefix('user')->middleware(['auth'])->controller(UserController::class)->group(
    function () {
        Route::get('/', 'getAllUsers')->name('user.all');
        Route::post('/add', 'addUser')->name('user.add');
        Route::get('/edit/{id}', 'editUser')->name('user.edit');
        Route::put('/update/{id}', 'updateUser')->name('user.update');
        Route::delete('/delete/{id}', 'deleteUser')->name('user.delete');
    }
);

Route::prefix('medicine')->middleware(['auth'])->controller(MedicineController::class)->group(
    function () {
        Route::get('/', 'getAllMedicine')->name('medicine.all');
    }
);

Route::prefix('category')->middleware(['auth'])->controller(CategoryController::class)->group(
    function () {
        Route::get('/', 'categoryAll')->name('category.all');
        Route::post('/add', 'categoryAdd')->name('category.add');
        Route::get('/edit/{category}', 'categoryEdit')->name('category.edit');
        Route::put('/update/{category}', 'categoryUpdate')->name('category.update');
        Route::get('/delete/{category}', 'categoryDelete')->name('category.delete');
    }
);

Route::prefix('product')->middleware(['auth'])->controller(ProductController::class)->group(
    function () {
        Route::get('/', 'getAllProducts')->middleware('can:products.view')->name('product.all');
        Route::post('/add', 'addProduct')->middleware('can:products.create')->name('product.add');
        Route::get('/view/{id}', 'viewProduct')->middleware('can:products.view')->name('product.view');
        Route::get('/edit/{id}', 'editProduct')->middleware('can:products.update')->name('product.edit');
        Route::put('/update/{id}', 'updateProduct')->middleware('can:products.update')->name('product.update');
        Route::put('/status/{id}', 'updateStatus')->middleware('can:products.update')->name('product.status');
        Route::delete('/delete/{id}', 'deleteProduct')->middleware('can:products.delete')->name('product.delete');
    }
);

Route::prefix('unit')->middleware(['auth'])->controller(UnitController::class)->group(
    function () {
        Route::get('/', 'getAllUnits')->name('unit.all');
        Route::post('/add', 'addUnit')->name('unit.add');
        Route::get('/view/{id}', 'viewUnit')->name('unit.view');
        Route::get('/edit/{id}', 'editUnit')->name('unit.edit');
        Route::put('/update/{id}', 'updateUnit')->name('unit.update');
        Route::patch('/status/{id}', 'updateUnitStatus')->name('unit.status');
        Route::delete('/delete/{id}', 'deleteUnit')->name('unit.delete');
    }
);

Route::prefix('supplier')->middleware(['auth'])->controller(SupplierController::class)->group(
    function () {
        Route::get('/', 'getAllSuppliers')->middleware('can:suppliers.view')->name('supplier.all');
        Route::post('/add', 'addSupplier')->middleware('can:suppliers.create')->name('supplier.add');
        Route::get('/view/{id}', 'viewSupplier')->middleware('can:suppliers.view')->name('supplier.view');
        Route::get('/edit/{id}', 'editSupplier')->middleware('can:suppliers.update')->name('supplier.edit');
        Route::put('/update/{id}', 'updateSupplier')->middleware('can:suppliers.update')->name('supplier.update');
        Route::patch('/status/{id}', 'updateSupplierStatus')->middleware('can:suppliers.update')->name('supplier.status');
        Route::delete('/delete/{id}', 'deleteSupplier')->middleware('can:suppliers.delete')->name('supplier.delete');
    }
);

Route::prefix('customer')->middleware(['auth'])->controller(CustomerController::class)->group(
    function () {
        Route::get('/', 'getAllCustomers')->middleware('can:customers.view')->name('customer.all');
        Route::post('/add', 'addCustomer')->middleware('can:customers.create')->name('customer.add');
        Route::get('/view/{id}', 'viewCustomer')->middleware('can:customers.view')->name('customer.view');
        Route::get('/edit/{id}', 'editCustomer')->middleware('can:customers.update')->name('customer.edit');
        Route::put('/update/{id}', 'updateCustomer')->middleware('can:customers.update')->name('customer.update');
        Route::patch('/status/{id}', 'updateCustomerStatus')->middleware('can:customers.update')->name('customer.status');
        Route::delete('/delete/{id}', 'deleteCustomer')->middleware('can:customers.delete')->name('customer.delete');
    }
);

Route::prefix('purchase')->middleware(['auth'])->controller(PurchaseController::class)->group(
    function () {
        Route::get('/', 'getAllPurchases')->name('purchase.all');
        Route::post('/add', 'addPurchase')->name('purchase.add');
        Route::get('/view/{id}', 'viewPurchase')->name('purchase.view');
        Route::get('/edit/{id}', 'editPurchase')->name('purchase.edit');
        Route::put('/update/{id}', 'updatePurchase')->name('purchase.update');
        Route::delete('/delete/{id}', 'deletePurchase')->name('purchase.delete');
    }
);

Route::prefix('purchase')->middleware(['auth'])->controller(PurchaseItemController::class)->group(
    function () {
        Route::get('/products/search', 'products')->name('purchase.products.search');
        Route::get('/products/{product}/batches', 'batches')->name('purchase.products.batches');
        Route::get('/{purchase}/items', 'index')->name('purchase.items.index');
    }
);

Route::prefix('purchase/{purchase}/payments')->middleware(['auth'])->controller(PurchasePaymentController::class)->group(
    function () {
        Route::get('/', 'index')->name('purchase.payments.index');
        Route::get('/summary', 'summaryData')->name('purchase.payments.summary');
        Route::post('/', 'store')->name('purchase.payments.store');
        Route::get('/{payment}', 'show')->name('purchase.payments.show');
        Route::get('/{payment}/edit', 'edit')->name('purchase.payments.edit');
        Route::put('/{payment}', 'update')->name('purchase.payments.update');
        Route::delete('/{payment}', 'destroy')->name('purchase.payments.destroy');
    }
);

Route::prefix('product-batch')->middleware(['auth'])->controller(ProductBatchController::class)->group(
    function () {
        Route::get('/', 'getAllBatches')->name('product_batch.all');
        Route::post('/add', 'addBatch')->name('product_batch.add');
        Route::get('/view/{id}', 'viewBatch')->name('product_batch.view');
        Route::get('/edit/{id}', 'editBatch')->name('product_batch.edit');
        Route::put('/update/{id}', 'updateBatch')->name('product_batch.update');
        Route::delete('/delete/{id}', 'deleteBatch')->name('product_batch.delete');
        Route::patch('/status/{id}', 'updateBatchStatus')->name('product_batch.status');
        Route::get('/products', 'getAvailableProducts')->name('product_batch.products');
    }
);

require __DIR__.'/auth.php';
