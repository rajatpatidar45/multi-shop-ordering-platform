<div class="modal fade" id="createTranslationModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Create SEO Title</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="createPageTranslationForm" method="post">
                    @csrf
                    <div class="card-body">
                        <div class="form-group">
                            <label for="key">SEO Title</label>
                            <select name="key" id="key" class="form-control">
                                <option value="">Select SEO Title</option>
                                @foreach ($pageTranslationConstants as $key)
                                    <option value="{{ $key }}">{{ $key }}</option>
                                @endforeach
                            </select>
                            <span class="error"></span>
                        </div>
                        <div class="form-group">
                            <label for="value">Display SEO Title</label>
                            <input type="text" class="form-control" id="value" placeholder="Display Name"
                                name="value">
                            <span class="error"></span>
                        </div>
                    </div>
                    <div class="form-group text-center">
                        <button type="button" class="btn btn-primary createPageTranslationBtn">Save</button>
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
