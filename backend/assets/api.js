/**
 * API HELPER - HỆ THỐNG LOYALTY TGDĐ
 * Include file này vào các trang HTML để gọi backend API
 * <script src="/Demo-main/backend/assets/api.js"></script>
 */

const API_BASE = '/Demo-main/backend/api';

/**
 * Gọi API chung
 */
async function apiCall(endpoint, method = 'GET', data = null) {
    const options = {
        method,
        headers: { 'Content-Type': 'application/json' },
        credentials: 'include' // Gửi cookie session
    };

    if (data && method !== 'GET') {
        options.body = JSON.stringify(data);
    }

    try {
        const response = await fetch(`${API_BASE}${endpoint}`, options);
        const raw = await response.text();
        let result = {};
        try {
            result = raw ? JSON.parse(raw) : {};
        } catch (parseError) {
            result = { success: false, message: 'Phản hồi server không hợp lệ' };
        }

        if (!response.ok) {
            return { success: false, message: result.message || `Lỗi HTTP ${response.status}` };
        }

        if (result && typeof result === 'object' && Object.prototype.hasOwnProperty.call(result, 'success')) {
            return result;
        }

        return { success: true, data: result };
    } catch (error) {
        console.error('API Error:', error);
        throw error;
    }
}

/**
 * Hiển thị avatar: nếu có URL thì dùng img, không thì hiện chữ cái đầu
 */
function setAvatar(el, avatarUrl, name) {
    if (avatarUrl) {
        el.innerHTML = `<img src="${avatarUrl}" class="w-full h-full rounded-full object-cover" alt="avatar">`;
    } else if (name) {
        el.textContent = name.charAt(0).toUpperCase();
    }
}

/**
 * Trả về URL ảnh sản phẩm an toàn (có fallback, hỗ trợ URL tương đối)
 */
function buildProductPlaceholder(fallbackSize = '600x600') {
    const parts = fallbackSize.split('x');
    const w = parseInt(parts[0], 10) || 600;
    const h = parseInt(parts[1], 10) || 600;
    const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="${w}" height="${h}" viewBox="0 0 ${w} ${h}"><rect width="100%" height="100%" fill="#f3f4f6"/><g fill="#9ca3af" font-family="Arial, sans-serif" text-anchor="middle"><circle cx="${w / 2}" cy="${h / 2 - 20}" r="26" fill="#d1d5db"/><rect x="${w / 2 - 58}" y="${h / 2 + 20}" width="116" height="12" rx="6" fill="#d1d5db"/><text x="${w / 2}" y="${h / 2 + 64}" font-size="20" fill="#6b7280">No Image</text></g></svg>`;
    return `data:image/svg+xml;charset=UTF-8,${encodeURIComponent(svg)}`;
}

function getProductImage(imageUrl, fallbackSize = '600x600') {
    const fallback = buildProductPlaceholder(fallbackSize);
    const url = (imageUrl || '').toString().trim().replace(/\\/g, '/');

    if (!url || url.toLowerCase() === 'null') {
        return fallback;
    }

    // URL tuyệt đối hoặc data URI
    if (/^https?:\/\//i.test(url) || url.startsWith('data:')) {
        return url;
    }

    // URL từ root website
    if (url.startsWith('/')) {
        return url;
    }

    // URL tương đối theo thư mục trang hiện tại
    if (url.startsWith('../') || url.startsWith('./')) {
        return url;
    }

    // URL tương đối -> quy về root dự án
    return '/Demo-main/' + url.replace(/^\/+/, '');
}

/**
 * Fallback khi ảnh lỗi trong thẻ <img onerror="...">
 */
function handleProductImageError(imgEl, fallbackSize = '600x600') {
    if (!imgEl) return;
    imgEl.onerror = null;
    imgEl.src = buildProductPlaceholder(fallbackSize);
}

// ==========================================
// AUTH
// ==========================================
const Auth = {
    login: (phone, password) => apiCall('/auth/login.php', 'POST', { phone, password }),
    register: (data) => apiCall('/auth/register.php', 'POST', data),
    socialLogin: (provider, token) => apiCall('/auth/social_login.php', 'POST', { provider, token }),
    logout: () => apiCall('/auth/logout.php', 'POST'),
    me: (expectedRole = null) => apiCall(`/auth/me.php${expectedRole ? `?role=${encodeURIComponent(expectedRole)}` : ''}`),
    verifyEmail: (action, otp = null, email = null) => {
        const payload = { action };
        if (otp) payload.otp = otp;
        if (email) payload.email = email;
        return apiCall('/auth/verify_email.php', 'POST', payload);
    },
    forgotPassword: (data) => apiCall('/auth/forgot_password.php', 'POST', data),
};

// ==========================================
// PRODUCTS
// ==========================================
const Products = {
    list: (params = {}) => {
        const query = new URLSearchParams(params).toString();
        return apiCall(`/products/list.php?${query}`);
    },
    detail: (id) => apiCall(`/products/detail.php?id=${id}`),
};

// ==========================================
// CART
// ==========================================
const Cart = {
    get: () => apiCall('/cart/index.php'),
    add: (productId, quantity = 1) => apiCall('/cart/index.php', 'POST', { product_id: productId, quantity }),
    update: (productId, quantity) => apiCall('/cart/index.php', 'PUT', { product_id: productId, quantity }),
    remove: (productId) => apiCall(`/cart/index.php?product_id=${productId}`, 'DELETE'),
};

// ==========================================
// ORDERS
// ==========================================
const Orders = {
    create: (data) => apiCall('/orders/create.php', 'POST', data),
    list: (params = {}) => {
        const query = new URLSearchParams(params).toString();
        return apiCall(`/orders/list.php?${query}`);
    },
    detail: (id) => apiCall(`/orders/detail.php?id=${id}`),
};

// ==========================================
// LOYALTY
// ==========================================
const Loyalty = {
    transactions: (page = 1) => apiCall(`/loyalty/transactions.php?page=${page}`),
};

// ==========================================
// VOUCHERS
// ==========================================
const Vouchers = {
    list: () => apiCall('/vouchers/list.php'),
    redeem: (voucherId) => apiCall('/vouchers/redeem.php', 'POST', { voucher_id: voucherId }),
};

// ==========================================
// NOTIFICATIONS
// ==========================================
const Notifications = {
    list: (page = 1) => apiCall(`/notifications/index.php?page=${page}`),
    markRead: (id = null) => apiCall('/notifications/index.php', 'PUT', id ? { id } : {}),
};

// ==========================================
// PROFILE
// ==========================================
const Profile = {
    update: (data) => apiCall('/profile/update.php', 'PUT', data),
    addresses: () => apiCall('/profile/addresses.php'),
    addAddress: (data) => apiCall('/profile/addresses.php', 'POST', data),
    updateAddress: (data) => apiCall('/profile/addresses.php', 'PUT', data),
    deleteAddress: (id) => apiCall(`/profile/addresses.php?id=${id}`, 'DELETE'),
    uploadAvatar: async (file) => {
        const formData = new FormData();
        formData.append('avatar', file);
        const response = await fetch(`${API_BASE}/profile/avatar.php`, {
            method: 'POST',
            credentials: 'include',
            body: formData
        });
        return response.json();
    }
};

// ==========================================
// POS (Nhân viên)
// ==========================================
const POS = {
    login: (employeeCode, password) => apiCall('/pos/login.php', 'POST', { employee_code: employeeCode, password }),
    lookup: (keyword) => apiCall(`/pos/lookup.php?keyword=${encodeURIComponent(keyword)}`),
    sale: (data) => apiCall('/pos/sale.php', 'POST', data),
    returnSearch: (keyword) => apiCall(`/pos/returns.php?search=${encodeURIComponent(keyword)}`),
    processReturn: (data) => apiCall('/pos/returns.php', 'POST', data),
};

// ==========================================
// ADMIN
// ==========================================
const Admin = {
    dashboard: () => apiCall('/admin/dashboard.php'),
    users: (params = {}) => {
        const query = new URLSearchParams(params).toString();
        return apiCall(`/admin/users.php?${query}`);
    },
    userDetail: (id) => apiCall(`/admin/users.php?id=${id}`),
    updateUser: (data) => apiCall('/admin/users.php', 'PUT', data),
    products: (params = {}) => {
        const query = new URLSearchParams(params).toString();
        return apiCall(`/admin/products.php?${query}`);
    },
    addProduct: (data) => apiCall('/admin/products.php', 'POST', data),
    updateProduct: (data) => apiCall('/admin/products.php', 'PUT', data),
    deleteProduct: (id) => apiCall(`/admin/products.php?id=${id}`, 'DELETE'),
    orders: (params = {}) => {
        const query = new URLSearchParams(params).toString();
        return apiCall(`/admin/orders.php?${query}`);
    },
    updateOrder: (data) => apiCall('/admin/orders.php', 'PUT', data),
    vouchers: () => apiCall('/admin/vouchers.php'),
    addVoucher: (data) => apiCall('/admin/vouchers.php', 'POST', data),
    updateVoucher: (data) => apiCall('/admin/vouchers.php', 'PUT', data),
    deleteVoucher: (id) => apiCall(`/admin/vouchers.php?id=${id}`, 'DELETE'),
    config: () => apiCall('/admin/config.php'),
    updateConfig: (data) => apiCall('/admin/config.php', 'PUT', data),
    reports: (params = {}) => {
        const query = new URLSearchParams(params).toString();
        return apiCall(`/admin/reports.php?${query}`);
    },
};

// ==========================================
// STOCK (Kho)
// ==========================================
const Stock = {
    dashboard: () => apiCall('/stock/dashboard.php'),
    check: (params = {}) => {
        const query = new URLSearchParams(params).toString();
        return apiCall(`/stock/check.php?${query}`);
    },
    imports: () => apiCall('/stock/imports.php'),
    importDetail: (id) => apiCall(`/stock/imports.php?id=${id}`),
    createImport: (data) => apiCall('/stock/imports.php', 'POST', data),
    completeImport: (id) => apiCall('/stock/imports.php', 'PUT', { id, action: 'complete' }),
    cancelImport: (id) => apiCall('/stock/imports.php', 'PUT', { id, action: 'cancel' }),
    suppliers: () => apiCall('/stock/suppliers.php'),
    addSupplier: (data) => apiCall('/stock/suppliers.php', 'POST', data),
    updateSupplier: (data) => apiCall('/stock/suppliers.php', 'PUT', data),
};

// ==========================================
// UTILITIES
// ==========================================

/** Format tiền VNĐ */
function formatMoney(amount) {
    return new Intl.NumberFormat('vi-VN').format(amount) + 'đ';
}

/** Format số điểm */
function formatPoints(points) {
    return new Intl.NumberFormat('vi-VN').format(points);
}

/** Hiển thị thông báo toast */
function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `fixed top-4 right-4 z-50 px-6 py-3 rounded-lg shadow-lg text-white transition-all duration-300 ${
        type === 'success' ? 'bg-green-500' : type === 'error' ? 'bg-red-500' : 'bg-blue-500'
    }`;
    toast.textContent = message;
    document.body.appendChild(toast);
    setTimeout(() => { toast.style.opacity = '0'; setTimeout(() => toast.remove(), 300); }, 3000);
}

/** Kiểm tra đăng nhập */
async function checkAuth(redirectUrl = null) {
    try {
        const result = await Auth.me();
        return result.data;
    } catch (e) {
        if (redirectUrl) window.location.href = redirectUrl;
        return null;
    }
}
