/* ============================================
   SPARK DIGITS — Main JavaScript
   Handles: loader, navbar, mobile menu, scroll
   reveal, animated counters, portfolio filter,
   infinite logo scroll, testimonial slider,
   form validation, back-to-top.
   ============================================ */

document.addEventListener("DOMContentLoaded", function () {

  /* ---------- 1. PAGE LOADER ---------- */
  const loader = document.getElementById("loader");
  window.addEventListener("load", function () {
    setTimeout(function () {
      loader.classList.add("hide");
    }, 600);
  });
  // Fallback: hide loader after 2.5s even if load event is slow
  setTimeout(function () {
    loader.classList.add("hide");
  }, 2500);

  /* ---------- 2. NAVBAR SCROLL EFFECT ---------- */
  const navbar = document.getElementById("navbar");
  window.addEventListener("scroll", function () {
    if (window.scrollY > 60) {
      navbar.classList.add("scrolled");
    } else {
      navbar.classList.remove("scrolled");
    }
  });

  /* ---------- 3. MOBILE HAMBURGER MENU ---------- */
  const hamburger = document.getElementById("hamburger");
  const navMenu = document.getElementById("navMenu");

  hamburger.addEventListener("click", function () {
    hamburger.classList.toggle("active");
    navMenu.classList.toggle("active");
  });

  // Close menu when a link is clicked
  const navLinks = document.querySelectorAll(".nav-link, .nav-cta");
  navLinks.forEach(function (link) {
    link.addEventListener("click", function () {
      hamburger.classList.remove("active");
      navMenu.classList.remove("active");
    });
  });

  /* ---------- 4. SCROLL REVEAL (Intersection Observer) ---------- */
  const revealElements = document.querySelectorAll(".reveal");

  const revealObserver = new IntersectionObserver(
    function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add("visible");
          revealObserver.unobserve(entry.target);
        }
      });
    },
    { threshold: 0.15 }
  );

  revealElements.forEach(function (el) {
    revealObserver.observe(el);
  });

  /* ---------- 5. ANIMATED STAT COUNTERS ---------- */
  const statNumbers = document.querySelectorAll(".stat-number");

  const counterObserver = new IntersectionObserver(
    function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          animateCounter(entry.target);
          counterObserver.unobserve(entry.target);
        }
      });
    },
    { threshold: 0.5 }
  );

  statNumbers.forEach(function (el) {
    counterObserver.observe(el);
  });

  // Counts from 0 up to the data-target value
  function animateCounter(element) {
    var target = parseInt(element.getAttribute("data-target"), 10);
    var duration = 2000; // 2 seconds
    var startTime = null;

    function step(currentTime) {
      if (!startTime) startTime = currentTime;
      var progress = Math.min((currentTime - startTime) / duration, 1);
      // Ease-out for a smooth finish
      var eased = 1 - Math.pow(1 - progress, 3);
      element.textContent = Math.floor(eased * target);
      if (progress < 1) {
        requestAnimationFrame(step);
      } else {
        element.textContent = target;
      }
    }
    requestAnimationFrame(step);
  }

  /* ---------- 6. PORTFOLIO CATEGORY FILTER ---------- */
  const filterButtons = document.querySelectorAll(".filter-btn");
  const portfolioItems = document.querySelectorAll(".portfolio-item");

  filterButtons.forEach(function (btn) {
    btn.addEventListener("click", function () {
      // Update active button
      filterButtons.forEach(function (b) { b.classList.remove("active"); });
      btn.classList.add("active");

      var filter = btn.getAttribute("data-filter");
      portfolioItems.forEach(function (item) {
        var category = item.getAttribute("data-category");
        if (filter === "all" || category === filter) {
          item.classList.remove("hidden");
        } else {
          item.classList.add("hidden");
        }
      });
    });
  });

  /* ---------- 7. INFINITE CLIENT LOGO SCROLL ---------- */
  // Duplicate all logos once so the track can loop seamlessly
  const logoTrack = document.getElementById("logoTrack");
  if (logoTrack) {
    var logos = logoTrack.innerHTML;
    logoTrack.innerHTML = logos + logos; // double the content
  }

  /* ---------- 8. TESTIMONIAL SLIDER ---------- */
  const track = document.getElementById("testimonialTrack");
  const slides = document.querySelectorAll(".testimonial-slide");
  const prevBtn = document.getElementById("prevBtn");
  const nextBtn = document.getElementById("nextBtn");
  const dotsContainer = document.getElementById("sliderDots");
  var currentIndex = 0;
  var autoInterval;

  // Create dot indicators
  slides.forEach(function (_, i) {
    var dot = document.createElement("button");
    dot.className = "dot" + (i === 0 ? " active" : "");
    dot.setAttribute("aria-label", "Go to testimonial " + (i + 1));
    dot.addEventListener("click", function () {
      goToSlide(i);
    });
    dotsContainer.appendChild(dot);
  });

  function updateSlider() {
    track.style.transform = "translateX(-" + currentIndex * 100 + "%)";
    var dots = dotsContainer.querySelectorAll(".dot");
    dots.forEach(function (dot, i) {
      dot.classList.toggle("active", i === currentIndex);
    });
  }

  function goToSlide(index) {
    currentIndex = (index + slides.length) % slides.length;
    updateSlider();
    resetAuto();
  }

  function nextSlide() { goToSlide(currentIndex + 1); }
  function prevSlide() { goToSlide(currentIndex - 1); }

  if (nextBtn) nextBtn.addEventListener("click", nextSlide);
  if (prevBtn) prevBtn.addEventListener("click", prevSlide);

  // Auto-advance every 5 seconds
  function startAuto() {
    autoInterval = setInterval(nextSlide, 5000);
  }
  function resetAuto() {
    clearInterval(autoInterval);
    startAuto();
  }
  startAuto();

  // Pause auto-slide on hover
  var slider = document.getElementById("testimonialSlider");
  if (slider) {
    slider.addEventListener("mouseenter", function () { clearInterval(autoInterval); });
    slider.addEventListener("mouseleave", startAuto);
  }

  /* ---------- 9. CONTACT FORM VALIDATION ---------- */
  const form = document.getElementById("contactForm");
  const formNote = document.getElementById("formNote");

  if (form) {
    form.addEventListener("submit", function (e) {
      e.preventDefault();
      var valid = true;

      // Helper: show or clear error for a field
      function validateField(id, errorId, message) {
        var field = document.getElementById(id);
        var error = document.getElementById(errorId);
        var group = field.closest(".form-group");
        if (!field.value.trim()) {
          error.textContent = message;
          group.classList.add("invalid");
          return false;
        }
        error.textContent = "";
        group.classList.remove("invalid");
        return true;
      }

      // Name
      if (!validateField("name", "nameError", "Please enter your name.")) valid = false;
      // Email (with basic format check)
      var emailField = document.getElementById("email");
      var emailError = document.getElementById("emailError");
      var emailGroup = emailField.closest(".form-group");
      var emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      if (!emailField.value.trim()) {
        emailError.textContent = "Please enter your email.";
        emailGroup.classList.add("invalid");
        valid = false;
      } else if (!emailPattern.test(emailField.value.trim())) {
        emailError.textContent = "Please enter a valid email address.";
        emailGroup.classList.add("invalid");
        valid = false;
      } else {
        emailError.textContent = "";
        emailGroup.classList.remove("invalid");
      }
      // Phone
      if (!validateField("phone", "phoneError", "Please enter your phone number.")) valid = false;
      // Service
      if (!validateField("service", "serviceError", "Please select a service.")) valid = false;
      // Message
      if (!validateField("message", "messageError", "Please write a message.")) valid = false;

      
if (valid) {

    var submitButton = form.querySelector(
        'button[type="submit"]'
    );

    submitButton.disabled = true;
    submitButton.textContent = "Sending...";

    fetch("backend/submit-enquiry.php", {
        method: "POST",
        body: new FormData(form)
    })
    .then(function (response) {
        return response.json().then(function (data) {
            if (!response.ok) {
                throw new Error(data.message);
            }
            return data;
        });
    })
    .then(function (data) {

        formNote.textContent = data.message;
        formNote.className = "form-note success";

        form.reset();

    })
    .catch(function (error) {

        formNote.textContent =
            error.message || "Something went wrong. Please try again.";

        formNote.className = "form-note error";

    })
    .finally(function () {

        submitButton.disabled = false;
        submitButton.textContent = "Send Message";

    });

} else {

    formNote.textContent =
        "Please fix the highlighted fields above.";

    formNote.className = "form-note error";
}

    });
  }

  /* ---------- 10. BACK TO TOP BUTTON ---------- */
  const backToTop = document.getElementById("backToTop");
  window.addEventListener("scroll", function () {
    if (window.scrollY > 500) {
      backToTop.classList.add("show");
    } else {
      backToTop.classList.remove("show");
    }
  });
  backToTop.addEventListener("click", function () {
    window.scrollTo({ top: 0, behavior: "smooth" });
  });

  /* ---------- 11. ACTIVE NAV LINK ON SCROLL ---------- */
  const sections = document.querySelectorAll("section[id]");
  const allNavLinks = document.querySelectorAll(".nav-menu .nav-link");

  window.addEventListener("scroll", function () {
    var currentSection = "";
    sections.forEach(function (section) {
      var sectionTop = section.offsetTop - 100;
      if (window.scrollY >= sectionTop) {
        currentSection = section.getAttribute("id");
      }
    });
    allNavLinks.forEach(function (link) {
      link.style.color = ""; // reset
      if (link.getAttribute("href") === "#" + currentSection) {
        link.style.color = "var(--accent-maroon)";
      }
    });
  });

}); // End DOMContentLoaded


document.querySelectorAll("#portfolioGrid .portfolio-item")
.forEach(card => {
    card.addEventListener("click", () => {

        const isOpen = card.classList.contains("is-expanded");

        document.querySelectorAll("#portfolioGrid .portfolio-item")
        .forEach(item => {
            item.classList.remove("is-expanded");
        });

        if (!isOpen) {
            card.classList.add("is-expanded");
        }

    });
});


/* Scroll progress */
const bar = document.getElementById('scrollProgress');
window.addEventListener('scroll', () => {
  const h = document.documentElement.scrollHeight - innerHeight;
  bar.style.transform = `scaleX(${scrollY / h})`;
}, { passive: true });

/* Custom cursor */
if (matchMedia('(hover:hover) and (pointer:fine)').matches) {
  
  addEventListener('mousemove', e => {
    mx = e.clientX; my = e.clientY;
    dot.style.transform = `translate(${mx}px,${my}px)`;
  });
  (function loop() {
    rx += (mx - rx) * 0.15; ry += (my - ry) * 0.15;
    ring.style.transform = `translate(${rx}px,${ry}px)`;
    requestAnimationFrame(loop);
  })();
  document.querySelectorAll('a,button,.portfolio-item,.service-card')
    .forEach(el => {
      el.addEventListener('mouseenter', () => ring.classList.add('grow'));
      el.addEventListener('mouseleave', () => ring.classList.remove('grow'));
    });

  /* 3D tilt on cards */
  document.querySelectorAll('.service-card,.why-card,.stat-card').forEach(card => {
    card.addEventListener('mousemove', e => {
      const r = card.getBoundingClientRect();
      const x = (e.clientX - r.left) / r.width - 0.5;
      const y = (e.clientY - r.top) / r.height - 0.5;
      card.style.transition = 'transform .1s';
      card.style.transform = `perspective(800px) rotateY(${x * 10}deg) rotateX(${-y * 10}deg) translateY(-6px)`;
    });
    card.addEventListener('mouseleave', () => {
      card.style.transition = '';
      card.style.transform = '';
    });
  });
}

/* Stagger reveal for grid cards */
document.querySelectorAll('.services-grid,.why-grid,.process-timeline,.stats-grid,.portfolio-grid')
  .forEach(grid => {
    [...grid.children].forEach((el, i) => {
      el.style.transitionDelay = (i % 4) * 0.12 + 's';
      el.addEventListener('transitionend', () => el.style.transitionDelay = '0s', { once: true });
    });
  });


  /* ===== Reliable scroll reveal ===== */
(function () {
  const items = document.querySelectorAll('.reveal');

  // Old browser hoy to badhu direct batavo
  if (!('IntersectionObserver' in window)) {
    items.forEach(el => el.classList.add('visible'));
    return;
  }

  const io = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('visible');
        io.unobserve(entry.target);
      }
    });
  }, { threshold: 0, rootMargin: '0px 0px -5% 0px' });

  items.forEach(el => io.observe(el));

  // Page load par jo kaik already screen par hoy to
  requestAnimationFrame(() => {
    items.forEach(el => {
      const r = el.getBoundingClientRect();
      if (r.top < innerHeight) el.classList.add('visible');
    });
  });
})();


/* ===== Seamless marquee ===== */
document.fonts.ready.then(() => {
  const track = document.getElementById('marqueeTrack');
  if (!track || track.children.length > 1) return;
  const group = track.querySelector('.marquee-group');
  const original = group.innerHTML;
  let guard = 0;
  while (group.offsetWidth < window.innerWidth && guard++ < 20) {
    group.insertAdjacentHTML('beforeend', original);
  }
  track.appendChild(group.cloneNode(true));
});


