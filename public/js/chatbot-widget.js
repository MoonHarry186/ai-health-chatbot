/**
 * AI Health Chatbot Frontend Logic
 */
(function ($) {
  "use strict";

  $(document).ready(function () {
    const $trigger = $("#aihc-chat-trigger");
    const $container = $("#aihc-chat-container");
    const $close = $("#aihc-chat-close");
    const $input = $("#aihc-chat-input");
    const $messages = $("#aihc-chat-messages");
    const $send = $("#aihc-chat-send");

    let isBookingMode = false;
    let bookingStep = 0;
    let bookingData = {
      name: "",
      phone: "",
      reason: "",
      datetime: "",
    };

    // Toggle Chat
    $trigger.on("click", function () {
      $container.toggleClass("active");
      if ($container.hasClass("active")) {
        $input.focus();
        scrollToBottom();
      }
    });

    $close.on("click", function () {
      $container.removeClass("active");
    });

    // Send Message
    $send.on("click", handleUserInput);
    $input.on("keypress", function (e) {
      if (e.which === 13) {
        handleUserInput();
      }
    });

    // Load History
    loadChatHistory();

    function handleUserInput() {
      const message = $input.val().trim();
      if (message === "") return;

      addMessage("user", message);
      $input.val("");

      if (isBookingMode) {
        processBookingStep(message);
      } else {
        sendToAI(message);
      }
      saveChatHistory();
    }

    /**
     * Step 4.2 & 4.3: AI and Booking Logic
     */
    function sendToAI(message) {
      showTyping();

      const history = getChatHistory();

      $.ajax({
        url: aihc_data.ajax_url,
        method: "POST",
        data: {
          action: "aihc_chat_message",
          message: message,
          history: history,
          nonce: aihc_data.nonce,
        },
        success: function (response) {
          removeTyping();
          if (response.success) {
            addMessage("bot", response.data.bot_response);
            if (response.data.intent === "booking") {
              startBookingFlow(message);
            }
          } else {
            addMessage(
              "bot",
              "Xin lỗi, có lỗi xảy ra: " + response.data.message,
            );
          }
          saveChatHistory();
        },
        error: function () {
          removeTyping();
          addMessage("bot", "Không thể kết nối đến máy chủ.");
        },
      });
    }

    function startBookingFlow(reason) {
      isBookingMode = true;
      bookingData.reason = reason;

      if (aihc_data.is_logged_in) {
        bookingData.name = aihc_data.user_name;
        bookingData.phone = aihc_data.user_phone;
        addMessage(
          "bot",
          `Tôi thấy bạn muốn đặt lịch khám. Bạn có muốn sử dụng thông tin đăng ký: ${bookingData.name}, SĐT: ${bookingData.phone}? (Có/Không)`,
        );
        bookingStep = "confirm_user";
      } else {
        addMessage(
          "bot",
          "Tôi sẽ giúp bạn đặt lịch. Bạn vui lòng cho biết Họ và Tên?",
        );
        bookingStep = "get_name";
      }
    }

    function isPositiveResponse(msg) {
      const positiveKeywords = [
        "có", "vâng", "dạ", "ừ", "uh", "ok", "được", "đồng ý", 
        "chốt", "uynh", "đúng", "chính xác", "yes", "yep", "yeah", "sure"
      ];
      return positiveKeywords.some(keyword => msg.includes(keyword));
    }

    function processBookingStep(message) {
      const msg = message.toLowerCase();

      if (bookingStep === "confirm_user") {
        if (isPositiveResponse(msg)) {
          addMessage(
            "bot",
            "Bạn muốn đặt lịch vào ngày và giờ nào? (Ví dụ: 2024-05-20 09:00)",
          );
          bookingStep = "get_datetime";
        } else {
          addMessage("bot", "Vậy hãy cho tôi biết Họ và Tên bạn muốn đăng ký?");
          bookingStep = "get_name";
        }
        return;
      }

      if (bookingStep === "get_name") {
        bookingData.name = message;
        addMessage("bot", "Cảm ơn. Cho tôi xin số điện thoại để liên hệ?");
        bookingStep = "get_phone";
        return;
      }

      if (bookingStep === "get_phone") {
        bookingData.phone = message;
        addMessage(
          "bot",
          "Bạn muốn đặt lịch vào ngày và giờ nào? (Ví dụ: 2026-05-20 09:00)",
        );
        bookingStep = "get_datetime";
        return;
      }

      if (bookingStep === "get_datetime") {
        bookingData.datetime = message;
        addMessage(
          "bot",
          `Xác nhận đặt lịch cho ${bookingData.name}, SĐT ${bookingData.phone} vào lúc ${bookingData.datetime}. Lý do: ${bookingData.reason}. Bạn đồng ý chứ?`,
        );
        bookingStep = "final_confirm";
        return;
      }

      if (bookingStep === "final_confirm") {
        if (isPositiveResponse(msg)) {
          submitBooking();
        } else if (msg.includes("sửa") || msg.includes("đổi") || msg.includes("sai") || msg.includes("nhầm") || msg.includes("chỉnh")) {
          // Smart Correction Logic
          if (msg.includes("tên")) {
            addMessage("bot", "Vâng, xin lỗi vì sự sai sót. Mời bạn cung cấp lại Họ và Tên của mình?");
            bookingStep = "get_name";
          } else if (msg.includes("số") || msg.includes("điện thoại") || msg.includes("sđt")) {
            addMessage("bot", "Vâng, mời bạn cung cấp lại Số điện thoại chính xác của mình?");
            bookingStep = "get_phone";
          } else if (msg.includes("giờ") || msg.includes("ngày") || msg.includes("thời gian") || msg.includes("lúc")) {
            addMessage("bot", "Vâng, mời bạn cung cấp lại Ngày và Giờ đặt lịch mong muốn?");
            bookingStep = "get_datetime";
          } else {
            addMessage("bot", "Bạn muốn sửa thông tin nào (Tên, SĐT, hay Ngày giờ)?");
          }
        } else {
          addMessage(
            "bot",
            "Đã hủy quy trình đặt lịch. Bạn có cần hỗ trợ gì khác không?",
          );
          resetBooking();
        }
      }
    }

    function submitBooking() {
      showTyping();
      $.ajax({
        url: aihc_data.ajax_url,
        method: "POST",
        data: {
          action: "aihc_submit_booking",
          name: bookingData.name,
          phone: bookingData.phone,
          reason: bookingData.reason,
          datetime: bookingData.datetime,
          nonce: aihc_data.nonce,
        },
        success: function (response) {
          removeTyping();
          if (response.success) {
            addMessage(
              "bot",
              "Chúc mừng! Bạn đã đặt lịch thành công. Chúng tôi sẽ liên hệ lại sớm nhất.",
            );
            resetBooking();
          } else {
            addMessage("bot", "Có lỗi xảy ra khi lưu lịch hẹn.");
          }
          saveChatHistory();
        },
      });
    }

    function resetBooking() {
      isBookingMode = false;
      bookingStep = 0;
      bookingData = { name: "", phone: "", reason: "", datetime: "" };
    }

    function addMessage(sender, text) {
      const formattedText = sender === 'bot' ? formatMessage(text) : escapeHtml(text);
      const messageHtml = `<div class="aihc-message aihc-message-${sender}">
        <div class="aihc-message-content">${formattedText}</div>
      </div>`;
      $messages.append(messageHtml);
      scrollToBottom();
    }

    function formatMessage(text) {
      // 1. Escape HTML for safety but preserve line breaks first for splitting
      let escaped = text
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;");

      // 2. Bold text **text**
      escaped = escaped.replace(/\*\*(.*?)\*\*/g, "<strong>$1</strong>");

      // 3. Line-by-line processing for lists
      let lines = escaped.split("\n");
      let result = [];
      let listStack = []; // To track nesting level and type

      lines.forEach((line) => {
        let trimmed = line.trim();
        if (trimmed === "") {
          while (listStack.length > 0) {
              result.push(`</${listStack.pop()}>`);
          }
          result.push("<br>");
          return;
        }

        // Match Numbered list (e.g., 5.)
        let numMatch = line.match(/^(\s*)(\d+)\.\s+(.*)/);
        // Match Bullet list (e.g., * or -)
        let bulletMatch = line.match(/^(\s*)([\*\-])\s+(.*)/);

        if (numMatch) {
            handleList('ol', numMatch[1].length, numMatch[3]);
        } else if (bulletMatch) {
            handleList('ul', bulletMatch[1].length, bulletMatch[3]);
        } else {
            // Normal text: close all lists
            while (listStack.length > 0) {
                result.push(`</${listStack.pop()}>`);
            }
            result.push(line + "<br>");
        }
      });

      function handleList(type, indent, content) {
          // Simplistic nesting: strictly based on indentation in steps of 2 or 4
          // Version 1.1: Just handle one level for now but correctly
          if (listStack.length === 0) {
              result.push(`<${type} class="aihc-chat-list">`);
              listStack.push(type);
          }
          result.push(`<li>${content}</li>`);
      }

      // Close any remaining lists
      while (listStack.length > 0) {
        result.push(`</${listStack.pop()}>`);
      }

      return result.join("");
    }

    function showTyping() {
      $messages.append(
        '<div class="aihc-message aihc-message-bot aihc-typing">Đang soạn tin...</div>',
      );
      scrollToBottom();
    }

    function removeTyping() {
      $(".aihc-typing").remove();
    }

    function scrollToBottom() {
      if ($messages[0]) {
        $messages.scrollTop($messages[0].scrollHeight);
      }
    }

    function escapeHtml(text) {
      return text
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
    }

    function getChatHistory() {
      const messages = [];
      $(".aihc-message:not(.aihc-typing)").each(function () {
        messages.push({
          sender: $(this).hasClass("aihc-message-user") ? "user" : "bot",
          text: $(this).find('.aihc-message-content').text() || $(this).text(),
        });
      });
      return messages.slice(-10); // Send last 10 messages for context
    }

    function saveChatHistory() {
      localStorage.setItem(
        "aihc_chat_history",
        JSON.stringify(getChatHistory()),
      );
    }

    function loadChatHistory() {
      const history = localStorage.getItem("aihc_chat_history");
      if (history) {
        const messages = JSON.parse(history);
        messages.forEach((msg) => {
          addMessage(msg.sender, msg.text);
        });
      } else {
        addMessage(
          "bot",
          `Chào bạn! Tôi là ${aihc_data.bot_name}. Tôi có thể giúp gì cho sức khỏe của bạn hôm nay?`,
        );
      }
    }
  });
})(jQuery);
