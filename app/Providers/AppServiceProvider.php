<?php

namespace App\Providers;

use App\Interfaces\BranchInterface;
use App\Interfaces\CategoryInterface;
use App\Interfaces\CustomerInterface;
use App\Interfaces\MedicineInterface;
use App\Interfaces\ProductBatchInterface;
use App\Interfaces\ProductInterface;
use App\Interfaces\PurchaseInterface;
use App\Interfaces\PurchaseItemInterface;
use App\Interfaces\PurchasePaymentInterface;
use App\Interfaces\RoleInterface;
use App\Interfaces\SupplierInterface;
use App\Interfaces\UnitInterface;
use App\Interfaces\UserInterface;
use App\Repositories\BranchRepository;
use App\Repositories\CategoryRepository;
use App\Repositories\CustomerRepository;
use App\Repositories\MedicineRepository;
use App\Repositories\ProductBatchRepository;
use App\Repositories\ProductRepository;
use App\Repositories\PurchaseItemRepository;
use App\Repositories\PurchasePaymentRepository;
use App\Repositories\PurchaseRepository;
use App\Repositories\RoleRepository;
use App\Repositories\SupplierRepository;
use App\Repositories\UnitRepository;
use App\Repositories\UserRepository;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(BranchInterface::class, BranchRepository::class);
        $this->app->bind(RoleInterface::class, RoleRepository::class);
        $this->app->bind(UserInterface::class, UserRepository::class);
        $this->app->bind(MedicineInterface::class, MedicineRepository::class);
        $this->app->bind(CategoryInterface::class, CategoryRepository::class);
        $this->app->bind(ProductInterface::class, ProductRepository::class);
        $this->app->bind(UnitInterface::class, UnitRepository::class);
        $this->app->bind(SupplierInterface::class, SupplierRepository::class);
        $this->app->bind(CustomerInterface::class, CustomerRepository::class);
        $this->app->bind(PurchaseInterface::class, PurchaseRepository::class);
        $this->app->bind(PurchaseItemInterface::class, PurchaseItemRepository::class);
        $this->app->bind(ProductBatchInterface::class, ProductBatchRepository::class);
        $this->app->bind(PurchasePaymentInterface::class, PurchasePaymentRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
