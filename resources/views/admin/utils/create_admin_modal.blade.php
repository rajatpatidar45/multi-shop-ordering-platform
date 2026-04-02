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
                                <label for="exampleInputPassword1">Password</label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="exampleInputPassword1" placeholder="Password" name="password">
                                        <div class="input-group-append">
                                            <span class="input-group-text toggle-password" data-target="exampleInputPassword1">
                                                <i class="fa fa-eye"></i>
                                            </span>
                                        </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="exampleInputConfirmPassword1">Confirm Password</label>
                                <div class="input-group">
                                     <input type="password" class="form-control" id="exampleInputConfirmPassword1" placeholder="Confirm Password" name="confirm_password">
                                        <div class="input-group-append">
                                            <span class="input-group-text toggle-password" data-target="exampleInputConfirmPassword1">
                                                <i class="fa fa-eye"></i>
                                            </span>
                                        </div>
                                </div>
                            </div>
                          
                            {{-- <div class="col-sm-12 col-md-12 col-lg-12 mt-2">
                                <div class="form-group d-flex justify-content-center align-items-center">
                                  <label class="mb-0 mr-2" for="customSwitch3">Active</label>
                                  <div class="custom-control custom-switch">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" class="custom-control-input" id="customSwitch3"  name="is_active" >
                                    <label class="custom-control-label" for="customSwitch3"></label>
                                  </div>
                                </div>
                            </div> --}}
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