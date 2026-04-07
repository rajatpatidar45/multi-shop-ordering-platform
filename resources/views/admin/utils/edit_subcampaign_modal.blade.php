<div class="modal fade" id="EditAdmin">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Edit Sub-Campaign</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="edit-admin" method="post">
                    @csrf
                    <input type="hidden" class="form-control change-campaign" id="type" value="edit-subcampaign" placeholder="Enter title">
                     <div class="card-body">
                        <div class="form-group">
                            <label for="exampleInputName1">Title</label>
                            <input type="text" class="form-control" id="edit-name" placeholder="Enter title"
                                name="name">
                            <span class="error"></span>
                        </div>

                        <div class="form-group">
                            <label for="exampleSelectBorder">Select Campaign</label>
                            <select class="custom-select form-control select2 change-campaign-onedit edit-campaign" id="exampleSelectBorder"
                                name="campaign_id">
                                <option value="">Choose campaign</option>
                                @foreach ($campaigns as $campaign)
                                    <option value="{{ $campaign->id }}">{{ $campaign->name }}</option>
                                @endforeach
                            </select>
                            @if(count($campaigns) <= 0)
                            <span class="campaign-error" style="color:red">Please add campaign</span>
                            @endif
                            <span class="error"></span>
                        </div>


                        <div class="form-group">
                            <label for="edit_start_date">Start Date</label>
                            <input type="datetime-local" class="form-control" id="edit_start_date" placeholder="Select start date"
                                name="start_date" onchange="dateValidation(this)">
                                <span class="edit_start_date_error" style="color: red; display: none;"></span>
                                <span class="error"></span>
                        </div>
                        <div class="form-group">
                            <label for="edit_end_date">End Date</label>
                            <input type="datetime-local" class="form-control" id="edit_end_date" placeholder="Select End date "
                                name="end_date" onchange="dateValidation(this)">
                                <span class="edit_end_date_error" style="color: red; display: none;"></span>
                                <span class="error"></span>
                        </div>

                        <div class="form-group text-center">
                            <label class="form-check-label" for="editStatus"><b>Active</b></label>
                            <input type="hidden" name="is_active" value="0">
                            <input class="form-check-input ml-2 is_active" type="checkbox" id="editStatus" name="is_active"
                                value="1">
                            <span class="error d-block"></span>
                        </div>

                    </div>
                        <input type="hidden" class="form-control edit-id"  name="id">
                    </div>
                    <span class="response-msg"></span>
                    <div class="form-group text-center">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        @if(count($campaigns) <= 0)
                         <button type="button" class="btn btn-primary disabled update-campaign ">Save</button>
                         @else
                         <button type="button" class="btn btn-primary update-campaign">Save</button>
                        @endif
                        
                    </div>
                </form>
            </div>
        </div>
        <!-- /.modal-content -->
    </div>
    <!-- /.modal-dialog -->
</div>