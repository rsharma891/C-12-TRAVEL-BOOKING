<?php
require_once '../config/helpers.php';
requireAdmin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Offers | Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/admin-shared.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
    <div class="admin-layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="admin-main">
            <div class="admin-header">
                <h1><i class="fas fa-tags"></i> Manage Offers</h1>
                <button class="admin-btn admin-btn-primary" onclick="openModal()">
                    <i class="fas fa-plus"></i> Add Offer
                </button>
            </div>

            <div class="table-container">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Title</th>
                            <th>Discount</th>
                            <th>Valid Period</th>
                            <th>Usage</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="offersList"></tbody>
                </table>
            </div>

            <div id="offerModal" class="admin-modal">
                <div class="admin-modal-content">
                    <button class="admin-modal-close" onclick="closeModal()">&times;</button>
                    <h2 id="modalTitle">Add Offer</h2>
                    <form id="offerForm" onsubmit="event.preventDefault(); saveOffer();">
                        <input type="hidden" id="offerId">
                        
                        <div class="admin-form-row-2">
                            <div class="admin-form-group">
                                <label>Offer Code</label>
                                <input type="text" id="offerCode" class="admin-input" required>
                            </div>
                            <div class="admin-form-group">
                                <label>Title</label>
                                <input type="text" id="title" class="admin-input" required>
                            </div>
                        </div>

                        <div class="admin-form-group">
                            <label>Description</label>
                            <textarea id="description" class="admin-input" rows="2"></textarea>
                        </div>

                        <div class="admin-form-row-2">
                            <div class="admin-form-group">
                                <label>Discount Type</label>
                                <select id="discountType" class="admin-select">
                                    <option value="percentage">Percentage</option>
                                    <option value="fixed">Fixed Amount</option>
                                </select>
                            </div>
                            <div class="admin-form-group">
                                <label>Discount Value</label>
                                <input type="number" id="discountValue" class="admin-input" step="0.01" required>
                            </div>
                        </div>

                        <div class="admin-form-row-2">
                            <div class="admin-form-group">
                                <label>Min Amount</label>
                                <input type="number" id="minAmount" class="admin-input" step="0.01" value="0">
                            </div>
                            <div class="admin-form-group">
                                <label>Max Discount</label>
                                <input type="number" id="maxDiscount" class="admin-input" step="0.01">
                            </div>
                        </div>

                        <div class="admin-form-row-2">
                            <div class="admin-form-group">
                                <label>Valid From</label>
                                <input type="date" id="validFrom" class="admin-input" required>
                            </div>
                            <div class="admin-form-group">
                                <label>Valid Until</label>
                                <input type="date" id="validUntil" class="admin-input" required>
                            </div>
                        </div>

                        <div class="admin-form-row-2">
                            <div class="admin-form-group">
                                <label>Usage Limit</label>
                                <input type="number" id="usageLimit" class="admin-input">
                            </div>
                            <div class="admin-form-group">
                                <label>Status</label>
                                <select id="isActive" class="admin-select">
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                            </div>
                        </div>

                        <button type="submit" class="admin-btn admin-btn-primary" style="width:100%; margin-top:1rem;">
                            Save Offer
                        </button>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script src="../assets/js/admin-script.js"></script>
    <script>
        $(document).ready(() => loadOffers());

        async function loadOffers() {
            const res = await adminAPI('/travelmate1/api/admin/offers.php');
            const $tbody = $('#offersList');
            $tbody.empty();

            if (!res.data.success || res.data.data.length === 0) {
                $tbody.append('<tr><td colspan="7" style="text-align:center;">No offers found.</td></tr>');
                return;
            }

            res.data.data.forEach(o => {
                const discount = o.discount_type === 'percentage' ? o.discount_value + '%' : '₹' + o.discount_value;
                const status = o.is_active ? '<span class="badge badge-confirmed">Active</span>' : '<span class="badge badge-cancelled">Inactive</span>';
                
                $tbody.append(`
                    <tr>
                        <td><strong>${o.offer_code}</strong></td>
                        <td>${o.title}</td>
                        <td>${discount}</td>
                        <td>${o.valid_from} to ${o.valid_until}</td>
                        <td>${o.used_count}${o.usage_limit ? '/' + o.usage_limit : ''}</td>
                        <td>${status}</td>
                        <td>
                            <button class="admin-btn-secondary" onclick='editOffer(${JSON.stringify(o)})'><i class="fas fa-edit"></i></button>
                            <button class="admin-btn-secondary" style="color:#ff4d4d;" onclick="deleteOffer(${o.offer_id})"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>
                `);
            });
        }

        function openModal() {
            $('#offerForm')[0].reset();
            $('#offerId').val('');
            $('#modalTitle').text('Add Offer');
            $('#offerModal').show();
        }

        function closeModal() {
            $('#offerModal').hide();
        }

        function editOffer(offer) {
            $('#offerId').val(offer.offer_id);
            $('#offerCode').val(offer.offer_code).prop('readonly', true);
            $('#title').val(offer.title);
            $('#description').val(offer.description);
            $('#discountType').val(offer.discount_type);
            $('#discountValue').val(offer.discount_value);
            $('#minAmount').val(offer.min_amount);
            $('#maxDiscount').val(offer.max_discount);
            $('#validFrom').val(offer.valid_from);
            $('#validUntil').val(offer.valid_until);
            $('#usageLimit').val(offer.usage_limit);
            $('#isActive').val(offer.is_active);
            $('#modalTitle').text('Edit Offer');
            $('#offerModal').show();
        }

        async function saveOffer() {
            const id = $('#offerId').val();
            const data = {
                offer_code: $('#offerCode').val(),
                title: $('#title').val(),
                description: $('#description').val(),
                discount_type: $('#discountType').val(),
                discount_value: $('#discountValue').val(),
                min_amount: $('#minAmount').val(),
                max_discount: $('#maxDiscount').val() || null,
                valid_from: $('#validFrom').val(),
                valid_until: $('#validUntil').val(),
                usage_limit: $('#usageLimit').val() || null,
                is_active: $('#isActive').val()
            };

            if (id) data.offer_id = id;

            const res = await adminAPI('/travelmate1/api/admin/offers.php', id ? 'PUT' : 'POST', data);
            if (res.data.success) {
                closeModal();
                loadOffers();
                alert(res.data.message);
            }
        }

        async function deleteOffer(id) {
            if (!confirm('Delete this offer?')) return;
            const res = await adminAPI('/travelmate1/api/admin/offers.php', 'DELETE', { offer_id: id });
            if (res.data.success) loadOffers();
        }
    </script>
</body>
</html>
