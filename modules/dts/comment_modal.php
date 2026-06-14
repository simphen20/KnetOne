<!-- COMMENT MODAL (GLOBAL SINGLE INSTANCE) -->
<div class="modal fade" id="commentModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">

      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title">
            <i class="fas fa-comments me-2"></i> Document Comments
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">

        <input type="hidden" id="doc_id">

        <!-- COMMENT LIST -->
        <div id="commentList"
             class="border rounded p-2 mb-3 bg-light"
             style="max-height: 300px; overflow-y: auto;">
            <div class="text-muted text-center">Loading comments...</div>
        </div>

        <!-- INPUT -->
        <label class="form-label fw-bold">Add Comment</label>
        <textarea id="commentText" class="form-control" rows="3"
                  placeholder="Write your comment..."></textarea>

      </div>

      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">
            Close
        </button>
        <button class="btn btn-primary" onclick="saveComment()">
            <i class="fas fa-save me-1"></i> Save Comment
        </button>
      </div>

    </div>
  </div>
</div>