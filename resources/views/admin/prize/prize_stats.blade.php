@extends('admin.layout.app')
@section('content')
    @php
        $campaign_view = request()->campaign->slug ?? null;
        $campaign_view_id = request()->campaign->id ?? null;
        use App\Utils\Constants;
        use Illuminate\Support\Facades\Auth;
        $prize_type = request()->query('prize_type') ?? Constants::ALL_PRIZE ;
        $realRows = collect($prize_stats)->filter(fn($row) => isset($row->prize_name));
        $totalRow = collect($prize_stats)->firstWhere('prize_name', null); // no prize_name = total row
        $hasData = $realRows->count() > 0;
    @endphp
     @if ($campaign_view)
        <div class="content-header" style="margin-top:-20px;">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-left">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}">Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('event.index') }}">{{ request()->campaign->name }}</a></li>
                            <li class="breadcrumb-item"><a href="">Prize-Stats</a></li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    @endif
    <div class="container-fluid">
        <div class="row justify-content-around">
            <div class="col-lg-11 col-md-11 col-sm-11 px-0">
                <div class="box-bg">
                    <div class="bg_color row">
                        <div class="col-lg-12 ">
                            <form id="filter-form">
                                <ul class="nav mb-4 d-flex align-items-end">
                                    @if($campaign_view_id)
                                        <input type="hidden" name="campaign_id" id="campaignIdShow" value="{{ $campaign_view_id }}">
                                    @endif
                                    {{-- <li class="nav-item col-lg-3 pb-3"
                                        style="padding-left: 0px">
                                        <div class="row">
                                            <div class="col">
                                                <label for="exampleSelectBorder">Filter By Campaign</label>
                                                <select class="custom-select form-control select2 campaign-filter"
                                                    id="exampleSelectBorder" name="campaign_id">
                                                    <option value="">Select Campaign</option>
                                                    @if(count($sub_campaigns) > 0)
                                                        @foreach ($sub_campaigns as $value)
                                                            <option
                                                                {{ request()->query('campaign_id') == $value->id ? 'selected' : '' }}
                                                                value="{{ $value->id }}"
                                                                {{ $value->id == $campaign_id ? 'selected' : '' }}>
                                                                {{ $value->name }}</option>
                                                        @endforeach
                                                    @endif
                                                </select>
                                            </div>
                                        </div>
                                    </li> --}}
                                    <li class="nav-item col-lg-3 col-md-3 col-sm-12 pb-3" style="">
                                        <div class="row">
                                            <div class="col">
                                                <label for="exampleSelectBorder1">Filter By Shop</label>
                                                <select class="custom-select form-control select2 shop-filter" id="exampleSelectBorder1"
                                                    name="shop_id">
                                                    <option value="">Select Shop</option>
                                                    @if(count($shops) > 0)
                                                        @foreach ($shops as $value)
                                                            <option {{ request()->query('shop_id') == $value->id ? 'selected' : '' }}
                                                                value="{{ $value->id }}">{{ $value->name }}
                                                            </option>
                                                        @endforeach
                                                    @endif
                                                </select>
                                            </div>
                                        </div>
                                    </li>

                                    <li class="nav-item col-lg-3 col-md-3 col-sm-12 pb-3" style="">
                                        <div class="row">
                                            <div class="col">
                                                <label for="exampleSelectBorder2">Filter By Category</label>
                                                <select class="custom-select form-control select2 shop-filter" id="exampleSelectBorder2"
                                                    name="category_id">
                                                    <option value="">Select Category</option>
                                                    @if(count($categories) > 0)
                                                        @foreach ($categories as $value)
                                                            <option {{ request()->query('category_id') == $value->id ? 'selected' : '' }}
                                                                value="{{ $value->id }}">{{ $value->name }}
                                                            </option>
                                                        @endforeach
                                                    @endif
                                                </select>
                                            </div>
                                        </div>
                                    </li>
                                    <li class="nav-item col-lg-3 col-md-3 col-sm-12 pb-3" style="">
                                        <div class="row">
                                            <div class="col">
                                                <label for="exampleSelectBorder3">Filter By Campaign</label>
                                                <select class="custom-select form-control select2 shop-filter" id="exampleSelectBorder3"
                                                    name="sub_campaign_id">
                                                    <option value="">Select Campaign</option>
                                                    @if(count($sub_campaigns) > 0)
                                                        @foreach ($sub_campaigns as $value)
                                                            <option {{ request()->query('sub_campaign_id') == $value->id ? 'selected' : '' }}
                                                                value="{{ $value->id }}">{{ $value->title }}
                                                            </option>
                                                        @endforeach
                                                    @endif
                                                </select>
                                            </div>
                                        </div>
                                    </li>
                                    <li class="nav-item col-lg-3 col-md-3 col-sm-12 pb-3">
                                        <button type="submit" class="btn btn_submit btn-primary">Submit</button>
                                        <button type="reset" id="reset-form"
                                        class="btn btn_submit btn-secondary mx-2">Reset</button>
                                    </li>
                                </ul>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="container-fluid">
        <div class="row justify-content-around">
        <div class="col-sm-11 col-md-11 col-lg-11 px-0">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Prize-Stats</h3><br><br>
                    <div class="row ">
                        <div class="col-sm-3 col-md-3 col-lg-3">
                            <a href="{{ route('prize-stats.detailed.export.excel',['campaign_id' => $campaign_view_id]) }}" class="btn btn-secondary text-start detailed-export" id="exportDetailedReport">Detailed Exporting</a>
                        </div>
                        <div class="col-sm-9 col-md-9 col-lg-9 nav justify-content-end"> 
                            <form method="GET" action="">
                                <ul class="nav"> 
                                    <li class="nav-item">
                                        <button type="button"
                                            class="btn btn-outline-secondary nav-link filter-data {{ request()->query('prize_type') == Constants::ALL_PRIZE || request()->query('prize_type') == '' ? 'active' : '' }}"
                                            data-parameter="{{Constants::ALL_PRIZE}}">All Prizes</button>
                                    </li>
                                    <li class="nav-item mx-1">
                                        <button type="button"
                                            class="btn btn-outline-secondary nav-link filter-data {{ request()->query('prize_type') == Constants::PREMIUM_PRIZE ? 'active' : '' }}"
                                            data-parameter="{{Constants::PREMIUM_PRIZE}}">Premium Prizes</button>
                                    </li>
                                    <li class="nav-item mx-1">
                                        <button type="button"
                                            class="btn btn-outline-secondary nav-link filter-data {{ request()->query('prize_type') == Constants::SPECIAL_PRIZE ? 'active' : '' }}"
                                            data-parameter="{{Constants::SPECIAL_PRIZE}}">Special Prizes</button>
                                    </li>
                                    <li class="nav-item mx-1">
                                        <button type="button"
                                            class="btn btn-outline-secondary nav-link filter-data {{ request()->query('prize_type') == Constants::STANDARD_PRIZE ? 'active' : '' }}"
                                            data-parameter="{{Constants::STANDARD_PRIZE}}">Standard Prizes</button>
                                    </li>
                                </ul>
                            </form>
                            
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="col-lg-12 col-md-12">
                        <div class="box-bg export-table ">
                            <div class="row">
                                <div class="col-lg-12 p-0">
                                    <div class="table-responsive"> 
                                    @if($hasData)
                                        <div class="d-flex justify-content-end mb-2">
                                            <button class="btn btn-secondary export-btn" id="exportPrizeStatsExcel">Stats Export</button>
                                        </div>
                                            <table id="winnersTable2" class="table table-striped table-bordered sortable">
                                                <thead>
                                                    <tr>
                                                        <th class="hide-data">Shop</th>
                                                        <th class="hide-data">Category</th>
                                                        <th class="hide-data">Campaign</th>
                                                        <th class="hide-data">Prize Type</th>
                                                        <th>Prize Name</th>
                                                        @if ($prize_type == Constants::STANDARD_PRIZE)
                                                            <th>Priority</th>
                                                        @endif
                                                        <th>Ean/Unique Code</th>
                                                        @if ($prize_type == Constants::PREMIUM_PRIZE  || $prize_type == Constants::SPECIAL_PRIZE)
                                                            <th>Max Available</th>
                                                        @endif
                                                        <th>Total distributed</th>
                                                           @if ($prize_type == Constants::PREMIUM_PRIZE || $prize_type == Constants::SPECIAL_PRIZE)
                                                            <th>% Distributed vs. max.</th>
                                                        @endif
                                                        <th>Open</th>
                                                        <th>Open %</th>
                                                        @if ($prize_type != Constants::STANDARD_PRIZE)
                                                            <th>Collected</th>
                                                            <th>Collected %</th>
                                                        @endif
                                                        <th>Expired</th>
                                                        <th>Cost</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    {{-- Total row at top --}}
                                                    @if($totalRow)
                                                        <tr class="total-row">
                                                            <td class="hide-data">{{ optional($shops->firstWhere('id', request()->query('shop_id')))->name ?? 'All' }}</td>
                                                            <td class="hide-data">{{ optional($categories->firstWhere('id', request()->query('category_id')))->name ?? 'All' }}</td>
                                                            <td class="hide-data">{{ optional($sub_campaigns->firstWhere('id', request()->query('sub_campaign_id')))->title ?? 'All' }}</td>
                                                            <td class="hide-data">{{ ucfirst($prize_type) ?? 'All' }}</td>
                                                            <td>Total</td>
                                                            @if ($prize_type == Constants::STANDARD_PRIZE)
                                                                <td>{{ $totalRow->priority ?? 0 }}</td>
                                                            @endif
                                                            <td>{{ $prize_type == Constants::STANDARD_PRIZE ? 'Ean Code ': '' }}</td>
                                                            @if ($prize_type == Constants::PREMIUM_PRIZE || $prize_type == Constants::SPECIAL_PRIZE)
                                                                <td>{{ $totalRow->max_available }}</td>
                                                            @endif
                                                            <td>{{ $totalRow->total_wins }}</td>
                                                            @if ($prize_type == Constants::PREMIUM_PRIZE || $prize_type == Constants::SPECIAL_PRIZE)
                                                                <td>{{ $totalRow->percent_distributed_vs_max != 0 ? number_format($totalRow->percent_distributed_vs_max * 100, 2) . '%' : '' }}</td>
                                                            @endif
                                                            <td>{{ $totalRow->open_count }}</td>
                                                            <td>{{ $totalRow->open_percent != 0 ? number_format($totalRow->open_percent * 100, 2) . '%' : '0' }}</td>
                                                            @if ($prize_type != Constants::STANDARD_PRIZE)
                                                                <td>{{ $totalRow->redeemed_count }}</td>
                                                                <td>{{ $totalRow->redeemed_percent != 0 ? number_format($totalRow->redeemed_percent * 100, 2) . '%' : '0' }}</td>
                                                            @endif
                                                            <td>{{ $totalRow->expired_count }}</td>
                                                            <td>€{{ $totalRow->cost }}</td>
                                                        </tr>
                                                    @endif

                                                    {{-- Regular rows --}}
                                                    @foreach ($realRows as $value)
                                                        <tr>
                                                            <td class="hide-data">{{ optional($shops->firstWhere('id', request()->query('shop_id')))->name ?? 'All' }}</td>
                                                            <td class="hide-data">{{ optional($categories->firstWhere('id', request()->query('category_id')))->name ?? 'All' }}</td>
                                                            <td class="hide-data">{{ optional($sub_campaigns->firstWhere('id', request()->query('sub_campaign_id')))->title ?? 'All' }}</td>
                                                            <td class="hide-data">{{ ucfirst($value->prize_type) }}</td>
                                                            <td>
                                                                <a class="disabled-link-stats" href="{{ route('prize.edit', ['campaign' => $campaign_view, 'id' => $value->prize_id]) }}">
                                                                    {{ $value->prize_name }}
                                                                </a>
                                                            </td>
                                                            @if ($prize_type == Constants::STANDARD_PRIZE)
                                                                <td>{{ $value->priority }}</td>
                                                            @endif
                                                            <td>{{ $value->prize_type == Constants::STANDARD_PRIZE ||  ( $value->prize_type == Constants::PREMIUM_PRIZE && $value->premium_prize_type == Constants::PREMIUM_PRIZE_TYPE_EAN_CODE) ? $value->ean_code : 'Unique Code' }}</td>
                                                            @if ($prize_type == Constants::PREMIUM_PRIZE || $prize_type == Constants::SPECIAL_PRIZE)
                                                                <td>{{ $value->max_available }}</td>
                                                            @endif
                                                            <td>{{ $value->total_wins }}</td>
                                                            @if ($prize_type == Constants::PREMIUM_PRIZE || $prize_type == Constants::SPECIAL_PRIZE)
                                                                <td>{{ $value->percent_distributed_vs_max != 0 ? number_format($value->percent_distributed_vs_max * 100, 2) . '%' : '' }}</td>
                                                            @endif
                                                            <td>{{ $value->open_count }}</td>
                                                            <td>{{ $value->open_percent != 0 ? number_format($value->open_percent * 100, 2) . '%' : '0' }}</td>                                
                                                            @if ($prize_type != Constants::STANDARD_PRIZE)
                                                                <td>{{ $value->redeemed_count }}</td>
                                                                <td>{{ $value->redeemed_percent != 0 ? number_format($value->redeemed_percent * 100, 2) . '%' : '0' }}</td>
                                                            @endif
                                                            <td>{{ $value->expired_count }}</td>
                                                            <td>€{{ $value->cost }}</td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        @else
                                            <div class="text-center">No Data Found</div>
                                        @endif 
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </div>
    </div>
@endsection
@section('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script>
    function getFilterText(selector) {
        let text = $(selector + ' option:selected').map(function() {
            return $(this).text().trim();
        }).get().join(', ');

        // If it contains "select" anywhere (case insensitive), replace with All
        if (/select/i.test(text) || !text) {
            text = 'All';
        }
        return text;
    }

        $(document).ready(function() {
            var table = $('#winnersTable2').DataTable({
                order: [[1, 'desc']], // Sort by Unique Users column
                paging: true,              
                lengthChange: true,
                pageLength: 10,
                lengthMenu: [10, 20, 30, 50, 100],
                searching: true,
                ordering: true,      
            });
            var urlParams = new URLSearchParams(window.location.search);
            urlParams.get('prize_type'); // this will be null if not present

            if (!urlParams.has('shop_id') && !urlParams.has('category_id') && !urlParams.has('campaign_id') && !urlParams.has('sub_campaign_id')) {
                $('#filter-form')[0].reset(); // Reset form fields
                $('#filter-form select').val('').trigger('change');
            }

            $('#reset-form').on('click', function() {
                $('#filter-form')[0].reset();
                $('#filter-form select').val('').trigger('change');

                history.replaceState(null, null, window.location.pathname);
                location.reload();
            });

        
            $('#filter-form').on('submit', function(event) {
                var shopId = $('select[name="shop_id"]').val();
                var categoryId = $('select[name="category_id"]').val();
                var campaignId = $('select[name="campaign_id"]').val();
                var subCampaignId = $('select[name="sub_campaign_id"]').val();

                var urlParams = new URLSearchParams(window.location.search);
                urlParams.delete('shop_id');
                urlParams.delete('category_id');
                urlParams.delete('campaign_id');
                urlParams.delete('sub_campaign_id');
                if (shopId) urlParams.set('shop_id', shopId);
                if (categoryId) urlParams.set('category_id', categoryId);
                if (campaignId) urlParams.set('campaign_id', campaignId);
                if (subCampaignId) urlParams.set('sub_campaign_id', subCampaignId);
                window.location.search = urlParams.toString();
                event.preventDefault();
            });

            $('#exportPrizeStatsExcel').on('click', function() {
                var urlExportParams = new URLSearchParams(window.location.search);
                    var campaignId = $('#campaignIdShow').val();
                    if (campaignId) {
                        urlExportParams.set('campaign_id', campaignId);
                    }
                window.location.href = "{{ route('prize-stats.export.excel') }}" + (urlExportParams ? '?' + urlExportParams : '');
            });

            // Prize type filter buttons
            $('.filter-data').on('click', function () {
                const clickedPrizeType = $(this).data('parameter').toString();
                const urlParams = new URLSearchParams(window.location.search);
                const currentPrizeType = urlParams.get('prize_type');

                // If clicked again on the same active prize_type, remove it (toggle off)
                if (currentPrizeType === clickedPrizeType) {
                    urlParams.delete('prize_type');
                } else {
                    urlParams.set('prize_type', clickedPrizeType);
                }

                window.location.search = urlParams.toString();
            });
        });
    </script>
@endsection