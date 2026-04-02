<div class="modal fade" id="editShopModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Edit Shop</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="editShopForm" method="post">
                    @csrf
                    <input type="hidden" name="editId" id="editId">
                    <div class="card-body">
                        <div class="form-group">
                            <label for="editName">Shop Name</label>
                            <input type="text" class="form-control" id="editName" placeholder="Enter shop name"
                                name="editName">
                            <span class="error"></span>
                        </div>
                        {{-- <div class="form-group">
                            <label for="editNumber">Shop Number</label>
                            <input type="number" class="form-control" id="editNumber" placeholder="Enter shop number"
                                name="editNumber" min="0">
                            <span class="error"></span>
                        </div> --}}
                        <div class="form-group text-center">
                            <label class="form-check-label" for="editStatus"><b>Active</b></label>
                            <input class="form-check-input ml-2" type="checkbox" id="editStatus" name="is_active">
                            <span class="error d-block"></span>
                        </div>
                    </div>
                    <div class="form-group text-center">
                        <button type="button" class="btn btn-primary updateShopBtn">Save</button>
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
