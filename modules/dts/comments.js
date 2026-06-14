let currentDocId = null;
let isLoading = false;

/**
 * OPEN COMMENT MODAL (SAFE - NO FLASHING)
 */
function openComments(docId) {
    currentDocId = docId;

    document.getElementById("doc_id").value = docId;
    document.getElementById("commentText").value = "";

    loadComments(docId);

    const modalEl = document.getElementById('commentModal');
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);

    modal.show();
}

/**
 * LOAD COMMENTS (AJAX SAFE)
 */
function loadComments(docId) {
    if (isLoading) return;
    isLoading = true;

    fetch(`get_comments.php?id=${docId}`)
        .then(res => res.text())
        .then(html => {
            document.getElementById("commentList").innerHTML = html;
        })
        .catch(() => {
            document.getElementById("commentList").innerHTML =
                "<div class='text-danger'>Failed to load comments</div>";
        })
        .finally(() => {
            isLoading = false;
        });
}

/**
 * SAVE COMMENT
 */
function saveComment() {
    const text = document.getElementById("commentText").value.trim();

    if (!text) return;

    fetch("save_comment.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body: `id=${currentDocId}&comment=${encodeURIComponent(text)}`
    })
    .then(res => res.text())
    .then(() => {
        document.getElementById("commentText").value = "";
        loadComments(currentDocId);
    })
    .catch(() => {
        alert("Failed to save comment");
    });
}