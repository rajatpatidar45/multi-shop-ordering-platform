<?php

namespace App\Http\Controllers;
use App\Http\Resources\ShopResource;

use App\Models\Shop;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        // $this->middleware('auth');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        $shop = Shop::query()
            ->with([
                'categories' => fn ($query) => $query->orderBy('sort_order'),
            ])
            ->findOrFail(1);
        return view('home', ['shop' => ShopResource::make($shop)->resolve()]);
    }
}
