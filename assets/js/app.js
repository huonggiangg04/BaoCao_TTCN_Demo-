// =====================================================================
// assets/js/app.js – JavaScript DÙNG CHUNG cho cả trang công khai và trang quản trị
// (được nạp ở cuối includes/footer.php và includes/admin_footer.php)
//
// Gồm 3 tính năng nhỏ, độc lập với nhau:
//   1. Menu điện thoại             – trang công khai (nút ☰ trong includes/header.php)
//   2. Hỏi xác nhận trước khi xóa  – trang quản trị (form có thuộc tính data-confirm)
//   3. Xem trước ảnh khi chọn file – trang quản trị (ô chọn file có thuộc tính data-preview)
// Trang nào không có phần tử tương ứng thì đoạn code đó tự bỏ qua, không gây lỗi.
// (Trang Lịch canh tác có hộp thoại xác nhận xóa riêng, nằm trong calendar.js.)
// =====================================================================

// DOMContentLoaded = trình duyệt đã đọc xong HTML của trang. Chỉ lúc đó mới tìm được các phần tử bên dưới.
document.addEventListener("DOMContentLoaded", function () {
    // Cho phép gõ ngày dd/mm/yyyy hoặc yyyy-mm-dd, đồng thời giữ lịch bật lên.
    document.querySelectorAll("[data-date-entry]").forEach(function (textInput) {
        const picker = textInput.parentElement.querySelector("[data-date-picker]");
        const form = textInput.form;
        function parseDate(value) {
            const text = value.trim();
            let year, month, day, match;
            if ((match = text.match(/^(\d{4})-(\d{1,2})-(\d{1,2})$/))) {
                year = Number(match[1]); month = Number(match[2]); day = Number(match[3]);
            } else if ((match = text.match(/^(\d{1,2})[/.\-](\d{1,2})[/.\-](\d{4})$/))) {
                day = Number(match[1]); month = Number(match[2]); year = Number(match[3]);
            } else return null;
            const date = new Date(Date.UTC(year, month - 1, day));
            if (date.getUTCFullYear() !== year || date.getUTCMonth() !== month - 1 || date.getUTCDate() !== day) return null;
            return {
                iso: String(year).padStart(4, "0") + "-" + String(month).padStart(2, "0") + "-" + String(day).padStart(2, "0"),
                display: String(day).padStart(2, "0") + "/" + String(month).padStart(2, "0") + "/" + String(year)
            };
        }
        function validate() {
            const parsed = parseDate(textInput.value);
            let message = "";
            if (textInput.value.trim() && !parsed) message = "Nhập ngày theo dạng ngày/tháng/năm, ví dụ 09/12/2026.";
            else if (parsed && textInput.dataset.minDate && parsed.iso < textInput.dataset.minDate) message = "Ngày không được trước ngày gieo.";
            else if (parsed && textInput.dataset.maxDate && parsed.iso > textInput.dataset.maxDate) message = "Ngày không được sau hôm nay.";
            textInput.setCustomValidity(message);
            if (parsed && picker) picker.value = parsed.iso;
            return parsed && !message ? parsed : null;
        }
        textInput.addEventListener("input", validate);
        textInput.addEventListener("blur", function () {
            const parsed = validate();
            if (parsed) textInput.value = parsed.display;
        });
        if (picker) picker.addEventListener("change", function () {
            if (!picker.value) return;
            const parsed = parseDate(picker.value);
            textInput.value = parsed ? parsed.display : "";
            validate();
        });
        if (form) form.addEventListener("submit", function (event) {
            if (!validate()) {
                event.preventDefault();
                textInput.reportValidity();
            }
        });
    });

    // ---------- 1. MENU ĐIỆN THOẠI ----------
    // Bấm nút ☰ thì thêm / bớt class "is-open" cho menu. CSS dựa vào class này để hiện hoặc ẩn menu
    // (xem mục "3. ĐẦU TRANG" trong assets/css/style.css).
    const menuButton = document.querySelector(".site-header__toggle"); // nút ☰
    const menu = document.getElementById("site-menu"); // khung chứa menu
    if (menuButton && menu) {
        menuButton.addEventListener("click", function () {
            const isOpen = menu.classList.toggle("is-open"); // toggle: đang có class thì bỏ, chưa có thì thêm. Trả về true nếu menu đang mở
            menuButton.setAttribute("aria-expanded", String(isOpen)); // báo cho trình đọc màn hình: menu đang mở hay đóng
            menuButton.setAttribute("aria-label", isOpen ? "Đóng menu" : "Mở menu"); // đổi tên của nút cho trình đọc màn hình
        });
    }

    // ---------- 2. HỎI XÁC NHẬN TRƯỚC KHI XÓA ----------
    // Cách dùng trong HTML: <form data-confirm="Nội dung câu hỏi">
    // Khi gửi form sẽ hiện hộp thoại Đồng ý / Hủy của trình duyệt. Bấm Hủy thì form không được gửi (không xóa gì cả).
    document.querySelectorAll("form[data-confirm]").forEach(function (form) {
        form.addEventListener("submit", function (event) {
            if (!confirm(form.getAttribute("data-confirm"))) event.preventDefault(); // preventDefault = chặn, không cho gửi form
        });
    });

    // ---------- 3. XEM TRƯỚC ẢNH ----------
    // Cách dùng trong HTML: <input type="file" data-preview="#id-của-khung-hiển-thị">
    // Khi chọn ảnh từ máy, ảnh hiện ngay trong khung đó (chưa tải lên máy chủ).
    document.querySelectorAll("input[type=file][data-preview]").forEach(function (fileInput) {
        fileInput.addEventListener("change", function () {
            // change = người dùng vừa chọn file
            const previewBox = document.querySelector(fileInput.getAttribute("data-preview")); // khung sẽ chứa ảnh xem trước
            if (!previewBox) return;
            previewBox.innerHTML = ""; // xóa ảnh xem trước của lần chọn trước
            Array.prototype.forEach.call(fileInput.files, function (file) {
                if (!file.type.startsWith("image/")) return; // bỏ qua file không phải ảnh
                const image = document.createElement("img");
                image.src = URL.createObjectURL(file); // địa chỉ tạm để hiện ảnh ngay trên máy
                image.style.cssText = "height:70px;margin:4px;border-radius:6px";
                previewBox.appendChild(image);
            });
        });
    });
});
