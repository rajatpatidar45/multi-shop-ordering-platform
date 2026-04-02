<div class="modal fade" id="editCategoryModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Create Category</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="editCategoryForm" method="post">
                    @csrf 
                    <input type="hidden" name="id" id="editId">
                    <div class="card-body">
                        <div class="form-group">
                            <label for="name">Category Name</label>
                            <input type="text" class="form-control edit-category-name" id="name" placeholder="Enter category name"
                                name="name">
                            <span class="error"></span>
                        </div>
                        <!-- {{-- <div class="form-group">
                            <label for="number">Category Number</label>
                            <input type="number" class="form-control" id="number" placeholder="Enter shop number"
                                name="number" min="0" step="1">
                            <span class="error"></span>
                        </div> --}} -->
                        <div class="form-group text-center">
                            <label class="form-check-label" for="status"><b>Active</b></label>
                            <input class="form-check-input ml-2 edit-active-status" type="checkbox" id="status" name="is_active">
                            <span class="error d-block"></span>
                        </div>
                    </div>
                    <div class="form-group text-center">
                        <button type="button" class="btn btn-primary update-category-btn">Save</button>
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
