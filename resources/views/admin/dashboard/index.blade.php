@extends('admin.layout.app')
@section('content')
    @php
        use App\Models\Prize;
        use App\Utils\Constants;
    @endphp
    <div class="container-fluid">
        <div class="row justify-content-around">
            <div class="col-lg-11 col-md-11 col-sm-11">
                <div class="box-bg">
                    <div class="bg_color row">
                        <div class="col-lg-12">
                            <form id="filter-form">
                                <ul class="nav mb-4 d-flex align-items-end">
                                    <li class="nav-item col-lg-3 pb-3">
                                        <div class="row">
                                            <div class="col">
                                                <label for="exampleSelectBorder">Filter By Event</label>
                                                <select class="custom-select form-control campaign-filter" id="exampleSelectBorder" name="campaign_id">
                                                    <option value="">Select Event</option>
                                                    @foreach ($campaigns as $campaign)
                                                        <option value="{{ $campaign->id }}" {{ (request()->query('campaign_id') == $campaign->id || $campaign->id == $campaign_id) ? 'selected' : '' }}>{{ $campaign->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                    </li>
                                    <li class="nav-item col-lg-3 pb-3" style="padding-left: 0px">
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
                                    <li class="nav-item col-lg-3 pb-3" style="padding-left: 0px">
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
                                    <li class="nav-item col-lg-3 pb-3 ">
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


        <div class="row justify-content-around">
            <div class="col-lg-11 col-md-11 col-sm-11">
                <div class="row">
                    {{-- Total Active Shops --}}
                    <div class="col-lg-4 col-12">
                        <div class="small-box camp_bg_card_color">
                            <div class="inner">
                                <h3>{{ $activeShopCount }}/{{ $totalShopCount }}</h3>
                                <p>Total Active Shops</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-shop cal_del_icon icon_top_bott_p"></i>
                            </div>
                            <a href="{{ route('event.setting',['campaign'=>$campaign_slug,'is_active'=>1]) }}#select-shop-div" class="small-box-footer filter-campaigns"><i class="fas fa-arrow-circle-right"></i>
                            </a>
                        </div>
                    </div>
                    {{--Total Active Categories--}}
                    <div class="col-lg-4 col-12">
                        <div class="small-box camp_bg_card_color">
                            <div class="inner">
                                <h3>{{ $activeCategoryCount }}/{{ $totalCategoryCount }}</h3>
                                <p>Total Active Categories</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-tags cal_del_icon icon_top_bott_p"></i>
                            </div>
                            <a href="{{ route('category.index',['campaign'=>$campaign_slug,'is_active'=>1]) }}"class="small-box-footer filter-campaigns"><i class="fas fa-arrow-circle-right"></i>
                            </a>
                        </div>
                    </div>
                    {{--Total Active Prizes--}}
                    <div class="col-lg-4 col-12">
                        <div class="small-box camp_bg_card_color">
                                <div class="inner">
                                    <h3>{{ $activePrizeCount }}/{{ $totalPrizeCount }}</h3>
                                    <p>Total Active Prizes</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-trophy cal_del_icon icon_top_bott_p"></i>
                                </div>
                                <a href="{{ route('prize.index',['campaign'=>$campaign_slug,'is_active'=>1]) }}" class="small-box-footer filter-campaigns"><i class="fas fa-arrow-circle-right"></i>
                                </a>
                            </div>
                        </div>
                </div>
                <div class="row">
                    {{--Standard Active Prizes--}}
                    <div class="col-lg-4 col-12">
                        <div class="small-box camp_bg_card_color">
                            <div class="inner">
                                <h3>{{ $standardActivePrizeCount }}/{{ $standardTotalPrizeCount }}</h3>
                                <p>Standard Active Prizes</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-trophy cal_del_icon icon_top_bott_p"></i>
                            </div>
                             <a href="{{ route('prize.index',['campaign'=>$campaign_slug,'is_active'=>1,'prize_type'=>Prize::STANDARD_PRIZE]) }}" class="small-box-footer filter-campaigns"><i class="fas fa-arrow-circle-right"></i>
                            </a>
                        </div>
                    </div>
                    {{--Premium Active Prizes--}}
                     <div class="col-lg-4 col-12">
                        <div class="small-box camp_bg_card_color">
                            <div class="inner">
                                <h3>{{ $premiumActivePrizeCount }}/{{ $premiumTotalPrizeCount }}</h3>
                                <p>Premium Active Prizes</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-gem cal_del_icon icon_top_bott_p"></i>
                            </div>
                             <a href="{{ route('prize.index',['campaign'=>$campaign_slug,'is_active'=>1,'prize_type'=>Prize::PREMIUM_PRIZE]) }}" class="small-box-footer filter-campaigns"><i class="fas fa-arrow-circle-right"></i>
                            </a>
                        </div>
                    </div>
                    {{--Special Active Prizes--}}
                     <div class="col-lg-4 col-12">
                        <div class="small-box camp_bg_card_color">
                            <div class="inner">
                                <h3>{{ $specialActivePrizeCount }}/{{ $specialActivePrizeCount }}</h3>
                                <p>Special Active Prizes</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-gem cal_del_icon icon_top_bott_p"></i>
                            </div>
                             <a href="{{ route('prize.index',['campaign'=>$campaign_slug,'is_active'=>1,'prize_type'=>Prize::SPECIAL_PRIZE]) }}" class="small-box-footer filter-campaigns"><i class="fas fa-arrow-circle-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <div class="row">
                    {{--Total Active Campaigns--}}
                    <div class="col-lg-4 col-12">
                        <div class="small-box camp_bg_card_color">
                            <div class="inner">
                                <h3>{{ $activesubCampaignCount }}/{{ $totalsubCampaignCount }}</h3>
                                <p> Total Active Campaigns</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-bullhorn cal_del_icon icon_top_bott_p"></i>
                            </div>
                            <a href="{{  route('campaign.index',['campaign'=>$campaign_slug,'is_active'=>1]) }}" class="small-box-footer filter-campaigns"><i class="fas fa-arrow-circle-right"></i>
                            </a>
                        </div>
                    </div>
                    {{--Total Unique Users--}}
                    <div class="col-lg-4 col-12">
                        <div class="small-box camp_bg_card_color">
                            <div class="inner">
                                <h3>{{ $usersCount }}</h3>
                                <p>Total Unique Users</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-users cal_del_icon icon_top_bott_p"></i>
                            </div>
                             <a href="{{  route('event.user.index',['campaign'=>$campaign_slug,'shop_id'=>request()->shop_id]) }}" class="small-box-footer filter-campaigns"><i class="fas fa-arrow-circle-right"></i>
                            </a>
                        </div>
                    </div>
                    {{-- Total Wins--}}
                     <div class="col-lg-4 col-12">
                        <div class="small-box camp_bg_card_color">
                            <div class="inner">
                                <h3>{{ $winnersCount }}</h3>
                                <p>Total Wins</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-award cal_del_icon icon_top_bott_p"></i>
                            </div>
                             <a href="{{  route('event.winner.index',['campaign'=>$campaign_slug] + array_merge(request()->query())) }}"  class="small-box-footer filter-campaigns"><i class="fas fa-arrow-circle-right"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="row ">
                    {{-- Total Special Won Prizes--}}
                    <div class="col-lg-4 col-12">
                        <div class="small-box camp_bg_card_color">
                            <div class="inner">
                                <h3>{{ $specialPrizeCount }}/{{$winnersCount}}</h3>
                                <p>Total Special Won Prizes</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-trophy cal_del_icon icon_top_bott_p"></i>
                            </div>
                            <a href="{{ route('event.winner.index',['campaign' => $campaign_slug] + array_merge(['prize_type'=>Constants::SPECIAL_PRIZE,'type'=>Constants::WON_PRIZE], request()->query())) }}"
                               class="small-box-footer"><i class="fas fa-arrow-circle-right"></i>
                            </a>
                        </div>
                    </div>
                    {{--Total Special Open Prizes--}}
                    <div class="col-lg-4 col-12">
                        <div class="small-box camp_bg_card_color">
                            <div class="inner">
                                <h3>{{ $specialWonPrizeCount }}/{{$specialPrizeCount}}</h3>
                                <p> Total Special Open Prizes</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-trophy cal_del_icon icon_top_bott_p"></i>
                            </div>
                            <a href="{{ route('event.winner.index',['campaign' => $campaign_slug] + array_merge(['prize_type'=>Constants::SPECIAL_PRIZE,'type'=>Constants::OPEN_PRIZE],request()->query())) }}"
                               class="small-box-footer"><i class="fas fa-arrow-circle-right"></i>
                            </a>
                        </div>
                    </div>
                    {{--Total Special Collected Prizes--}}
                    <div class="col-lg-4 col-12">
                        <div class="small-box camp_bg_card_color">
                            <div class="inner">
                                <h3>{{ $specialCollectedPrizeCount }}/{{$specialPrizeCount}}</h3>
                                <p>Total Special Collected Prizes</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-trophy cal_del_icon icon_top_bott_p"></i>
                            </div>
                            <a href="{{ route('event.winner.index', ['campaign' => $campaign_slug, 'prize_type' => Constants::SPECIAL_PRIZE,'type'=>Constants::COLLECT_PRIZE] + request()->query()) }}" class="small-box-footer">
                                <i class="fas fa-arrow-circle-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <div class="row ">

                     {{-- Total Premium Won Prizes--}}
                        <div class="col-lg-4 col-12">
                            <div class="small-box camp_bg_card_color">
                                <div class="inner">
                                    <h3>{{ $premiumPrizeCount }}/{{ $winnersCount}}</h3>
                                    <p>Total Premium Won Prizes</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-trophy cal_del_icon icon_top_bott_p"></i>
                                </div>
                                <a href="{{ route('event.winner.index',['campaign' => $campaign_slug]+array_merge(['prize_type'=>Constants::PREMIUM_PRIZE,'type'=>Constants::WON_PRIZE],request()->query())) }}"
                                    class="small-box-footer"><i class="fas fa-arrow-circle-right"></i>
                                </a>
                            </div>
                        </div>
                     {{--Total Premium Open Prizes--}}
                        <div class="col-lg-4 col-12">
                            <div class="small-box camp_bg_card_color">
                                <div class="inner">
                                    <h3>{{ $premiumWonPrizeCount }}/{{$premiumPrizeCount}}</h3>
                                    <p> Total Premium Open Prizes</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-trophy cal_del_icon icon_top_bott_p"></i>
                                </div>
                                <a href="{{ route('event.winner.index',['campaign' => $campaign_slug]+array_merge(['prize_type'=>Constants::PREMIUM_PRIZE,'type'=>Constants::OPEN_PRIZE],request()->query())) }}"
                                    class="small-box-footer"><i class="fas fa-arrow-circle-right"></i>
                                </a>
                            </div>
                        </div>
                     {{-- Total Premium Collected Prizes--}}
                     <div class="col-lg-4 col-12">
                         <div class="small-box camp_bg_card_color">
                             <div class="inner">
                                 <h3>{{ $premiumCollectedPrizeCount }}/{{$premiumPrizeCount}}</h3>
                                 <p>Total Premium Collected Prizes</p>
                             </div>
                             <div class="icon">
                                 <i class="fas fa-trophy cal_del_icon icon_top_bott_p"></i>
                             </div>
                             <a href="{{ route('event.winner.index', ['campaign' => $campaign_slug] + array_merge(['prize_type' => Constants::PREMIUM_PRIZE,'type'=>Constants::COLLECT_PRIZE],request()->query())) }}" class="small-box-footer">
                                 <i class="fas fa-arrow-circle-right"></i>
                             </a>
                         </div>
                     </div>
                    </div>
                    <div class="row ">
                        {{--Total Standard Won Prizes--}}
                        <div class="col-lg-4 col-12">
                            <div class="small-box camp_bg_card_color">
                                <div class="inner">
                                    <h3>{{ $standardPrizeCount }}/{{ $winnersCount}}</h3>
                                    <p>Total Standard Won Prizes</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-trophy cal_del_icon icon_top_bott_p"></i>
                                </div>
                                <a href="{{ route('event.winner.index',   ['campaign' => $campaign_slug]+array_merge(['prize_type' => Constants::STANDARD_PRIZE], request()->query()))}}"
                                   class="small-box-footer"><i class="fas fa-arrow-circle-right"></i>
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
                                <a href="{{ route('event.winner.index',   ['campaign' => $campaign_slug]+array_merge(['prize_type' => Constants::CONSOLATION_PRIZE], request()->query()))}}"
                                   class="small-box-footer"><i class="fas fa-arrow-circle-right"></i>
                                </a>
                            </div>
                        </div>

                    </div>
            </div>
        </div>
    </div>
@endsection
@section('scripts')
    <script>
        var campaignIdDefault = "{{ $campaign_id }}";
        console.log(campaignIdDefault);
        $(document).ready(function() {
            $('.select2').select2();

            var urlParams = new URLSearchParams(window.location.search);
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

            // The filter form submits and reloads the page, so both card-div and stats-div (and all chart data) are updated server-side.
            $('#filter-form').on('submit', function(event) {
                var shopId = $('select[name="shop_id"]').val();
                var campaignId = $('select[name="campaign_id"]').val();
                var subcampaignIds = $('select[name="subcampaign_id[]"]').val();

                var queryString = '?';
                if (campaignId) queryString += 'campaign_id=' + encodeURIComponent(campaignId) + '&';
                if (subcampaignIds && subcampaignIds.length > 0) {
                    subcampaignIds.forEach(id => {
                        queryString += 'subcampaign_id[]=' + encodeURIComponent(id) + '&';
                    });
                }
                if (shopId) queryString += 'shop_id=' + encodeURIComponent(shopId) + '&';
                queryString = queryString.slice(0, -1);
                window.location.search = queryString;
                event.preventDefault();
            });

            // On page load, set campaign select value correctly
            var campaignId = new URL(window.location.href).searchParams.get('campaign_id');
            if (campaignId) {
                $('#exampleSelectBorder').val(campaignId).trigger('change.select2');
            } else if (campaignIdDefault) {
                $('#exampleSelectBorder').val(campaignIdDefault).trigger('change.select2');
            }

            // On campaign select change, update only campaign_id in URL and reload
            $('#exampleSelectBorder').on('change', function() {
                let selected = $(this).val();
                let url = new URL(window.location.href);
                url.searchParams.set('campaign_id', selected ? selected : '');
                window.location.href = url.toString();
            });
        });
    </script>
@endsection

