<div class="modal fade" id="createValidationModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Create Validation</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="createValidationFrom" method="post">
                    @csrf
                    <div class="card-body">
                        <div class="form-group">
                            <label for="field">Text</label>
                            <input type="text" class="form-control" id="field" placeholder="Field"
                                name="field">
                            <span class="error"></span>
                        </div>
                        <div class="form-group">
                            <label for="rule">Rule</label>
                            <input type="text" class="form-control" id="rule" placeholder="Rule" name="rule">
                            <span class="error"></span>
                        </div>
                        <div class="form-group">
                            <label for="pages">Pages</label>
                            <input type="text" class="form-control" id="pages" placeholder="Pages" name="pages">
                            <span class="error"></span>
                        </div>
                        <div class="form-group">
                            <label for="message">Display Message</label>
                            <textarea class="form-control" id="message" placeholder="Message" name="message"></textarea>
                            <span class="error"></span>
                        </div>
                        <div class="form-group">
                            <label for="defaultMessage">Default Message</label>
                            <textarea class="form-control" id="defaultMessage" placeholder="Default Message" name="defaultMessage"></textarea>
                            <span class="error"></span>
                        </div>
                    </div>
                    <div class="form-group text-center">
                        <button type="button" class="btn btn-primary createValidationBtn">Save</button>
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
