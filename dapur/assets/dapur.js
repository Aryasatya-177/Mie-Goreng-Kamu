// Dapur JavaScript Functions

let currentFilter = 'waiting';
let refreshInterval;

// Initialize
$(document).ready(function() {
    loadOrders();
    
    // Auto-refresh every 3 seconds
    refreshInterval = setInterval(loadOrders, 3000);
    
    // Status tab click
    $('.status-tab').click(function() {
        $('.status-tab').removeClass('active');
        $(this).addClass('active');
        currentFilter = $(this).data('filter');
        loadOrders();
    });
});

// Load orders
function loadOrders() {
    // Load statistics first
    loadStatistics();
    
    // Then load orders
    $.ajax({
        url: '../api/get_dapur_orders.php',
        method: 'GET',
        data: { type: currentFilter },
        success: function(response) {
            if (response.success) {
                displayOrders(response.data);
            }
        },
        error: function() {
            console.error('Error loading orders');
        }
    });
}

// Load statistics
function loadStatistics() {
    // Load all items to count statistics
    $.ajax({
        url: '../api/get_dapur_orders.php',
        method: 'GET',
        data: { type: 'all' },
        success: function(response) {
            if (response.success) {
                let waitingCount = 0;
                let cookingCount = 0;
                let readyCount = 0;
                
                // Count items by status
                response.data.forEach(order => {
                    (order.items || []).forEach(item => {
                        if (item.status_item === 'waiting') waitingCount++;
                        else if (item.status_item === 'cooking') cookingCount++;
                        else if (item.status_item === 'ready') readyCount++;
                    });
                });
                
                // Update statistics display
                $('#stats-waiting').text(waitingCount);
                $('#tab-waiting-count').text(waitingCount);
                $('#stats-cooking').text(cookingCount);
                $('#tab-cooking-count').text(cookingCount);
                $('#stats-ready').text(readyCount);
                $('#tab-ready-count').text(readyCount);
            }
        },
        error: function() {
            console.error('Error loading statistics');
        }
    });
}

// Display orders
function displayOrders(orders) {
    const container = $('#orders-container');
    container.empty();
    
    if (orders.length === 0) {
        container.html(`
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h3>Tidak ada pesanan</h3>
                <p>Pesanan akan muncul di sini secara otomatis</p>
            </div>
        `);
        return;
    }
    
    orders.forEach(order => {
        const orderCard = createOrderCard(order);
        container.append(orderCard);
    });
}

// Create order card
function createOrderCard(order) {
    const statusClass = getStatusClass(order.status_transaksi);
    const items = order.items || [];
    
    let itemsHtml = '';
    items.forEach(item => {
        if (shouldShowItem(item, currentFilter)) {
            itemsHtml += createItemCard(item);
        }
    });
    
    if (!itemsHtml) {
        return null; // Skip if no items match filter
    }
    
    return $(`
        <div class="order-card ${statusClass}" data-order-id="${order.id}">
            <div class="order-header">
                <div class="order-number">${order.kode_transaksi || 'N/A'}</div>
                <div class="order-time">
                    <i class="fas fa-clock"></i> ${formatTime(order.jam_dibuat)}
                </div>
                <div class="order-time">
                    <i class="fas fa-chair"></i> Meja: ${order.nomor_meja || 'N/A'}
                </div>
            </div>
            <div class="item-list">
                ${itemsHtml}
            </div>
        </div>
    `);
}

// Create item card
function createItemCard(item) {
    const statusBadge = getStatusBadge(item.status_item);
    const actionButtons = getActionButtons(item);
    
    return `
        <div class="item-card" data-item-id="${item.id}">
            <div class="d-flex justify-content-between align-items-start">
                <div class="flex-grow-1">
                    <div class="item-name">${item.nama_menu}</div>
                    <div class="item-qty">Qty: ${item.qty}</div>
                    ${item.catatan ? `<div class="item-note"><i class="fas fa-sticky-note"></i> ${item.catatan}</div>` : ''}
                    <span class="item-status-badge ${statusBadge.class}">${statusBadge.text}</span>
                </div>
            </div>
            ${actionButtons}
        </div>
    `;
}

// Get status class
function getStatusClass(status) {
    const statusMap = {
        'waiting': 'waiting',
        'cooking': 'cooking',
        'ready': 'ready',
        'served': 'ready'
    };
    return statusMap[status] || 'waiting';
}

// Get status badge
function getStatusBadge(status) {
    const badgeMap = {
        'waiting': { class: 'badge-waiting', text: 'Menunggu' },
        'cooking': { class: 'badge-cooking', text: 'Memasak' },
        'ready': { class: 'badge-ready', text: 'Siap' },
        'served': { class: 'badge-served', text: 'Disajikan' }
    };
    return badgeMap[status] || { class: 'badge-waiting', text: 'Menunggu' };
}

// Get action buttons
function getActionButtons(item) {
    if (item.status_item === 'waiting') {
        return `
            <div class="action-buttons">
                <button class="btn-action btn-start" onclick="updateItemStatus(${item.id}, 'cooking')">
                    <i class="fas fa-play"></i> Mulai Masak
                </button>
            </div>
        `;
    } else if (item.status_item === 'cooking') {
        return `
            <div class="action-buttons">
                <button class="btn-action btn-ready" onclick="updateItemStatus(${item.id}, 'ready')">
                    <i class="fas fa-check"></i> Selesai
                </button>
            </div>
        `;
    }
    return '';
}

// Should show item
function shouldShowItem(item, filter) {
    if (filter === 'all') return true;
    if (filter === 'waiting') return item.status_item === 'waiting';
    if (filter === 'cooking') return item.status_item === 'cooking';
    if (filter === 'ready') return item.status_item === 'ready';
    return true;
}

// Update item status
function updateItemStatus(itemId, status) {
    // Disable button untuk mencegah double click
    const btn = event.target.closest('button');
    const originalText = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...';
    }
    
    $.ajax({
        url: '../api/update_item_status.php',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({
            item_id: itemId,
            status: status
        }),
        success: function(response) {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
            
            if (response.success) {
                // Jika status diubah ke cooking, switch ke filter cooking
                if (status === 'cooking') {
                    currentFilter = 'cooking';
                    $('.status-tab').removeClass('active');
                    $('.status-tab[data-filter="cooking"]').addClass('active');
                }
                
                // Reload untuk update display dan statistics
                loadOrders();
            } else {
                alert('Error: ' + (response.message || 'Gagal update status'));
            }
        },
        error: function(xhr, status, error) {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
            
            let errorMessage = 'Terjadi kesalahan saat update status';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                errorMessage = xhr.responseJSON.message;
            }
            alert('Error: ' + errorMessage);
            console.error('Update status error:', error);
        }
    });
}

// Format time
function formatTime(timestamp) {
    const date = new Date(timestamp);
    return date.toLocaleTimeString('id-ID', { 
        hour: '2-digit', 
        minute: '2-digit' 
    });
}

// Stop auto-refresh
function stopRefresh() {
    if (refreshInterval) {
        clearInterval(refreshInterval);
    }
}

// Start auto-refresh
function startRefresh() {
    refreshInterval = setInterval(loadOrders, 3000);
}

