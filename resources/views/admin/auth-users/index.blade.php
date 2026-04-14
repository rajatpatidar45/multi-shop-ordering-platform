@extends('admin.layout.app')
@section('content')
    @php  
    $user = Auth::user(); 
     use App\Utils\Constants;
    @endphp
 <div class="card">
        <div class="card-header">
            <h3 class="card-title">Admin</h3>
            <div class="card-tools">

                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#createAdmin">
                    Create Admin
                </button>
            </div>
        </div>
        <div class="card-body pt-3 pb-3">
            <div class="table-responsive">
                <table id="winnersTable" class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>User Type</th>
                            <th>Shop</th>
                            @if($user->role == Constants::USER_TYPE_SUPER_ADMIN)
                              {{-- <th>Active/Inactive</th> --}}
                            @endif
                            @if($user->role == Constants::USER_TYPE_SUPER_ADMIN)
                              <th>Actions</th>
                            @endif
                           
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($admin as $value)
                            <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $value->name }}</td>
                                    <td>{{ $value->email }}</td>
                                    <td>
                                        @if($value->role == Constants::USER_TYPE_SUPER_ADMIN)
                                            <span class="badge bg-primary">Super Admin</span>
                                        @else
                                            <span class="badge bg-info text-dark">Shop Admin</span>
                                        @endif
                                    </td>
                                    <td>{{ $value->shop->name ?? 'All Shop' }}</td>

                                    {{-- <td>
                                        <span class="{{ $value->is_active == 0 ? 'badge bg-danger' : 'badge bg-success' }}">
                                            {{ $value->is_active == 0 ? 'Inactive' : 'Active' }}
                                        </span>
                                    </td> --}}
                                       @if($user->role == Constants::USER_TYPE_SUPER_ADMIN)
                                         <td>

                                            @if($value->id != Auth::user()->id && ($value->role == Constants::USER_TYPE_SUPER_ADMIN || $value->role == Constants::USER_TYPE_SHOP_ADMIN))
                                            <form action="{{route('auth-user.delete',['id'=>$value->id])}}" method="post">
                                                @method('DELETE')
                                                @csrf
                                            <button type="button" class="btn btn-primary delete-admin"><i class="fa fa-trash"></i></button>
                                            </form>
                                            @endif
                                        </td>
                                        @endif
                                </tr>
                            @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <!-- /.card-body -->
    </div>

    @include('admin.utils.create_admin_modal')    
@endsection
@section('scripts')
    <script>
        $(document).ready(function() {
            const shopAdminRole = '{{ \App\Utils\Constants::USER_TYPE_SHOP_ADMIN }}';
            const createAdminModal = $('#createAdmin');
            const createAdminForm = $('#create-admin');
            const roleField = createAdminForm.find('#admin_role');
            const shopGroup = createAdminForm.find('#admin-shop-id-group');
            const shopField = createAdminForm.find('#shop_id');
            const presetShopId = @json((string) request()->query('shop_id', ''));
            const shouldOpenCreateAdmin = @json(request()->has('open_create_admin') || request()->filled('shop_id'));

            function toggleShopSelectionByRole() {
                const isShopAdmin = roleField.val() === shopAdminRole;

                if (isShopAdmin) {
                    shopGroup.removeClass('d-none');
                    shopField.prop('required', true);
                } else {
                    shopGroup.addClass('d-none');
                    shopField.prop('required', false).val('');
                    shopField.next('.error').text('');
                }
            }

            roleField.on('change', toggleShopSelectionByRole);
            createAdminModal.on('shown.bs.modal', toggleShopSelectionByRole);
            toggleShopSelectionByRole();

            function applyCreateAdminPreset() {
                if (!presetShopId) {
                    return;
                }

                roleField.val(shopAdminRole);
                toggleShopSelectionByRole();

                if (shopField.find(`option[value="${presetShopId}"]`).length) {
                    shopField.val(presetShopId);
                }
            }

            if (shouldOpenCreateAdmin) {
                createAdminModal.one('shown.bs.modal', function () {
                    applyCreateAdminPreset();
                });

                createAdminModal.modal('show');

                if (window.history && window.history.replaceState) {
                    window.history.replaceState({}, document.title, window.location.pathname);
                }
            }

              
            $(".toggle-password").click(function () {
                var inputId = $(this).attr("data-target");
                var input = $("#" + inputId);
                var icon = $(this).find("i");

                if (input.attr("type") === "password") {
                    input.attr("type", "text");
                    icon.removeClass("fa-eye").addClass("fa-eye-slash");
                } else {
                    input.attr("type", "password");
                    icon.removeClass("fa-eye-slash").addClass("fa-eye");
                }
            });


            $.validator.addMethod("strongPassword", function(value, element) {
                return this.optional(element) || /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/.test(value);
            }, "Password must contain at least one uppercase letter, one lowercase letter, one number, and one special character (@$!%*?&).");
                    

                $('#create-admin').validate({
                rules: {
                    name:{
                      required:true,
                    },
                    email: {
                        required:true,
                        email: true,
                    },
                    role: {
                        required: true,
                    },
                    shop_id: {
                        required: function () {
                            return roleField.val() === shopAdminRole;
                        },
                    },
                    password: {
                        required:true,
                        minlength: 8,
                        maxlength: 20,
                        strongPassword: true,
                    },
                    confirm_password:{
                      required:true,
                       equalTo: "#exampleInputPassword1",

                    },
                },
                messages: {
                    name:{
                        required:"This field is required",
                    },
                    email: {
                        required:'This field is required',
                        email:'Enter a valid email',

                    },
                    role: {
                        required: "This field is required",
                    },
                    shop_id: {
                        required: "Please select a shop for shop admin",
                    },
                    password: {
                        required: "This field is required",
                        minlength: "Password must be at least 8 characters long",
                        maxlength: "Password must not exceed 20 characters",
                    },
                    confirm_password:{
                        required:'This field is required',
                       equalTo: "Password and confirm password should be same",
                    }
                },
                errorPlacement: function (error, element) {
                    if (element.parent(".input-group").length) {
                        // Place error message below input-group
                        error.insertAfter(element.closest(".input-group"));
                    } else {
                        error.insertAfter(element);
                    }
                },
    
                submitHandler: function(form) {
                    var data = $('#create-admin').serialize();
                    $.ajax({
                        headers: {
                                   'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                                 },
                        type:'POST',
                        url:"{{route('auth-user.store')}}",
                        data:data,
                        success:function(response){
                            const delay = 2000;
                            $('#createAdmin').modal('hide');
                            if (response.status === 'true') {

                                    Swal.fire({
                                        icon: 'success',
                                        title: response.msg,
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
                                }
                                else{
                                    Swal.fire({
                                        icon: 'error',
                                        title: response.msg,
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
                        error:function(error){
                            console.log(error);  // For debugging
                    var errors = error.responseJSON.errors;
                    
                    // Clear previous errors
                    $('#create-admin').find('.error').text('');

                    // Display new errors
                    $.each(errors, function(field, messages) {
                        let inputField = $('#' + field);
                        if (!inputField.length && field === 'role') {
                            inputField = $('#admin_role');
                        }

                        if (inputField.length) {
                            inputField.next('.error').text(messages[0]);
                        } else {
                            console.log('No input field found for ID:', field);
                        }
                    });
},
                        

                    });
                }
            });
           
            $('.save-admin').click(function() {
                $('#create-admin').submit();
            });
        });

         $('body').on('click', '.delete-admin', function (e) {
           e.preventDefault();
           var form = $(this).parents('form');

           Swal.fire({
               title: "Are you sure?",
               text: "Do you want to delete this User",
               icon: "warning",
               showCancelButton: true,
               confirmButtonColor: "#198754",
               cancelButtonColor: "#d33",
               confirmButtonText: "Yes, Remove User!"
           }).then((result) => {
            console.log(result);
               if (result.value === true) {
                    form.submit()
                 
               }
           });
       });

        function updateStatus(folderId,isChecked ) {
                $.ajax({
                url:"{{route('auth-user.update')}}",
                type:'POST',
                data:{
                    userId:folderId,
                    isChecked:isChecked,
                    "_token": "{{ csrf_token() }}",
                },
                success:function(response){
                    const delay = 2000;

                    if (response.status === 'true') {
                            // Update the status text based on the response
                            const row = document.querySelector(`input[data-folder-id="${folderId}"]`).closest('tr');
                            const statusCell = row.querySelector('td:nth-child(5)'); // Update status cell
                        

                            if (isChecked) {
                                statusCell.textContent = 'Active';
                                statusCell.classList.remove('bg-danger');
                                statusCell.classList.add('bg-success');
                            } else {
                                statusCell.textContent = 'Inactive'; // corrected spelling
                                statusCell.classList.remove('bg-success');
                                statusCell.classList.add('bg-danger');
                            }
                            statusCell.classList.add('badge', 'badge-fixed');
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
                        }
                    
                },
                error:function(error){
                console.error(error);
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
            });
        
            }
    </script>
@endsection
