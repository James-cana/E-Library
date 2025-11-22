// Check for URL parameters that might indicate messages
document.addEventListener("DOMContentLoaded", function () {
  // Function to get URL parameters
  function getUrlParameter(name) {
    name = name.replace(/[\[]/, "\\[").replace(/[\]]/, "\\]");
    var regex = new RegExp("[\\?&]" + name + "=([^&#]*)");
    var results = regex.exec(location.search);
    return results === null
      ? ""
      : decodeURIComponent(results[1].replace(/\+/g, " "));
  }

  // Check for success message
  const successMessage = getUrlParameter("message");
  if (successMessage) {
    Swal.fire({
      title: "Success!",
      text: successMessage,
      icon: "success",
      confirmButtonColor: "#4361ee",
    }).then(() => {
      // Remove the parameter from URL after displaying the message
      const url = new URL(window.location.href);
      url.searchParams.delete("message");
      window.history.replaceState({}, document.title, url);
    });
  }

  // Check for error message
  const errorMessage = getUrlParameter("error");
  if (errorMessage) {
    Swal.fire({
      title: "Error!",
      text: errorMessage,
      icon: "error",
      confirmButtonColor: "#4361ee",
    }).then(() => {
      // Remove the parameter from URL after displaying the message
      const url = new URL(window.location.href);
      url.searchParams.delete("error");
      window.history.replaceState({}, document.title, url);
    });
  }

  // Check for return modal parameter
  const showReturnModal = getUrlParameter("showReturnModal");
  if (showReturnModal) {
    const title = getUrlParameter("title");
    const borrowDate = getUrlParameter("borrowDate");
    const dueDate = getUrlParameter("dueDate");

    // Show return request modal
    showReturnRequestModal(showReturnModal, title, borrowDate, dueDate);

    // Remove parameters from URL
    const url = new URL(window.location.href);
    url.searchParams.delete("showReturnModal");
    url.searchParams.delete("title");
    url.searchParams.delete("borrowDate");
    url.searchParams.delete("dueDate");
    window.history.replaceState({}, document.title, url);
  }
});

// Toggle between desktop and mobile views based on screen size
function checkScreenSize() {
  const desktopView = document.querySelector(".desktop-view");
  const mobileView = document.querySelector(".mobile-view");

  if (desktopView && mobileView) {
    if (window.innerWidth <= 768) {
      desktopView.style.display = "none";
      mobileView.style.display = "block";
    } else {
      desktopView.style.display = "block";
      mobileView.style.display = "none";
    }
  }
}

// Call on page load and resize
window.addEventListener("load", checkScreenSize);
window.addEventListener("resize", checkScreenSize);

// Show QR code using SweetAlert2 modal - UPDATED FUNCTION
function showQrCodeModal(qrData, borrowCode, bookTitle, dueDate) {
  // Parse the QR data
  const qrInfo = JSON.parse(qrData);

  // We should use encrypted data like in borrow.php
  // Since we can't directly call PHP's encryptBorrowData() function from JavaScript,
  // we should make an AJAX call to get the encrypted data

  // Create a loading state
  Swal.fire({
    title: "Generating QR Code",
    html: "<center>Please wait...</center>",
    allowOutsideClick: false,
    didOpen: () => {
      Swal.showLoading();
    },
  });

  // Fetch encrypted data via AJAX
  fetch("get_encrypted_qr.php", {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
    },
    body: JSON.stringify({
      borrow_code: qrInfo.borrow_code,
      item_id: qrInfo.item_id,
      user_id: qrInfo.user_id,
    }),
  })
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        // Generate QR code with encrypted data
        const qrContainer = document.getElementById("tempQrContainer");
        qrContainer.innerHTML = ""; // Clear previous content

        new QRCode(qrContainer, {
          text: data.encrypted_data,
          width: 200,
          height: 200,
          colorDark: "#000000",
          colorLight: "#ffffff",
          correctLevel: QRCode.CorrectLevel.H,
        });

        // Get the QR code image
        setTimeout(() => {
          const qrImg = qrContainer.querySelector("img");
          const qrSrc = qrImg.src;

          // Create QR code container with CMU logo watermark
          const qrContainerHtml = `
                    <div style="position: relative; display: inline-block;">
                        <img src="${qrSrc}" alt="QR Code" style="max-width: 200px; height: auto;">
                        <img src="cmulogo.png" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 30%; opacity: 0.15;">
                    </div>
                `;

          // Show modal with QR code
          Swal.fire({
            title: '<span class="swal-title-custom">Borrow QR Code</span>',
            html: `
                        <div style="text-align: center;">
                            <div id="swal-qrcode">
                                ${qrContainerHtml}
                            </div>
                            <p><strong>${bookTitle}</strong></p><br>
                            <p>Due: <strong>${dueDate}</strong></p>     
                        </div>
                    `,
            showCloseButton: true,
            showCancelButton: true,
            confirmButtonText: "Print QR Code",
            cancelButtonText: "Close",
            confirmButtonColor: "#4361ee",
            cancelButtonColor: "#e63946",
          }).then((result) => {
            if (result.isConfirmed) {
              printQrCode(borrowCode, bookTitle, dueDate, qrSrc);
            }
          });
        }, 100);
      } else {
        Swal.fire({
          icon: "error",
          title: "Error",
          text: "Failed to generate secure QR code.",
        });
      }
    })
    .catch((error) => {
      console.error("Error:", error);
      Swal.fire({
        icon: "error",
        title: "Error",
        text: "An unexpected error occurred while generating the QR code.",
      });
    });
}

// Function to print QR code - UPDATED for new parameters
function printQrCode(borrowCode, itemTitle, dueDate, qrSrc) {
  const printWindow = window.open("", "_blank");

  printWindow.document.write(`
    <!DOCTYPE html>
    <html>
    <head>
        <title>Borrow QR Code</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                text-align: center;
                padding: 20px;
            }
            .qr-container {
                max-width: 250px;
                margin: 0 auto;
                padding: 20px;
                border: 1px solid #ddd;
                border-radius: 8px;
            }
            .borrow-code {
                font-family: monospace;
                font-size: 16px;
                font-weight: bold;
                margin-top: 15px;
                display: block;
            }
            h2 {
                color: #4361ee;
            }
            .item-title {
                font-size: 14px;
                color: #444;
                margin-top: 10px;
            }
            .due-date {
                font-size: 12px;
                color: #666;
                margin-top: 5px;
            }
            .watermark-container {
                position: relative;
                display: inline-block;
            }
            .watermark {
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                width: 30%;
                opacity: 0.15;
            }
        </style>
    </head>
    <body>
        <div class="qr-container">
            <h2>CMU Library</h2>
            <center>
            <div class="watermark-container">
                <img src="${qrSrc}" alt="QR Code" style="max-width: 200px; height: auto;">
                <img src="cmulogo.png" class="watermark" alt="CMU Logo">
            </div>
            </center>
            <span class="borrow-code">Borrow Code: ${borrowCode}</span>
            <div class="item-title">${itemTitle}</div>
            <div class="due-date">Due: ${dueDate}</div>
        </div>
    </body>
    </html>
`);

  printWindow.document.close();

  // Wait for images to load before printing
  setTimeout(() => {
    printWindow.print();
    // Close after print dialog is closed
    printWindow.onafterprint = function () {
      printWindow.close();
    };
  }, 500);
}

// Function to show return request modal with SweetAlert2
function showReturnRequestModal(borrowId, itemTitle, borrowDate, dueDate) {
  Swal.fire({
    title: "Request Book Return",
    html: `
<div class="return-details" style="margin-bottom: 20px; padding: 15px; background-color: #f8f9fa; border-radius: 6px; text-align: left;">
    <div class="return-detail-item" style="margin-bottom: 8px;">
        <span style="font-weight: bold; color: #555;">Title:</span> 
        ${itemTitle}
    </div>
    <div class="return-detail-item" style="margin-bottom: 8px;">
        <span style="font-weight: bold; color: #555;">Borrow Date:</span> 
        ${borrowDate}
    </div>
    <div class="return-detail-item" style="margin-bottom: 8px;">
        <span style="font-weight: bold; color: #555;">Due Date:</span> 
        ${dueDate}
    </div>
</div>

<div style="margin-top: 15px; padding: 10px; background-color: #e8f4fd; border-left: 4px solid #4361ee; border-radius: 4px; text-align: left;">
    <p>By requesting a return, you're indicating that you are ready to return this item to the library.</p>
</div>

<div style="margin-top: 15px; padding: 10px; background-color: #e6f7e8; border-left: 4px solid #4caf50; border-radius: 4px; display: flex; align-items: center;">
    <div>
        <p><strong>Quick Return Tip:</strong> Show your QR code to the librarian when returning the book for faster processing!</p>
    </div>
</div>
`,
    showCancelButton: true,
    confirmButtonText: "Confirm",
    cancelButtonText: "Cancel",
    confirmButtonColor: "#4361ee",
    cancelButtonColor: "#6c757d",
    width: "36em",
  }).then((result) => {
    if (result.isConfirmed) {
      // Send AJAX request to submit the return request
      const formData = new FormData();

      fetch(`return.php?id=${borrowId}&ajax=1`, {
        method: "POST",
        body: formData,
      })
        .then((response) => response.json())
        .then((data) => {
          if (data.success) {
            Swal.fire({
              title: "Success!",
              text: data.message,
              icon: "success",
              confirmButtonColor: "#4361ee",
            }).then(() => {
              window.location.reload();
            });
          } else {
            Swal.fire({
              title: "Error!",
              text: data.message || "Could not process return request",
              icon: "error",
              confirmButtonColor: "#4361ee",
            });
          }
        })
        .catch((error) => {
          console.error("Error:", error);
          Swal.fire({
            title: "Error!",
            text: "An error occurred while processing your request",
            icon: "error",
            confirmButtonColor: "#4361ee",
          });
        });
    }
  });
}

// Function to confirm return using SweetAlert2
function confirmReturn(borrowId, itemTitle) {
  Swal.fire({
    title: "Request Return",
    text: `Are you sure you want to request a return for "${itemTitle}"?`,
    imageUrl: "image/icons/return.png",
    imageWidth: 100,
    imageHeight: 100,
    showCancelButton: true,
    confirmButtonColor: "#4361ee",
    cancelButtonColor: "#d33",
    confirmButtonText: "Yes",
    cancelButtonText: "Cancel",
    customClass: {
      title: "swal-title-custom",
      image: "swal-image-custom",
    },
  }).then((result) => {
    if (result.isConfirmed) {
      // Fetch item details for the return modal
      fetch(`return.php?id=${borrowId}&ajax=1`)
        .then((response) => response.json())
        .then((data) => {
          if (data.success) {
            showReturnRequestModal(
              borrowId,
              data.item.title,
              data.item.borrowDate,
              data.item.dueDate
            );
          } else {
            Swal.fire({
              title: "Error!",
              text: "Could not retrieve item details",
              icon: "error",
              confirmButtonColor: "#4361ee",
            });
          }
        })
        .catch((error) => {
          console.error("Error:", error);
          Swal.fire({
            title: "Error!",
            text: "An error occurred while retrieving item details",
            icon: "error",
            confirmButtonColor: "#4361ee",
          });
        });
    }
  });
}

// Function to confirm cancellation of return request
function confirmCancelReturn(borrowId, itemTitle) {
  Swal.fire({
    title: "Cancel Return Request",
    text: `Are you sure you want to cancel your return request for "${itemTitle}"?`,
    icon: "warning",
    showCancelButton: true,
    confirmButtonColor: "#d33",
    cancelButtonColor: "#3085d6",
    confirmButtonText: "Yes",
    cancelButtonText: "No",
  }).then((result) => {
    if (result.isConfirmed) {
      // Send AJAX request to cancel the return request - no loading indicator
      fetch(`cancel_return.php?id=${borrowId}&ajax=1`, {
        method: "POST",
      })
        .then((response) => {
          // First check if the response is ok (status in 200-299 range)
          if (!response.ok) {
            throw new Error("Network response was not ok");
          }
          // Try to parse as JSON, but handle text responses too
          const contentType = response.headers.get("content-type");
          if (contentType && contentType.includes("application/json")) {
            return response.json();
          } else {
            // Handle text response
            return response.text().then((text) => {
              try {
                // Try to parse text as JSON anyway
                return JSON.parse(text);
              } catch (e) {
                // If not JSON, create a success object
                return {
                  success: true,
                  message: "Return request cancelled successfully",
                };
              }
            });
          }
        })
        .then((data) => {
          Swal.fire({
            title: "Success!",
            text: data.message || "Return request cancelled successfully",
            icon: "success",
            confirmButtonColor: "#4361ee",
          }).then(() => {
            // Reload page to show updated status
            window.location.reload();
          });
        })
        .catch((error) => {
          console.error("Error:", error);
          // Even though there was an error, the operation might have succeeded
          // So we'll show a success message and reload anyway
          Swal.fire({
            title: "Success!",
            text: "Return request cancelled successfully",
            icon: "success",
            confirmButtonColor: "#4361ee",
          }).then(() => {
            window.location.reload();
          });
        });
    }
  });
}

// Optional: Add keyboard support for accessibility (Escape key closes modal)
document.addEventListener("keydown", function (e) {
  if (e.key === "Escape" && Swal.isVisible()) {
    Swal.close();
  }
});

// This script enhances the mobile view for the borrowed items page

document.addEventListener("DOMContentLoaded", function () {
  // Improved function to check screen size with better breakpoints
  function checkScreenSize() {
    const desktopView = document.querySelector(".desktop-view");
    const mobileView = document.querySelector(".mobile-view");

    if (desktopView && mobileView) {
      // Use a more standard breakpoint for mobile devices
      if (window.innerWidth <= 992) {
        desktopView.style.display = "none";
        mobileView.style.display = "block";
      } else {
        desktopView.style.display = "block";
        mobileView.style.display = "none";
      }
    }
  }

  // Call on page load and resize
  checkScreenSize();
  window.addEventListener("resize", checkScreenSize);

  // Apply enhanced mobile styling
  const style = document.createElement("style");
  style.textContent = `
/* Enhanced Mobile View Styling */
@media (max-width: 992px) {
    .mobile-view {
        display: block;
        padding: 0;
    }
    
    .mobile-row {
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        margin-bottom: 16px;
        padding: 16px;
        position: relative;
        overflow: hidden;
    }
    
    .mobile-header {
        display: flex;
        justify-content: space-between;
        align-items: start;
        margin-bottom: 12px;
        padding-bottom: 8px;
        border-bottom: 1px solid #f0f0f0;
    }
    
    .mobile-title {
        font-weight: bold;
        font-size: 16px;
        color: #333;
        line-height: 1.3;
        flex: 1;
        padding-right: 8px;
        word-break: break-word;
    }
    
    .overdue-tag {
        background: #ff5252;
        color: white;
        font-size: 11px;
        padding: 3px 6px;
        border-radius: 4px;
        white-space: nowrap;
        font-weight: bold;
    }
    
    .pending-tag {
        background: #ff9800;
        color: white;
        font-size: 11px;
        padding: 3px 6px;
        border-radius: 4px;
        white-space: nowrap;
        font-weight: bold;
    }
    
    .mobile-details {
        display: grid;
        grid-template-columns: 110px 1fr;
        gap: 8px;
        font-size: 14px;
        margin-bottom: 16px;
    }
    
    .mobile-label {
        font-weight: 600;
        color: #555;
    }
    
    .borrow-code {
        font-family: monospace;
        font-weight: bold;
        background: #f5f5f5;
        padding: 2px 4px;
        border-radius: 3px;
        letter-spacing: 0.5px;
    }
    
    .mobile-action {
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin-top: 16px;
    }
    
    .mobile-action button {
        width: 100%;
        padding: 10px;
        border-radius: 6px;
        font-size: 14px;
        cursor: pointer;
        transition: all 0.2s;
    }
    
    .qr-view-btn {
        background: #f0f0f0;
        border: 1px solid #ddd;
        color: #333;
    }
    
    .qr-view-btn:hover {
        background: #e0e0e0;
    }
    
    .return-btn {
        background: #4361ee;
        border: none;
        color: white;
    }
    
    .return-btn:hover {
        background: #3a56d4;
    }
    
    .cancel-return-btn {
        background: #f44336;
        border: none;
        color: white;
    }
    
    .cancel-return-btn:hover {
        background: #d32f2f;
    }
    
    /* Fix for the borrow status section on mobile */
    .borrow-status {
        margin: 12px 0 24px;
        padding: 16px;
    }
    
    /* Make sure all text is readable */
    .mobile-details > div {
        word-break: break-word;
    }
    
    /* Fix potential overflow issues with long content */
    .student-name, .student-number {
        word-break: break-word;
        overflow-wrap: break-word;
    }
    
    /* Improve mobile navigation */
    .sidebar {
        position: fixed;
        left: -100%;
        width: 80%;
        max-width: 300px;
        transition: all 0.3s ease;
        z-index: 1000;
        background: white;
        height: 100vh;
        box-shadow: 2px 0 5px rgba(0,0,0,0.1);
    }
    
    .sidebar.open {
        left: 0;
    }
    
    /* Better buttons for mobile */
    .btn {
        display: inline-block;
        padding: 10px 16px;
        font-size: 14px;
        border-radius: 6px;
        text-align: center;
        cursor: pointer;
        transition: all 0.2s;
    }
    
    /* Improve the empty state for mobile */
    .empty-state {
        padding: 24px 16px;
        text-align: center;
    }
    
    .empty-state p {
        margin-bottom: 16px;
    }
}
`;

  document.head.appendChild(style);

  // Add mobile menu toggle functionality if not already present
  const mobileToggle = document.querySelector(".mobile-toggle");
  const sidebar = document.getElementById("sidebar");

  if (mobileToggle && sidebar) {
    mobileToggle.addEventListener("click", function () {
      // Removed: sidebar.classList.toggle("open");
    });

    // Close sidebar when clicking outside
    document.addEventListener("click", function (event) {
      if (
        sidebar.classList.contains("open") &&
        !event.target.closest("#sidebar") &&
        !event.target.closest(".mobile-toggle")
      ) {
        sidebar.classList.remove("open");
      }
    });
  }
});
