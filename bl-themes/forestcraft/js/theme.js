document.addEventListener("DOMContentLoaded", function () {
  var burger = document.getElementById("fc-burger-btn");
  var navBar = document.getElementById("fc-nav-bar");
  if (burger && navBar) {
    burger.addEventListener("click", function () {
      var opened = navBar.classList.toggle("is-open");
      burger.setAttribute("aria-expanded", opened ? "true" : "false");
    });
  }

  var scrollBtn = document.getElementById("fc-scroll-top");
  if (scrollBtn) {
    var toggleScrollBtn = function () {
      if (window.pageYOffset > 360) {
        scrollBtn.classList.add("is-visible");
      } else {
        scrollBtn.classList.remove("is-visible");
      }
    };
    window.addEventListener("scroll", toggleScrollBtn, { passive: true });
    toggleScrollBtn();

    scrollBtn.addEventListener("click", function () {
      window.scrollTo({ top: 0, behavior: "smooth" });
    });
  }
});
