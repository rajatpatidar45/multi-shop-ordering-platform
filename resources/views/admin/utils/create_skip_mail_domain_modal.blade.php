<div class="modal fade" id="createDomainModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Add Skip Mail Domain</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="create-domain" method="post">
                    @csrf
                    <div class="card-body">
                        <div class="form-group">
                            <label for="domain">Domain</label>
                            <input type="text" class="form-control" id="domain"  placeholder="e.g. tempmail.com"
                                name="domain">
                            <span class="error"></span>
                        </div>
                        <!-- <div class="form-group text-center">
                            <label class="form-check-label" for="status"><b>Active</b></label>
                            <input class="form-check-input ml-2" type="checkbox" id="status" name="is_active">
                            <span class="error d-block"></span>
                        </div> -->
                    </div>
                    <div class="form-group text-center">
                        <button type="button" class="btn btn-primary save-domain">Save</button>
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
