@extends('admin.layout.app')
@section('content')
    <link rel="stylesheet" href="{{ asset('assets/admin/css/simulationtable.css?v=1.0.6') }}">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels"></script>
    @php
        $campaign_view = request()->campaign->slug ?? null;
        $campaign_view_id = request()->campaign->id ?? null;
        use App\Utils\Constants;
        use App\Models\Prize;
    @endphp

        <div class="content-header p-0" style="margin-bottom: 20px;">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-left">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}">Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('event.index') }}">{{ request()->campaign->name }}</a></li>
                            <li class="breadcrumb-item"><a href="">Dashboard</a></li>
                        </ol>
                    </div>
                    <div class="col-sm-6 ">
                        <div class="text-end">
                            <input id="statsViewToggle" type="checkbox" class="d-none statsViewToggle">
                            <label class="btn btn-md btn-outline-primary font-weight-normal" for="statsViewToggle" id="statsViewLabel">Stats View</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div id="card-div" >
            <div class="row justify-content-around">
                <div class="col-lg-11 col-md-11 col-sm-11">
                    <div class="box-bg">
                        <div class="bg_color row">
                            <div class="col-lg-12">
                                <form id="filter-form">
                                    @if($campaign_view_id)
                                        <input type="hidden" name="campaign_id" value="{{ $campaign_view_id }}">
                                    @endif
                                    <ul class="nav mb-4 d-flex align-items-end">
                                        <li class="nav-item col-lg-4 pb-3 {{ $campaign_view != '' ? 'd-none' : 'd-block' }}">
                                            <div class="row">
                                                <div class="col">
                                                    <label for="exampleSelectBorder">Filter By Event</label>
                                                    <select class="custom-select form-control campaign-filter" id="exampleSelectBorder" name="selected_campaign_id">
                                                        <option value="">Select Event</option>
                                                        @foreach ($campaigns as $campaign)
                                                            <option value="{{ $campaign->id }}" {{ request()->query('selected_campaign_id') == $campaign->id ? 'selected' : '' }}>{{ $campaign->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                        </li>
                                       
                                        <li class="nav-item col-lg-4 pb-3" style="padding-left: 0px">
                                            <div class="row">
                                                <div class="col">
                                                    <label for="exampleSelectBorder2">Filter By Shop</label>
                                                    <select class="custom-select form-control shop-filter" id="exampleSelectBorder2" name="shop_id">
                                                        <option value="">Select Shop</option>
                                                        @foreach ($shops as $shop)
                                                            <option {{ request()->query('shop_id') == $shop->id ? 'selected' : '' }} value="{{ $shop->id }}">{{ $shop->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                        </li>
                                        <li class="nav-item col-lg-4 pb-3" style="padding-left: 0px">
                                            <div class="row">
                                                <div class="col">
                                                    <label for="exampleSelectBorder1">Filter By Campaign</label>
                                                    <select class="custom-select form-control select2 subcampaign-equired select-subcampaign" id="exampleSelectBorder1" multiple="multiple" data-placeholder="Select Campaign" style="width: 100%;" name="subcampaign_id[]">
                                                        @foreach ($sub_campaign as $value)
                                                            <option value="{{ $value->id }}" {{ collect(request('subcampaign_id'))->map(fn($id) => (int)$id)->contains((int) $value->id) ? 'selected' : '' }}>{{ $value->title }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                        </li>
                                        <li class="nav-item col-lg-4 pb-3 ">
                                            <button type="submit" class="btn btn_submit btn-primary">Submit</button>
                                            <button type="reset" id="reset-form" class="btn btn_submit btn-secondary mx-2">Reset</button>
                                        </li>
                                    </ul>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row justify-content-around" >
                <div class="col-lg-11 col-md-11 col-sm-11">
                     <div class="row ">
                         {{--              Total Active Shops           --}}
                         <div class="col-lg-4 col-12">
                             <div class="small-box camp_bg_card_color">
                                 <div class="inner">
                                     <h3>{{ $activeShopCount }}/{{ $totalShopCount }}</h3>
                                     <p>Total Active Shops</p>
                                 </div>
                                 <div class="icon">
                                     <i class="fas fa-users cal_del_icon icon_top_bott_p"></i>
                                 </div>
                                 <a href="{{ route('event.setting',['campaign' => $campaign_view, 'is_active'=>1],array_merge(request()->query())) }}#select-shop-div" class="small-box-footer"><i
                                         class="fas fa-arrow-circle-right"></i>
                                 </a>
                             </div>
                         </div>
                         {{--                         Total Active Categories--}}
                         <div class="col-lg-4 col-12">
                             <div class="small-box camp_bg_card_color">
                                 <div class="inner">
                                     <h3>{{ $activeCategoryCount }}/{{ $totalCategoryCount }}</h3>
                                     <p>Total Active Categories</p>
                                 </div>
                                 <div class="icon">
                                     <i class="fas fa-award cal_del_icon icon_top_bott_p"></i>
                                 </div>
                                 <a href="{{ route('category.index',['campaign' => $campaign_view,'is_active'=>1],array_merge(request()->query()))}}" class="small-box-footer"><i
                                         class="fas fa-arrow-circle-right"></i>
                                 </a>
                             </div>
                         </div>
                         {{--                         Total Active Prizes--}}
                         <div class="col-lg-4 col-12">
                             <div class="small-box camp_bg_card_color">
                                 <div class="inner">
                                     <h3>{{ $activePrizeCount }}/{{ $totalPrizeCount }}</h3>
                                     <p>Total Active Prizes</p>
                                 </div>
                                 <div class="icon">
                                     <i class="fas fa-trophy cal_del_icon icon_top_bott_p"></i>
                                 </div>
                                 <a href="{{ route('prize.index',['campaign' => $campaign_view,'is_active'=>1], array_merge(request()->query()))}}" class="small-box-footer">
                                     <i class="fas fa-arrow-circle-right"></i>
                                 </a>
                             </div>
                         </div>
                    </div>

                    <div class="row">
                        {{--                        Standard Active Prizes--}}
                        <div class="col-lg-4 col-12">
                            <div class="small-box camp_bg_card_color">
                                <div class="inner">
                                    <h3>{{ $standardActivePrizeCount }}/{{ $standardTotalPrizeCount }}</h3>
                                    <p>Standard Active Prizes</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-trophy cal_del_icon icon_top_bott_p"></i>
                                </div>
                                <a href="{{ route('prize.index',['campaign'=>request()->campaign->slug,'is_active'=>1,'prize_type'=>Prize::STANDARD_PRIZE]) }}" class="small-box-footer filter-campaigns"><i class="fas fa-arrow-circle-right"></i>
                                </a>
                            </div>
                        </div>
                        {{--                        Premium Active Prizes--}}
                        <div class="col-lg-4 col-12">
                            <div class="small-box camp_bg_card_color">
                                <div class="inner">
                                    <h3>{{ $premiumActivePrizeCount }}/{{ $premiumTotalPrizeCount }}</h3>
                                    <p>Premium Active Prizes</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-gem cal_del_icon icon_top_bott_p"></i>
                                </div>
                                <a href="{{ route('prize.index',['campaign'=>request()->campaign->slug,'is_active'=>1,'prize_type'=>Prize::PREMIUM_PRIZE]) }}" class="small-box-footer filter-campaigns"><i class="fas fa-arrow-circle-right"></i>
                                </a>
                            </div>
                        </div>
                        {{--                        Special Active Prizes--}}
                        <div class="col-lg-4 col-12">
                            <div class="small-box camp_bg_card_color">
                                <div class="inner">
                                    <h3>{{ $specialActivePrizeCount }}/{{ $specialActivePrizeCount }}</h3>
                                    <p>Special Active Prizes</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-gem cal_del_icon icon_top_bott_p"></i>
                                </div>
                                <a href="{{ route('prize.index',['campaign'=>request()->campaign->slug,'is_active'=>1,'prize_type'=>Prize::SPECIAL_PRIZE]) }}" class="small-box-footer filter-campaigns"><i class="fas fa-arrow-circle-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        {{--                        Total Active Campaigns--}}
                        <div class="col-lg-4 col-12">
                            <div class="small-box camp_bg_card_color">
                                <div class="inner">
                                    <h3>{{ $activeSubCampaignCount }}/{{ $totalSubCampaignCount }}</h3>
                                    <p> Total Active Campaigns</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-bullhorn cal_del_icon icon_top_bott_p"></i>
                                </div>
                                <a href="{{  route('campaign.index',['campaign'=>request()->campaign->slug,'is_active'=>1]) }}" class="small-box-footer filter-campaigns"><i class="fas fa-arrow-circle-right"></i>
                                </a>
                            </div>
                        </div>
                        {{--                        Total Unique Users--}}
                        <div class="col-lg-4 col-12">
                            <div class="small-box camp_bg_card_color">
                                <div class="inner">
                                    <h3>{{ $usersCount }}</h3>
                                    <p>Total Unique Users</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-users cal_del_icon icon_top_bott_p"></i>
                                </div>
                                <a href="{{  route('event.user.index',['campaign'=>request()->campaign->slug]+array_merge(['shop_id'=>request()->shop_id])) }}" class="small-box-footer filter-campaigns"><i class="fas fa-arrow-circle-right"></i>
                                </a>
                            </div>
                        </div>
                        {{--                        Total Wins--}}
                        <div class="col-lg-4 col-12">
                            <div class="small-box camp_bg_card_color">
                                <div class="inner">
                                    <h3>{{ $winnersCount }}</h3>
                                    <p>Total Wins</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-award cal_del_icon icon_top_bott_p"></i>
                                </div>
                                <a href="{{  route('event.winner.index',['campaign'=>request()->campaign->slug] + array_merge(request()->query())) }}"  class="small-box-footer filter-campaigns"><i class="fas fa-arrow-circle-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="row ">
                        {{--                        Total Special Won Prizes--}}
                        <div class="col-lg-4 col-12">
                            <div class="small-box camp_bg_card_color">
                                <div class="inner">
                                    <h3>{{ $specialPrizeCount }}/{{$winnersCount}}</h3>
                                    <p>Total Special Won Prizes</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-trophy cal_del_icon icon_top_bott_p"></i>
                                </div>
                                <a href="{{ route('event.winner.index',['campaign' => $campaign_view] + array_merge(['prize_type'=>Constants::SPECIAL_PRIZE,'type'=>Constants::WON_PRIZE], request()->query())) }}"
                                   class="small-box-footer"><i class="fas fa-arrow-circle-right"></i>
                                </a>
                            </div>
                        </div>
                        {{--                        Total Special Open Prizes--}}
                        <div class="col-lg-4 col-12">
                            <div class="small-box camp_bg_card_color">
                                <div class="inner">
                                    <h3>{{ $specialWonPrizeCount }}/{{$specialPrizeCount}}</h3>
                                    <p> Total Special Open Prizes</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-trophy cal_del_icon icon_top_bott_p"></i>
                                </div>
                                <a href="{{ route('event.winner.index',['campaign' => $campaign_view] + array_merge(['prize_type'=>Constants::SPECIAL_PRIZE,'type'=>Constants::OPEN_PRIZE],request()->query())) }}"
                                   class="small-box-footer"><i class="fas fa-arrow-circle-right"></i>
                                </a>
                            </div>
                        </div>
                        {{--                        Total Special Collected Prizes--}}
                        <div class="col-lg-4 col-12">
                            <div class="small-box camp_bg_card_color">
                                <div class="inner">
                                    <h3>{{ $specialCollectedPrizeCount }}/{{$specialPrizeCount}}</h3>
                                    <p>Total Special Collected Prizes</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-trophy cal_del_icon icon_top_bott_p"></i>
                                </div>
                                <a href="{{ route('event.winner.index', ['campaign' => $campaign_view, 'prize_type' => Constants::SPECIAL_PRIZE,'type'=>Constants::COLLECT_PRIZE] + request()->query()) }}" class="small-box-footer">
                                    <i class="fas fa-arrow-circle-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="row ">
                        {{--                        Total Premium Won Prizes--}}
                        <div class="col-lg-4 col-12">
                            <div class="small-box camp_bg_card_color">
                                <div class="inner">
                                    <h3>{{ $premiumPrizeCount }}/{{ $winnersCount}}</h3>
                                    <p>Total Premium Won Prizes</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-trophy cal_del_icon icon_top_bott_p"></i>
                                </div>
                                <a href="{{ route('event.winner.index',['campaign' => $campaign_view]+array_merge(['prize_type'=>Constants::PREMIUM_PRIZE,'type'=>Constants::WON_PRIZE],request()->query())) }}"
                                   class="small-box-footer"><i class="fas fa-arrow-circle-right"></i>
                                </a>
                            </div>
                        </div>
                        {{--                        Total Premium Open Prizes--}}
                        <div class="col-lg-4 col-12">
                            <div class="small-box camp_bg_card_color">
                                <div class="inner">
                                    <h3>{{ $premiumWonPrizeCount }}/{{$premiumPrizeCount}}</h3>
                                    <p> Total Premium Open Prizes</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-trophy cal_del_icon icon_top_bott_p"></i>
                                </div>
                                <a href="{{ route('event.winner.index',['campaign' => $campaign_view]+array_merge(['prize_type'=>Constants::PREMIUM_PRIZE,'type'=>Constants::OPEN_PRIZE],request()->query())) }}"
                                   class="small-box-footer"><i class="fas fa-arrow-circle-right"></i>
                                </a>
                            </div>
                        </div>
                        {{--                        Total Premium Collected Prizes--}}
                        <div class="col-lg-4 col-12">
                            <div class="small-box camp_bg_card_color">
                                <div class="inner">
                                    <h3>{{ $premiumCollectedPrizeCount }}/{{$premiumPrizeCount}}</h3>
                                    <p>Total Premium Collected Prizes</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-trophy cal_del_icon icon_top_bott_p"></i>
                                </div>
                                <a href="{{ route('event.winner.index', ['campaign' => $campaign_view] + array_merge(['prize_type' => Constants::PREMIUM_PRIZE,'type'=>Constants::COLLECT_PRIZE],request()->query())) }}" class="small-box-footer">
                                    <i class="fas fa-arrow-circle-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>



                    <div class="row ">
                        {{--                        Total Standard Won Prizes--}}
                        <div class="col-lg-4 col-12">
                            <div class="small-box camp_bg_card_color">
                                <div class="inner">
                                    <h3>{{ $standardPrizeCount }}/{{ $winnersCount}}</h3>
                                    <p>Total Standard Won Prizes</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-trophy cal_del_icon icon_top_bott_p"></i>
                                </div>
                                <a href="{{ route('event.winner.index',   ['campaign' => $campaign_view]+array_merge(
                                   ['prize_type' => Constants::STANDARD_PRIZE],
                                    request()->query())
                                )}}" class="small-box-footer">
                                    <i class="fas fa-arrow-circle-right"></i>
                                </a>
                            </div>
                        </div>

                        <div class="col-lg-4 col-12">
                            <div class="small-box camp_bg_card_color">
                                <div class="inner">
                                    <h3>{{ $consolationPrizeCount }}/{{ $winnersCount}}</h3>
                                    <p>Total Consolation Won Prizes</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-trophy cal_del_icon icon_top_bott_p"></i>
                                </div>
                                <a href="{{ route('event.winner.index',   ['campaign' => $campaign_view]+array_merge(
                                   ['prize_type' => Constants::CONSOLATION_PRIZE],
                                    request()->query())
                                )}}" class="small-box-footer">
                                    <i class="fas fa-arrow-circle-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row justify-content-around">
                <div class="col-lg-11 col-md-11">
                    <div class="card">
                        <div class="row box-bg export-table">
                            <div class="col-lg-12">
                                <div class="table-responsive">
                                    <div class="d-flex justify-content-end mb-2">
                                        <button class="btn btn-secondary" id="exportShopExcel">Export to Excel</button>
                                    </div>  
                                    <table id="winnersTableShop" class="table table-striped table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Shop Name</th>
                                                <th>Unique Users</th>
                                                <th>Wins</th>
                                                <th>Standard Won</th>
                                                <th>Consolation Won</th>
                                                <th>Premium Won</th>
                                                <th>Premium Open</th>
                                                <th>Premium Collected </th>
                                                <th>Special Won </th>
                                                <th>Special Open</th>
                                                <th>Special Collected</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        @if(count($shop_data) > 0)
                                        <tr  class="total-row" data-total-row="true">
                                                <td>Total</td>
                                                <td>{{ $shop_totals['unique_users_count'] }}</td>
                                                <td>{{ $shop_totals['winners_count'] }}</td>
                                                <td>{{ $shop_totals['standard_prize_count'] }}</td>
                                                <td>{{ $shop_totals['consolation_prize_count'] }}</td>
                                                <td>{{ $shop_totals['premium_won_prize_count'] }}</td>
                                                <td>{{ $shop_totals['premium_open_prize_count'] }}</td>
                                                <td>{{ $shop_totals['premium_collected_prize_count'] }}</td>
                                                <td>{{ $shop_totals['special_won_prize_count'] }}</td>
                                                <td>{{ $shop_totals['special_open_prize_count'] }}</td>
                                                <td>{{ $shop_totals['special_collected_prize_count'] }}</td>
                                            </tr>

                                            <!-- Loop over shop data -->
                                            @foreach($shop_data as $value)
                                                <tr>
                                                    <td><a class="remove-text-color" href="{{ route('event.winner.index', ['campaign'=>$campaign_view,'shop_id' => $value->shop_id]) }}">{{ $value->shop_name }}</a></td>
                                                    <td><a class="remove-text-color {{ $value->unique_users_count == 0 ? 'disabled-link' : '' }}" href="{{ route('event.user.index',   ['campaign'=>$campaign_view,'shop_id' => $value->shop_id]) }}">{{ $value->unique_users_count }}</a></td>
                                                    <td><a class="remove-text-color {{ $value->winners_count == 0 ? 'disabled-link' : '' }}" href="{{ route('event.winner.index', ['campaign'=>$campaign_view,'shop_id' => $value->shop_id]+['subcampaign_id' => request()->subcampaign_id]) }}">{{ $value->winners_count }}</a></td>
                                                    <td><a class="remove-text-color {{ $value->standard_prize_count == 0 ? 'disabled-link' : '' }}" href="{{ route('event.winner.index', ['campaign'=>$campaign_view,'shop_id' => $value->shop_id, 'prize_type' => Constants::STANDARD_PRIZE]+['subcampaign_id' => request()->subcampaign_id]) }}">{{ $value->standard_prize_count }}</a></td>
                                                    <td><a class="remove-text-color {{ $value->consolation_prize_count == 0 ? 'disabled-link' : '' }}" href="{{ route('event.winner.index', ['campaign'=>$campaign_view,'shop_id' => $value->shop_id, 'prize_type' => Constants::CONSOLATION_PRIZE]+['subcampaign_id' => request()->subcampaign_id]) }}">{{ $value->consolation_prize_count }}</a></td>
                                                    <td><a class="remove-text-color {{ $value->premium_won_prize_count == 0 ? 'disabled-link' : '' }}" href="{{ route('event.winner.index', ['campaign'=>$campaign_view,'shop_id' => $value->shop_id, 'prize_type' =>Constants::PREMIUM_PRIZE, 'type'=> Constants::WON_PRIZE]+['subcampaign_id' => request()->subcampaign_id]) }}">{{ $value->premium_won_prize_count }}</a></td>
                                                    <td><a class="remove-text-color {{ $value->premium_open_prize_count == 0 ? 'disabled-link' : '' }}" href="{{ route('event.winner.index', ['campaign'=>$campaign_view,'shop_id' => $value->shop_id, 'prize_type' => Constants::PREMIUM_PRIZE ,'type'=> Constants::OPEN_PRIZE]+['subcampaign_id' => request()->subcampaign_id]) }}">{{ $value->premium_open_prize_count }}</a></td>
                                                    <td><a class="remove-text-color {{ $value->premium_collected_prize_count == 0 ? 'disabled-link' : '' }}" href="{{ route('event.winner.index', ['campaign'=>$campaign_view,'shop_id' => $value->shop_id, 'prize_type' => Constants::PREMIUM_PRIZE, 'type'=> Constants::COLLECT_PRIZE]+['subcampaign_id' => request()->subcampaign_id]) }}">{{ $value->premium_collected_prize_count }}</a></td>
                                                    <td><a class="remove-text-color {{ $value->special_open_prize_count == 0 ? 'disabled-link' : '' }}" href="{{ route('event.winner.index', ['campaign'=>$campaign_view,'shop_id' => $value->shop_id, 'prize_type' => Constants::SPECIAL_PRIZE, 'type'=> Constants::WON_PRIZE]+['subcampaign_id' => request()->subcampaign_id]) }}">{{ $value->special_won_prize_count }}</a></td>
                                                    <td><a class="remove-text-color {{ $value->special_won_prize_count == 0 ? 'disabled-link' : '' }}" href="{{ route('event.winner.index', ['campaign'=>$campaign_view,'shop_id' => $value->shop_id, 'prize_type' => Constants::SPECIAL_PRIZE, 'type'=> Constants::OPEN_PRIZE]+['subcampaign_id' => request()->subcampaign_id]) }}">{{ $value->special_open_prize_count }}</a></td>
                                                    <td><a class="remove-text-color {{ $value->special_collected_prize_count == 0 ? 'disabled-link' : '' }}" href="{{ route('event.winner.index', ['campaign'=>$campaign_view,'shop_id' => $value->shop_id, 'prize_type' => Constants::SPECIAL_PRIZE, 'type'=> Constants::COLLECT_PRIZE]+['subcampaign_id' => request()->subcampaign_id]) }}">{{ $value->special_collected_prize_count }}</a></td>
                                                </tr>
                                            @endforeach
                                        @endif
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <div class="" style="display:none;" id="stats_container">

    </div>

@endsection
@section('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>

    <script>
        const fetchReqRoute = `{{ route('stats.view', ['campaign' => request()->campaign->slug])}}`;

        function  fetch_winners_data(shopId) {
            $("#simulation_button").prop('disabled', true);
            $("#is_loading").show();
            var route = fetchReqRoute;
            if (shopId) {
                route += `?shop_id=${shopId}`;
            }
            fetch(route, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                },
            })
                .then(response => {
                    // const endTime = performance.now(); // Record end time
                    // const timeTaken = endTime - startTime; // Calculate time taken
                    // console.info(`Simulation for #store: ${storeName} | #users:${toUsers} request took ${(timeTaken / 1000).toFixed(2)} seconds`);
                    $("#is_loading").hide();
                    return response.json()
                })
                .then(data => {
                    if (data.success) {
                        const resultsContainer = document.getElementById('stats_container');
                        resultsContainer.innerHTML = data.view;
                        var dailyPrizeCounts =  data.data.dailyPrizeCounts;
                        var subcampaignPrizePercentages = data.data.subcampaignPrizePercentages;
                        var subCampaigns = data.data.dailyStats.subcampaigns;
                        var timeSeries = data.data.dailyStats.series;
                        console.info({data})
                        init(dailyPrizeCounts, subCampaigns, subcampaignPrizePercentages, timeSeries);
                    } else {
                        alert('Simulation failed.');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred.');
                });
        }
    document.addEventListener('DOMContentLoaded', function() {
        const statsCheckbox = document.getElementById('statsViewToggle');
        const statsDiv = document.getElementById('stats_container');
        const cardDiv = document.getElementById('card-div');
        // On load, show cardDiv and hide statsDiv
        if (cardDiv) cardDiv.style.display = '';
        if (statsDiv) statsDiv.style.display = 'none';

        if (statsCheckbox) {
            function updateStatsView() {
                const show = statsCheckbox.checked;
                if (statsDiv) statsDiv.style.display = show ? '' : 'none';
                if (cardDiv) cardDiv.style.display = show ? 'none' : '';

            }
            statsCheckbox.addEventListener('change', updateStatsView);
            // Set initial state
            updateStatsView();
        }
        fetch_winners_data();
    });
    </script>
    <script>
        $(document).ready(function() {
              var table =  $('#winnersTableShop').DataTable({
                order: [[1, 'desc']], // Sort by Unique Users column
                paging: true,              
                lengthChange: true,
                pageLength: 10,
                lengthMenu: [10, 20, 30, 50, 100],
                searching: true,
                ordering: true,               
            });
            $('.select2').select2();
            var urlParams = new URLSearchParams(window.location.search);
            $('#filter-form').on('submit', function(e) {
            if (!$('#exampleSelectBorder').val()) {
                $('#exampleSelectBorder').removeAttr('name');
            }
        });
            if (!urlParams.has('shop_id') && !urlParams.has('campaign_id')) {
                $('#filter-form')[0].reset(); // Reset form fields
                $('#filter-form select').val('').trigger('change');
            }

            $('#reset-form').on('click', function() {
                $('#filter-form')[0].reset();
                $('#filter-form select').val('').trigger('change');
                history.replaceState(null, null, window.location.pathname);
                location.reload();
            });
            $('#exportShopExcel').on('click', function() {
                 if (![...urlParams].length) {
                    var campaignId = $('input[name="campaign_id"]').val();
                    if (campaignId) {
                        urlParams.set('campaign_id', campaignId);
                    }
                }
                 window.location.href = "{{ route('shop.export.excel') }}" + (urlParams ? '?' + urlParams : '');
            });

        });
    </script>
    <script>
        document.getElementById('statsViewToggle').addEventListener('change', function() {
            const label = document.getElementById('statsViewLabel');
            if (this.checked) {
                label.classList.remove('btn-outline-primary');
                label.classList.add('btn-primary');
            } else {
                label.classList.remove('btn-primary');
                label.classList.add('btn-outline-primary');
            }
        });
    </script>
    <script src="{{ asset('assets/admin/js/simulation.js') }}"></script>
@endsection
