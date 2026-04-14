<div class="modal fade" id="createAdmin">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Create Admin</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form id="create-admin" method="post">
                        @csrf
                         <div class="card-body">
                            <div class="form-group">
                                <label for="exampleInputName1">Name</label>
                                <input type="text" class="form-control" id="exampleInputName1" placeholder="Enter name"
                                    name="name">
                            </div>
                            <div class="form-group">
                                <label for="email">Email address</label>
                                <input type="email" class="form-control" id="email" placeholder="Enter email"
                                    name="email">
                                    <span class="error"></span>
                            </div>
                            <div class="form-group">
                                <label for="admin_role">Type</label>
                                <select class="form-control" id="admin_role" name="role">
                                    <option value="">Select type</option>
                                    <option value="{{ \App\Utils\Constants::USER_TYPE_SHOP_ADMIN }}">Shop Admin</option>
                                    <option value="{{ \App\Utils\Constants::USER_TYPE_SUPER_ADMIN }}">Super Admin</option>
                                </select>
                                <span class="error"></span>
                            </div>
                            <div class="form-group d-none" id="admin-shop-id-group">
                                <label for="shop_id">Shop</label>
                                <select class="form-control" id="shop_id" name="shop_id">
                                    <option value="">Select shop</option>
                                    @foreach(($shops ?? collect()) as $shop)
                                        <option value="{{ $shop->id }}">
                                            {{ $shop->name }}{{ isset($shop->is_active) && ! $shop->is_active ? ' (Inactive)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="error"></span>
                            </div>
                            <div class="form-group">
                                <label for="exampleInputPassword1">Password</label>
                                <input type="password" class="form-control" id="exampleInputPassword1"
                                    placeholder="Password" name="password">
                            </div>
                            <div class="form-group">
                                <label for="exampleInputConfirmPassword1">Confirm Password</label>
                                <input type="password" class="form-control" id="exampleInputConfirmPassword1"
                                    placeholder="Password" name="confirm_password">
                            </div>
                        </div>
                        <div class="form-group text-center">
                            <button type="button" class="btn btn-primary save-admin">Save</button>
                            <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                        </div>
                    </form>
                </div>
            </div>
            <!-- /.modal-content -->
        </div>
        <!-- /.modal-dialog -->
    </div>
