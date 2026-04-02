<div class="modal fade" id="editPageTranslationModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Edit SEO Title</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="editPageTranslationForm" method="post">
                    @csrf
                    <input type="hidden" name="editId" id="editId">
                    <div class="card-body">
                        <div class="form-group">
                            <label for="editKey">SEO Title</label>
                            <select name="editKey" id="editKey" class="form-control">
                                <option value="">Select SEO Title</option>
                                @foreach ($pageTranslationConstants as $constant)
                                    <option value="{{ $constant }}">{{ $constant }}</option>
                                @endforeach
                            </select>
                            <span class="error"></span>
                        </div>
                        <div class="form-group">
                            <label for="editValue">Display SEO Title</label>
                            <input type="text" class="form-control" id="editValue" placeholder="Display SEO Title"
                                name="editValue">
                            <span class="error"></span>
                        </div>
                    </div>
                    <div class="form-group text-center">
                        <button type="button" class="btn btn-primary updatePageTranslationBtn">Save</button>
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
