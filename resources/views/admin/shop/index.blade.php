@extends('admin.layout.app')

@section('content')
    @php
        $placeholderImageUrl = "data:image/svg+xml;base64," . base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" width="320" height="220" viewBox="0 0 320 220">'
            . '<rect width="320" height="220" fill="#f3f4f6"/>'
            . '<path d="M105 145l32-38 24 28 22-18 32 28H105z" fill="#cbd5e1"/>'
            . '<circle cx="132" cy="86" r="14" fill="#d1d5db"/>'
            . '<text x="160" y="185" text-anchor="middle" font-family="Arial, sans-serif" font-size="18" fill="#6b7280">No Image</text>'
            . '</svg>'
        );
    @endphp
    <div class="row justify-content-around">
        <div class="col-sm-11 col-md-11 col-lg-11 px-0">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Shop</h3>
                    @can('create', \App\Models\Shop::class)
                        <div class="card-tools">
                            <a href="{{ route('shop.create') }}" class="btn btn-primary">Add</a>
                        </div>
                    @endcan
                </div>
                <div class="card-body">
                    <div class="col-lg-12 col-md-12" style="margin-bottom: 20px;">
                        <div class="box-bg">
                            <div class="row">
                                <div class="col-lg-12 p-0">
                                    <div class="table-responsive">
                                        <table id="winnersTable" class="table table-striped table-bordered">
                                            <thead>
                                                <tr>
                                                    <th>#</th>
                                                    <th>Name</th>
                                                    <th>Assigned Shop Admin</th>
                                                    <th>Domain</th>
                                                    <th>Order / Contact Email</th>
                                                    <th>Contact Phone</th>
                                                    <th>Banner Image</th>
                                                    <th>Banner Heading</th>
                                                    <th>Banner Description</th>
                                                    <th>Active / Inactive</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($shops as $shop)
                                                    <tr>
                                                        <td>{{ $loop->iteration }}</td>
                                                        <td>{{ $shop->name }}</td>
                                                        <td>{{ $shop->assigned_shop_admin_email ?: '' }}</td>
                                                        <td>{{ $shop->domain_url ?: '' }}</td>
                                                        <td>{{ $shop->email ?: '' }}</td>
                                                        <td>{{ $shop->phone ?: '' }}</td>
                                                        <td>
                                                            @php
                                                                $imageUrl = $shop->hero_banner_url ?: $placeholderImageUrl;
                                                            @endphp
                                                            <img src="{{ $imageUrl }}"
                                                                alt="{{ $shop->name }}"
                                                                width="84"
                                                                height="84"
                                                                style="width:84px;height:84px;object-fit:cover;border-radius:12px;border:1px solid #dee2e6;"
                                                                class="shop-index-image {{ $shop->hero_banner_url ? '' : 'shop-index-image--placeholder' }}"
                                                                onerror="this.onerror=null;this.src='{{ $placeholderImageUrl }}';this.classList.add('shop-index-image--placeholder');">
                                                        </td>
                                                        <td>{{ $shop->hero_heading ?: '' }}</td>
                                                        <td>{{ $shop->hero_description ?: '' }}</td>
                                                        <td>
                                                            @can('update', $shop)
                                                                <div class="d-inline-flex align-items-center status-switch-wrapper">
                                                                    <div class="custom-control custom-switch mb-0">
                                                                        <input type="checkbox"
                                                                            class="custom-control-input js-status-toggle"
                                                                            id="shopStatus{{ $shop->id }}"
                                                                            data-route="{{ route('shop.toggle-status', $shop) }}"
                                                                            {{ $shop->is_active ? 'checked' : '' }}>
                                                                        <label class="custom-control-label" for="shopStatus{{ $shop->id }}"></label>
                                                                    </div>
                                                                </div>
                                                            @else
                                                                -
                                                            @endcan
                                                        </td>
                                                        <td>
                                                            <span class="badge {{ $shop->is_active ? 'bg-success' : 'bg-danger' }} status-toggle-text">
                                                                {{ $shop->is_active ? 'Active' : 'Inactive' }}
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <div class="d-flex">
                                                                @can('update', $shop)
                                                                    <a href="{{ route('shop.edit', $shop) }}" class="btn btn-outline-primary mx-2">
                                                                        <i class="fa fa-pencil"></i>
                                                                    </a>
                                                                @endcan

                                                                @can('delete', $shop)
                                                                    <form action="{{ route('shop.destroy', $shop) }}" method="post">
                                                                        @method('DELETE')
                                                                        @csrf
                                                                        <button type="button" class="btn btn-danger btn-sm ml-2 delete-shop">
                                                                            <i class="fa fa-trash"></i>
                                                                        </button>
                                                                    </form>
                                                                @endcan
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @endforeach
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
@endsection

@section('scripts')
    <script src="{{ asset('assets/admin/js/action.js') }}"></script>
    <style>
        .shop-index-image {
            display: block;
            background: #f3f4f6;
        }

        .shop-index-image--placeholder {
            opacity: 0.92;
        }
    </style>
    <script>
        $(document).ready(function() {
            deleteActionHandler('.delete-shop', {
                confirmTitle: 'Delete Shop',
                confirmText: 'Are you sure you want to delete this shop?',
                adminuserText: 'Only Super Admin can delete this shop.',
                confirmButtonText: 'Yes, delete shop!'
            });

            $(document).on('change', '.js-status-toggle', function() {
                const checkbox = this;
                const isActive = checkbox.checked;

                $.ajax({
                    url: checkbox.dataset.route,
                    type: 'POST',
                    data: {
                        _token: "{{ csrf_token() }}"
                    },
                    success: function(response) {
                        const badge = $(checkbox).closest('tr').find('.status-toggle-text');
                        badge.text(response.label);
                        badge.toggleClass('bg-success', response.is_active);
                        badge.toggleClass('bg-danger', !response.is_active);
                        Toast.fire({
                            icon: 'success',
                            title: response.message
                        });
                    },
                    error: function() {
                        checkbox.checked = !isActive;
                        Toast.fire({
                            icon: 'error',
                            title: 'Unable to update shop status'
                        });
                    }
                });
            });
        });
    </script>
@endsection
