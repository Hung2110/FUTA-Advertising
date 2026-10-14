document.addEventListener("DOMContentLoaded", function () {
  const viewPostModal = document.getElementById("viewPostModal");
  const viewContentDiv = document.getElementById("viewContent");

  if (viewPostModal) {
    viewPostModal.addEventListener("show.bs.modal", function (event) {
      const button = event.relatedTarget;
      if (!button) return;

      document.getElementById("viewTitle").textContent =
        button.dataset.title || "";
      document.getElementById("viewAuthor").textContent =
        "Tác giả: " + (button.dataset.author || "Admin");
      document.getElementById("viewCreatedAt").textContent =
        button.dataset.created_at || "";

      // Hiển thị trực tiếp nội dung chi tiết bài viết (ảnh bài viết đã nằm bên trong nội dung)
      viewContentDiv.innerHTML =
        button.dataset.content ||
        '<p class="text-muted">Không có nội dung chi tiết.</p>';
    });
  }
});
