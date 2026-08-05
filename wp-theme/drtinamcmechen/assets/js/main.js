/**
 * Dr. Tina McMechen site — front-end behavior for the static rebuild.
 *
 * This intentionally rebuilds equivalent user-facing behavior for the
 * interactive widgets found in the original React build (mobile menu,
 * FAQ accordion, chapter-preview flipbook, form handling). None of this
 * was ported from the original minified bundle — there was no readable
 * source to port from (see the migration assessment) — it's a fresh,
 * behaviorally-equivalent implementation in plain JS with no dependencies.
 */
(function () {
  "use strict";

  /* ---------- Mobile nav toggle ---------- */
  var menuToggle = document.getElementById("mobile-menu-toggle");
  var mobileMenu = document.getElementById("mobile-menu");

  if (menuToggle && mobileMenu) {
    menuToggle.addEventListener("click", function () {
      var isOpen = mobileMenu.classList.contains("flex");
      mobileMenu.classList.toggle("hidden", isOpen);
      mobileMenu.classList.toggle("flex", !isOpen);
      menuToggle.setAttribute("aria-expanded", String(!isOpen));
    });

    // Close the mobile menu after a nav link is tapped.
    mobileMenu.querySelectorAll("a").forEach(function (link) {
      link.addEventListener("click", function () {
        mobileMenu.classList.add("hidden");
        mobileMenu.classList.remove("flex");
        menuToggle.setAttribute("aria-expanded", "false");
      });
    });
  }

  /* ---------- FAQ accordion ---------- */
  document.querySelectorAll(".faq-trigger").forEach(function (trigger) {
    trigger.addEventListener("click", function () {
      var panel = trigger.nextElementSibling;
      var expanded = trigger.getAttribute("aria-expanded") === "true";

      trigger.setAttribute("aria-expanded", String(!expanded));
      if (panel) {
        panel.classList.toggle("hidden", expanded);
      }
      var chevron = trigger.querySelector(".faq-chevron");
      if (chevron) {
        chevron.style.transform = expanded ? "" : "rotate(180deg)";
      }
    });
  });

  /* ---------- Free chapter preview (flipbook) ----------
     Source only contained 2 of 8 page images ("Foreword" and "Chapter 1"),
     see CONTENT-TODO.md #3. This wiring is ready for the remaining pages
     once the client supplies them — just extend the `pages` array below. */
  var flipbookRoot = document.querySelector("[data-flipbook]");
  if (flipbookRoot) {
    /* Image base path — window.drtinamcmechenAssets is localized by functions.php
       (drtinamcmechen_assets()) to the theme's actual assets/images URL. The
       "./assets/images/" fallback keeps this file working if it's ever loaded
       outside WordPress (e.g. the phase-1 static preview harness). */
    var imgBase = (window.drtinamcmechenAssets && window.drtinamcmechenAssets.imagesUrl) || "./assets/images/";
    var pages = [
      { src: imgBase + "chapter-preview-foreword.jpg", alt: "Foreword" },
      { src: imgBase + "chapter-preview-chapter-1.jpg", alt: "Chapter 1" }
      // Additional pages go here once supplied by the client.
    ];
    var totalPages = parseInt(flipbookRoot.getAttribute("data-total-pages"), 10) || pages.length;
    var totalSpreads = parseInt(flipbookRoot.getAttribute("data-total-spreads"), 10) || Math.ceil(totalPages / 2);
    var currentIndex = 0;

    var img = flipbookRoot.querySelector("#page-img-1");
    var prevBtn = flipbookRoot.querySelector("#prev-page-btn");
    var nextBtn = flipbookRoot.querySelector("#next-page-btn");
    var spreadLabel = flipbookRoot.querySelector("[data-spread-label]");
    var pageLabel = flipbookRoot.querySelector("[data-page-label]");

    function render() {
      var page = pages[currentIndex];
      if (img && page) {
        img.src = page.src;
        img.alt = page.alt;
      }
      if (spreadLabel) {
        var spreadNum = Math.floor(currentIndex / 2) + 1;
        spreadLabel.textContent = "Spread " + spreadNum + " of " + totalSpreads + " (Pages " + (currentIndex * 1 + 1) + "-" + Math.min(currentIndex + 2, totalPages) + ")";
      }
      if (pageLabel) {
        pageLabel.textContent = "Page " + (currentIndex + 1) + " of " + totalPages;
      }
      if (prevBtn) prevBtn.disabled = currentIndex === 0;
      if (nextBtn) nextBtn.disabled = currentIndex >= pages.length - 1;
    }

    if (prevBtn) {
      prevBtn.addEventListener("click", function () {
        if (currentIndex > 0) {
          currentIndex -= 1;
          render();
        }
      });
    }
    if (nextBtn) {
      nextBtn.addEventListener("click", function () {
        if (currentIndex < pages.length - 1) {
          currentIndex += 1;
          render();
        }
      });
    }
    render();
  }

  /* ---------- Forms ----------
     WordPress backend (Milestone 4): submits via fetch() to
     wp-admin/admin-ajax.php, handled by drtinamcmechen_handle_form_submit()
     in functions.php, which emails the site owner with wp_mail() — no
     plugin, no client credentials. window.drtinamcmechenForms is localized
     by functions.php (drtinamcmechen_assets()) with the AJAX URL + nonce; if
     that's missing (e.g. this file loaded outside WordPress, like the
     static-preview harness), submissions fall back to the old
     preview-only message instead of silently failing a fetch to nowhere. */
  document.querySelectorAll("form[data-form]").forEach(function (form) {
    form.addEventListener("submit", function (event) {
      event.preventDefault();
      var name = form.getAttribute("data-form");
      var submitBtn = form.querySelector('[type="submit"]');

      function showNotice(text, isError) {
        var existing = form.querySelector("[data-form-notice]");
        if (existing) existing.remove();
        var notice = document.createElement("p");
        notice.setAttribute("data-form-notice", "1");
        notice.className = "mt-3 text-xs font-sans font-semibold rounded px-3 py-2 border " +
          (isError ? "text-navy bg-white border-gold/40" : "text-navy bg-gold/10 border-gold/30");
        notice.textContent = text;
        form.appendChild(notice);
      }

      var forms = window.drtinamcmechenForms;
      if (!forms || !forms.ajaxUrl) {
        // No WordPress context available — same placeholder behavior as before.
        showNotice(
          name === "newsletter"
            ? "Thanks for signing up! (Preview only — this isn't sending anywhere yet.)"
            : "Thanks for reaching out! (Preview only — this isn't sending anywhere yet.)",
          false
        );
        return;
      }

      var data = new FormData(form);
      data.append("action", "drtinamcmechen_form_submit");
      data.append("form_type", name);
      data.append("nonce", forms.nonce);

      if (submitBtn) submitBtn.disabled = true;

      fetch(forms.ajaxUrl, { method: "POST", body: data, credentials: "same-origin" })
        .then(function (res) { return res.json(); })
        .then(function (json) {
          if (json && json.success) {
            showNotice(
              name === "newsletter" ? "Thanks for signing up!" : "Thanks for reaching out! We'll be in touch soon.",
              false
            );
            form.reset();
          } else {
            var msg = (json && json.data && json.data.message) || "Something went wrong.";
            showNotice(
              msg + " Please email tinamcmechen@gmail.com directly in the meantime.",
              true
            );
          }
        })
        .catch(function () {
          showNotice(
            "Something went wrong sending this. Please email tinamcmechen@gmail.com directly in the meantime.",
            true
          );
        })
        .finally(function () {
          if (submitBtn) submitBtn.disabled = false;
        });
    });
  });

  /* ---------- Modals (e.g. book "Learn More") ---------- */
  document.querySelectorAll("[data-open-modal]").forEach(function (trigger) {
    trigger.addEventListener("click", function () {
      var modal = document.getElementById(trigger.getAttribute("data-open-modal"));
      if (modal) {
        modal.classList.remove("hidden");
        modal.classList.add("flex");
        document.body.classList.add("overflow-hidden");
      }
    });
  });
  document.querySelectorAll("[data-close-modal]").forEach(function (closer) {
    closer.addEventListener("click", function () {
      var modal = closer.closest('[role="dialog"]');
      if (modal) {
        modal.classList.add("hidden");
        modal.classList.remove("flex");
        document.body.classList.remove("overflow-hidden");
      }
    });
  });
  document.addEventListener("keydown", function (event) {
    if (event.key === "Escape") {
      document.querySelectorAll('[role="dialog"]:not(.hidden)').forEach(function (modal) {
        modal.classList.add("hidden");
        modal.classList.remove("flex");
        document.body.classList.remove("overflow-hidden");
      });
    }
  });

  /* ---------- Testimonial carousel ---------- */
  var carousel = document.querySelector("[data-carousel]");
  if (carousel) {
    var slides = Array.prototype.slice.call(carousel.querySelectorAll(".testimonial-slide"));
    var dotsWrap = document.querySelector("[data-carousel-dots]");
    var dots = dotsWrap ? Array.prototype.slice.call(dotsWrap.querySelectorAll("[data-carousel-dot]")) : [];
    var activeSlide = 0;

    function showSlide(index) {
      activeSlide = (index + slides.length) % slides.length;
      slides.forEach(function (slide, i) {
        slide.classList.toggle("hidden", i !== activeSlide);
      });
      dots.forEach(function (dot, i) {
        var isActive = i === activeSlide;
        dot.classList.toggle("w-8", isActive);
        dot.classList.toggle("bg-gold", isActive);
        dot.classList.toggle("w-1.5", !isActive);
        dot.classList.toggle("bg-gold/30", !isActive);
      });
    }

    var prevBtn = document.querySelector("[data-carousel-prev]");
    var nextBtn = document.querySelector("[data-carousel-next]");
    if (prevBtn) prevBtn.addEventListener("click", function () { showSlide(activeSlide - 1); });
    if (nextBtn) nextBtn.addEventListener("click", function () { showSlide(activeSlide + 1); });
    dots.forEach(function (dot, i) {
      dot.addEventListener("click", function () { showSlide(i); });
    });
  }
})();
