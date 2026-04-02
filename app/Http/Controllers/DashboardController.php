<?php

namespace App\Http\Controllers;
use App\Utils\Constants;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function indexAction(Request $request){
        return view('admin.dashboard.index');
    }
}
