<div class="modal fade" id="showEmailModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
      <div class="modal-content">
          <div class="modal-header">
              <h5 class="modal-title">Restricted Email Details</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span aria-hidden="true">&times;</span>
              </button>
          </div>
          <div class="modal-body">
              <div class="form-group">
                  <label>Email</label>
                  <input type="text" class="form-control" id="viewEmail" readonly>
              </div>
              <div class="form-group">
                  <label>Abstract Response</label>
                  <div id="viewResponse" class="border rounded p-2 bg-light" 
                       style="max-height:300px; overflow:auto;"></div>
              </div>
          </div>
          <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
          </div>
      </div>
  </div>
</div>