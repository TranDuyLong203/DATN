// assets/js/main.js

document.addEventListener("DOMContentLoaded", function () {
  console.log("main.js loaded");

  // =======================
  // 1. NÚT SCROLL TO TOP
  // =======================
  const scrollTopBtn = document.getElementById("scrollTop");

  if (scrollTopBtn) {
    window.addEventListener("scroll", () => {
      if (window.pageYOffset > 300) {
        scrollTopBtn.classList.add("visible");
      } else {
        scrollTopBtn.classList.remove("visible");
      }
    });

    scrollTopBtn.addEventListener("click", () => {
      window.scrollTo({
        top: 0,
        behavior: "smooth",
      });
    });
  }

  // =======================
  // 2. DROPDOWN USER (avatar)
  // =======================
  const dropdown = document.querySelector(".user-dropdown");
  if (dropdown) {
    const toggle = dropdown.querySelector(".user-toggle");
    const menu = dropdown.querySelector(".user-menu");

    document.addEventListener("click", function (e) {
      if (toggle.contains(e.target)) {
        const isOpen = menu.style.display === "block";
        menu.style.display = isOpen ? "none" : "block";
      } else if (!menu.contains(e.target)) {
        menu.style.display = "none";
      }
    });
  }

  // =======================
  // 3. GỢI Ý TÌM TRUYỆN TRÊN HEADER
  // =======================

  // tìm form.search-box (dù là <form> hay <div> mình vẫn xử lý được)
  const searchBox = document.querySelector("form.search-box, .search-box");
  console.log("searchBox found?", !!searchBox);
  if (!searchBox) return;

  // ưu tiên input name="q", nếu không có thì fallback input[type=text]
  let input = searchBox.querySelector('input[name="q"]');
  if (!input) {
    input = searchBox.querySelector('input[type="text"]');
  }
  console.log("search input found?", !!input);
  if (!input) return;

  const suggestBox = document.createElement("div");
  suggestBox.className = "search-suggest";
  searchBox.appendChild(suggestBox);

  let timer = null;

  function clearSuggest() {
    suggestBox.innerHTML = "";
    suggestBox.style.display = "none";
  }

  input.addEventListener("input", function () {
    const q = this.value.trim();
    if (timer) clearTimeout(timer);

    if (q.length < 1) {
      clearSuggest();
      return;
    }

    // debounce 200ms
    timer = setTimeout(() => {
      const url = "api/search_suggest.php?q=" + encodeURIComponent(q);
      console.log("fetch suggest:", url);

      fetch(url)
        .then((res) => res.json())
        .then((data) => {
          console.log("suggest data:", data);
          if (!Array.isArray(data) || data.length === 0) {
            clearSuggest();
            return;
          }

          suggestBox.innerHTML = "";
          data.forEach((item) => {
            const btn = document.createElement("button");
            btn.type = "button";
            btn.className = "search-suggest-item";
            btn.dataset.id = item.id;
            btn.textContent = item.title;
            suggestBox.appendChild(btn);
          });
          suggestBox.style.display = "block";
        })
        .catch((err) => {
          console.error("suggest error:", err);
          clearSuggest();
        });
    }, 200);
  });

  // click vào gợi ý → sang trang truyện
  suggestBox.addEventListener("click", function (e) {
    const item = e.target.closest(".search-suggest-item");
    if (!item) return;
    const id = item.dataset.id;
    if (!id) return;

    window.location.href = "manga.php?id=" + encodeURIComponent(id);
  });

  // click ra ngoài thì ẩn dropdown
  document.addEventListener("click", function (e) {
    if (!searchBox.contains(e.target)) {
      clearSuggest();
    }
  });

  // nhấn ESC để ẩn
  input.addEventListener("keydown", function (e) {
    if (e.key === "Escape") {
      clearSuggest();
      this.blur();
    }
  });
});
