// assets/js/reader.js
(function () {
  const root = document.getElementById("reader-root");
  const pages = document.getElementById("reader-pages");
  const themeSelect = document.getElementById("theme-select");
  const modeSelect = document.getElementById("mode-select");

  const commentsBox = document.querySelector(".comments");
  const commentList = document.getElementById("comment-list");

  // nếu trang dùng V2 (comment-content-v2 / comment-submit-v2) thì reader.js không đụng comments nữa
  const hasCommentV2 =
    !!document.getElementById("comment-content-v2") ||
    !!document.getElementById("comment-submit-v2");

  if (!root || !pages) return;

  function showToast(message, isError = false) {
    const toast = document.createElement("div");
    toast.className = "nqt-toast";
    if (isError) toast.classList.add("nqt-toast--error");
    toast.textContent = message;

    document.body.appendChild(toast);
    requestAnimationFrame(() => toast.classList.add("is-shown"));

    setTimeout(() => {
      toast.classList.remove("is-shown");
      setTimeout(() => {
        if (toast.parentNode) toast.parentNode.removeChild(toast);
      }, 300);
    }, 3500);
  }

  // ===== THEME =====
  if (themeSelect) {
    themeSelect.addEventListener("change", () => {
      root.classList.remove("reader-theme-light", "reader-theme-warm");
      const v = themeSelect.value;
      if (v === "light") root.classList.add("reader-theme-light");
      if (v === "warm") root.classList.add("reader-theme-warm");
    });
  }

  // ===== MODE (VERTICAL / HORIZONTAL) =====
  if (modeSelect) {
    modeSelect.addEventListener("change", () => {
      pages.classList.remove("vertical", "horizontal");
      pages.classList.add(modeSelect.value === "horizontal" ? "horizontal" : "vertical");
    });
  }

  // ===== CHANGE CHAPTER SELECT (TOP + BOTTOM) =====
  document.querySelectorAll(".js-chapter-select").forEach((sel) => {
    sel.addEventListener("change", () => {
      location.href = sel.value;
    });
  });

  // ===== PREV / NEXT BUTTON (TOP + BOTTOM) =====
  function hookNavButtons(selector) {
    document.querySelectorAll(selector).forEach((btn) => {
      const href = btn.dataset.href;
      if (!href) {
        btn.disabled = true;
        return;
      }
      btn.addEventListener("click", () => (location.href = href));
    });
  }
  hookNavButtons(".js-prev-chapter");
  hookNavButtons(".js-next-chapter");

  // =====================================================================
  // COMMENTS (an toàn) – CHỈ load nếu KHÔNG dùng V2
  // =====================================================================
  const reportBtns = document.querySelectorAll(".js-report-btn");
  const baseChapterId =
    (commentsBox && commentsBox.dataset.chapter) ||
    (reportBtns.length ? (reportBtns[0].dataset.chapter || "") : "");

  if (!hasCommentV2) {
    const chapterId = baseChapterId;

    function renderCommentItem(c) {
      const div = document.createElement("div");
      div.className = "comment-item";

      const meta = document.createElement("div");
      meta.className = "comment-meta";

      const strong = document.createElement("strong");
      strong.textContent = c.user_name || "Ẩn danh";

      meta.appendChild(strong);
      meta.appendChild(document.createTextNode(" · " + (c.created_at || "")));

      const body = document.createElement("div");
      body.textContent = c.content || "";

      div.appendChild(meta);
      div.appendChild(body);
      return div;
    }

    async function loadComments() {
      if (!commentList || !chapterId) return;
      try {
        const res = await fetch("api/comment_list.php?chapter_id=" + encodeURIComponent(chapterId));
        const data = await res.json();
        commentList.innerHTML = "";
        if (!data.success || !Array.isArray(data.comments)) return;

        data.comments.forEach((c) => commentList.appendChild(renderCommentItem(c)));
      } catch (err) {
        console.error("loadComments error:", err);
      }
    }

    if (baseChapterId) loadComments();
  }

  // =====================================================================
  // POPUP BÁO LỖI CHAPTER (TOP + BOTTOM)
  // =====================================================================
  const reportModal = document.getElementById("report-modal");
  const reportForm = document.getElementById("report-form");
  const reportCancel = document.getElementById("report-cancel");
  const reportCloseBtn = reportModal ? reportModal.querySelector(".report-modal-close") : null;

  function openReportModal(btn) {
    const loggedIn = btn.getAttribute("data-logged-in") === "1";
    if (!loggedIn) {
      window.location.href = "login.php?redirect=" + encodeURIComponent(window.location.href);
      return;
    }
    reportModal.classList.add("is-open");
  }
  function closeReportModal() {
    reportModal.classList.remove("is-open");
  }

  if (reportModal && reportForm && reportBtns.length && baseChapterId) {
    reportBtns.forEach((btn) => btn.addEventListener("click", () => openReportModal(btn)));

    if (reportCancel) reportCancel.addEventListener("click", closeReportModal);
    if (reportCloseBtn) reportCloseBtn.addEventListener("click", closeReportModal);

    reportModal.addEventListener("click", function (e) {
      if (e.target === reportModal) closeReportModal();
    });

    reportForm.addEventListener("submit", async function (e) {
      e.preventDefault();

      const typeInput = document.getElementById("report-type");
      const msgInput = document.getElementById("report-message");

      const type = (typeInput?.value || "").trim();
      const message = (msgInput?.value || "").trim();

      if (!type || !message) {
        showToast("Vui lòng chọn loại lỗi và nhập mô tả.", true);
        return;
      }

      const body =
        "chapter_id=" + encodeURIComponent(baseChapterId) +
        "&type=" + encodeURIComponent(type) +
        "&message=" + encodeURIComponent(message);

      try {
        const res = await fetch("api/report_add.php", {
          method: "POST",
          headers: { "Content-Type": "application/x-www-form-urlencoded" },
          body,
        });
        const data = await res.json();

        if (data.success) {
          showToast("Đã gửi báo lỗi, cảm ơn bạn!");
          reportForm.reset();
          closeReportModal();
        } else {
          const msg = data.message || "Gửi báo lỗi thất bại, vui lòng thử lại.";
          const lower = msg.toLowerCase();
          if (lower.indexOf("đăng nhập") !== -1 || data.need_login) {
            window.location.href = "login.php?redirect=" + encodeURIComponent(window.location.href);
          } else {
            showToast(msg, true);
          }
        }
      } catch (err) {
        console.error("report error:", err);
        showToast("Có lỗi kết nối, vui lòng thử lại sau.", true);
      }
    });
  }
})();
