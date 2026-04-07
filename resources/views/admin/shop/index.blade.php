@extends('admin.layout.app')

@section('content')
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
                                                        <td>{{ $shop->assigned_shop_admin_email ?: '-' }}</td>
                                                        <td>
                                                            @if($shop->hero_banner_url)
                                                                <img src="{{ $shop->hero_banner_url }}"
                                                                    class="img-fluid edit-qr-image"
                                                                    onerror="this.onerror=null; this.src='{{ asset('/assets/images/image_placeholder.png') }}';"
                                                                    alt="hero banner">
                                                            @else
                                                                <img src="{{ asset('/assets/images/image_placeholder.png') }}"
                                                                    class="img-fluid edit-qr-image"
                                                                    alt="placeholder">
                                                            @endif
                                                        </td>
                                                        <td>{{ $shop->hero_heading ?: '-' }}</td>
                                                        <td>{{ $shop->hero_description ?: '-' }}</td>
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
