<?php

namespace App\Providers;

use App\Models\Shop;
use App\Models\Category;
use App\Models\SubCategory;
use App\Models\Product;
use App\Policies\ShopPolicy;
use App\Policies\CategoryPolicy;
use App\Policies\SubCategoryPolicy;
use App\Policies\ProductPolicy;
use Illuminate\Support\ServiceProvider;
use App\Interfaces\ShopRepositoryInterface;
use App\Interfaces\DomainRepositoryInterface;
use App\Interfaces\CategoryRepositoryInterface;
use App\Interfaces\ProductOptionGroupRepositoryInterface;
use App\Interfaces\ProductOptionValueRepositoryInterface;
use App\Interfaces\OrderRepositoryInterface;
use App\Interfaces\OrderItemRepositoryInterface;
use App\Interfaces\ProductRepositoryInterface;
use App\Interfaces\SubCategoryRepositoryInterface;
use App\Interfaces\AdminRepositoryInterface;

use App\Repositories\AdminRepository;
use App\Repositories\ShopRepository;
use App\Repositories\ProductRepository;
use App\Repositories\DomainRepository;
use App\Repositories\CategoryRepository;
use App\Repositories\ProductOptionGroupRepository;
use App\Repositories\ProductOptionValueRepository;
use App\Repositories\OrderRepository;
use App\Repositories\OrderItemRepository;
use App\Repositories\SubCategoryRepository;
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AdminRepositoryInterface::class,AdminRepository::class);
        $this->app->bind(ShopRepositoryInterface::class,ShopRepository::class);
        $this->app->bind(DomainRepositoryInterface::class,DomainRepository::class);
        $this->app->bind(CategoryRepositoryInterface::class,CategoryRepository::class);
        $this->app->bind(ProductRepositoryInterface::class,ProductRepository::class);
        $this->app->bind(ProductOptionGroupRepositoryInterface::class,ProductOptionGroupRepository::class);
        $this->app->bind(ProductOptionValueRepositoryInterface::class,ProductOptionValueRepository::class);
        $this->app->bind(OrderRepositoryInterface::class,OrderRepository::class);
        $this->app->bind(OrderItemRepositoryInterface::class,OrderItemRepository::class);
        $this->app->bind(SubCategoryRepositoryInterface::class,SubCategoryRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Support\Facades\Gate::policy(Shop::class, ShopPolicy::class);
        \Illuminate\Support\Facades\Gate::policy(Category::class, CategoryPolicy::class);
        \Illuminate\Support\Facades\Gate::policy(SubCategory::class, SubCategoryPolicy::class);
        \Illuminate\Support\Facades\Gate::policy(Product::class, ProductPolicy::class);
    }
}
