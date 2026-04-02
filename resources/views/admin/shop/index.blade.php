@extends('admin.layout.app')
@section('content')
    @if(session('error') && session('campaign_names'))
        <div class="alert alert-danger">
            <p class="mb-2 text-center">It’s currently linked to the following event, so you’ll need to remove those connections first:</p>
            <p class="mb-2 text-center">{{ implode(', ', session('campaign_names')) }}</p>
            @if(session('type') == 'edit')
            <p class="mb-0 text-center">Once these are unlinked, you’ll be able to inactive the shop.</p>
            @endif
             @if(session('type') == 'delete')
            <p class="mb-0 text-center">Once these are unlinked, you’ll be able to delete the shop.</p>
            @endif
        </div>
    @endif
    <div class="row justify-content-around">
        <div class="col-sm-11 col-md-11 col-lg-11 px-0">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Shop</h3>
                        <div class="card-tools">
                        <a href="{{route('shop.create')}}" class="btn btn-primary">
                            Add
                        </a>   
                    </div>
                </div>
                <div class="card-body">

                    <div class="col-lg-12 col-md-12" style="margin-bottom: 20px;">
                        <div class=" box-bg">
                            <div class=" row">
                                <div class="col-lg-12 p-0">
                                    <div class="table-responsive">
                                        <table id="winnersTable" class="table table-striped table-bordered">
                                            <thead>
                                                <tr>
                                                    <th>#</th>
                                                    <th>Name</th>
                                                    <th>Address</th>
                                                    <th>SAP Number</th>
                                                    <th>Image</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($shops as $value)
                                                    <tr>
                                                        <td>{{ $loop->iteration }}</td>
                                                        <td>
                                                            {{ $value->name }}
                                                        </td>
                                                        <td>{{ $value->address }}</td>
                                                        <td>{{ $value->sap_number }}</td>
                                                        <td>
                                                            <img src="{{ $value->image_url }}"
                                                                class="img-fluid  edit-qr-image"
                                                                onerror="this.onerror=null; this.src='{{ asset('/assets/images/image_placeholder.png') }}';"
                                                                alt="media">
                                                        </td>
                                                        <td>
                                                            <span class="{{ $value->is_active == 0 ? 'badge bg-danger' : 'badge bg-success' }}">
                                                                {{ $value->is_active == 0 ? 'Inactive' : 'Active' }}
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <div class="d-flex">
                                                                 <a href="{{ route('shop.edit',['id'=>$value->id]) }}" class="btn btn-outline-primary mx-2"><i class="fa fa-pencil"></i></a>
                                                                <form action="{{ route('shop.destroy', ['id' => $value->id])}}"
                                                                    method="post">
                                                                    @method('DELETE')
                                                                    @csrf
                                                                    <span 
                                                                        @if($value->campaigns->isNotEmpty())
                                                                            tabindex="0"
                                                                            style="cursor:pointer;"
                                                                            data-toggle="popover"
                                                                            data-html="true"
                                                                            data-trigger="hover"
                                                                            data-content="Shop linked with event cannot be deleted"
                                                                            style="display:inline-block;"
                                                                        @endif
                                                                    >
                                                                        <button type="submit"
                                                                            class="btn btn-danger btn-sm ml-2"
                                                                            {{ $value->campaigns->isNotEmpty() ? 'disabled' : '' }}>
                                                                            <i class="fa fa-trash"></i>
                                                                        </button>
                                                                    </span>                                               
                                                                </form>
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
    @include ('admin.utils.create_shop_modal')
    @include ('admin.utils.edit_shop_modal')
@endsection
@section('scripts')
<script src="{{ asset('assets/admin/js/action.js') }}"></script>
    <script>
        function initPopovers() {
            $('[data-toggle="popover"]').popover({
                trigger: 'hover',
                placement: 'top',
                container: 'body',
                html: true
            });
        }
        // Initialize popover for campaign count on hover
        initPopovers();
        $(document).ready(function() {
            deleteActionHandler('.delete-shop', {
                confirmTitle: 'Delete Shop',
                confirmText: 'Are you sure you want to delete this shop?',
                adminuserText: 'Only Super Admin can delete this shop.',
                confirmButtonText: 'Yes, delete shop!'
            });

            // Create Shop
            $(document).on('click', '.createShopBtn', function(event) {
                console.log('clicked createShopBtn');
                event.preventDefault();
                let form = $('#createShopForm');
                let formData = form.serialize();
                console.log(formData);
                $.ajax({
                    url: "{{ route('shop.store') }}",
                    type: 'POST',
                    data: formData,
                    success: function(response) {
                        console.log('Response:', response);
                        const delay = 2000;
                        $('#createShopModal').modal('hide');
                        if (response.status === 'true') {
                            Swal.fire({
                                icon: 'success',
                                title: response.message,
                                timer: delay,
                                toast: true,
                                position: 'top-end',
                                showConfirmButton: false,
                                timerProgressBar: true,
                                background: '#6C757D', // Green background for success
                                color: '#fff', // White text color
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: response.message,
                                timer: delay,
                                toast: true,
                                position: 'top-end',
                                showConfirmButton: false,
                                timerProgressBar: true,
                                background: '#6C757D', // Red background for error
                                color: '#fff', // White text color
                            }).then(() => {
                                location.reload();
                            });
                        }
                    },
                    error: function(error) {
                        console.log('Error:', error);
                        var errors = error.responseJSON.errors;
                        $('#createAdminFrom').find('.error').text('');
                        $.each(errors, function(field, messages) {
                            var inputField = $('#' + field);
                            if (inputField.length) {
                                inputField.next('.error').text(messages[0]);
                            } else {
                                console.log('No input field found for ID:', field);
                            }
                        });
                    },
                });
            });

            //edit shop (getying data for input fields)
            $(document).on('click', '.editShopBtn', function(event) {
                event.preventDefault();
                console.log('clicked editShopBtn');
                let id = $(this).attr('data-id');
                console.log('id:', id);
                $.ajax({
                    url: "{{ route('shop.edit') }}",
                    type: 'GET',
                    data: {
                        id: id,
                    },
                    success: function(response) {
                        console.log('Response:', response);
                        if (response.status == 'true') {
                            $('#editId').val(response.data.id);
                            $('#editName').val(response.data.name);
                            // $('#editStatus').val(response.data.status);
                            $('#editStatus').prop('checked', response.data.is_active == 1);
                            $('#editShopModal').modal('show');
                        } else {
                            console.log('Error:', response.message);
                        }
                    },
                    error: function(error) {
                        console.log('Error:', error);
                    }
                })
            });

            // update Shop
            $(document).on('click', '.updateShopBtn', function(event) {
                console.log('clicked updateShopBtn');
                event.preventDefault();
                let form = $('#editShopForm');
                let formData = form.serialize();
                console.log(formData);
                $.ajax({
                    url: "{{ route('shop.update') }}",
                    type: 'POST',
                    data: formData,
                    success: function(response) {
                        console.log('Response:', response);
                        const delay = 3000;
                        $('#editShopModal').modal('hide');
                        if (response.status === 'true') {
                            Swal.fire({
                                icon: 'success',
                                title: response.message,
                                timer: delay,
                                toast: true,
                                position: 'top-end',
                                showConfirmButton: false,
                                timerProgressBar: true,
                                background: '#6C757D',
                                color: '#fff',
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: response.message,
                                timer: delay,
                                toast: true,
                                position: 'top-end',
                                showConfirmButton: false,
                                timerProgressBar: true,
                                background: '#6C757D',
                                color: '#fff',
                            }).then(() => {
                                location.reload();
                            });
                        }
                    },
                    error: function(error) {
                        console.log('Error:', error);
                        var errors = error.responseJSON.errors;
                        $('#editShopFrom').find('.error').text('');
                        $.each(errors, function(field, messages) {
                            var inputField = $('#' + field);
                            if (inputField.length) {
                                inputField.next('.error').text(messages[0]);
                            } else {
                                console.log('No input field found for ID:', field);
                            }
                        });
                    },
                });
            });
        });
    </script>
@endsection
