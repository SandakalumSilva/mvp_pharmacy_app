<?php

use App\Http\Controllers\BranchController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\MedicineController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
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
    function(){
        Route::get('/','getAllBranch')->name('branch.all');
        Route::post('/add','addBranch')->name('branch.add');
        Route::get('/edit/{branch}', 'editBranch')->name('branch.edit');
        Route::put('/update/{branch}','updateBranch')->name('branch.update');
        Route::get('/delete/{branch}','deleteBranch')->name('branch.delete');
    }
);

Route::prefix('role')->middleware((['auth']))->controller(RoleController::class)->group(
    function(){
        Route::get('/','getAllRole')->name('role.all');
        Route::post('/add','addRole')->name('role.add');
        Route::get('/edit/{role}','roleEdit')->name('role.edit');
        Route::put('/update/{role}','roleUpdate')->name('role.update');
        Route::get('/delete/{role}','deleteRole')->name('role.delete');
    }
);

Route::prefix('user')->middleware(['auth'])->controller(UserController::class)->group(
    function(){
        Route::get('/','getAllUsers')->name('user.all');
        Route::post('/add','addUser')->name('user.add');
    }
);

Route::prefix('medicine')->middleware(['auth'])->controller(MedicineController::class)->group(
    function(){
        Route::get('/','getAllMedicine')->name('medicine.all');
    }
);

Route::prefix('category')->middleware(['auth'])->controller(CategoryController::class)->group(
    function(){
        Route::get('/','categoryAll')->name('category.all');
        Route::post('/add','categoryAdd')->name('category.add');
    }
);




require __DIR__.'/auth.php';
