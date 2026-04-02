<div class="modal fade" id="EditAdmin">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Edit Campaign</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="edit-admin" method="post">
                    @csrf
                     <div class="card-body">
                        <div class="form-group">
                            <label for="exampleInputName1">Title</label>
                            <input type="text" class="form-control edit-name" id="edit-name" placeholder="Enter title"
                                name="name">
                            <span class="error"></span>
                        </div>
                        <div class="form-group">
                            <label for="start_date">Start Date</label>
                            <input type="datetime-local" class="form-control edit-start-date" id="edit-start_date" placeholder="Select start date"
                                name="start_date">
                                <span class="error"></span>
                        </div>
                        <div class="form-group">
                            <label for="end_date">End Date</label>
                            <input type="datetime-local" class="form-control edit-end-date" id="edit-end_date" placeholder="Select End date "
                                name="end_date">
                                <span class="error"></span>
                        </div>
                    </div>
                        <input type="hidden" class="form-control edit-id"  name="id">
                    </div>
                    <span class="response-msg"></span>
                    <div class="form-group text-center">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-primary update-campaign">Save</button>
                    </div>
                </form>
            </div>
        </div>
        <!-- /.modal-content -->
    </div>
    <!-- /.modal-dialog -->
</div>