<?php
require_once '../config/helpers.php';
$pageTitle = 'Offers & Discounts';
require_once 'includes/header.php';
?>

<div style="max-width: 1200px; margin: 2rem auto; padding: 0 1.5rem;">
    <div style="text-align: center; margin-bottom: 3rem; padding-top: 2rem;">
        <h1 style="color: #fff; margin-bottom: 0.5rem; font-size: 2.5rem;">
            <i class="fas fa-tags" style="color: var(--accent);"></i> Exclusive Offers & Discounts
        </h1>
        <p style="color: rgba(255,255,255,0.6); font-size: 1.1rem;">Grab amazing deals on your next adventure</p>
    </div>

    <div id="offers-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 2rem;">
        <div style="text-align: center; padding: 3rem; grid-column: 1/-1;">
            <i class="fas fa-spinner fa-spin" style="font-size: 2rem; color: var(--accent);"></i>
        </div>
    </div>
</div>

<style>
.offer-card {
    background: linear-gradient(135deg, rgba(233, 69, 96, 0.15), rgba(255, 107, 53, 0.08));
    border: 1px solid rgba(233, 69, 96, 0.4);
    border-radius: 20px;
    padding: 2rem;
    position: relative;
    overflow: hidden;
    z-index: 1;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    backdrop-filter: blur(10px);
    box-shadow: 0 8px 32px rgba(233, 69, 96, 0.1);
}
.offer-card:hover {
    transform: translateY(-8px);
    border-color: rgba(233, 69, 96, 0.6);
    box-shadow: 0 20px 50px rgba(233, 69, 96, 0.25);
    background: linear-gradient(135deg, rgba(233, 69, 96, 0.2), rgba(255, 107, 53, 0.12));
}
.offer-card::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -20%;
    width: 200px;
    height: 200px;
    background: radial-gradient(circle, rgba(233, 69, 96, 0.3), transparent);
    border-radius: 50%;
    pointer-events: none;
}
.offer-card::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, transparent, var(--accent), transparent);
}
.offer-code {
    display: inline-block;
    background: linear-gradient(135deg, var(--accent), #ff6b35);
    color: #fff;
    padding: 10px 20px;
    border-radius: 50px;
    font-weight: 800;
    font-size: 0.9rem;
    margin-bottom: 1.2rem;
    text-transform: uppercase;
    letter-spacing: 1px;
    box-shadow: 0 4px 15px rgba(233, 69, 96, 0.3);
    position: relative;
    z-index: 2;
}
.offer-title {
    color: #fff;
    font-size: 1.4rem;
    margin-bottom: 0.7rem;
    font-weight: 700;
    position: relative;
    z-index: 2;
}
.offer-desc {
    color: rgba(255,255,255,0.75);
    margin-bottom: 1.5rem;
    line-height: 1.6;
    position: relative;
    z-index: 2;
}
.discount-badge {
    font-size: 2rem;
    color: var(--accent);
    font-weight: 800;
    margin: 1.5rem 0;
    position: relative;
    z-index: 2;
}
.offer-details {
    display: flex;
    gap: 1.2rem;
    flex-wrap: wrap;
    margin-top: 1.5rem;
    padding-top: 1.5rem;
    border-top: 1px solid rgba(255,255,255,0.1);
    position: relative;
    z-index: 2;
}
.offer-detail-item {
    font-size: 0.85rem;
    color: rgba(255,255,255,0.6);
    display: flex;
    align-items: center;
    gap: 6px;
}
.offer-detail-item i {
    color: var(--accent);
    font-size: 1rem;
}
.copy-btn {
    background: linear-gradient(135deg, rgba(233, 69, 96, 0.2), rgba(255, 107, 53, 0.1));
    border: 1.5px solid rgba(233, 69, 96, 0.4);
    color: #fff;
    padding: 10px 18px;
    border-radius: 12px;
    cursor: pointer;
    transition: all 0.3s;
    font-weight: 600;
    font-size: 0.9rem;
    position: relative;
    z-index: 2;
    margin-top: 1rem;
}
.copy-btn:hover {
    background: var(--accent);
    border-color: var(--accent);
    transform: scale(1.05);
    box-shadow: 0 6px 20px rgba(233, 69, 96, 0.4);
}
</style>

<script src="../assets/js/script.js"></script>
<script>
$(document).ready(function() {
    loadOffers();
});

async function loadOffers() {
    const response = await apiCall('/travelmate1/api/offers.php');
    const $grid = $('#offers-grid');
    $grid.empty();

    if (!response.data || !response.data.success || response.data.data.length === 0) {
        $grid.html('<div style="text-align:center; padding:3rem; grid-column:1/-1;"><p style="color:rgba(255,255,255,0.5);">No active offers available.</p></div>');
        return;
    }

    response.data.data.forEach(offer => {
        const discount = offer.discount_type === 'percentage' 
            ? offer.discount_value + '% OFF' 
            : '₹' + offer.discount_value + ' OFF';
        
        $grid.append(`
            <div class="offer-card">
                <div class="offer-code">${offer.offer_code}</div>
                <h3 class="offer-title">${offer.title}</h3>
                <p class="offer-desc">${offer.description}</p>
                <div class="discount-badge">${discount}</div>
                <button class="copy-btn" onclick="copyCode('${offer.offer_code}')">
                    <i class="fas fa-copy"></i> Copy Code
                </button>
                <div class="offer-details">
                    <div class="offer-detail-item">
                        <i class="fas fa-calendar-alt"></i> Valid till ${new Date(offer.valid_until).toLocaleDateString()}
                    </div>
                    ${offer.min_amount > 0 ? `<div class="offer-detail-item"><i class="fas fa-rupee-sign"></i> Min ₹${offer.min_amount}</div>` : ''}
                </div>
            </div>
        `);
    });
}

function copyCode(code) {
    navigator.clipboard.writeText(code);
    showToast('Code copied: ' + code, 'success');
}
</script>

<?php require_once 'includes/footer.php'; ?>
