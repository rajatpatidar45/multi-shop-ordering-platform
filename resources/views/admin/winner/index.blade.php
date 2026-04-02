@extends('admin.layout.app')
@section('content')
    @php
        use App\Utils\Constants;
        use App\Models\Prize;
        use Illuminate\Support\Facades\Auth;
        $user_type = Auth::user()->user_type ?? null;
        $campaign = request()->campaign->slug ?? null;
        $campaign_view_id = request()->campaign->id ?? null;
        $mask_email = config('services.mask_email', true);
        $show_unmask_email = $mask_email && $user_type == Constants::USER_TYPE_SUPER_ADMIN;
    @endphp
    @if ($campaign)
        <div class="content-header" style="margin-top:-20px;">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-left">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}">Home</a></li>
                            <li class="breadcrumb-item"><a
                                    href="{{ route('event.index') }}">{{ request()->campaign->name }}</a></li>
                            <li class="breadcrumb-item"><a href="">Wins</a></li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    @endif
    <div class="row justify-content-around">
    <div class="col-lg-11 col-md-11" style="margin-bottom: 20px;">
        <div class=" box-bg">
            <div class="bg_color row">
                <div class="col-lg-12 p-0">
                    <form id="filter-form">
                        <ul class="nav mb-4 d-flex align-items-end">
                           
                            <li class="nav-item col-lg-4 pb-3 {{ $campaign !='' ? 'd-none' : 'd-block' }}">
                                <div class="row">
                                    <div class="col">
                                        <label for="exampleSelectBorder">Filter By Event</label>
                                        <select class="custom-select form-control select2 campaign-filter" id="exampleSelectBorder"
                                            name="campaign_id">
                                            <option value="">Select Event</option>
                                            @foreach ($campaigns as $campaign)
                                                <option {{ request()->query('campaign_id') == $campaign->id ? 'selected' : '' }}
                                                    value="{{ $campaign->id }}" {{ $campaign->id == $campaign_view_id ? 'selected':'' }}>{{ $campaign->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </li>
                
                            <li class="nav-item col-lg-4 pb-3" style="">
                                <div class="row">
                                    <div class="col">
                                        <label for="exampleSelectBorder">Filter By Shop</label>
                                        <select class="custom-select form-control  shop-filter" id="exampleSelectBorder"
                                            name="shop_id">
                                            <option value="">Select Shop</option>
                                            @foreach ($shops as $shop)
                                                <option {{ request()->query('shop_id') == $shop->id ? 'selected' : '' }}
                                                    value="{{ $shop->id }}">{{ $shop->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </li>
                           
                            <li class="nav-item col-lg-4 pb-3" style="">
                                <div class="row">
                                    <div class="col">
                                        <label for="exampleSelectBorder">Filter By Category</label>
                                        <select class="custom-select form-control  category-filter" id="exampleSelectBorder"
                                            name="category_id">
                                            <option value="">Select Category</option>
                                            @foreach ($categories as $category)
                                                <option {{ request()->query('category_id') == $category->id ? 'selected' : '' }}
                                                    value="{{ $category->id }}">{{ $category->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </li>
                
                            <li class="nav-item col-lg-4 pb-3" id="showPrizeFilter">
                                <div class="row">
                                    <div class="col-12 col-sm-12 mobile-padd">
                                        <label for="exampleSelectBorder">Filter By Prize</label>
                                        <select class="custom-select form-control prize-filter" id="exampleSelectBorder"
                                            name="prize_id">
                                            <option value="">All</option>
                                            @foreach ($prizes as $prize)
                                                <option @if (request()->query('prize_id') == $prize->id) selected @endif value="{{ $prize->id }}">
                                                    {{ $prize->title }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </li>

                             <li class="nav-item col-lg-4 pb-3"  id="showPrizeCategoryFilter">
                                <div class="row">
                                    <div class="col-12 col-sm-12 mobile-padd">
                                        <label for="exampleSelectBorder3">Filter By Prize Category</label>
                                        <select class="custom-select form-control  prize-category-filter" id="exampleSelectBorder3"
                                            name="prize_type">
                                            <option value="">Choose Prize Category Type</option>
                                            <option value="{{ Constants::STANDARD_PRIZE }}"  {{ request()->query('prize_type') == Constants::STANDARD_PRIZE ? 'selected' : '' }}> Standard</option>
                                            <option value="{{ Constants::PREMIUM_PRIZE }}"  {{ request()->query('prize_type') == Constants::PREMIUM_PRIZE ? 'selected' : '' }}> Premium</option>
                                            <option value="{{ Constants::SPECIAL_PRIZE }}"  {{ request()->query('prize_type') == Constants::SPECIAL_PRIZE ? 'selected' : '' }}> Special</option>
                                            <option value="{{ Constants::CONSOLATION_PRIZE }}"  {{ request()->query('prize_type') == Constants::CONSOLATION_PRIZE ? 'selected' : '' }}> Consolation</option>
                                        </select>
                                    </div>
                                </div>
                            </li>

                            <li class="nav-item col-lg-4 pb-3" style="display:none;" id="showPrizeTypeFilter">
                                <div class="row">
                                    <div class="col-12 col-sm-12 mobile-padd">
                                        <label for="exampleSelectBorder3">Filter By Prize Type</label>
                                        <select class="custom-select form-control  prize-filter" id="exampleSelectBorder3"
                                            name="type">
                                            <option value="">Choose Prize Type</option>
                                            <option value="{{ Constants::WON_PRIZE }}"  {{ request()->query('type') == Constants::WON_PRIZE ? 'selected' : '' }}>Won Prizes</option>
                                            <option value="{{  Constants::OPEN_PRIZE }}" {{ request()->query('type') == Constants::OPEN_PRIZE ? 'selected' : '' }}>Open Prizes</option>
                                            <option value="{{ Constants::COLLECT_PRIZE }}"  {{ request()->query('type') == Constants::COLLECT_PRIZE ? 'selected' : '' }}> Collect Prizes</option>
                                        </select>
                                    </div>
                                </div>
                            </li>
                
                            {{-- <li class="nav-item col-lg-4 pb-3" style="">
                                <div class="row">
                                    <div class="col-12 col-sm-12 mobile-padd">
                                        <label for="exampleSelectBorder">Filter By Period</label>
                                        <select class="custom-select form-control select2 time-period-filter" id="exampleSelectBorder"
                                            name="duration">
                                            <option value="">All</option>
                                            <option value="hours" {{ request()->query('duration') == 'hours' ? 'selected' : '' }}>Last
                                                24
                                                Hour
                                            </option>
                                            <option @if (request()->query('duration') == 'week') selected @endif value="week">Last 7 Day
                                            </option>
                                            <option {{ request()->query('duration') == 'month' ? 'selected' : '' }} value="month">Last
                                                Month
                                            </option>
                                        </select>
                                    </div>
                                </div>
                            </li> --}}
                                <li class="nav-item col-lg-4 pb-3">
                                    <div class="row">
                                        <div class="col">
                                            <label for="exampleSelectBorder4">Filter By Campaign</label>
                                            <select class="custom-select form-control select2 subcampaign-equired select-subcampaign" id="exampleSelectBorder4"
                                                    multiple="multiple" data-placeholder="Select Campaign" style="width: 100%;"
                                                    name="subcampaign_id[]">
                                                @foreach ($sub_campaign as $value)
                                                    <option 
                                                       value="{{ $value->id }}"  
                                                        {{ collect(request('subcampaign_id'))->map(fn($id) => (int)$id)->contains((int) $value->id) ? 'selected' : '' }}>
                                                        {{ $value->title }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </li>
                
                            <li class="nav-item col-4 pb-3">
                                <button type="submit" class="btn btn-primary">Submit</button>
                                <button type="reset" id="reset-form" class="btn btn-secondary mx-2">Reset</button>
                            </li>
                        </ul>
                    </form>
                </div>
            </div>
        </div>
    </div>
    </div>

    <div class="container-fluid">
        <div class="row justify-content-around">
        <div class="col-sm-11 col-md-11 col-lg-11 px-0">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center flex-grow-1">
                        <h3 class="card-title">({{ $winner_count > 0 ? $winner_count : 0 }}) Wins</h3>
                    </div>
                    @if($winner_count > 0 && $user_type == Constants::USER_TYPE_SUPER_ADMIN)
                        <div class="card-tools">
                            <div class="btn-wrapper">
                                <button class="btn btn-secondary" id="exportWinnerBtn">Export to
                                    Excel
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
                <div class="card-body">

                    <div class="col-lg-12 col-md-12">
                        <div class=" box-bg">
                            <div class=" row">
                                <div class="col-lg-12 p-0">
                                    <div class="table-responsive overflow-x-scroll">
                                        <table id="registerUsersTable" class="table table-striped table-bordered">
                                            <thead>
                                                <tr>
                                                    <th>#</th>
                                                    <th>Name</th>
                                                    <th>Email</th>
                                                    <th>Shop</th>
                                                    <th>Event</th>
                                                    <th>Campaign</th>
                                                    <th>Category</th>
                                                    <th>Prize</th>
                                                    <th>Type</th>
                                                    <th>Ean/Unique Code</th>
                                                    <th>Cost</th>
                                                    <th>Image</th>
                                                    <th>Prize Mail Image</th>
                                                    <th>Barocde Mail Image</th>
                                                    <th>Won At</th>
                                                    <th>Collected At</th>
                                                    <th>Collect Status</th>
                                                    <th>Expired At</th>
                                                    <th>Expire Status</th>
                
                                                </tr>
                                            </thead>
                                            <tbody>
                                            </tbody>
                                        </table>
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

    
    </div>
@endsection
@section('scripts')
    <script>
         $(document).ready(function() {

        $('#filter-form').on('submit', function(e) {
            e.preventDefault();
            // Remove empty fields from the form before submitting
            $(this).find('input, select').each(function() {
                if (!$(this).val()) {
                    $(this).prop('disabled', true);
                }
            });
            this.submit();
        });
            
         $('.select2').select2();
        const standardPrize = @json(Constants::STANDARD_PRIZE);
        const premiumPrizeTypeUniqueCode = @json(Prize::PREMIUM_PRIZE_TYPE_UNIQUE_CODE);
        //  remove the empty field from the url


        //  when prize category type is preium then show prize type otherise hide it
        function togglePrizeTypeFilter(prize_type_value) {
            if (prize_type_value !== standardPrize) {
                $('#showPrizeTypeFilter').show();
            } else {
                $('#showPrizeTypeFilter').hide();
                 const url = new URL(window.location.href);
                url.searchParams.delete('type');
                window.history.replaceState({}, document.title, url.toString());
            }
        }


        // when prize category type filter is preium selected then show prize type otherise hide it
        $('.prize-category-filter').on('change', function () {
            const selected = $(this).val();
            togglePrizeTypeFilter(selected);
        });

        // var assetUrl = "{{ asset('/storage') }}"; // Blade generates the full URL for 'storage' directory
        var placeholderUrl ="{{ asset('/assets/images/image_placeholder.png') }}"; // Full URL for the placeholder image

        $(document).ready(function() {
            const initialCampaignId = "{{ $campaign_view_id }}";
        //code for reset form (for reset form's input values, selected values etc)
        $('#reset-form').on('click', function() {
        $('#filter-form')[0].reset();
        $('#filter-form select').val('').trigger('change');
        history.replaceState(null, null, window.location
            .pathname);
        location.reload();
       });
            const subcampaignIds = [];
            //adding datatable with dynamic parameters in url
            var url = new URL(window.location.href); // Get current URL
            var duration = url.searchParams.get('duration'); // Get duration from the URL
            var shop_id = url.searchParams.get('shop_id'); // Get duration from the URL
            var prize_id = url.searchParams.get('prize_id'); // Get prize_type from the URL
            var campaign_id = url.searchParams.get('campaign_id'); // Get prize_type from the URL
            var category_id = url.searchParams.get('category_id'); // Get prize_type from the URL
            var prize_type = url.searchParams.get('prize_type'); // Get prize_type from the URL
            var subcampaign_id = url.searchParams.getAll('subcampaign_id'); // Get prize_type from the URL
            var prize_won_type = url.searchParams.get('type'); // Get prize_type from the URL
            var campaign_id = "{{ $campaign_view_id}}";
            if (!campaign_id) {
                campaign_id = url.searchParams.get('campaign_id') || '';
            }
            if (prize_type) {
                  togglePrizeTypeFilter(prize_type);
            }
            for (const [key, value] of url.searchParams.entries()) {
                if (key.startsWith('subcampaign_id[')) {
                    subcampaignIds.push(value);
                }
            }
            console.log('Subcampaign IDs:', subcampaignIds);
        // Initialize yajra DataTable
            $('#registerUsersTable').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                     url: "{{ route('winner.index', ['campaign_slug' => request()->campaign->slug]) }}",
                    type: 'GET',
                    data: function(d) {
                        // Append the query parameters (type and duration)
                        if (duration) {
                            d.duration = duration;
                        }
                        if (shop_id) {
                            d.shop_id = shop_id;
                        }
                        if (prize_id) {
                            d.prize_id = prize_id;
                        }
                        if (campaign_id) {
                            d.campaign_id = campaign_id;
                        }
                        if (category_id) {
                            d.category_id = category_id;
                        }
                        if (prize_type) {
                            d.prize_type = prize_type;
                        }
                        if (subcampaignIds) {
                            d.subcampaign_id = subcampaignIds;
                        }
                         if (prize_won_type) {
                            d.type = prize_won_type;
                        }
                    }
                },
                columns: [{
                        data: 'id',
                        name: 'id',
                        searchable: false,
                        orderable: false,
                        render: function(data, type, row, meta) {
                            return meta.row + 1;
                        }
                    },
                    {
                        data: 'name',
                        name: 'name',
                        searchable: true,
                        orderable: false
                    },
                    {
                    data: 'email',
                    name: 'email',
                    render: function(data, type, row) {
                        @if(!$show_unmask_email)
                            const [name, domain] = data.split('@');
                            const visiblePart = name.slice(0, 2);
                            const maskedName = visiblePart + '*'.repeat(Math.max(0, name.length - 2));
                            return maskedName + '@' + domain;
                        @else
                            return data;
                        @endif
                    },
                        searchable: true,
                        orderable: false
                    },
                    {
                        data: 'shop_name',
                        name: 'shop_name',
                        searchable: true,
                        orderable: false
                    },
                    {
                        data: 'campaign_title',
                        name: 'campaign_title',
                        searchable: true,
                        orderable: false
                    },
                    {
                        data: 'subcampaign_name',
                        name: 'subcampaign_name',
                        searchable: true,
                        orderable: false
                    },
                    {
                        data: 'category_title',
                        name: 'category_title',
                        searchable: true,
                        orderable: false
                    },
                    {
                        data: 'prize_title',
                        name: 'prize_title',
                        searchable: true,
                        orderable: false
                    },
                    {
                        data: 'prize_type',
                        name: 'prize_type',
                        searchable: true,
                        orderable: false
                    },
                    {
                        data: 'barcode_url',
                        name: 'barcode_url',
                        render: function(data, type, row, meta) {
                            if ((row.prize_type === 'premium' && row.premium_prize_type == premiumPrizeTypeUniqueCode ) || row.prize_type === 'special') {
                                    return row.unique_code || ''; // fallback if unique_code is missing
                            }
                            return `<img width="150" height="100" src="${data}"
                                            onerror="this.onerror=null; this.src='${placeholderUrl}';"
                                            alt="ticket image">`;
                        },
                        orderable: false,
                        searchable: false,
                    },
                    {
                        data: 'price',
                        name: 'price',
                        searchable: false,
                        orderable: true
                    },
                    {
                        data: 'image',
                        name: 'image',
                         render: function(data, type, row, meta) {
                            return `<img width="60" src="${data}"
                                            onerror="this.onerror=null; this.src='${placeholderUrl}';"
                                            alt="ticket image">`;
                        },
                        orderable: false,
                        searchable: false,
            
                    },
                    {
                        data: 'prize_mail_image',
                        name: 'prize_mail_image',
                         render: function(data, type, row, meta) {
                            return `<img width="60" src="${data}"
                                            onerror="this.onerror=null; this.src='${placeholderUrl}';"
                                            alt="ticket image">`;
                        },
                        orderable: false,
                        searchable: false,
            
                    },
                    {
                        data: 'prize_barcode_image',
                        name: 'prize_barcode_image',
                        render: function(data, type, row, meta) {
                            return `<img width="150" height="100" src="${data}"
                                            onerror="this.onerror=null; this.src='${placeholderUrl}';"
                                            alt="ticket image">`;
                        },
                        orderable: false,
                        searchable: false,
                    },
                    {
                        data: 'created_at',
                        name: 'created_at',
                        searchable: false,
                        orderable: true
                    },
                    {
                        data: 'redeem_date',
                        name: 'redeem_date',
                        searchable: false,
                        orderable: true
                    },

                    {
                        data: 'reedem_status',
                        name: 'reedem_status',
                        render: function(data) {
                            let statusClass = data == 1 ? 'text-success' : 'text-danger';
                            let statusText = data == 1 ? 'Collected' : 'Not Collected';
                            return `<span class="${statusClass}">${statusText}</span>`;
                        },
                        searchable: false,
                        orderable: false
                    },
                    {
                        data: 'prize_expiry',
                        name: 'prize_expiry',
                        searchable: false,
                        orderable: true
                    },
                    {
                        data: 'prize_expiry_status',
                        name: 'prize_expiry_status',
                        render: function(data) {
                            let expiryClass = data == 1 ? 'text-danger' : 'text-success';
                            let expiryText = data == 1 ? 'Expired' : 'Not Expired';
                            return `<span class="${expiryClass}">${expiryText}</span>`;
                        },
                        searchable: false,
                        orderable: true
                    }

                ],
                order: [
                    [14, 'desc']
                ],
                language: {
                    emptyTable: "No Data Found"
                }
            });

        });
    });

          //export button
        // function for getting params from currecnt url
        function getAllFilterParams() {
            const params = new URLSearchParams();
            // Add each filter field value if present
            const campaign_id = $('.campaign-filter').val();
            if (campaign_id) params.append('campaign_id', campaign_id);

            const shop_id = $('.shop-filter').val();
            if (shop_id) params.append('shop_id', shop_id);

            const category_id = $('.category-filter').val();
            if (category_id) params.append('category_id', category_id);

            const prize_id = $('select[name="prize_id"]').val();
            if (prize_id) params.append('prize_id', prize_id);

            const prize_type = $('.prize-category-filter').val();
            if (prize_type) params.append('prize_type', prize_type);

            const type = $('select[name="type"]').val();
            if (type) params.append('type', type);

            // Handle multi-select for subcampaigns
            const subcampaign_ids = $('select[name="subcampaign_id[]"]').val();
            if (subcampaign_ids && subcampaign_ids.length) {
                subcampaign_ids.forEach(id => params.append('subcampaign_id[]', id));
            }

            // Add more filters as needed...

            return params.toString();
        }

        $('#exportWinnerBtn').on('click', function() {
            const queryParams = getAllFilterParams();
            window.location.href = "{{ route('winner.export.excel') }}" + (queryParams ? '?' + queryParams : '');
        });

    </script>
@endsection
