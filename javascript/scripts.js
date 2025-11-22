document.addEventListener("DOMContentLoaded", function () {
  // Modal confirmation functionality
  function showConfirmationModal(
    message,
    confirmCallback,
    cancelCallback = null
  ) {
    // Create modal overlay
    const modalOverlay = document.createElement("div");
    modalOverlay.className = "modal-overlay";

    // Create modal content
    const modalContent = document.createElement("div");
    modalContent.className = "modal-content";

    // Create modal message
    const modalMessage = document.createElement("p");
    modalMessage.textContent = message;

    // Create button container
    const buttonContainer = document.createElement("div");
    buttonContainer.className = "modal-buttons";

    // Create confirm button
    const confirmButton = document.createElement("button");
    confirmButton.className = "btn btn-primary";
    confirmButton.textContent = "Confirm";
    confirmButton.addEventListener("click", function () {
      document.body.removeChild(modalOverlay);
      if (confirmCallback) confirmCallback();
    });

    // Create cancel button
    const cancelButton = document.createElement("button");
    cancelButton.className = "btn btn-primary-delete";
    cancelButton.textContent = "Cancel";
    cancelButton.addEventListener("click", function () {
      document.body.removeChild(modalOverlay);
      if (cancelCallback) cancelCallback();
    });

    // Assemble modal
    buttonContainer.appendChild(confirmButton);
    buttonContainer.appendChild(cancelButton);
    modalContent.appendChild(modalMessage);
    modalContent.appendChild(buttonContainer);
    modalOverlay.appendChild(modalContent);

    // Add to document
    document.body.appendChild(modalOverlay);
  }

  // CSS for modal
  const style = document.createElement("style");
  style.textContent = `
    .modal-overlay {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background-color: rgba(0, 0, 0, 0.5);
      display: flex;
      justify-content: center;
      align-items: center;
      z-index: 1000;
    }
    
    .modal-content {
      background-color: white;
      padding: 20px;
      border-radius: 8px;
      max-width: 400px;
      width: 90%;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }
    
    .modal-buttons {
      display: flex;
      justify-content: flex-end;
      gap: 10px;
      margin-top: 20px;
    }

    .swal-title-custom {
    font-size: 1.5rem;
    font-weight: bold;
    }

    `;
  document.head.appendChild(style);

  // Image preview functionality
  function previewImage(input) {
    var preview = document.getElementById("cover-preview");
    if (input.files && input.files[0]) {
      var reader = new FileReader();

      reader.onload = function (e) {
        preview.src = e.target.result;
        preview.style.display = "block";
      };

      reader.readAsDataURL(input.files[0]);
    } else {
      preview.style.display = "none";
    }
  }

  // Expose the function globally
  window.previewImage = previewImage;

  // Toggle between login and registration forms
  const loginForm = document.getElementById("loginForm");
  const registerForm = document.getElementById("registerForm");
  const switchToRegister = document.getElementById("switchToRegister");
  const switchToLogin = document.getElementById("switchToLogin");
  const loginBtn = document.getElementById("loginBtn");
  const registerBtn = document.getElementById("registerBtn");

  function showLoginForm() {
    if (loginForm && registerForm) {
      loginForm.style.display = "block";
      registerForm.style.display = "none";
    }
  }

  function showRegisterForm() {
    if (loginForm && registerForm) {
      loginForm.style.display = "none";
      registerForm.style.display = "block";
    }
  }

  if (switchToRegister) {
    switchToRegister.addEventListener("click", function (e) {
      e.preventDefault();
      showRegisterForm();
    });
  }

  if (switchToLogin) {
    switchToLogin.addEventListener("click", function (e) {
      e.preventDefault();
      showLoginForm();
    });
  }

  if (loginBtn) {
    loginBtn.addEventListener("click", showLoginForm);
  }

  if (registerBtn) {
    registerBtn.addEventListener("click", showRegisterForm);
  }

  // Mobile toggle functionality - Updated with your new code
  const mobileToggle = document.querySelector(".mobile-toggle");
  const navLinks = document.querySelector(".nav-links");
  const hamburgerBars = document.querySelectorAll(".hamburger .bar");

  // Function to handle menu toggle with improved animation handling
  function toggleMenu() {
    // Toggle active classes
    navLinks.classList.toggle("active");
    mobileToggle.classList.toggle("active");

    // Handle display property for PHP condition
    if (navLinks.style.display === "none") {
      navLinks.style.display = "flex";
    }

    // Force browser to recalculate styles for smoother transitions
    if (navLinks.classList.contains("active")) {
      // Small delay to ensure transitions run properly
      setTimeout(() => {
        navLinks.querySelectorAll("a").forEach((link, index) => {
          link.style.transitionDelay = 0.1 * (index + 1) + "s";
        });
      }, 10);
    } else {
      // Reset transitions when closing
      navLinks.querySelectorAll("a").forEach((link) => {
        link.style.transitionDelay = "0s";
      });
    }
  }

  if (mobileToggle && navLinks) {
    mobileToggle.addEventListener("click", function (event) {
      event.stopPropagation();
      toggleMenu();
    });

    // Close menu when clicking outside
    document.addEventListener("click", function (event) {
      const isClickInside =
        mobileToggle.contains(event.target) || navLinks.contains(event.target);
      if (!isClickInside && navLinks.classList.contains("active")) {
        toggleMenu();
      }
    });

    // Handle window resize
    window.addEventListener("resize", function () {
      if (window.innerWidth > 768 && navLinks.classList.contains("active")) {
        navLinks.classList.remove("active");
        mobileToggle.classList.remove("active");
      }
    });
  }

  // Tab switching for login forms
  const studentTab = document.getElementById("studentTab");
  const adminTab = document.getElementById("adminTab");
  const studentContent = document.getElementById("studentLoginContent");
  const adminContent = document.getElementById("adminLoginContent");

  if (studentTab && adminTab) {
    studentTab.addEventListener("click", function () {
      studentTab.classList.add("active");
      adminTab.classList.remove("active");
      studentContent.classList.add("active");
      adminContent.classList.remove("active");
    });

    adminTab.addEventListener("click", function () {
      adminTab.classList.add("active");
      studentTab.classList.remove("active");
      adminContent.classList.add("active");
      studentContent.classList.remove("active");
    });
  }

  // Action button confirmations

  // Handle logout button click with SweetAlert2
  const logoutBtn = document.getElementById("logoutBtn");
  if (logoutBtn) {
    logoutBtn.addEventListener("click", function (e) {
      e.preventDefault();
      const logoutUrl = this.getAttribute("href");

      Swal.fire({
        title: "Are you sure you want to logout?",
        imageUrl: "image/icons/logout.png",
        imageWidth: 100,
        imageHeight: 100,
        showCancelButton: true,
        confirmButtonText: "Confirm",
        cancelButtonText: "Cancel",
        confirmButtonColor: "#4361ee",
        cancelButtonColor: "#6c757d",
        customClass: {
          title: "swal-title-custom",
        },
      }).then((result) => {
        if (result.isConfirmed) {
          window.location.href = logoutUrl;
        }
      });
    });
  }

  // Delete book confirmation
  const deleteBookBtns = document.querySelectorAll(
    ".action-btn.btn-primary-delete"
  );
  deleteBookBtns.forEach((btn) => {
    if (btn.getAttribute("onclick")) {
      btn.removeAttribute("onclick");
      btn.addEventListener("click", function (e) {
        e.preventDefault();

        Swal.fire({
          title: "Are you sure you want to delete this item?",
          imageUrl: "image/icons/delete.png",
          imageWidth: 100,
          imageHeight: 100,
          showCancelButton: true,
          confirmButtonText: "Confirm",
          cancelButtonText: "Cancel",
          confirmButtonColor: "#4361ee",
          cancelButtonColor: "#6c757d",
          customClass: {
            title: "swal-title-custom",
          },
        }).then((result) => {
          if (result.isConfirmed) {
            window.location.href = btn.getAttribute("href");
          }
        });
      });
    }
  });

  // QR code scanner for admin
  // Check if we're on admin page and add scanner link if needed
  const isAdminUser = document.body.classList.contains("admin-user");
  if (isAdminUser) {
    // Find sidebar
    const sidebar = document.querySelector(".sidebar-menu");

    // Check if QR scanner link already exists
    const existingLink = document.getElementById("scanQrLink");

    // If sidebar exists and link doesn't exist yet, add the scanner link
    if (sidebar && !existingLink) {
      const manageBooksLink = document.getElementById("manageBooksLink");

      if (manageBooksLink) {
        const scannerListItem = document.createElement("li");
        const scannerLink = document.createElement("a");
        scannerLink.href = "scan_qr.php";
        scannerLink.id = "scanQrLink";
        scannerLink.innerHTML = '<i class="fa fa-qrcode"></i> Scan QR Code';

        if (window.location.href.includes("scan_qr.php")) {
          scannerLink.classList.add("active");
        }

        scannerListItem.appendChild(scannerLink);
        sidebar.insertBefore(scannerListItem, manageBooksLink.parentNode);
      }

    }
  }
});

document.addEventListener("DOMContentLoaded", function () {
  // Sidebar toggle functionality for mobile
  function setupMobileSidebar() {
    const sidebar = document.getElementById("sidebar");

    if (!sidebar) return;

    // Create toggle button
    const toggleButton = document.createElement("button");
    toggleButton.className = "sidebar-toggle";
    toggleButton.innerHTML = "☰";
    toggleButton.setAttribute("aria-label", "Toggle navigation");

    // Create overlay
    const overlay = document.createElement("div");
    overlay.className = "sidebar-overlay";

    // Create close button
    const closeButton = document.createElement("button");
    closeButton.className = "sidebar-close";
    closeButton.innerHTML = "✕";
    closeButton.setAttribute("aria-label", "Close navigation");

    // Add close button to sidebar
    sidebar.appendChild(closeButton);

    // Add elements to DOM
    document.body.appendChild(toggleButton);
    document.body.appendChild(overlay);

    // Toggle sidebar when button is clicked
    toggleButton.addEventListener("click", function () {
      sidebar.classList.add("active");
      overlay.style.display = "block";
      document.body.style.overflow = "hidden"; // Prevent scrolling
    });

    // Close sidebar when overlay or close button is clicked
    function closeSidebar() {
      sidebar.classList.remove("active");
      overlay.style.display = "none";
      document.body.style.overflow = ""; // Re-enable scrolling
    }

    overlay.addEventListener("click", closeSidebar);
    closeButton.addEventListener("click", closeSidebar);

    // Close sidebar when a link is clicked
    const sidebarLinks = sidebar.querySelectorAll("a");
    sidebarLinks.forEach((link) => {
      link.addEventListener("click", function () {
        if (window.innerWidth <= 768) {
          closeSidebar();
        }
      });
    });

    // Handle logout button in mobile sidebar
    const logoutBtnMobile = document.getElementById("logoutBtnMobile");
    if (logoutBtnMobile) {
      logoutBtnMobile.addEventListener("click", function (e) {
        e.preventDefault();
        const logoutUrl = this.getAttribute("href");

        Swal.fire({
          title: "Are you sure you want to logout?",
          imageUrl: "image/icons/logout.png",
          imageWidth: 100,
          imageHeight: 100,
          showCancelButton: true,
          confirmButtonText: "Confirm",
          cancelButtonText: "Cancel",
          confirmButtonColor: "#4361ee",
          cancelButtonColor: "#6c757d",
          customClass: {
            title: "swal-title-custom",
          },
        }).then((result) => {
          if (result.isConfirmed) {
            window.location.href = logoutUrl;
          }
        });
      });
    }

    // Handle resize events
    window.addEventListener("resize", function () {
      if (window.innerWidth > 768) {
        sidebar.classList.remove("active");
        overlay.style.display = "none";
        document.body.style.overflow = "";
      }
    });
  }

  // Initialize mobile sidebar
  setupMobileSidebar();

  // Highlight current page in sidebar
  function highlightCurrentPage() {
    const currentPath = window.location.pathname;
    const sidebarLinks = document.querySelectorAll(".sidebar-menu a");

    sidebarLinks.forEach((link) => {
      const linkPath = link.getAttribute("href");
      if (currentPath.includes(linkPath) && linkPath !== "#") {
        link.classList.add("active");
      }
    });
  }

  highlightCurrentPage();
});
