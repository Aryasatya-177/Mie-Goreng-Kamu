// Kasir JavaScript Functions

// Global variables
let cart = [];
let selectedMeja = null;
let currentOrder = null;

// Initialize
$(document).ready(function() {
    loadMenu();
    loadMeja();
    updateCartDisplay();
    
    // Auto-refresh orders every 5 seconds
    if (typeof loadOrders === 'function') {
        setInterval(loadOrders, 5000);
    }
});

// Load menu
function loadMenu(search = '', kategori = '') {
    $.ajax({
        url: '../api/get_menu.php',
        method: 'GET',
        data: { search, kategori },
        success: function(response) {
            if (response.success) {
                displayMenu(response.data);
            }
        }
    });
}

// Helper function untuk mendapatkan path gambar - DIPERBAIKI
function getImagePath(foto) {
    if (!foto) return '';
    
    // Normalisasi: ganti spasi dengan underscore (karena file sebenarnya pakai underscore)
    foto = foto.replace(/\s/g, '_');
    
    // Ambil filename saja (basename)
    var filename = foto.split('/').pop() || foto.split('\\').pop() || foto;
    filename = filename.replace(/\s/g, '_'); // Normalisasi spasi ke underscore
    
    // Prioritas: coba dengan filename saja di admin/uploads/menu_images/
    var path1 = '../admin/uploads/menu_images/' + filename;
    
    // Jika path sudah lengkap (admin/uploads/menu_images/...)
    if (foto.indexOf('admin/uploads/menu_images/') === 0) {
        var path2 = '../' + foto;
        // Return path yang lebih spesifik
        return path2;
    }
    
    // Coba path lama: image/filename.jpg
    if (foto.indexOf('image/') === 0) {
        return '../' + foto;
    }
    
    // Default: gunakan filename saja
    return path1;
}

// Display menu
function displayMenu(menuList) {
    const container = $('#menu-container');
    container.empty();
    
    menuList.forEach(menu => {
        const imagePath = getImagePath(menu.foto || '');
        const card = $(`
            <div class="menu-card" onclick="addToCart(${menu.id}, '${menu.nama_menu}', ${menu.harga_jual || menu.harga}, '${menu.foto || ''}')">
                ${imagePath ? `
                    <div style="position: relative; width: 100%; height: 280px; min-height: 280px; max-height: 280px; overflow: hidden; border-radius: 15px; border: 4px solid rgba(212, 175, 55, 0.6); box-shadow: 0 6px 16px rgba(0, 0, 0, 0.7), 0 0 0 1px rgba(212, 175, 55, 0.1) inset; background: #1a1a1a;">
                        <img src="${imagePath}" alt="${menu.nama_menu || ''}" 
                             style="width: 100%; height: 100%; object-fit: cover; object-position: center center; display: block; filter: brightness(1.15) contrast(1.2) saturate(1.2); transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); transform: scale(1);"
                             loading="eager"
                             onerror="console.error('Gambar gagal dimuat:', '${imagePath}'); this.onerror=null; this.style.display='none'; this.nextElementSibling.style.display='flex';"
                             onload="console.log('Gambar berhasil dimuat:', '${imagePath}'); this.style.opacity='1';"
                             onmouseover="this.style.transform='scale(1.05)'; this.style.filter='brightness(1.25) contrast(1.3) saturate(1.3)'; this.parentElement.style.borderColor='rgba(212, 175, 55, 0.9)'; this.parentElement.style.boxShadow='0 10px 30px rgba(212, 175, 55, 0.6), 0 0 0 2px rgba(212, 175, 55, 0.2) inset';"
                             onmouseout="this.style.transform='scale(1)'; this.style.filter='brightness(1.15) contrast(1.2) saturate(1.2)'; this.parentElement.style.borderColor='rgba(212, 175, 55, 0.6)'; this.parentElement.style.boxShadow='0 6px 16px rgba(0, 0, 0, 0.7), 0 0 0 1px rgba(212, 175, 55, 0.1) inset';">
                        <div class="menu-image-placeholder" style="display: none; position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: linear-gradient(135deg, rgba(212, 175, 55, 0.15) 0%, rgba(184, 148, 31, 0.15) 100%); border-radius: 15px; display: flex; align-items: center; justify-content: center; flex-direction: column;">
                            <i class="fas fa-utensils fa-3x" style="color: var(--gold); opacity: 0.5;"></i>
                        </div>
                    </div>
                ` : `
                    <div class="menu-image-placeholder" style="width: 100%; height: 280px; min-height: 280px; max-height: 280px; background: linear-gradient(135deg, rgba(212, 175, 55, 0.15) 0%, rgba(184, 148, 31, 0.15) 100%); border-radius: 15px; border: 4px solid rgba(212, 175, 55, 0.5); box-shadow: 0 6px 16px rgba(0, 0, 0, 0.7); display: flex; align-items: center; justify-content: center; flex-direction: column;">
                        <i class="fas fa-utensils fa-3x" style="color: var(--gold); opacity: 0.5;"></i>
                    </div>
                `}
                <h6 class="mt-2">${menu.nama_menu}</h6>
                <p class="text-gold mb-0">Rp ${formatNumber(menu.harga_jual || menu.harga)}</p>
            </div>
        `);
        container.append(card);
    });
}

// Add to cart
function addToCart(menuId, menuName, harga, foto) {
    const existingItem = cart.find(item => item.menu_id === menuId);
    
    if (existingItem) {
        existingItem.qty += 1;
        existingItem.subtotal = existingItem.qty * existingItem.harga_satuan;
    } else {
        cart.push({
            menu_id: menuId,
            menu_name: menuName,
            harga_satuan: harga,
            qty: 1,
            subtotal: harga,
            catatan: '',
            foto: foto
        });
    }
    
    updateCartDisplay();
}

// Remove from cart
function removeFromCart(index) {
    cart.splice(index, 1);
    updateCartDisplay();
}

// Calculate total with tax, service, discount, etc.
function calculateTotal() {
    let subtotal = 0;
    cart.forEach(item => {
        subtotal += item.subtotal;
    });
    
    const pajakPercent = parseFloat($('#pajak-percent').val() || 0);
    const servicePercent = parseFloat($('#service-percent').val() || 0);
    const diskonPercent = parseFloat($('#diskon-percent').val() || 0);
    const diskonNominal = parseFloat($('#diskon-nominal').val() || 0);
    const chargeTambahan = parseFloat($('#charge-tambahan').val() || 0);
    
    const pajak = (subtotal * pajakPercent) / 100;
    const service = (subtotal * servicePercent) / 100;
    const diskon = diskonNominal + (subtotal * diskonPercent / 100);
    
    const grandTotal = subtotal + pajak + service - diskon + chargeTambahan;
    
    return {
        subtotal: subtotal,
        pajak: pajak,
        service: service,
        diskon: diskon,
        chargeTambahan: chargeTambahan,
        grandTotal: Math.max(0, grandTotal) // Pastikan tidak negatif
    };
}

// Update cart display
function updateCartDisplay() {
    const container = $('#cart-items');
    container.empty();
    
    if (cart.length === 0) {
        container.html(`
            <p class="text-center text-muted" style="font-size: 1.1rem; padding: 2rem;">
                <i class="fas fa-shopping-basket fa-2x mb-3 d-block" style="opacity: 0.3;"></i>
                Keranjang kosong
            </p>
        `);
        $('#cart-total').text('0');
        $('#cart-count').text('0');
        return;
    }
    
    let subtotal = 0;
    
    cart.forEach((item, index) => {
        subtotal += item.subtotal;
        const cartItem = $(`
            <div class="cart-item">
                <div class="d-flex justify-content-between align-items-start">
                    <div class="flex-grow-1">
                        <h6 style="font-size: 1.2rem; font-weight: 700; color: var(--white) !important; margin-bottom: 0.75rem;">
                            <i class="fas fa-utensils me-2" style="color: var(--gold);"></i>${item.menu_name}
                        </h6>
                        <p class="mb-2" style="font-size: 1rem; color: var(--text-secondary) !important;">
                            <strong>Harga:</strong> Rp ${formatNumber(item.harga_satuan)} × <strong>Qty:</strong> ${item.qty}
                        </p>
                        <input type="text" class="form-control mt-2 mb-2" 
                               placeholder="Catatan khusus untuk item ini (opsional)" 
                               value="${item.catatan || ''}"
                               onchange="updateCartItem(${index}, this.value)"
                               style="font-size: 0.95rem;">
                        <p class="mb-0" style="font-size: 1.15rem; font-weight: 700; color: var(--gold) !important;">
                            Subtotal: Rp ${formatNumber(item.subtotal)}
                        </p>
                    </div>
                    <div class="text-end ms-3">
                        <div class="btn-group-vertical btn-group-sm">
                            <button class="btn btn-outline-gold mb-1" onclick="updateQty(${index}, 1)" style="font-size: 1rem; padding: 0.5rem;">
                                <i class="fas fa-plus"></i>
                            </button>
                            <span class="btn btn-outline-gold mb-1" style="font-size: 1.1rem; font-weight: 700; padding: 0.5rem;">${item.qty}</span>
                            <button class="btn btn-outline-gold mb-1" onclick="updateQty(${index}, -1)" style="font-size: 1rem; padding: 0.5rem;">
                                <i class="fas fa-minus"></i>
                            </button>
                            <button class="btn btn-outline-danger" onclick="removeFromCart(${index})" style="font-size: 1rem; padding: 0.5rem;">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `);
        container.append(cartItem);
    });
    
    // Update total dengan perhitungan lengkap
    const totals = calculateTotal();
    $('#cart-total').text(formatNumber(totals.grandTotal));
    $('#cart-count').text(cart.length);
}

// Update cart item
function updateCartItem(index, catatan) {
    cart[index].catatan = catatan;
}

// Update quantity
function updateQty(index, change) {
    cart[index].qty += change;
    if (cart[index].qty < 1) {
        removeFromCart(index);
        return;
    }
    cart[index].subtotal = cart[index].qty * cart[index].harga_satuan;
    updateCartDisplay();
}

// Update total when tax/service/discount changes
$(document).ready(function() {
    // Update total when input fields change
    $('#pajak-percent, #service-percent, #diskon-percent, #diskon-nominal, #charge-tambahan').on('input change', function() {
        updateCartDisplay();
    });
});

// Create order
function createOrder() {
    if (cart.length === 0) {
        alert('Keranjang kosong! Silakan pilih menu terlebih dahulu.');
        return false;
    }
    
    if (!selectedMeja) {
        alert('Pilih meja terlebih dahulu!');
        return false;
    }
    
    // Konfirmasi sebelum membuat order
    if (!confirm('Apakah Anda yakin ingin membuat order ini?')) {
        return false;
    }
    
    // Hitung total dengan benar
    const totals = calculateTotal();
    
    const data = {
        meja_id: selectedMeja.id,
        items: cart.map(item => ({
            menu_id: item.menu_id,
            qty: item.qty,
            harga_satuan: item.harga_satuan,
            subtotal: item.subtotal,
            catatan: item.catatan || ''
        })),
        subtotal: totals.subtotal,
        pajak_percent: parseFloat($('#pajak-percent').val() || 0),
        service_percent: parseFloat($('#service-percent').val() || 0),
        diskon_percent: parseFloat($('#diskon-percent').val() || 0),
        diskon_nominal: parseFloat($('#diskon-nominal').val() || 0),
        charge_tambahan: parseFloat($('#charge-tambahan').val() || 0),
        catatan: $('#order-catatan').val() || '',
        metode_pembayaran: $('#metode-pembayaran').val() || null
    };
    
    // Disable button untuk mencegah double click
    const btn = document.querySelector('button[onclick*="createOrder"]');
    const originalText = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Memproses...';
    }
    
    $.ajax({
        url: '../api/create_order.php',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify(data),
        success: function(response) {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
            
            if (response.success) {
                alert('Order berhasil dibuat dengan kode: ' + (response.kode_transaksi || response.transaksi_id));
                cart = [];
                selectedMeja = null;
                updateCartDisplay();
                loadMeja();
                window.location.href = `detail_order.php?id=${response.transaksi_id}`;
            } else {
                alert('Error: ' + (response.message || 'Gagal membuat order'));
                console.error('Error response:', response);
            }
        },
        error: function(xhr, status, error) {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
            
            let errorMessage = 'Terjadi kesalahan saat membuat order';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                errorMessage = xhr.responseJSON.message;
            } else if (xhr.responseText) {
                try {
                    const response = JSON.parse(xhr.responseText);
                    errorMessage = response.message || errorMessage;
                } catch (e) {
                    errorMessage = errorMessage + ': ' + error;
                }
            }
            
            alert('Error: ' + errorMessage);
            console.error('AJAX Error:', {
                status: status,
                error: error,
                response: xhr.responseText
            });
        }
    });
    
    return false;
}

// Select meja
function selectMeja(meja) {
    if (meja.status === 'occupied' || meja.status === 'reserved') {
        alert('Meja sedang digunakan!');
        return;
    }
    
    selectedMeja = meja;
    $('.meja-card').removeClass('selected');
    $(`#meja-${meja.id}`).addClass('selected');
    $('#selected-meja').text(`Meja: ${meja.nomor_meja}`);
}

// Load meja
function loadMeja() {
    $.ajax({
        url: '../api/get_tables.php',
        method: 'GET',
        success: function(response) {
            if (response.success) {
                // Update meja display if needed
                // Meja sudah di-load dari PHP, jadi ini hanya untuk refresh jika diperlukan
            }
        }
    });
}

// Format number
function formatNumber(num) {
    return new Intl.NumberFormat('id-ID').format(num);
}

// Load orders
function loadOrders() {
    $.ajax({
        url: '../api/get_orders.php',
        method: 'GET',
        success: function(response) {
            if (response.success) {
                displayOrders(response.data);
            }
        }
    });
}

// Display orders
function displayOrders(orders) {
    const container = $('#orders-container');
    container.empty();
    
    orders.forEach(order => {
        const card = $(`
            <div class="pesanan-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h5>${order.kode_transaksi || 'N/A'}</h5>
                        <p class="mb-1">Meja: ${order.nomor_meja || 'N/A'}</p>
                        <p class="mb-1">Total: Rp ${formatNumber(order.grand_total || 0)}</p>
                        <span class="badge status-badge badge-${order.status_transaksi}">${order.status_transaksi}</span>
                    </div>
                    <div>
                        <a href="detail_order.php?id=${order.id}" class="btn btn-gold btn-sm">
                            <i class="fas fa-eye"></i> Detail
                        </a>
                    </div>
                </div>
            </div>
        `);
        container.append(card);
    });
}

// Print bill
function printBill(transaksiId) {
    // Path relatif dari folder kasir
    const url = `print_bill.php?id=${transaksiId}`;
    window.open(url, '_blank');
}

