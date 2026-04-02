<div class="modal fade" id="editValidationModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Edit Validation</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="editValidationForm" method="post">
                    @csrf
                    <input type="hidden" name="editId" id="editId">
                    <div class="card-body">
                        <div class="form-group">
                            <label for="editField">Text</label>
                            <input type="text" class="form-control" id="editField" placeholder="Field"
                                name="editField" disabled>
                            <span class="error"></span>
                        </div>
                        <div class="form-group">
                            <label for="editRule">Rule</label>
                            <input type="text" class="form-control" id="editRule" placeholder="Rule" name="editRule"
                                disabled>
                            <span class="error"></span>
                        </div>
                        <div class="form-group">
                            <label for="editPages">Pages</label>
                            <input type="text" class="form-control" id="editPages" placeholder="Pages"
                                name="editPages">
                            <span class="error"></span>
                        </div>
                        <div class="form-group">
                            <label for="editMessage">Display Message</label>
                            <textarea class="form-control" id="editMessage" placeholder="Message" name="editMessage"></textarea>
                            <span class="error"></span>
                        </div>
                        <div class="form-group">
                            <label for="editDefaultMessage">Default Message</label>
                            <textarea class="form-control" id="editDefaultMessage" placeholder="Message" name="editDefaultMessage" disabled></textarea>
                            <span class="error"></span>
                        </div>

                    </div>
                    <div class="form-group text-center">
                        <button type="button" class="btn btn-primary updateValidationBtn">Save</button>
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
