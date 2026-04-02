@extends('admin.layout.app')
@section('content')
    @php
        $campaign_view = request()->campaign->slug ?? null;
        $campaign_view_id = request()->campaign->id ?? null;
        use App\Utils\Constants;
        use App\Models\Prize;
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
                            <li class="breadcrumb-item"><a href="">User Details</a></li>
                        </ol>
                    </div>
                </div>
            </div>

        </div>
    @endif
   
    <div class="container-fluid">
        <div class="row justify-content-around">
        <div class="col-sm-11 col-md-11 col-lg-11 px-0">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center justify-content-between flex-grow-1">
                        <h3 class="card-title mb-0">User - Stats</h3>
                        
                             <button class="btn btn-secondary ms-3" onclick="window.history.back()">
                                Go Back
                             </button>
                        
                    </div>
                    {{-- @if ($winner_count > 0)
                        <div class="card-tools">
                            <div class="btn-wrapper">
                                <button class="btn btn-secondary" id="exportWinnerBtn">Export to
                                    Excel
                                </button>
                            </div>
                        </div>
                    @endif --}}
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
                                                    <th>Category</th>
                                                    <th>Prize</th>
                                                    <th>Prize Type</th>
                                                    <th>Ean/Unique Code</th>
                                                    <th>Cost</th>
                                                    <th>Image</th>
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
          var url = new URL(window.location.href); // Get current URL
          var user_id = url.searchParams.get('id'); // Get duration from the URL
        //   console.log(user_id);
         var assetUrl = "{{ asset('/storage') }}"; // Blade generates the full URL for 'storage' directory
        var placeholderUrl ="{{ asset('/assets/images/image_placeholder.png') }}"; // Full URL for the placeholder image
        const standardPrize = @json(Constants::STANDARD_PRIZE);
        const premiumPrizeTypeUniqueCode = @json(Prize::PREMIUM_PRIZE_TYPE_UNIQUE_CODE);
        // Initialize yajra DataTable
            $('#registerUsersTable').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('event.user.show',['campaign' => request()->campaign->slug]) }}",
                    type: 'GET',
                    data: function(d) {
                        var url = new URL(window.location.href);
                        d.id = url.searchParams.get('id'); // user_id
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
                        render: function(data, type, row) {
                            // Mask the username
                            let maskedUsername = data.substring(0, 3) + '****';
                            return maskedUsername;
                        },
                        searchable: true,
                        orderable: false
                    },
                    {
                        data: 'email',
                        name: 'email',
                        render: function(data, type, row) {
                            const [name, domain] = data.split('@');

                            const visiblePart = name.slice(0, 2); // First 2 characters visible
                            const maskedName = visiblePart + '*'.repeat(Math.max(0, name.length - 2));

                            return maskedName + '@' + domain;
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
                        searchable: true,
                        orderable: false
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
                    [10, 'desc']
                ],
                language: {
                    emptyTable: "No Data Found"
                }
            });
        });
    </script>
@endsection
