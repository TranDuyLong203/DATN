// assets/js/admin.js
(function () {
  // Hàm render biểu đồ – có thể được gọi nhiều lần, nhưng chỉ vẽ 1 lần
  function renderDashboardCharts() {
    // Nếu đã vẽ rồi thì thôi
    if (renderDashboardCharts._done) return;

    // Phải có dữ liệu + Chart.js
    if (!window.nqtDashboardData || typeof Chart === "undefined") return;

    renderDashboardCharts._done = true;

    const data = window.nqtDashboardData;

    // ===== Biểu đồ 1: Xu – Nạp / Chi / Còn lại =====
    const xuCanvas = document.getElementById("xuPieChart");
    if (xuCanvas) {
      new Chart(xuCanvas.getContext("2d"), {
        type: "doughnut",
        data: {
          labels: ["Xu đã nạp", "Xu đã chi", "Xu còn lại"],
          datasets: [
            {
              data: [data.xu.topup, data.xu.spend, data.xu.remain],
              backgroundColor: [
                "rgba(96, 165, 250, 0.9)",  // xanh dương
                "rgba(248, 113, 113, 0.9)", // đỏ
                "rgba(52, 211, 153, 0.9)",  // xanh lá
              ],
              borderWidth: 0,
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          cutout: "55%",
          animation: {
            duration: 900,
            easing: "easeOutQuart",
          },
          plugins: {
            legend: {
              position: "bottom",
              labels: {
                boxWidth: 14,
                boxHeight: 14,
              },
            },
            tooltip: {
              enabled: true,
            },
          },
        },
      });
    }

    // ===== Biểu đồ 2: Trạng thái yêu cầu nạp =====
    const statusCanvas = document.getElementById("topupStatusChart");
    if (statusCanvas) {
      new Chart(statusCanvas.getContext("2d"), {
        type: "doughnut",
        data: {
          labels: ["Pending", "Approved", "Rejected"],
          datasets: [
            {
              data: [
                data.topupStatus.pending,
                data.topupStatus.approved,
                data.topupStatus.rejected,
              ],
              backgroundColor: [
                "rgba(234, 179, 8, 0.9)",   // vàng
                "rgba(34, 197, 94, 0.9)",   // xanh
                "rgba(248, 113, 113, 0.9)", // đỏ
              ],
              borderWidth: 0,
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          cutout: "55%",
          animation: {
            duration: 900,
            easing: "easeOutQuart",
          },
          plugins: {
            legend: {
              position: "bottom",
              labels: {
                boxWidth: 14,
                boxHeight: 14,
              },
            },
            tooltip: {
              enabled: true,
            },
          },
        },
      });
    }
  }

  // Gắn ra global để dashboard.php có thể gọi
  window.nqtInitDashboardCharts = renderDashboardCharts;

  // Thêm 1 đường backup: nếu data + Chart có sẵn tại DOMContentLoaded thì cũng vẽ
  document.addEventListener("DOMContentLoaded", renderDashboardCharts);
})();
// assets/js/admin.js
(function () {
  /* ===========================
     1. HIGHLIGHT LINK ĐANG ACTIVE
     =========================== */
  function initActiveSidebarLink() {
    var links = document.querySelectorAll(".admin-sidebar-link");
    if (!links.length) return;

    var path = window.location.pathname.split("/").pop(); // dashboard.php

    links.forEach(function (link) {
      var href = link.getAttribute("href") || "";
      var file = href.split("/").pop();

      if (file && file === path) {
        link.classList.add("is-active");
      }
    });
  }

  /* ===========================
     2. COLLAPSE SIDEBAR GROUP
     =========================== */
  function initSidebarGroups() {
    var groups = document.querySelectorAll(".admin-sidebar-group");
    if (!groups.length) return;

    groups.forEach(function (group) {
      var header = group.querySelector(".admin-sidebar-group-header");
      if (!header) return;

      header.addEventListener("click", function () {
        group.classList.toggle("is-collapsed");
      });
    });
  }

  /* ===========================
     3. AUTO HIDE ALERT
     =========================== */
  function initAlerts() {
    var alerts = document.querySelectorAll(".alert");
    alerts.forEach(function (el) {
      el.classList.add("alert-show");

      setTimeout(function () {
        el.style.transition = "opacity 0.35s ease-out, transform 0.35s ease-out";
        el.style.opacity = "0";
        el.style.transform = "translateY(-4px)";
        setTimeout(function () {
          if (el && el.parentNode) el.parentNode.removeChild(el);
        }, 380);
      }, 4000);
    });
  }

  /* ===========================
     4. SECTION REVEAL KHI SCROLL
     =========================== */
  function initSectionReveal() {
    var blocks = document.querySelectorAll(".section-block");
    if (!blocks.length) return;

    if (!("IntersectionObserver" in window)) {
      blocks.forEach(function (b) {
        b.classList.add("is-visible");
      });
      return;
    }

    var io = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add("is-visible");
            io.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.12 }
    );

    blocks.forEach(function (b) {
      io.observe(b);
    });
  }

  /* ===========================
     5. DATA-CONFIRM (CHO NÚT XOÁ / TỪ CHỐI)
     =========================== */
  function initDataConfirm() {
    document.body.addEventListener("click", function (e) {
      var target = e.target;

      // Nếu click vào icon/child thì đi lên parent có data-confirm
      while (target && target !== document.body && !target.dataset.confirm) {
        target = target.parentElement;
      }
      if (!target || !target.dataset || !target.dataset.confirm) return;

      var msg = target.dataset.confirm || "Bạn chắc chắn?";
      if (!window.confirm(msg)) {
        e.preventDefault();
        e.stopPropagation();
      }
    });
  }

  /* ===========================
     6. BIỂU ĐỒ DASHBOARD (Chart.js)
     =========================== */
  function renderDashboardCharts() {
    if (renderDashboardCharts._done) return;

    if (!window.nqtDashboardData || typeof window.Chart === "undefined") {
      return;
    }

    renderDashboardCharts._done = true;
    var data = window.nqtDashboardData;

    // ----- Biểu đồ 1: Xu nạp / chi / còn lại -----
    var xuCanvas = document.getElementById("xuPieChart");
    if (xuCanvas) {
      var ctxXu = xuCanvas.getContext("2d");
      new window.Chart(ctxXu, {
        type: "doughnut",
        data: {
          labels: ["Xu đã nạp", "Xu đã chi", "Xu còn lại"],
          datasets: [
            {
              data: [data.xu.topup, data.xu.spend, data.xu.remain],
              backgroundColor: [
                "rgba(59, 130, 246, 0.95)", // xanh dương
                "rgba(248, 113, 113, 0.95)", // đỏ
                "rgba(34, 197, 94, 0.95)", // xanh lá
              ],
              borderWidth: 0,
              hoverOffset: 6,
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          cutout: "55%",
          animation: {
            duration: 900,
            easing: "easeOutQuart",
          },
          plugins: {
            legend: {
              position: "bottom",
              labels: {
                color: "#e5e7eb",
                boxWidth: 14,
                boxHeight: 14,
                padding: 12,
              },
            },
            tooltip: {
              enabled: true,
              callbacks: {
                label: function (ctx) {
                  var label = ctx.label || "";
                  var value = ctx.raw || 0;
                  return label + ": " + value.toLocaleString("vi-VN") + " xu";
                },
              },
            },
          },
        },
      });
    }

    // ----- Biểu đồ 2: Trạng thái yêu cầu nạp -----
    var statusCanvas = document.getElementById("topupStatusChart");
    if (statusCanvas) {
      var ctxStatus = statusCanvas.getContext("2d");
      new window.Chart(ctxStatus, {
        type: "doughnut",
        data: {
          labels: ["Pending", "Approved", "Rejected"],
          datasets: [
            {
              data: [
                data.topupStatus.pending,
                data.topupStatus.approved,
                data.topupStatus.rejected,
              ],
              backgroundColor: [
                "rgba(234, 179, 8, 0.95)", // vàng
                "rgba(34, 197, 94, 0.95)", // xanh
                "rgba(248, 113, 113, 0.95)", // đỏ
              ],
              borderWidth: 0,
              hoverOffset: 6,
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          cutout: "55%",
          animation: {
            duration: 900,
            easing: "easeOutQuart",
          },
          plugins: {
            legend: {
              position: "bottom",
              labels: {
                color: "#e5e7eb",
                boxWidth: 14,
                boxHeight: 14,
                padding: 12,
              },
            },
            tooltip: {
              enabled: true,
              callbacks: {
                label: function (ctx) {
                  var label = ctx.label || "";
                  var value = ctx.raw || 0;
                  return label + ": " + value.toLocaleString("vi-VN");
                },
              },
            },
          },
        },
      });
    }
  }

  // Cho PHP gọi nếu muốn
  window.nqtInitDashboardCharts = renderDashboardCharts;

  /* ===========================
     DOM READY
     =========================== */
  document.addEventListener("DOMContentLoaded", function () {
    initActiveSidebarLink();
    initSidebarGroups();
    initAlerts();
    initSectionReveal();
    initDataConfirm();
    renderDashboardCharts();
  });
})();
// assets/js/admin.js
(function () {
  /* ===========================
     1. HIGHLIGHT LINK ĐANG ACTIVE
     =========================== */
  function initActiveSidebarLink() {
    var links = document.querySelectorAll(".admin-sidebar-link");
    if (!links.length) return;

    var path = window.location.pathname.split("/").pop(); // dashboard.php

    links.forEach(function (link) {
      var href = link.getAttribute("href") || "";
      var file = href.split("/").pop();

      if (file && file === path) {
        link.classList.add("is-active");
      }
    });
  }

  /* ===========================
     2. COLLAPSE SIDEBAR GROUP
     =========================== */
  function initSidebarGroups() {
    var groups = document.querySelectorAll(".admin-sidebar-group");
    if (!groups.length) return;

    groups.forEach(function (group) {
      var header = group.querySelector(".admin-sidebar-group-header");
      if (!header) return;

      header.addEventListener("click", function () {
        group.classList.toggle("is-collapsed");
      });
    });
  }

  /* ===========================
     3. AUTO HIDE ALERT
     =========================== */
  function initAlerts() {
    var alerts = document.querySelectorAll(".alert");
    alerts.forEach(function (el) {
      el.classList.add("alert-show");

      setTimeout(function () {
        el.style.transition = "opacity 0.35s ease-out, transform 0.35s ease-out";
        el.style.opacity = "0";
        el.style.transform = "translateY(-4px)";
        setTimeout(function () {
          if (el && el.parentNode) el.parentNode.removeChild(el);
        }, 380);
      }, 4000);
    });
  }

  /* ===========================
     4. SECTION REVEAL KHI SCROLL
     =========================== */
  function initSectionReveal() {
    var blocks = document.querySelectorAll(".section-block");
    if (!blocks.length) return;

    if (!("IntersectionObserver" in window)) {
      blocks.forEach(function (b) {
        b.classList.add("is-visible");
      });
      return;
    }

    var io = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add("is-visible");
            io.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.12 }
    );

    blocks.forEach(function (b) {
      io.observe(b);
    });
  }

  /* ===========================
     5. DATA-CONFIRM (CHO NÚT XOÁ / TỪ CHỐI)
     =========================== */
  function initDataConfirm() {
    document.body.addEventListener("click", function (e) {
      var target = e.target;

      // Nếu click vào icon/child thì đi lên parent có data-confirm
      while (target && target !== document.body && !target.dataset.confirm) {
        target = target.parentElement;
      }
      if (!target || !target.dataset || !target.dataset.confirm) return;

      var msg = target.dataset.confirm || "Bạn chắc chắn?";
      if (!window.confirm(msg)) {
        e.preventDefault();
        e.stopPropagation();
      }
    });
  }

  /* ===========================
     6. BIỂU ĐỒ DASHBOARD (Chart.js)
     =========================== */
  function renderDashboardCharts() {
    if (renderDashboardCharts._done) return;

    if (!window.nqtDashboardData || typeof window.Chart === "undefined") {
      return;
    }

    renderDashboardCharts._done = true;
    var data = window.nqtDashboardData;

    // ----- Biểu đồ 1: Xu nạp / chi / còn lại -----
    var xuCanvas = document.getElementById("xuPieChart");
    if (xuCanvas) {
      var ctxXu = xuCanvas.getContext("2d");
      new window.Chart(ctxXu, {
        type: "doughnut",
        data: {
          labels: ["Xu đã nạp", "Xu đã chi", "Xu còn lại"],
          datasets: [
            {
              data: [data.xu.topup, data.xu.spend, data.xu.remain],
              backgroundColor: [
                "rgba(59, 130, 246, 0.95)", // xanh dương
                "rgba(248, 113, 113, 0.95)", // đỏ
                "rgba(34, 197, 94, 0.95)", // xanh lá
              ],
              borderWidth: 0,
              hoverOffset: 6,
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          cutout: "55%",
          animation: {
            duration: 900,
            easing: "easeOutQuart",
          },
          plugins: {
            legend: {
              position: "bottom",
              labels: {
                color: "#e5e7eb",
                boxWidth: 14,
                boxHeight: 14,
                padding: 12,
              },
            },
            tooltip: {
              enabled: true,
              callbacks: {
                label: function (ctx) {
                  var label = ctx.label || "";
                  var value = ctx.raw || 0;
                  return label + ": " + value.toLocaleString("vi-VN") + " xu";
                },
              },
            },
          },
        },
      });
    }

    // ----- Biểu đồ 2: Trạng thái yêu cầu nạp -----
    var statusCanvas = document.getElementById("topupStatusChart");
    if (statusCanvas) {
      var ctxStatus = statusCanvas.getContext("2d");
      new window.Chart(ctxStatus, {
        type: "doughnut",
        data: {
          labels: ["Pending", "Approved", "Rejected"],
          datasets: [
            {
              data: [
                data.topupStatus.pending,
                data.topupStatus.approved,
                data.topupStatus.rejected,
              ],
              backgroundColor: [
                "rgba(234, 179, 8, 0.95)", // vàng
                "rgba(34, 197, 94, 0.95)", // xanh
                "rgba(248, 113, 113, 0.95)", // đỏ
              ],
              borderWidth: 0,
              hoverOffset: 6,
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          cutout: "55%",
          animation: {
            duration: 900,
            easing: "easeOutQuart",
          },
          plugins: {
            legend: {
              position: "bottom",
              labels: {
                color: "#e5e7eb",
                boxWidth: 14,
                boxHeight: 14,
                padding: 12,
              },
            },
            tooltip: {
              enabled: true,
              callbacks: {
                label: function (ctx) {
                  var label = ctx.label || "";
                  var value = ctx.raw || 0;
                  return label + ": " + value.toLocaleString("vi-VN");
                },
              },
            },
          },
        },
      });
    }
  }

  // Cho PHP gọi nếu muốn
  window.nqtInitDashboardCharts = renderDashboardCharts;

  /* ===========================
     DOM READY
     =========================== */
  document.addEventListener("DOMContentLoaded", function () {
    initActiveSidebarLink();
    initSidebarGroups();
    initAlerts();
    initSectionReveal();
    initDataConfirm();
    renderDashboardCharts();
  });
})();
