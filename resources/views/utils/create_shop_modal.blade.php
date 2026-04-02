<div class="modal fade" id="createShop">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Create Shop</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="create-shop" method="post">
                    <div class="card-body">
                        <input type="hidden" id="token" name="csrf_token" value="{{ csrf_token() }}">
                         <div class="form-group">
                            <label for="exampleInputName1">Shop Name</label>
                            <input type="text" class="form-control shop-name " id="name" placeholder="Enter shop name" name="name">
                            <span class="error"></span>
                        </div>
                        <div class="form-group">
                            <label for="inputNanme4" class="form-label">Latitude</label>
                            <input type="text" class="form-control shop-latitude" id="latitude" name="latitude" placeholder="Enter latitude">  
                            <span class="error"></span>
                        </div>
                        <div class="form-group">
                            <label for="inputNanme4" class="form-label">Longitude</label>
                            <input type="text" class="form-control shop-longitude" id="longitude" name="longitude" placeholder="Enter longitude">  
                            <span class="error"></span>   
                        </div>
                        <span class="show-submit-error"><span>   
                    </div>
                    <div class="form-group text-center">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-primary save-shop">Save</button>
                    </div>
                </form>
            </div>
        </div>
        <!-- /.modal-content -->
    </div>
    <!-- /.modal-dialog -->
</div>