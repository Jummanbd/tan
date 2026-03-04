(function () {
  "use strict";

  var BASE_URL = window.BASE_URL || "http://localhost/tanone";

  // ========================================
  // URL Helper Functions
  // ========================================

  window.getMenuDetailUrl = function (idOrSlugOrName) {
    if (!idOrSlugOrName) return BASE_URL + "/menu";
    return BASE_URL + "/menu/" + encodeURIComponent(idOrSlugOrName);
  };

  window.navigateToMenuDetails = function (idOrSlugOrName) {
    window.location.href = window.getMenuDetailUrl(idOrSlugOrName);
  };

  // ========================================
  // Cart Functions
  // ========================================

  window.addToCart = function (itemId, quantity) {
    quantity = quantity || 1;

    var button = event ? event.target.closest("button") : null;
    var originalContent = "";
    if (button) {
      originalContent = button.innerHTML;
      button.innerHTML =
        '<i class="fas fa-spinner fa-spin mr-1"></i> Adding...';
      button.disabled = true;
    }

    fetch(BASE_URL + "/api/add_to_cart", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "X-Requested-With": "XMLHttpRequest",
      },
      body: JSON.stringify({
        item_id: itemId,
        quantity: quantity,
      }),
    })
      .then(function (response) {
        return response.json().then(function (data) {
          return { ok: response.ok, status: response.status, data: data };
        });
      })
      .then(function (result) {
        if (button) {
          button.innerHTML = originalContent;
          button.disabled = false;
        }

        var data = result.data;

        if (result.status === 401 || data.require_login) {
          window.showNotification(
            "Please login to add items to cart",
            "warning",
          );
          setTimeout(function () {
            window.location.href =
              BASE_URL +
              "/login?next=" +
              encodeURIComponent(
                window.location.pathname + window.location.search,
              );
          }, 1500);
          return;
        }

        if (result.ok && data.success) {
          window.updateCartCount(data.cart_count);
          window.showNotification("Item added to cart!", "success");

          var cartIcon = document.getElementById("cart-icon");
          if (cartIcon) {
            cartIcon.classList.add("animate-bounce");
            setTimeout(function () {
              cartIcon.classList.remove("animate-bounce");
            }, 1000);
          }
        } else {
          window.showNotification(
            data.message || "Failed to add item to cart",
            "error",
          );
        }
      })
      .catch(function (error) {
        if (button) {
          button.innerHTML = originalContent;
          button.disabled = false;
        }
        console.error("Error:", error);
        window.showNotification(
          "An error occurred. Please try again.",
          "error",
        );
      });
  };

  window.addToCartWithQuantity = function () {
    var quantityInput = document.getElementById("quantity");
    var quantity = quantityInput ? parseInt(quantityInput.value) : 1;
    var itemId = window.currentItemId || 0;

    if (!itemId) {
      window.showNotification("Invalid item", "error");
      return;
    }

    fetch(BASE_URL + "/api/add_to_cart", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "X-Requested-With": "XMLHttpRequest",
      },
      body: JSON.stringify({ item_id: itemId, quantity: quantity }),
    })
      .then(function (response) {
        return response.json();
      })
      .then(function (data) {
        if (data.success) {
          window.updateCartCount(data.cart_count);
          window.showNotification(
            "Added " + quantity + " item(s) to cart!",
            "success",
          );
          if (quantityInput) quantityInput.value = 1;
        } else {
          if (data.require_login) {
            window.showNotification(
              "Please login to add items to cart",
              "warning",
            );
            setTimeout(function () {
              window.location.href =
                BASE_URL +
                "/login?next=" +
                encodeURIComponent(
                  window.location.pathname + window.location.search,
                );
            }, 1500);
          } else {
            window.showNotification(
              data.message || "Failed to add item to cart",
              "error",
            );
          }
        }
      })
      .catch(function (error) {
        window.showNotification("Error: " + error.message, "error");
      });
  };

  window.updateCartCount = function (count) {
    var cartCountElement = document.getElementById("cart-count");
    if (cartCountElement) {
      cartCountElement.textContent = count;
      cartCountElement.style.display = count > 0 ? "flex" : "none";
      cartCountElement.classList.add("scale-125");
      setTimeout(function () {
        cartCountElement.classList.remove("scale-125");
      }, 200);
    }
  };

  window.loadCartCount = function () {
    fetch(BASE_URL + "/api/get_cart_count", {
      headers: {
        "X-Requested-With": "XMLHttpRequest",
      },
    })
      .then(function (response) {
        return response.json();
      })
      .then(function (data) {
        if (data.success) {
          window.updateCartCount(data.count);
        }
      })
      .catch(function (error) {
        console.error("Error loading cart count:", error);
      });
  };

  // ========================================
  // Notification Functions
  // ========================================

  window.showNotification = function (message, type) {
    type = type || "info";

    var existingNotifications = document.querySelectorAll(
      ".notification-toast, .custom-notification, .toast-notification",
    );
    existingNotifications.forEach(function (notif) {
      if (notif.parentNode) {
        notif.parentNode.removeChild(notif);
      }
    });

    var notification = document.createElement("div");

    var colors = {
      success: "bg-green-500",
      error: "bg-red-500",
      warning: "bg-yellow-500",
      info: "bg-blue-500",
    };

    var icons = {
      success: "fa-check-circle",
      error: "fa-exclamation-circle",
      warning: "fa-exclamation-triangle",
      info: "fa-info-circle",
    };

    notification.className =
      "custom-notification fixed top-16 sm:top-20 right-4 z-50 px-6 py-4 rounded-lg shadow-2xl transform transition-all duration-300 flex items-center gap-3 " +
      (colors[type] || colors.info);
    notification.innerHTML =
      '<i class="fas ' +
      (icons[type] || icons.info) +
      ' text-lg"></i>' +
      '<span class="font-medium">' +
      message +
      "</span>" +
      '<button onclick="this.parentElement.remove()" class="ml-2 hover:opacity-75">' +
      '<i class="fas fa-times"></i>' +
      "</button>";

    document.body.appendChild(notification);

    setTimeout(function () {
      notification.style.transform = "translateX(0)";
    }, 10);

    setTimeout(function () {
      notification.style.opacity = "0";
      notification.style.transform = "translateX(100%)";
      setTimeout(function () {
        if (notification.parentElement) {
          document.body.removeChild(notification);
        }
      }, 300);
    }, 3000);
  };

  window.showToast = window.showNotification;

  // ========================================
  // Loading Overlay Functions
  // ========================================

  window.showLoading = function () {
    var overlay = document.getElementById("loadingOverlay");
    if (overlay) {
      overlay.classList.remove("hidden");
    }
  };

  window.hideLoading = function () {
    var overlay = document.getElementById("loadingOverlay");
    if (overlay) {
      overlay.classList.add("hidden");
    }
  };

  // ========================================
  // Modal Functions
  // ========================================

  window.showModal = function (modalId) {
    var modal = document.getElementById(modalId);
    if (modal) {
      modal.classList.remove("hidden");
      document.body.style.overflow = "hidden";
    }
  };

  window.hideModal = function (modalId) {
    var modal = document.getElementById(modalId);
    if (modal) {
      modal.classList.add("hidden");
      document.body.style.overflow = "";
    }
  };

  window.closeOnOverlayClick = function () {
    document
      .querySelectorAll('.fixed[class*="z-50"]')
      .forEach(function (modal) {
        var overlay = modal.querySelector('.absolute, [class*="bg-black"]');
        if (overlay) {
          overlay.addEventListener("click", function (e) {
            if (e.target === overlay) {
              modal.classList.add("hidden");
              document.body.style.overflow = "";
            }
          });
        }
      });
  };

  // ========================================
  // Quantity Functions
  // ========================================

  window.increaseQuantity = function () {
    var input = document.getElementById("quantity");
    if (input) {
      var max = parseInt(input.getAttribute("max")) || 99;
      if (parseInt(input.value) < max) {
        input.value = parseInt(input.value) + 1;
      }
    }
  };

  window.decreaseQuantity = function () {
    var input = document.getElementById("quantity");
    if (input) {
      if (parseInt(input.value) > 1) {
        input.value = parseInt(input.value) - 1;
      }
    }
  };

  // ========================================
  // Flash Message Functions
  // ========================================

  window.initFlashMessages = function () {
    var flashMessage = document.getElementById("flash-message");
    if (flashMessage) {
      setTimeout(function () {
        flashMessage.style.opacity = "0";
        flashMessage.style.transform = "translateX(100%)";
        setTimeout(function () {
          if (flashMessage.parentElement) {
            flashMessage.remove();
          }
        }, 300);
      }, 5000);
    }

    var flashMsg = document.querySelector(".flash-message");
    if (flashMsg) {
      setTimeout(function () {
        flashMsg.style.animation = "fadeOut 0.3s ease-out forwards";
        setTimeout(function () {
          flashMsg.remove();
        }, 300);
      }, 5000);
    }
  };

  window.closeFlashMessage = function () {
    var flashMsg = document.getElementById("flash-message");
    if (flashMsg) {
      flashMsg.style.opacity = "0";
      flashMsg.style.transform = "translateX(100%)";
      setTimeout(function () {
        if (flashMsg.parentElement) {
          flashMsg.remove();
        }
      }, 300);
    }
  };

  // ========================================
  // Mobile Sidebar Functions
  // ========================================

  window.openSidebar = function () {
    var mobileSidebar = document.getElementById("mobile-sidebar");
    var sidebarOverlay = document.getElementById("sidebar-overlay");

    if (mobileSidebar) {
      mobileSidebar.classList.remove("-translate-x-full");
    }
    if (sidebarOverlay) {
      sidebarOverlay.classList.remove("hidden");
      setTimeout(function () {
        sidebarOverlay.classList.remove("opacity-0");
      }, 10);
    }
    document.body.classList.add("overflow-hidden");
  };

  window.closeSidebar = function () {
    var mobileSidebar = document.getElementById("mobile-sidebar");
    var sidebarOverlay = document.getElementById("sidebar-overlay");

    if (sidebarOverlay) {
      sidebarOverlay.classList.add("opacity-0");
    }
    if (mobileSidebar) {
      mobileSidebar.classList.add("-translate-x-full");
    }
    setTimeout(function () {
      if (sidebarOverlay) {
        sidebarOverlay.classList.add("hidden");
      }
    }, 300);
    document.body.classList.remove("overflow-hidden");
  };

  window.toggleSidebar = function () {
    var mobileSidebar = document.getElementById("mobile-sidebar");
    if (mobileSidebar) {
      if (mobileSidebar.classList.contains("-translate-x-full")) {
        window.openSidebar();
      } else {
        window.closeSidebar();
      }
    }
  };

  // ========================================
  // Confirmation Dialog
  // ========================================

  window.showConfirmDialog = function (message, onConfirm) {
    if (confirm(message)) {
      if (typeof onConfirm === "function") {
        onConfirm();
      }
      return true;
    }
    return false;
  };

  window.confirmAction = function (message, onConfirm) {
    return window.showConfirmDialog(message, onConfirm);
  };

  // ========================================
  // Debounce Function
  // ========================================

  window.debounce = function (func, wait) {
    var timeout;
    return function executedFunction() {
      var context = this;
      var args = arguments;
      var later = function () {
        timeout = null;
        func.apply(context, args);
      };
      clearTimeout(timeout);
      timeout = setTimeout(later, wait);
    };
  };

  // ========================================
  // Throttle Function
  // ========================================

  window.throttle = function (func, limit) {
    var inThrottle;
    return function () {
      var args = arguments;
      var context = this;
      if (!inThrottle) {
        func.apply(context, args);
        inThrottle = true;
        setTimeout(function () {
          inThrottle = false;
        }, limit);
      }
    };
  };

  // ========================================
  // Mobile Menu Toggle
  // ========================================

  window.toggleMobileMenu = function () {
    var menu = document.getElementById("mobileMenu");
    if (menu) {
      if (menu.classList.contains("hidden")) {
        menu.classList.remove("hidden");
      } else {
        menu.classList.add("hidden");
      }
    }
  };

  // ========================================
  // Scroll to Top
  // ========================================

  window.scrollToTop = function () {
    window.scrollTo({ top: 0, behavior: "smooth" });
  };

  // ========================================
  // Escape HTML (for safe rendering)
  // ========================================

  window.escapeHtml = function (text) {
    if (!text) return "";
    var div = document.createElement("div");
    div.textContent = text;
    return div.innerHTML;
  };

  // ========================================
  // Cart Page Functions
  // ========================================

  window.updateQuantity = function (itemId, newQuantity, action) {
    var maxQuantity = window.MAX_ORDER_QUANTITY || 99;
    if (newQuantity < 1 || newQuantity > maxQuantity) {
      return;
    }

    window.showLoading();

    fetch(BASE_URL + "/api/update_cart", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "X-Requested-With": "XMLHttpRequest",
      },
      body: JSON.stringify({
        cart_item_id: parseInt(itemId),
        quantity: parseInt(newQuantity),
      }),
    })
      .then(function (response) {
        return response.json();
      })
      .then(function (data) {
        if (data.success) {
          location.reload();
        } else {
          window.showNotification(
            data.message || "Failed to update quantity",
            "error",
          );
          window.hideLoading();
        }
      })
      .catch(function (error) {
        console.error("Error:", error);
        window.showNotification(
          "An error occurred. Please try again.",
          "error",
        );
        window.hideLoading();
      });
  };

  window.updateQuantityFromInput = function (itemId, quantity) {
    quantity = parseInt(quantity);
    var maxQuantity = window.MAX_ORDER_QUANTITY || 99;
    if (quantity >= 1 && quantity <= maxQuantity) {
      window.updateQuantity(itemId, quantity);
    }
  };

  window.removeItem = function (itemId, itemName) {
    if (!itemId || itemId === "undefined" || itemId === "null") {
      window.showNotification(
        "Invalid item. Please refresh the page and try again.",
        "error",
      );
      return;
    }

    var parsedId = parseInt(itemId);
    if (isNaN(parsedId) || parsedId <= 0) {
      window.showNotification(
        "Invalid item ID. Please refresh the page.",
        "error",
      );
      return;
    }

    window.pendingRemoveItemId = parsedId;

    var modal = document.getElementById("removeModal");
    var itemNameEl = document.getElementById("removeItemName");
    if (modal && itemNameEl) {
      itemNameEl.textContent = itemName;
      modal.classList.remove("hidden");
      document.body.style.overflow = "hidden";
    } else {
      if (
        !confirm(
          'Are you sure you want to remove "' + itemName + '" from your cart?',
        )
      ) {
        return;
      }
      window.removeItemConfirmed(parsedId);
    }
  };

  window.clearCart = function () {
    // This function now opens a modal - see cart.php for modal handling
    // Kept for backward compatibility
  };

  window.clearCartConfirmed = function () {
    window.showLoading();

    fetch(BASE_URL + "/api/clear_cart", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "X-Requested-With": "XMLHttpRequest",
      },
    })
      .then(function (response) {
        return response.json();
      })
      .then(function (data) {
        if (data.success) {
          fetch(BASE_URL + "/api/set_flash_message", {
            method: "POST",
            headers: {
              "Content-Type": "application/json",
              "X-Requested-With": "XMLHttpRequest",
            },
            body: JSON.stringify({
              type: "success",
              message: "Cart cleared successfully",
            }),
          }).then(function () {
            location.reload();
          });
        } else {
          window.showNotification(
            data.message || "Failed to clear cart",
            "error",
          );
          window.hideLoading();
        }
      })
      .catch(function (error) {
        console.error("Error:", error);
        window.showNotification(
          "An error occurred. Please try again.",
          "error",
        );
        window.hideLoading();
      });
  };

  window.removeItemConfirmed = function (itemId) {
    if (!itemId) {
      window.showNotification("Invalid item ID", "error");
      window.hideLoading();
      return;
    }

    var parsedId = parseInt(itemId);
    if (isNaN(parsedId) || parsedId <= 0) {
      window.showNotification("Invalid item ID. Please try again.", "error");
      window.hideLoading();
      return;
    }

    window.showLoading();

    fetch(BASE_URL + "/api/remove_from_cart", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "X-Requested-With": "XMLHttpRequest",
      },
      body: JSON.stringify({
        cart_item_id: parsedId,
      }),
    })
      .then(function (response) {
        return response.json();
      })
      .then(function (data) {
        if (data.success) {
          fetch(BASE_URL + "/api/set_flash_message", {
            method: "POST",
            headers: {
              "Content-Type": "application/json",
              "X-Requested-With": "XMLHttpRequest",
            },
            body: JSON.stringify({
              type: "success",
              message: "Item removed from cart successfully",
            }),
          }).then(function () {
            location.reload();
          });
        } else {
          window.showNotification(
            data.message || "Failed to remove item",
            "error",
          );
          window.hideLoading();
        }
      })
      .catch(function (error) {
        console.error("Error:", error);
        window.showNotification(
          "An error occurred. Please try again.",
          "error",
        );
        window.hideLoading();
      });
  };

  window.proceedToCheckout = function () {
    window.showLoading();
    window.location.href = BASE_URL + "/checkout";
  };

  // Quantity Modal Functions
  window.showQuantityModal = function (itemId, currentQuantity) {
    window.currentEditingItemId = itemId;
    window.originalQuantity = currentQuantity;
    var modal = document.getElementById("quantityModal");
    if (modal) {
      var quantityInput = modal.querySelector('input[type="number"]');
      if (quantityInput) {
        quantityInput.value = currentQuantity;
      }
      modal.classList.remove("hidden");
    }
  };

  window.closeQuantityModal = function () {
    var modal = document.getElementById("quantityModal");
    if (modal) {
      modal.classList.add("hidden");
    }
    window.currentEditingItemId = null;
  };

  window.increaseModalQuantity = function () {
    var modal = document.getElementById("quantityModal");
    if (modal) {
      var input = modal.querySelector('input[type="number"]');
      var maxQuantity = window.MAX_ORDER_QUANTITY || 99;
      if (input) {
        var value = parseInt(input.value) || 0;
        if (value < maxQuantity) {
          input.value = value + 1;
        }
      }
    }
  };

  window.decreaseModalQuantity = function () {
    var modal = document.getElementById("quantityModal");
    if (modal) {
      var input = modal.querySelector('input[type="number"]');
      if (input) {
        var value = parseInt(input.value) || 0;
        if (value > 1) {
          input.value = value - 1;
        }
      }
    }
  };

  window.saveQuantity = function () {
    var modal = document.getElementById("quantityModal");
    if (modal) {
      var input = modal.querySelector('input[type="number"]');
      var newQuantity = parseInt(input.value) || 1;
      var maxQuantity = window.MAX_ORDER_QUANTITY || 99;
      if (newQuantity >= 1 && newQuantity <= maxQuantity) {
        window.updateQuantity(window.currentEditingItemId, newQuantity);
        window.closeQuantityModal();
      }
    }
  };

  // ========================================
  // Orders Page Functions
  // ========================================

  window.filterOrders = function (status) {
    var url = new URL(window.location.href);
    if (status) {
      url.searchParams.set("status", status);
    } else {
      url.searchParams.delete("status");
    }
    url.searchParams.delete("page");
    window.location.href = url.toString();
  };

  window.loadPage = function (page) {
    var url = new URL(window.location.href);
    url.searchParams.set("page", page);
    window.location.href = url.toString();
  };

  window.viewOrderDetails = function (orderId) {
    window.showLoading();

    fetch(BASE_URL + "/api/get_order_details.php?id=" + orderId, {
      method: "GET",
      headers: {
        "Content-Type": "application/json",
      },
    })
      .then(function (response) {
        return response.json();
      })
      .then(function (data) {
        window.hideLoading();

        if (data.success) {
          window.displayOrderDetails(data.data);
          var modal = document.getElementById("orderDetailsModal");
          if (modal) {
            modal.classList.remove("hidden");
          }
        } else {
          window.showNotification(
            data.message || data.error || "Failed to load order details",
            "error",
          );
        }
      })
      .catch(function (error) {
        window.hideLoading();
        console.error("Error:", error);
        window.showNotification(
          "An error occurred. Please try again.",
          "error",
        );
      });
  };

  window.displayOrderDetails = function (order) {
    var content = document.getElementById("orderDetailsContent");
    if (!content) return;

    if (
      !order.items ||
      !Array.isArray(order.items) ||
      order.items.length === 0
    ) {
      content.innerHTML =
        '<div class="text-center py-8"><i class="fas fa-shopping-bag text-gray-300 text-5xl mb-4"></i><p class="text-gray-500">No items found for this order</p></div>';
      return;
    }

    var itemsHtml = order.items
      .map(function (item) {
        var qty = parseInt(item.quantity) || 1;
        var unitPrice = parseFloat(item.unit_price) || 0;
        var totalPrice = parseFloat(item.subtotal || item.total_price || 0);

        if (unitPrice === 0 && item.menu_item_price) {
          unitPrice = parseFloat(item.menu_item_price);
        }

        if (totalPrice === 0 && unitPrice > 0 && qty > 0) {
          totalPrice = unitPrice * qty;
        }

        var productName = item.product_name || item.name || "Unknown Item";
        var imageUrl = item.image_url || "";

        return (
          '<div class="flex items-center justify-between bg-gray-50 p-4 rounded-lg">' +
          '<div class="flex items-center flex-1">' +
          '<div class="w-16 h-16 bg-gray-200 rounded-lg mr-4 flex items-center justify-center overflow-hidden">' +
          (imageUrl
            ? '<img src="' +
              imageUrl +
              '" alt="' +
              productName +
              '" class="w-full h-full object-cover">'
            : '<i class="fas fa-utensils text-gray-400 text-xl"></i>') +
          "</div>" +
          "<div>" +
          '<h4 class="font-semibold text-gray-900">' +
          window.escapeHtml(productName) +
          "</h4>" +
          '<p class="text-sm text-gray-600">Qty: ' +
          qty +
          " × ₹" +
          unitPrice.toFixed(2) +
          "</p>" +
          "</div>" +
          "</div>" +
          '<div class="text-lg font-semibold text-gray-900">₹' +
          totalPrice.toFixed(2) +
          "</div>" +
          "</div>"
        );
      })
      .join("");

    content.innerHTML =
      '<div class="space-y-6">' +
      '<div><h4 class="font-semibold text-gray-900 mb-3">Order Information</h4><div class="grid grid-cols-2 gap-4 bg-gray-50 p-4 rounded-lg">' +
      '<div><p class="text-sm text-gray-600">Order Number</p><p class="font-medium">#' +
      order.order_number +
      "</p></div>" +
      '<div><p class="text-sm text-gray-600">Order Date</p><p class="font-medium">' +
      new Date(order.created_at).toLocaleDateString() +
      "</p></div>" +
      '<div><p class="text-sm text-gray-600">Payment Method</p><p class="font-medium">' +
      order.payment_method +
      "</p></div>" +
      '<div><p class="text-sm text-gray-600">Order Status</p><span class="status-badge status-' +
      order.order_status +
      '">' +
      order.order_status +
      "</span></div>" +
      "</div></div>" +
      '<div><h4 class="font-semibold text-gray-900 mb-3">Order Items</h4><div class="space-y-2">' +
      itemsHtml +
      "</div></div>" +
      '<div><h4 class="font-semibold text-gray-900 mb-3">Order Summary</h4><div class="space-y-2 bg-gray-50 p-4 rounded-lg">' +
      '<div class="flex justify-between"><span class="text-gray-600">Subtotal</span><span class="font-medium">₹' +
      parseFloat(order.subtotal).toFixed(2) +
      "</span></div>" +
      '<div class="border-t pt-2 flex justify-between"><span class="text-lg font-bold text-gray-900">Total</span><span class="text-lg font-bold text-custom-color-2">₹' +
      parseFloat(order.total_amount).toFixed(2) +
      "</span></div>" +
      "</div></div></div>";
  };

  window.closeOrderDetails = function () {
    var modal = document.getElementById("orderDetailsModal");
    if (modal) {
      modal.classList.add("hidden");
    }
  };

  window.reorderItems = function (orderId) {
    if (!confirm("Add all items from this order to your cart?")) {
      return;
    }

    window.showLoading();

    fetch(BASE_URL + "/api/reorder_items.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify({
        order_id: orderId,
      }),
    })
      .then(function (response) {
        return response.json();
      })
      .then(function (data) {
        window.hideLoading();

        if (data.success) {
          fetch(BASE_URL + "/api/set_flash_message.php", {
            method: "POST",
            headers: {
              "Content-Type": "application/json",
            },
            body: JSON.stringify({
              type: "success",
              message: "Items added to cart from order",
            }),
          }).then(function () {
            window.location.href = BASE_URL + "/cart.php";
          });
        } else {
          window.showNotification(
            data.error || "Failed to reorder items",
            "error",
          );
        }
      })
      .catch(function (error) {
        window.hideLoading();
        console.error("Error:", error);
        window.showNotification(
          "An error occurred. Please try again.",
          "error",
        );
      });
  };

  window.cancelOrder = function (orderId, orderNumber) {
    if (
      !confirm(
        "Are you sure you want to cancel order #" +
          orderNumber +
          "? This action cannot be undone.",
      )
    ) {
      return;
    }

    window.showLoading();

    fetch(BASE_URL + "/api/cancel_order.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify({
        order_id: orderId,
      }),
    })
      .then(function (response) {
        return response.json();
      })
      .then(function (data) {
        window.hideLoading();

        if (data.success) {
          fetch(BASE_URL + "/api/set_flash_message.php", {
            method: "POST",
            headers: {
              "Content-Type": "application/json",
            },
            body: JSON.stringify({
              type: "success",
              message: "Order cancelled successfully",
            }),
          }).then(function () {
            location.reload();
          });
        } else {
          window.showNotification(
            data.error || "Failed to cancel order",
            "error",
          );
        }
      })
      .catch(function (error) {
        window.hideLoading();
        console.error("Error:", error);
        window.showNotification(
          "An error occurred. Please try again.",
          "error",
        );
      });
  };

  // ========================================
  // Addresses Page Functions
  // ========================================

  window.showAddAddressModal = function () {
    var modal = document.getElementById("addressModal");
    var modalTitle = document.getElementById("modalTitle");
    var submitBtnText = document.getElementById("submitButtonText");
    var formAction = document.getElementById("formAction");
    var editAddressId = document.getElementById("editAddressId");
    var addressForm = document.getElementById("addressForm");

    if (modalTitle) modalTitle.textContent = "Add New Address";
    if (submitBtnText) submitBtnText.textContent = "Save Address";
    if (formAction) formAction.value = "add";
    if (editAddressId) editAddressId.value = "";
    if (addressForm) addressForm.reset();
    if (modal) modal.classList.remove("hidden");
  };

  window.closeAddressModal = function () {
    var modal = document.getElementById("addressModal");
    if (modal) {
      modal.classList.add("hidden");
    }
  };

  window.editAddress = function (addressId) {
    var addressDataElement = document.getElementById("addressData");
    if (!addressDataElement) return;

    try {
      var addressData = JSON.parse(addressDataElement.textContent);
      var address = addressData[addressId];

      if (address) {
        var modalTitle = document.getElementById("modalTitle");
        var submitBtnText = document.getElementById("submitButtonText");
        var formAction = document.getElementById("formAction");
        var editAddressId = document.getElementById("editAddressId");
        var addressType = document.getElementById("addressType");
        var addressLine1 = document.getElementById("addressLine1");
        var addressLine2 = document.getElementById("addressLine2");
        var city = document.getElementById("city");
        var state = document.getElementById("state");
        var postalCode = document.getElementById("postalCode");
        var deliveryInstructions = document.getElementById(
          "deliveryInstructions",
        );
        var isDefault = document.getElementById("isDefault");
        var modal = document.getElementById("addressModal");

        if (modalTitle) modalTitle.textContent = "Edit Address";
        if (submitBtnText) submitBtnText.textContent = "Update Address";
        if (formAction) formAction.value = "edit";
        if (editAddressId) editAddressId.value = addressId;
        if (addressType) addressType.value = address.address_type || "home";
        if (addressLine1) addressLine1.value = address.address_line1 || "";
        if (addressLine2) addressLine2.value = address.address_line2 || "";
        if (city) city.value = address.city || "";
        if (state) state.value = address.state || "";
        if (postalCode) postalCode.value = address.postal_code || "";
        if (deliveryInstructions)
          deliveryInstructions.value = address.delivery_instructions || "";
        if (isDefault) isDefault.checked = address.is_default === 1;
        if (modal) modal.classList.remove("hidden");
      }
    } catch (e) {
      console.error("Error parsing address data:", e);
    }
  };

  window.setDefaultAddress = function (addressId, addressType) {
    if (
      !confirm(
        "Set this " + addressId + " address as your default delivery address?",
      )
    ) {
      return;
    }

    window.showLoading();

    var formData = new FormData();
    formData.append("action", "set_default");
    formData.append("address_id", addressId);

    fetch("addresses.php", {
      method: "POST",
      body: formData,
    })
      .then(function (response) {
        return response.text();
      })
      .then(function (html) {
        window.location.reload();
      })
      .catch(function (error) {
        window.hideLoading();
        console.error("Error:", error);
        window.showNotification(
          "An error occurred. Please try again.",
          "error",
        );
      });
  };

  window.deleteAddress = function (addressId, addressLine) {
    if (
      !confirm(
        "Are you sure you want to delete this address?\n\n" + addressLine,
      )
    ) {
      return;
    }

    window.showLoading();

    var formData = new FormData();
    formData.append("action", "delete");
    formData.append("address_id", addressId);

    fetch("addresses.php", {
      method: "POST",
      body: formData,
    })
      .then(function (response) {
        return response.text();
      })
      .then(function (html) {
        window.location.reload();
      })
      .catch(function (error) {
        window.hideLoading();
        console.error("Error:", error);
        window.showNotification(
          "An error occurred. Please try again.",
          "error",
        );
      });
  };

  // ========================================
  // Login Page Functions
  // ========================================

  window.initLoginForm = function () {
    var togglePassword = document.getElementById("togglePassword");
    var passwordInput = document.getElementById("password");
    var eyeIcon = document.getElementById("eyeIcon");

    if (togglePassword && passwordInput && eyeIcon) {
      togglePassword.addEventListener("click", function () {
        var type =
          passwordInput.getAttribute("type") === "password"
            ? "text"
            : "password";
        passwordInput.setAttribute("type", type);

        if (type === "text") {
          eyeIcon.classList.remove("fa-eye");
          eyeIcon.classList.add("fa-eye-slash");
        } else {
          eyeIcon.classList.remove("fa-eye-slash");
          eyeIcon.classList.add("fa-eye");
        }
      });
    }

    var loginForm = document.getElementById("loginForm");
    var emailInput = document.getElementById("email");
    var submitBtn = document.getElementById("submitBtn");
    var submitText = document.getElementById("submitText");
    var loadingOverlay = document.getElementById("loadingOverlay");

    if (emailInput) {
      emailInput.addEventListener("blur", function () {
        window.validateIdentifier();
      });
    }

    if (passwordInput) {
      passwordInput.addEventListener("blur", function () {
        window.validatePassword();
      });
    }

    if (loginForm && submitBtn) {
      loginForm.addEventListener("submit", function (e) {
        e.preventDefault();

        var isIdentifierValid = window.validateIdentifier
          ? window.validateIdentifier()
          : true;
        var isPasswordValid = window.validatePassword
          ? window.validatePassword()
          : true;

        if (!isIdentifierValid || !isPasswordValid) {
          return false;
        }

        submitBtn.disabled = true;
        if (submitText) submitText.textContent = "Signing In...";
        if (loadingOverlay) loadingOverlay.classList.remove("hidden");

        loginForm.submit();
      });
    }

    if (emailInput) {
      emailInput.addEventListener("input", function () {
        var errorElement = document.getElementById("email-error");
        if (errorElement) {
          errorElement.classList.add("hidden");
          emailInput.classList.remove("border-red-500", "border-green-500");
        }
      });
    }

    if (passwordInput) {
      passwordInput.addEventListener("input", function () {
        var errorElement = document.getElementById("password-error");
        if (errorElement) {
          errorElement.classList.add("hidden");
          passwordInput.classList.remove("border-red-500", "border-green-500");
        }
      });
    }

    if (emailInput) {
      emailInput.focus();
    }
  };

  window.validateIdentifier = function () {
    var emailInput = document.getElementById("email");
    if (!emailInput) return true;

    var email = emailInput.value.trim();
    var emailError = document.getElementById("email-error");
    var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    var phoneRegex = /^[0-9]{10,15}$/;

    if (!email) {
      if (emailError) {
        emailError.textContent = "Email address is required";
        emailError.classList.remove("hidden", "text-green-600");
        emailError.classList.add("text-red-600");
      }
      emailInput.classList.add("border-red-500");
      return false;
    } else if (!emailRegex.test(email) && !phoneRegex.test(email)) {
      if (emailError) {
        emailError.textContent =
          "Please enter a valid email address or phone number";
        emailError.classList.remove("hidden", "text-green-600");
        emailError.classList.add("text-red-600");
      }
      emailInput.classList.add("border-red-500");
      return false;
    } else {
      if (emailError) {
        emailError.textContent = "Valid email/phone";
        emailError.classList.remove("hidden", "text-red-600");
        emailError.classList.add("text-green-600");
      }
      emailInput.classList.remove("border-red-500");
      emailInput.classList.add("border-green-500");
      return true;
    }
  };

  window.validatePassword = function () {
    var passwordInput = document.getElementById("password");
    if (!passwordInput) return true;

    var password = passwordInput.value;
    var passwordError = document.getElementById("password-error");

    if (!password) {
      if (passwordError) {
        passwordError.textContent = "Password is required";
        passwordError.classList.remove("hidden", "text-green-600");
        passwordError.classList.add("text-red-600");
      }
      passwordInput.classList.add("border-red-500");
      return false;
    } else if (password.length < 8) {
      if (passwordError) {
        passwordError.textContent = "Password must be at least 8 characters";
        passwordError.classList.remove("hidden", "text-green-600");
        passwordError.classList.add("text-red-600");
      }
      passwordInput.classList.add("border-red-500");
      return false;
    } else {
      if (passwordError) {
        passwordError.textContent = "";
        passwordError.classList.add("hidden");
      }
      passwordInput.classList.remove("border-red-500");
      passwordInput.classList.add("border-green-500");
      return true;
    }
  };

  // ========================================
  // Menu Page Functions
  // ========================================

  window.initMenuPage = function () {
    window.loadCartCount();
    window.initMenuSearch();
    window.initFoodTypeFilters();
  };

  window.initMenuSearch = function () {
    var searchInput = document.getElementById("search-input");
    if (!searchInput) return;

    var debounceTimer;
    searchInput.addEventListener("input", function () {
      clearTimeout(debounceTimer);
      debounceTimer = setTimeout(function () {
        window.filterMenuItems();
      }, 300);
    });
  };

  window.filterMenuItems = function () {
    var searchInput = document.getElementById("search-input");
    var menuItems = document.querySelectorAll(".menu-item");

    if (!searchInput) return;

    var searchTerm = searchInput.value.toLowerCase().trim();

    menuItems.forEach(function (item) {
      var itemName = item.dataset.name || "";
      var itemDescription = item.dataset.description || "";

      if (
        searchTerm === "" ||
        itemName.includes(searchTerm) ||
        itemDescription.includes(searchTerm)
      ) {
        item.style.display = "";
      } else {
        item.style.display = "none";
      }
    });

    window.updateNoResultsMessage();
  };

  window.updateNoResultsMessage = function () {
    var menuItems = document.querySelectorAll(".menu-item");
    var visibleCount = 0;

    menuItems.forEach(function (item) {
      if (item.style.display !== "none") {
        visibleCount++;
      }
    });

    var container = document.getElementById("menu-items-container");
    if (!container) return;

    var existingMessage = container.querySelector(".no-results-message");
    if (existingMessage) {
      existingMessage.remove();
    }

    if (visibleCount === 0 && menuItems.length > 0) {
      var noResultsHtml =
        '<div class="col-span-full no-results-message">' +
        '<div class="bg-white rounded-2xl shadow-lg p-12 text-center">' +
        '<div class="w-24 h-24 bg-gradient-to-br from-gray-100 to-gray-200 rounded-full flex items-center justify-center mx-auto mb-6">' +
        '<i class="fas fa-search text-gray-400 text-4xl"></i>' +
        "</div>" +
        '<h3 class="text-xl font-bold text-gray-800 mb-2">No matching items</h3>' +
        '<p class="text-gray-500 max-w-md mx-auto">Try adjusting your search or filter to find what you\'re looking for.</p>' +
        "</div>" +
        "</div>";
      container.insertAdjacentHTML("beforeend", noResultsHtml);
    }
  };

  window.initFoodTypeFilters = function () {
    var filterButtons = document.querySelectorAll(".food-type-filter");

    filterButtons.forEach(function (btn) {
      btn.addEventListener("click", function (e) {
        e.stopPropagation();
        var type = this.getAttribute("onclick").match(
          /filterByFoodType\('([^']+)'\)/,
        );
        if (type && type[1]) {
          window.filterByFoodType(type[1]);
        }
      });
    });
  };

  window.toggleMobileCategories = function () {
    var sidebar = document.getElementById("categorySidebar");
    var toggleIcon = document.getElementById("categoryToggleIcon");

    if (sidebar) {
      if (sidebar.classList.contains("hidden")) {
        sidebar.classList.remove("hidden");
        if (toggleIcon) toggleIcon.classList.add("rotate-180");
      } else {
        sidebar.classList.add("hidden");
        if (toggleIcon) toggleIcon.classList.remove("rotate-180");
      }
    }
  };

  window.filterByFoodType = function (type) {
    var menuItems = document.querySelectorAll(".menu-item");
    var filterButtons = document.querySelectorAll(".food-type-filter");

    filterButtons.forEach(function (btn) {
      btn.classList.remove(
        "active",
        "bg-custom-color-2",
        "text-white",
        "shadow-lg",
        "shadow-custom-color-2/30",
      );
      btn.classList.add(
        "bg-gray-100",
        "text-gray-700",
        "border",
        "border-gray-200",
      );
    });

    var activeButton = document.querySelector(
      ".food-type-filter[onclick*=\"filterByFoodType('" + type + "')\"]",
    );
    if (activeButton) {
      activeButton.classList.remove(
        "bg-gray-100",
        "text-gray-700",
        "border",
        "border-gray-200",
      );
      activeButton.classList.add(
        "active",
        "bg-custom-color-2",
        "text-white",
        "shadow-lg",
        "shadow-custom-color-2/30",
      );
    }

    menuItems.forEach(function (item) {
      var itemFoodType = item.dataset.foodType || "veg";
      if (type === "all" || itemFoodType === type) {
        item.style.display = "";
      } else {
        item.style.display = "none";
      }
    });

    window.updateNoResultsMessage();
  };

  // ========================================
  // Menu Details Page Functions
  // ========================================

  window.initMenuDetailsPage = function () {
    window.loadCartCount();
  };

  window.updateDetailsQuantity = function (change) {
    var input = document.getElementById("quantity");
    if (!input) return;

    var newValue = parseInt(input.value) + change;
    if (newValue >= 1 && newValue <= 10) {
      input.value = newValue;
    }
  };

  window.addToCartDetails = function (itemId) {
    var quantityInput = document.getElementById("quantity");
    var quantity = quantityInput ? parseInt(quantityInput.value) : 1;
    window.addToCart(itemId, quantity);
  };

  window.openShareModal = function () {
    var modal = document.getElementById("shareModal");
    if (modal) modal.classList.remove("hidden");
  };

  window.closeShareModal = function () {
    var modal = document.getElementById("shareModal");
    if (modal) modal.classList.add("hidden");
  };

  window.shareOn = function (platform) {
    var shareUrlInput = document.getElementById("shareUrl");
    if (!shareUrlInput) return;

    var url = encodeURIComponent(shareUrlInput.value);
    var text = encodeURIComponent("Check out this delicious item!");
    var shareUrl = "";

    switch (platform) {
      case "facebook":
        shareUrl = "https://www.facebook.com/sharer/sharer.php?u=" + url;
        break;
      case "twitter":
        shareUrl =
          "https://twitter.com/intent/tweet?url=" + url + "&text=" + text;
        break;
      case "whatsapp":
        shareUrl = "https://wa.me/?text=" + text + "%20" + url;
        break;
    }

    if (shareUrl) {
      window.open(shareUrl, "_blank", "width=600,height=400");
    }
  };

  window.copyLink = function () {
    var copyText = document.getElementById("shareUrl");
    if (copyText) {
      copyText.select();
      navigator.clipboard.writeText(copyText.value).then(function () {
        window.showNotification("Link copied to clipboard!", "success");
      });
    }
  };

  // ========================================
  // Checkout Page Functions
  // ========================================

  window.initCheckout = function () {
    window.selectOrderType("delivery");

    var addAddressForm = document.getElementById("addAddressForm");
    if (addAddressForm) {
      addAddressForm.addEventListener("submit", function (e) {
        e.preventDefault();
        window.submitAddressForm(this);
      });
    }

    var checkoutForm = document.getElementById("checkoutForm");
    if (checkoutForm) {
      checkoutForm.addEventListener("submit", function (e) {
        e.preventDefault();
        window.submitCheckoutForm(this);
      });
    }

    var deliveryMinNotice = document.getElementById("deliveryMinNotice");
    var orderSubtotal = window.orderSubtotal || 0;
    if (deliveryMinNotice && orderSubtotal < 50) {
      deliveryMinNotice.classList.remove("hidden");
    }
  };

  window.selectOrderType = function (type) {
    window.selectedOrderType = type;

    var selectedOrderTypeInput = document.getElementById("selectedOrderType");
    if (selectedOrderTypeInput) selectedOrderTypeInput.value = type;

    var orderTypeCards = document.querySelectorAll(".order-type-card");
    orderTypeCards.forEach(function (card) {
      card.classList.remove("selected");
    });

    var optionEl = document.getElementById(type + "Option");
    if (optionEl) optionEl.classList.add("selected");

    var deliverySection = document.getElementById("deliveryAddressSection");
    var pickupSection = document.getElementById("pickupDetailsSection");
    var submitButton = document.getElementById("placeOrderButton");
    var deliveryMinNotice = document.getElementById("deliveryMinNotice");

    window.updateStepIndicators(1);

    if (deliverySection && pickupSection) {
      if (type === "pickup" || type === "dine_in") {
        deliverySection.style.display = "none";
        pickupSection.style.display = "block";
        if (deliveryMinNotice) deliveryMinNotice.classList.add("hidden");
        if (type === "pickup") {
          window.updatePickupTime();
          window.updateStepIndicators(2);
        }
      } else {
        deliverySection.style.display = "block";
        pickupSection.style.display = "none";

        var orderSubtotal = window.orderSubtotal || 0;
        if (orderSubtotal < 50) {
          if (deliveryMinNotice) deliveryMinNotice.classList.remove("hidden");
        } else {
          if (deliveryMinNotice) deliveryMinNotice.classList.add("hidden");
        }

        window.updateStepIndicators(2);
      }
    }

    var hasAddresses = document.querySelectorAll(".address-card").length > 0;
    var orderSubtotal = window.orderSubtotal || 0;
    if (type === "delivery" && !hasAddresses && submitButton) {
      submitButton.disabled = true;
      submitButton.classList.add("cursor-not-allowed", "opacity-75");
      var btnText = document.getElementById("buttonText");
      if (btnText) btnText.textContent = "Add Address First";

      submitButton.onclick = function (e) {
        e.preventDefault();
        window.showAddAddressModal();
      };
      submitButton.classList.remove("cursor-not-allowed");
      submitButton.disabled = false;
    } else if (type === "delivery" && orderSubtotal < 50 && submitButton) {
      submitButton.disabled = true;
      submitButton.classList.add("cursor-not-allowed", "opacity-75");
      var btnText = document.getElementById("buttonText");
      if (btnText) btnText.textContent = "Switch to Pickup";

      submitButton.onclick = function (e) {
        e.preventDefault();
        window.showNotification(
          "Please switch to pickup or add more items (min ₹50 for delivery)",
          "warning",
        );
      };
      submitButton.classList.remove("cursor-not-allowed");
      submitButton.disabled = false;
    } else if (submitButton) {
      submitButton.disabled = false;
      submitButton.classList.remove("cursor-not-allowed", "opacity-75");
      submitButton.onclick = null;
    }
  };

  window.updatePickupTime = function () {
    var now = new Date();
    now.setMinutes(now.getMinutes() + 20);
    var hours = now.getHours();
    var minutes = now.getMinutes();
    var ampm = hours >= 12 ? "PM" : "AM";
    var displayHours = hours % 12 || 12;
    var displayMinutes = minutes < 10 ? "0" + minutes : minutes;
    var pickupTimeEl = document.getElementById("pickupTime");
    if (pickupTimeEl)
      pickupTimeEl.textContent =
        displayHours + ":" + displayMinutes + " " + ampm;
  };

  window.updateTotal = function (total) {
    var formattedTotal = "₹" + total.toFixed(2);
    var displayTotalEl = document.getElementById("displayTotal");
    var buttonTextEl = document.getElementById("buttonText");
    if (displayTotalEl) displayTotalEl.textContent = formattedTotal;
    if (buttonTextEl)
      buttonTextEl.textContent = "Place Order - " + formattedTotal;
  };

  window.selectAddress = function (addressId) {
    var addressCards = document.querySelectorAll(".address-card");
    addressCards.forEach(function (card) {
      card.classList.remove("selected");
    });

    var indicators = document.querySelectorAll(".radio-indicator");
    indicators.forEach(function (indicator) {
      indicator.classList.remove("selected");
      indicator.innerHTML = "";
    });

    if (event && event.currentTarget) {
      event.currentTarget.classList.add("selected");
      var indicator = event.currentTarget.querySelector(".radio-indicator");
      if (indicator) indicator.classList.add("selected");
    }

    var selectedAddressIdInput = document.getElementById("selectedAddressId");
    if (selectedAddressIdInput) selectedAddressIdInput.value = addressId;
    window.selectedAddressId = addressId;
    window.updateStepIndicators(3);
  };

  window.selectPayment = function (method) {
    var paymentCards = document.querySelectorAll(".payment-card");
    paymentCards.forEach(function (card) {
      card.classList.remove("selected");
    });

    if (event && event.currentTarget) {
      event.currentTarget.classList.add("selected");
    }

    var selectedPaymentMethodInput = document.getElementById(
      "selectedPaymentMethod",
    );
    if (selectedPaymentMethodInput) selectedPaymentMethodInput.value = method;
    window.selectedPaymentMethod = method;
  };

  window.showCheckoutAddressModal = function () {
    var modal = document.getElementById("addAddressModal");
    if (modal) {
      modal.classList.remove("hidden");
      document.body.style.overflow = "hidden";
    }
  };

  window.hideCheckoutAddressModal = function () {
    var modal = document.getElementById("addAddressModal");
    if (modal) {
      modal.classList.add("hidden");
      document.body.style.overflow = "";
    }
  };

  window.showComingSoon = function (feature) {
    var modal = document.createElement("div");
    modal.className =
      "fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4";
    modal.innerHTML =
      '<div class="bg-white rounded-2xl p-8 max-w-sm w-full text-center transform transition-all scale-100">' +
      '<div class="w-20 h-20 bg-gradient-to-br from-yellow-400 to-custom-color-1 rounded-full flex items-center justify-center mx-auto mb-4">' +
      '<i class="fas fa-clock text-white text-3xl"></i>' +
      "</div>" +
      '<h3 class="text-xl font-bold text-gray-900 mb-2">Coming Soon!</h3>' +
      '<p class="text-gray-600 mb-6">' +
      feature +
      " will be available in the near future. Please use Cash on Delivery for now.</p>" +
      '<button onclick="this.closest(\'.fixed\').remove()" class="bg-gradient-to-r from-custom-color-1 to-red-500 text-white px-6 py-3 rounded-xl font-semibold hover:from-custom-color-2 hover:to-red-600 transition-all">' +
      "Got it!" +
      "</button>" +
      "</div>";
    document.body.appendChild(modal);
  };

  window.submitAddressForm = function (form) {
    var submitBtn = form.querySelector('button[type="submit"]');
    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.innerHTML =
        '<i class="fas fa-spinner fa-spin mr-2"></i>Saving...';
    }

    var formData = new FormData(form);

    fetch(BASE_URL + "/api/add_address", {
      method: "POST",
      body: formData,
    })
      .then(function (response) {
        return response.json();
      })
      .then(function (data) {
        if (data.success) {
          window.showNotification(
            data.message || "Address added successfully!",
            "success",
          );
          setTimeout(function () {
            window.location.reload();
          }, 1500);
        } else {
          window.showNotification(
            data.message || data.error || "Failed to add address",
            "error",
          );
          if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML =
              '<i class="fas fa-save mr-2"></i>Save Address';
          }
        }
      })
      .catch(function (error) {
        console.error("Address fetch error:", error);
        window.showNotification(
          "An error occurred. Please try again.",
          "error",
        );
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.innerHTML = '<i class="fas fa-save mr-2"></i>Save Address';
        }
      });
  };

  window.submitCheckoutForm = function (form) {
    if (window.selectedOrderType === "delivery" && !window.selectedAddressId) {
      window.showNotification("Please select a delivery address", "error");
      return;
    }

    if (window.selectedOrderType === "pickup") {
      var pickupName = document.getElementById("pickup_contact_name");
      var pickupPhone = document.getElementById("pickup_contact_phone");

      if (pickupName && !pickupName.value.trim()) {
        window.showNotification("Please provide your name for pickup", "error");
        pickupName.focus();
        return;
      }

      if (pickupPhone && !pickupPhone.value.trim()) {
        window.showNotification("Please provide your phone number", "error");
        pickupPhone.focus();
        return;
      }
    }

    if (!window.selectedPaymentMethod) {
      window.showNotification("Please select a payment method", "error");
      return;
    }

    var termsCheckbox = form.querySelector('input[name="terms_accepted"]');
    if (!termsCheckbox || !termsCheckbox.checked) {
      window.showNotification(
        "Please accept the terms and conditions",
        "error",
      );
      return;
    }

    var submitButton = form.querySelector('button[type="submit"]');
    if (submitButton) {
      submitButton.disabled = true;
      submitButton.innerHTML =
        '<i class="fas fa-spinner fa-spin mr-2"></i>Processing Order...';
    }

    var formData = new FormData(form);

    fetch(BASE_URL + "/process_checkout", {
      method: "POST",
      body: formData,
      headers: {
        Accept: "application/json",
      },
    })
      .then(function (response) {
        var contentType = response.headers.get("content-type");
        if (!response.ok) {
          if (contentType && contentType.includes("application/json")) {
            return response.json().then(function (err) {
              throw new Error(
                err.message || "Server error: " + response.status,
              );
            });
          }
          return response.text().then(function (text) {
            console.error("Response status:", response.status);
            console.error("Response text:", text);
            throw new Error(
              "Server error (" +
                response.status +
                "): Please check server logs",
            );
          });
        }
        if (contentType && contentType.includes("application/json")) {
          return response.json();
        }
        return response.text().then(function (text) {
          console.error("Non-JSON response:", text);
          throw new Error("Invalid response from server");
        });
      })
      .then(function (data) {
        if (submitButton) submitButton.disabled = false;

        if (data.success) {
          window.showNotification(data.message, "success");
          setTimeout(function () {
            window.location.href =
              BASE_URL + "/order_success?order_id=" + data.order_id;
          }, 1500);
        } else {
          window.showNotification(
            data.message || "Failed to place order",
            "error",
          );
          var btnText = document.getElementById("buttonText");
          if (submitButton) {
            submitButton.innerHTML =
              '<i class="fas fa-lock mr-2"></i>' +
              (btnText ? btnText.textContent : "Place Order");
          }
        }
      })
      .catch(function (error) {
        console.error("Checkout error:", error);
        if (submitButton) submitButton.disabled = false;
        var errorMsg = error.message || "An unexpected error occurred";
        if (
          error.message.includes("500") ||
          error.message.includes("Server error")
        ) {
          errorMsg =
            "Server error. Please check the server logs or try again later.";
        }
        window.showNotification(errorMsg, "error");
        var btnText = document.getElementById("buttonText");
        if (submitButton) {
          submitButton.innerHTML =
            '<i class="fas fa-lock mr-2"></i>' +
            (btnText ? btnText.textContent : "Place Order");
        }
      });
  };

  window.updateStepIndicators = function (step) {
    var step1 = document.getElementById("step1");
    var step2 = document.getElementById("step2");
    var step3 = document.getElementById("step3");

    if (!step1 || !step2 || !step3) return;

    step1.className =
      "step-circle w-10 h-10 rounded-full text-white flex items-center justify-center font-bold shadow-lg " +
      (step >= 1 ? "completed" : "bg-gray-300");
    step2.className =
      "step-circle w-10 h-10 rounded-full text-white flex items-center justify-center font-bold shadow-lg " +
      (step >= 2 ? (step === 2 ? "active" : "completed") : "bg-gray-300");
    step3.className =
      "step-circle w-10 h-10 rounded-full text-white flex items-center justify-center font-bold shadow-lg " +
      (step >= 3 ? "active" : "bg-gray-300");

    if (step >= 1) step1.innerHTML = '<i class="fas fa-check"></i>';
    if (step >= 2) step2.innerHTML = '<i class="fas fa-check"></i>';
    if (step === 1) {
      step1.innerHTML = '<i class="fas fa-shopping-bag"></i>';
    }
    if (step === 2) {
      step2.innerHTML = '<i class="fas fa-map-marker-alt"></i>';
    }
    if (step === 3) {
      step3.innerHTML = '<i class="fas fa-credit-card"></i>';
    }
  };

  // ========================================
  // Home Page Functions
  // ========================================

  window.initHomePage = function () {
    document.querySelectorAll('a[href^="#"]').forEach(function (anchor) {
      anchor.addEventListener("click", function (e) {
        e.preventDefault();
        var target = document.querySelector(this.getAttribute("href"));
        if (target) {
          target.scrollIntoView({
            behavior: "smooth",
            block: "start",
          });
        }
      });
    });
  };

  // ========================================
  // Admin Sidebar Functions
  // ========================================

  window.initAdminSidebar = function () {
    var sidebarToggle = document.getElementById("sidebarToggle");
    var sidebar = document.getElementById("sidebar");
    var sidebarOverlay = document.getElementById("sidebarOverlay");

    if (sidebarToggle) {
      sidebarToggle.addEventListener("click", function (e) {
        e.preventDefault();
        if (sidebar) {
          if (sidebar.classList.contains("-translate-x-full")) {
            window.openAdminSidebar();
          } else {
            window.closeAdminSidebar();
          }
        }
      });
    }

    if (sidebarOverlay) {
      sidebarOverlay.addEventListener("click", window.closeAdminSidebar);
    }

    document.querySelectorAll(".sidebar-link").forEach(function (link) {
      link.addEventListener("click", function () {
        if (window.innerWidth < 1024) {
          window.closeAdminSidebar();
        }
      });
    });

    window.addEventListener("resize", function () {
      if (window.innerWidth >= 1024) {
        window.closeAdminSidebar();
      }
    });

    document.addEventListener("keydown", function (e) {
      if (
        e.key === "Escape" &&
        sidebar &&
        !sidebar.classList.contains("-translate-x-full")
      ) {
        window.closeAdminSidebar();
      }
    });
  };

  window.openAdminSidebar = function () {
    var sidebar = document.getElementById("sidebar");
    var sidebarOverlay = document.getElementById("sidebarOverlay");

    if (sidebar && sidebarOverlay) {
      sidebar.classList.remove("-translate-x-full");
      sidebarOverlay.classList.remove("hidden");
      setTimeout(function () {
        sidebarOverlay.classList.remove("opacity-0");
      }, 10);
      document.body.classList.add("overflow-hidden");
    }
  };

  window.closeAdminSidebar = function () {
    var sidebar = document.getElementById("sidebar");
    var sidebarOverlay = document.getElementById("sidebarOverlay");

    if (sidebar && sidebarOverlay) {
      sidebarOverlay.classList.add("opacity-0");
      sidebar.classList.add("-translate-x-full");
      setTimeout(function () {
        sidebarOverlay.classList.add("hidden");
      }, 300);
      document.body.classList.remove("overflow-hidden");
    }
  };

  // ========================================
  // OTP Verification Functions
  // ========================================

  window.resendOTP = function () {
    var resendBtn = document.getElementById("resendBtn");
    var csrfTokenInput = document.querySelector('input[name="csrf_token"]');
    var verificationTypeInput = document.querySelector(
      'input[name="verification_type"]',
    );

    if (!csrfTokenInput) {
      window.showNotification(
        "CSRF token not found. Please refresh the page.",
        "error",
      );
      return Promise.reject(new Error("CSRF token not found"));
    }

    var csrfToken = csrfTokenInput.value;
    var verificationType = verificationTypeInput
      ? verificationTypeInput.value
      : "email";

    if (resendBtn) {
      resendBtn.disabled = true;
      var resendText = document.getElementById("resendText");
      if (resendText) resendText.textContent = "Sending...";
    }

    return fetch(BASE_URL + "/auth/resend_otp", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "X-Requested-With": "XMLHttpRequest",
      },
      body: JSON.stringify({
        csrf_token: csrfToken,
        verification_type: verificationType,
      }),
    })
      .then(function (response) {
        if (!response.ok) {
          return response.json().then(function (err) {
            throw new Error(err.error || "Failed to resend OTP");
          });
        }
        return response.json();
      })
      .then(function (data) {
        if (data.success) {
          window.showNotification(
            data.message || "OTP sent successfully!",
            "success",
          );

          var countdownElement = document.getElementById("countdown");
          var countdownContainer =
            document.getElementById("countdownContainer");
          var expiredMessage = document.getElementById("expiredMessage");

          if (countdownContainer) countdownContainer.classList.remove("hidden");
          if (expiredMessage) expiredMessage.classList.add("hidden");

          var timeLeft = 300;
          if (countdownElement) {
            countdownElement.textContent = "05:00";
            var countdownInterval = setInterval(function () {
              timeLeft--;
              if (timeLeft > 0) {
                var minutes = Math.floor(timeLeft / 60);
                var seconds = timeLeft % 60;
                countdownElement.textContent =
                  String(minutes).padStart(2, "0") +
                  ":" +
                  String(seconds).padStart(2, "0");
              } else {
                clearInterval(countdownInterval);
              }
            }, 1000);
          }

          if (resendBtn) resendBtn.disabled = true;

          return data;
        } else {
          throw new Error(data.error || "Failed to resend OTP");
        }
      })
      .catch(function (error) {
        console.error("Resend OTP error:", error);
        window.showNotification(
          error.message || "Failed to resend OTP. Please try again.",
          "error",
        );

        if (resendBtn) resendBtn.disabled = false;
        var resendText = document.getElementById("resendText");
        if (resendText) resendText.textContent = "Resend OTP";

        throw error;
      });
  };

  window.initOTPVerification = function () {
    var otpInputs = [];
    for (var i = 0; i < 6; i++) {
      var input = document.getElementById("otp_" + i);
      if (input) {
        otpInputs[i] = input;

        input.addEventListener("input", function () {
          var errorElement = document.getElementById("otp-error");
          if (errorElement) errorElement.classList.add("hidden");
          this.classList.remove("border-red-500");

          var idx = parseInt(this.id.split("_")[1]);
          if (this.value.length === 1 && idx < 5) {
            otpInputs[idx + 1].focus();
          }
          window.updateOTPCombined();
        });

        input.addEventListener("keydown", function (e) {
          var idx = parseInt(this.id.split("_")[1]);
          if (e.key === "Backspace" && !this.value && idx > 0) {
            otpInputs[idx - 1].focus();
          } else if (e.key === "ArrowLeft" && idx > 0) {
            otpInputs[idx - 1].focus();
          } else if (e.key === "ArrowRight" && idx < 5) {
            otpInputs[idx + 1].focus();
          }
        });

        input.addEventListener("paste", function (e) {
          e.preventDefault();
          var pastedData = e.clipboardData
            .getData("text")
            .replace(/\D/g, "")
            .slice(0, 6);

          pastedData.split("").forEach(function (char, idx) {
            if (idx < otpInputs.length) {
              otpInputs[idx].value = char;
            }
          });

          window.updateOTPCombined();

          var lastFilledIndex = Math.min(
            pastedData.length,
            otpInputs.length - 1,
          );
          if (otpInputs[lastFilledIndex]) {
            otpInputs[lastFilledIndex].focus();
          }
        });
      }
    }

    if (otpInputs[0]) {
      otpInputs[0].focus();
    }

    var otpForm = document.getElementById("otpForm");
    if (otpForm) {
      otpForm.addEventListener("submit", function (e) {
        e.preventDefault();

        var otp = otpInputs
          .map(function (input) {
            return input ? input.value : "";
          })
          .join("");

        if (otp.length !== 6) {
          window.showOTPError("Please enter all 6 digits");
          return;
        }

        if (!/^\d{6}$/.test(otp)) {
          window.showOTPError("OTP must contain only numbers");
          return;
        }

        var verifyBtn = document.getElementById("verifyBtn");
        var verifyText = document.getElementById("verifyText");
        var loadingOverlay = document.getElementById("loadingOverlay");

        if (verifyBtn) verifyBtn.disabled = true;
        if (verifyText) verifyText.textContent = "Verifying...";
        if (loadingOverlay) loadingOverlay.classList.remove("hidden");

        var formData = new FormData();
        formData.append("otp", otp);
        formData.append(
          "csrf_token",
          document.querySelector('input[name="csrf_token"]').value,
        );
        formData.append(
          "verification_type",
          document.querySelector('input[name="verification_type"]').value ||
            "email",
        );

        fetch(BASE_URL + "/auth/verify_otp_process", {
          method: "POST",
          body: formData,
          headers: {
            "X-Requested-With": "XMLHttpRequest",
          },
        })
          .then(function (response) {
            return response.json();
          })
          .then(function (data) {
            if (loadingOverlay) loadingOverlay.classList.add("hidden");

            if (data.success) {
              window.location.href = data.redirect || BASE_URL + "/profile";
            } else {
              window.showOTPError(data.message || "Verification failed");
              if (verifyBtn) verifyBtn.disabled = false;
              if (verifyText) verifyText.textContent = "Verify OTP";
            }
          })
          .catch(function (error) {
            if (loadingOverlay) loadingOverlay.classList.add("hidden");
            window.showOTPError("Verification failed. Please try again.");
            if (verifyBtn) verifyBtn.disabled = false;
            if (verifyText) verifyText.textContent = "Verify OTP";
          });
      });
    }

    var resendBtn = document.getElementById("resendBtn");
    if (resendBtn) {
      resendBtn.addEventListener("click", function (e) {
        e.preventDefault();
        window.resendOTP();
      });
    }

    var countdownElement = document.getElementById("countdown");
    var countdownContainer = document.getElementById("countdownContainer");
    var expiredMessage = document.getElementById("expiredMessage");
    var hasOTPVerification = document.querySelector('input[name="csrf_token"]');

    if (hasOTPVerification && countdownElement) {
      var timeLeft = 300;
      setInterval(function () {
        if (timeLeft > 0) {
          var minutes = Math.floor(timeLeft / 60);
          var seconds = timeLeft % 60;
          countdownElement.textContent =
            String(minutes).padStart(2, "0") +
            ":" +
            String(seconds).padStart(2, "0");
          timeLeft--;
        } else {
          if (countdownContainer) countdownContainer.classList.add("hidden");
          if (expiredMessage) expiredMessage.classList.remove("hidden");
          if (resendBtn) resendBtn.disabled = false;
        }
      }, 1000);
    } else {
      if (resendBtn) resendBtn.disabled = false;
    }
  };

  window.updateOTPCombined = function () {
    var otpInputs = [];
    for (var i = 0; i < 6; i++) {
      var input = document.getElementById("otp_" + i);
      otpInputs.push(input);
    }

    var otp = otpInputs
      .map(function (input) {
        return input ? input.value : "";
      })
      .join("");
    var combinedElement = document.getElementById("otpCombined");
    if (combinedElement) {
      combinedElement.value = otp;
    }

    var verifyBtn = document.getElementById("verifyBtn");
    if (verifyBtn) {
      verifyBtn.disabled = otp.length !== 6;
    }
  };

  window.showOTPError = function (message) {
    var errorElement = document.getElementById("otp-error");
    if (errorElement) {
      errorElement.textContent = message;
      errorElement.classList.remove("hidden");
      errorElement.classList.add("text-red-600");
    }
  };

  // ========================================
  // Cart Page Functions (cart.php specific)
  // ========================================

  window.initCartPage = function () {
    var removeModal = document.getElementById("removeModal");
    if (removeModal) {
      removeModal
        .querySelector(".fixed.inset-0")
        .addEventListener("click", window.closeRemoveModal);
    }

    var clearCartModal = document.getElementById("clearCartModal");
    if (clearCartModal) {
      clearCartModal
        .querySelector(".fixed.inset-0")
        .addEventListener("click", window.closeClearCartModal);
    }

    var modalQuantity = document.getElementById("modalQuantity");
    if (modalQuantity) {
      modalQuantity.addEventListener("input", window.updateModalTotal);
      modalQuantity.addEventListener("keydown", function (e) {
        if (e.key === "Enter") {
          window.saveCartQuantity();
        } else if (e.key === "Escape") {
          window.closeQuantityModal();
        }
      });
    }

    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape") {
        window.closeRemoveModal();
        window.closeClearCartModal();
      }
    });
  };

  window.closeRemoveModal = function () {
    var modal = document.getElementById("removeModal");
    if (modal) {
      modal.classList.add("hidden");
      document.body.style.overflow = "";
    }
    window.pendingRemoveItemId = null;
  };

  window.confirmRemoveItem = function () {
    if (!window.pendingRemoveItemId) {
      window.showNotification("No item selected. Please try again.", "error");
      return;
    }
    var itemId = window.pendingRemoveItemId;
    window.closeRemoveModal();

    window.showLoading();

    fetch(BASE_URL + "/api/remove_from_cart", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "X-Requested-With": "XMLHttpRequest",
      },
      body: JSON.stringify({
        cart_item_id: itemId,
      }),
    })
      .then(function (response) {
        return response.json();
      })
      .then(function (data) {
        window.hideLoading();
        if (data.success) {
          window.showNotification(
            "Item removed from cart successfully",
            "success",
          );
          setTimeout(function () {
            location.reload();
          }, 500);
        } else {
          window.showNotification(
            data.message || "Failed to remove item",
            "error",
          );
        }
      })
      .catch(function (error) {
        window.hideLoading();
        console.error("Error:", error);
        window.showNotification(
          "An error occurred. Please try again.",
          "error",
        );
      });
  };

  window.closeClearCartModal = function () {
    var modal = document.getElementById("clearCartModal");
    if (modal) {
      modal.classList.add("hidden");
      document.body.style.overflow = "";
    }
  };

  window.confirmClearCart = function () {
    window.closeClearCartModal();

    window.showLoading();

    fetch(BASE_URL + "/api/clear_cart", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "X-Requested-With": "XMLHttpRequest",
      },
    })
      .then(function (response) {
        return response.json();
      })
      .then(function (data) {
        window.hideLoading();
        if (data.success) {
          window.showNotification("Cart cleared successfully", "success");
          setTimeout(function () {
            location.reload();
          }, 500);
        } else {
          window.showNotification(
            data.message || "Failed to clear cart",
            "error",
          );
        }
      })
      .catch(function (error) {
        window.hideLoading();
        console.error("Error:", error);
        window.showNotification(
          "An error occurred. Please try again.",
          "error",
        );
      });
  };

  window.openQuantityModal = function (itemId) {
    var item = window.cartItemData ? window.cartItemData[itemId] : null;
    if (!item) {
      window.showNotification("Item not found", "error");
      return;
    }

    window.currentEditingItemId = itemId;
    window.originalQuantity = item.quantity;

    var modalItemName = document.getElementById("modalItemName");
    var modalUnitPrice = document.getElementById("modalUnitPrice");
    var modal = document.getElementById("quantityModal");

    if (modalItemName) modalItemName.textContent = item.name;
    if (modalUnitPrice)
      modalUnitPrice.textContent = "₹" + item.unitPrice.toFixed(2);

    if (modal) {
      var quantityInput = modal.querySelector('input[type="number"]');
      if (quantityInput) {
        quantityInput.value = item.quantity;
      }
      window.updateModalTotal();
      modal.classList.remove("hidden");
      document.body.style.overflow = "hidden";
    }
  };

  window.updateModalTotal = function () {
    var quantityInput = document.getElementById("modalQuantity");
    var newTotalEl = document.getElementById("modalNewTotal");
    var item = window.cartItemData
      ? window.cartItemData[window.currentEditingItemId]
      : null;

    if (quantityInput && newTotalEl && item) {
      var qty = parseInt(quantityInput.value) || 1;
      var total = item.unitPrice * qty;
      newTotalEl.textContent = "₹" + total.toFixed(2);
    }
  };

  window.saveCartQuantity = function () {
    var modal = document.getElementById("quantityModal");
    if (modal && window.currentEditingItemId) {
      var input = modal.querySelector('input[type="number"]');
      var newQuantity = parseInt(input.value) || 1;
      var maxQuantity = window.MAX_ORDER_QUANTITY || 99;
      if (newQuantity >= 1 && newQuantity <= maxQuantity) {
        var itemId = window.currentEditingItemId;
        window.closeQuantityModal();

        window.showLoading();

        fetch(BASE_URL + "/api/update_cart", {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "X-Requested-With": "XMLHttpRequest",
          },
          body: JSON.stringify({
            cart_item_id: itemId,
            quantity: newQuantity,
          }),
        })
          .then(function (response) {
            return response.json();
          })
          .then(function (data) {
            window.hideLoading();
            if (data.success) {
              window.showNotification(
                "Quantity updated successfully",
                "success",
              );
              setTimeout(function () {
                location.reload();
              }, 500);
            } else {
              window.showNotification(
                data.message || "Failed to update quantity",
                "error",
              );
            }
          })
          .catch(function (error) {
            window.hideLoading();
            console.error("Error:", error);
            window.showNotification(
              "An error occurred. Please try again.",
              "error",
            );
          });
      }
    }
  };

  // ========================================
  // Initialization
  // ========================================

  function init() {
    window.loadCartCount();
    window.initFlashMessages();

    var hamburgerBtn = document.getElementById("hamburger-btn");
    if (hamburgerBtn) {
      hamburgerBtn.addEventListener("click", window.toggleSidebar);
    }

    var sidebarOverlay = document.getElementById("sidebar-overlay");
    if (sidebarOverlay) {
      sidebarOverlay.addEventListener("click", window.closeSidebar);
    }

    var mobileSidebarLinks = document.querySelectorAll(".mobile-sidebar-link");
    mobileSidebarLinks.forEach(function (link) {
      link.addEventListener("click", window.closeSidebar);
    });

    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape") {
        var mobileSidebar = document.getElementById("mobile-sidebar");
        if (
          mobileSidebar &&
          !mobileSidebar.classList.contains("-translate-x-full")
        ) {
          window.closeSidebar();
        }

        var addressModal = document.getElementById("addressModal");
        if (addressModal && !addressModal.classList.contains("hidden")) {
          window.closeAddressModal();
        }

        var orderDetailsModal = document.getElementById("orderDetailsModal");
        if (
          orderDetailsModal &&
          !orderDetailsModal.classList.contains("hidden")
        ) {
          window.closeOrderDetails();
        }

        var addAddressModal = document.getElementById("addAddressModal");
        if (addAddressModal && !addAddressModal.classList.contains("hidden")) {
          window.hideCheckoutAddressModal();
        }

        var quantityModal = document.getElementById("quantityModal");
        if (quantityModal && !quantityModal.classList.contains("hidden")) {
          window.closeQuantityModal();
        }

        var removeModal = document.getElementById("removeModal");
        if (removeModal && !removeModal.classList.contains("hidden")) {
          window.closeRemoveModal();
        }

        var clearCartModal = document.getElementById("clearCartModal");
        if (clearCartModal && !clearCartModal.classList.contains("hidden")) {
          window.closeClearCartModal();
        }
      }
    });

    window.closeOnOverlayClick();

    // Page-specific initializations
    if (document.getElementById("loginForm")) {
      window.initLoginForm();
    }

    if (
      document.getElementById("checkoutForm") ||
      document.getElementById("addAddressForm")
    ) {
      window.initCheckout();
    }

    if (
      document.getElementById("clearCartModal") ||
      document.getElementById("removeModal")
    ) {
      window.initCartPage();
    }

    if (document.getElementById("menu-items-container")) {
      window.initMenuPage();
    }

    if (document.getElementById("quantity")) {
      window.initMenuDetailsPage();
    }

    if (
      document.getElementById("sidebar") ||
      document.getElementById("sidebarToggle")
    ) {
      window.initAdminSidebar();
    }

    if (document.querySelector('a[href^="#"]')) {
      window.initHomePage();
    }

    if (
      document.getElementById("otpForm") ||
      document.getElementById("resendBtn")
    ) {
      window.initOTPVerification();
    }

    // Quantity modal keyboard events
    var modalQuantity = document.getElementById("modalQuantity");
    if (modalQuantity) {
      modalQuantity.addEventListener("keydown", function (e) {
        if (e.key === "Enter") {
          window.saveQuantity();
        } else if (e.key === "Escape") {
          window.closeQuantityModal();
        }
      });
    }

    document.addEventListener("keydown", function (e) {
      if (e.key === "Enter" && e.target.type === "number") {
        e.preventDefault();
      }
    });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();
