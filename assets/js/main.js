window.addEventListener("DOMContentLoaded", function () {
    if (document.querySelector("#car-grid")) {
        getData();
    }

    if (document.querySelector("#carSingle")) {
        getDataSingle();
    }

    getCountCart();
});

let productListStarted = false;
let data = {};
let pendingDeleteUserId = null;
let previewObjectURL = null;

function loading(count) {
    const skeleton = document.querySelector("#skeleton");
    if (!skeleton) return;

    skeleton.innerHTML = "";
    for (let index = 0; index < count; index++) {
        skeleton.innerHTML += `
            <div class="col">
                <div class="card skeleton-card">
                    <div class="skeleton-image placeholder-glow">
                        <span class="placeholder w-100 h-100"></span>
                    </div>
                    <div class="card-body placeholder-glow">
                        <span class="placeholder col-12"></span>
                        <br><br>
                        <span class="placeholder col-5"></span>
                    </div>
                </div>
            </div>
        `;
    }
}

async function getData() {
    const carGrid = document.querySelector("#car-grid");
    const skeleton = document.querySelector("#skeleton");
    const emptyHint = document.querySelector(".empty-hint");

    if (!carGrid || productListStarted) return;
    productListStarted = true;

    loading(12);

    try {
        const response = await fetch("https://dummyjson.com/products");
        if (!response.ok) {
            throw new Error("HTTP Error: " + response.status);
        }

        const resJson = await response.json();
        let productsHTML = "";

        resJson.products.forEach(element => {
            const soldOut = element.stock === 0;

            productsHTML += `
                <div class="col">
                    <article class="car-card">
                        <a href="product.php?id=${encodeURIComponent(element.id)}">
                            <div class="product-image-wrap">
                                <img src="${element.thumbnail}" alt="${element.title}" class="productIMG" loading="lazy">
                            </div>
                            <div class="product-content">
                                <h3 class="product-title">${element.title}</h3>
                                <div class="product-price text-light">$${element.price}</div>
                                <div class="product-footer">
                                    <span class="stock-badge ${soldOut ? "is-soldout" : "is-available"}">
                                        ${soldOut ? "ناموجود" : "موجود"}
                                    </span>
                                    <span class="product-stock">${element.stock} عدد در انبار</span>
                                </div>
                            </div>
                        </a>
                    </article>
                </div>
            `;
        });

        carGrid.innerHTML = productsHTML;
        if (emptyHint) emptyHint.textContent = "";
    } catch (error) {
        console.error("Fetch Error:", error);
        if (emptyHint) {
            emptyHint.textContent = "مشکلی در دریافت محصولات رخ داده است.";
        }
    } finally {
        if (skeleton) skeleton.remove();
    }
}

async function getDataSingle() {
    const skeleton = document.querySelector("#skeleton");
    const productSingle = document.querySelector("#carSingle");
    if (!productSingle) return;

    try {
        const params = new URLSearchParams(window.location.search);
        const id = params.get("id");
        if (!id || !/^\d+$/.test(id)) {
            throw new Error("Invalid product ID");
        }

        const response = await fetch(`https://dummyjson.com/products/${encodeURIComponent(id)}`);
        if (!response.ok) {
            throw new Error("HTTP Error: " + response.status);
        }

        data = await response.json();
        const imageURL = data.images && data.images.length ? data.images[0] : data.thumbnail;

        productSingle.innerHTML = `
            <div class="col-6 mx-auto">
                <div class="card skeleton-card">
                    <div class="skeleton-image">
                        <img src="${imageURL}" class="w-100 h-100 img-h" alt="${data.title}">
                    </div>
                    <div class="card-body h-100 px-5 py-4">
                        <h1 class="col-12">${data.title}</h1>
                        <br>
                        <span class="fw-bold col-3 mt-4 fs-4">$${data.price}</span>
                        <br><br>
                        <p class="col-12">${data.description}</p>
                        <button class="btn btn-success" onclick="addToCart()">add to cart</button>
                    </div>
                </div>
            </div>
        `;
    } catch (error) {
        console.error("Product Error:", error);
        productSingle.innerHTML = '<div class="alert alert-danger">مشکلی در دریافت محصول رخ داده است.</div>';
    } finally {
        if (skeleton) skeleton.remove();
    }
}

function addToCart() {
    let cartItems = [];
    try {
        cartItems = JSON.parse(localStorage.getItem("cartItems") || "[]");
        if (!Array.isArray(cartItems)) cartItems = [];
    } catch (error) {
        cartItems = [];
    }

    const findSameProduct = cartItems.find(item => item.id == data.id);
    if (findSameProduct) {
        showCartToast("این محصول از قبل وجود دارد", "text-bg-danger");
        return;
    }

    cartItems.push(data);
    localStorage.setItem("cartItems", JSON.stringify(cartItems));
    getCountCart();
    showCartToast("محصول با موفقیت اضافه شد", "text-bg-success");
}

function getCountCart() {
    const cartCount = document.querySelector("#cartCount");
    if (!cartCount) return;

    try {
        const cartItems = JSON.parse(localStorage.getItem("cartItems") || "[]");
        cartCount.textContent = Array.isArray(cartItems) ? cartItems.length : 0;
    } catch (error) {
        cartCount.textContent = "0";
    }
}

function showCartToast(message, styleClass = "text-bg-success") {
    const toastElement = document.querySelector("#liveToast");
    if (!toastElement || typeof bootstrap === "undefined") return;

    const toastBody = toastElement.querySelector(".toast-body");
    if (toastBody) toastBody.textContent = message;

    toastElement.classList.remove("text-bg-success", "text-bg-danger");
    toastElement.classList.add(styleClass);
    bootstrap.Toast.getOrCreateInstance(toastElement).show();
}

function validation() {
    const usernameInput = document.querySelector("#Username");
    const passwordInput = document.querySelector("#password");
    const emailInput = document.querySelector("#email");

    if (!usernameInput || !passwordInput || !emailInput) return true;

    if (usernameInput.value.trim() === "" || passwordInput.value.trim() === "" || emailInput.value.trim() === "") {
        alert("لطفاً تمام فیلدها را پر کنید.");
        return false;
    }

    if (!emailInput.checkValidity()) {
        alert("لطفاً یک ایمیل معتبر وارد کنید.");
        return false;
    }

    return true;
}

function validationLogin() {
    const username = document.querySelector("#Username");
    const password = document.querySelector("#password");

    if (!username || !password) return true;
    if (username.value.trim() === "" || password.value.trim() === "") {
        alert("لطفاً تمام فیلدها را پر کنید.");
        return false;
    }

    return true;
}

async function deleteUser(id, username = "") {
    const modalElement = document.querySelector("#deleteModal");
    const btnDelete = document.querySelector("#btn-delete");
    if (!modalElement || !btnDelete || typeof bootstrap === "undefined") return;

    pendingDeleteUserId = Number(id);
    const userNameElement = document.querySelector("#deleteUserName");
    if (userNameElement) userNameElement.textContent = username;

    const modalDelete = bootstrap.Modal.getOrCreateInstance(modalElement);
    btnDelete.onclick = async function () {
        if (!pendingDeleteUserId) return;

        btnDelete.disabled = true;
        btnDelete.textContent = "deleting...";

        const result = await deleteUserRequest(pendingDeleteUserId);

        btnDelete.disabled = false;
        btnDelete.textContent = "delete";

        if (result.status === 200) {
            const row = document.querySelector(`[data-user-row="${pendingDeleteUserId}"]`);
            if (row) row.remove();
            modalDelete.hide();
            showDashboardMessage(result.messages, "success");
            pendingDeleteUserId = null;
        } else {
            showDashboardMessage(result.messages || "User could not be deleted.", "danger");
        }
    };

    modalDelete.show();
}

async function deleteUserRequest(id) {
    const tokenElement = document.querySelector('meta[name="csrf-token"]');
    const csrfToken = tokenElement ? tokenElement.content : "";

    try {
        const response = await fetch(`delete_user.php?id=${encodeURIComponent(id)}`, {
            method: "DELETE",
            headers: {
                "X-CSRF-Token": csrfToken,
                "Accept": "application/json"
            }
        });

        const result = await response.json();
        if (!response.ok && !result.status) {
            result.status = response.status;
        }
        return result;
    } catch (error) {
        console.error("Delete user error:", error);
        return { status: 500, messages: "Connection error. Please try again." };
    }
}

function previewImage(event) {
    const input = event.target;
    const preview = document.querySelector("#preview");
    if (!input || !preview || !input.files || !input.files[0]) return;

    const file = input.files[0];
    if (!["image/jpeg", "image/png"].includes(file.type)) {
        showEditUserMessage("Only JPG and PNG images are allowed.", "danger");
        input.value = "";
        return;
    }

    if (previewObjectURL) URL.revokeObjectURL(previewObjectURL);
    previewObjectURL = URL.createObjectURL(file);
    preview.src = previewObjectURL;
}

async function editUser(id) {
    const usernameInput = document.querySelector("#Username");
    const emailInput = document.querySelector("#email");
    const roleInput = document.querySelector("#role");
    const profileInput = document.querySelector("#profile");
    const tokenInput = document.querySelector("#csrfToken");
    const editButton = document.querySelector("#editUserButton");

    if (!usernameInput || !emailInput || !roleInput || !tokenInput) return;

    const username = usernameInput.value.trim();
    const email = emailInput.value.trim();

    if (username === "" || email === "") {
        showEditUserMessage("Username and email are required.", "danger");
        return;
    }

    if (!emailInput.checkValidity()) {
        showEditUserMessage("Please enter a valid email address.", "danger");
        return;
    }

    const formData = new FormData();
    formData.append("Username", username);
    formData.append("email", email);
    formData.append("role", roleInput.value);
    formData.append("id", id);
    formData.append("csrf_token", tokenInput.value);

    if (profileInput && profileInput.files && profileInput.files[0]) {
        formData.append("profile", profileInput.files[0]);
    }

    try {
        if (editButton) {
            editButton.disabled = true;
            editButton.textContent = "saving...";
        }

        const response = await fetch("edit_user.php", {
            method: "POST",
            body: formData,
            headers: { "Accept": "application/json" }
        });
        const result = await response.json();

        if (!response.ok || result.status !== 200) {
            showEditUserMessage(result.messages || "User could not be updated.", "danger");
            return;
        }

        showEditUserMessage(result.messages || "User updated successfully.", "success");

        if (result.isCurrentUser && result.user) {
            const navUsername = document.querySelector("#currentUsername");
            if (navUsername) navUsername.textContent = result.user.username;
        }

        if (result.user && result.user.profileURL) {
            const preview = document.querySelector("#preview");
            if (preview && !previewObjectURL) preview.src = result.user.profileURL;
        }
    } catch (error) {
        console.error("Edit user error:", error);
        showEditUserMessage("Connection error. Please try again.", "danger");
    } finally {
        if (editButton) {
            editButton.disabled = false;
            editButton.textContent = "edit user";
        }
    }
}

function showEditUserMessage(message, type) {
    const messageElement = document.querySelector("#editUserMessage");
    if (!messageElement) return;

    messageElement.className = `alert alert-${type}`;
    messageElement.textContent = message;
}

function showDashboardMessage(message, type) {
    const messageElement = document.querySelector("#dashboardMessage");
    if (!messageElement) return;

    messageElement.className = `alert alert-${type}`;
    messageElement.textContent = message;
}
