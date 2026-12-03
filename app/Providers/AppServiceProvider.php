<?php

namespace App\Providers;

use App\Interfaces\BranchInterface;
use App\Interfaces\CategoryInterface;
use App\Interfaces\MedicineInterface;
use App\Interfaces\RoleInterface;
use App\Interfaces\UserInterface;
use App\Repositories\BranchRepository;
use App\Repositories\CategoryRepository;
use App\Repositories\MedicineRepository;
use App\Repositories\RoleRepository;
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
        $this->app->bind(UserInterface::class,UserRepository::class);
        $this->app->bind(MedicineInterface::class,MedicineRepository::class);
        $this->app->bind(CategoryInterface::class,CategoryRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
