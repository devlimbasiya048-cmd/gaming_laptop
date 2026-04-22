<?php
/**
 * Product Offers and Discounts Helper Functions
 */

/**
 * Get discount information for a product
 * Checks both individual product discounts and bulk/category offers
 */
function getProductDiscount($productId, $price, $categoryId, $conn) {
    $discount_info = [
        'has_discount' => false,
        'discount_type' => null,
        'discount_value' => 0,
        'offer_title' => null,
        'final_price' => $price,
        'savings' => 0,
        'savings_percent' => 0,
        'is_flash_sale' => false,
        'original_price' => $price
    ];

    // Check for individual product discount (higher priority)
    $stmt = $conn->prepare("SELECT * FROM product_discounts 
                           WHERE product_id = ? 
                           AND is_active = 1 
                           AND (end_date IS NULL OR end_date > NOW())
                           LIMIT 1");
    $stmt->bind_param("i", $productId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $discount = $result->fetch_assoc();
        $discount_info['has_discount'] = true;
        $discount_info['discount_type'] = $discount['discount_type'];
        $discount_info['discount_value'] = $discount['discount_value'];
        $discount_info['offer_title'] = $discount['offer_title'];
        $discount_info['original_price'] = $price;

        if ($discount['discount_type'] === 'percentage') {
            $discount_info['savings'] = ($price * $discount['discount_value']) / 100;
            $discount_info['savings_percent'] = $discount['discount_value'];
        } else {
            $discount_info['savings'] = $discount['discount_value'];
            $discount_info['savings_percent'] = ($discount['savings'] / $price) * 100;
        }

        $discount_info['final_price'] = max(0, $price - $discount_info['savings']);
        $stmt->close();
    } else {
        $stmt->close();

        // Check for bulk/category offers if no individual discount
        if ($categoryId) {
            $stmt2 = $conn->prepare("SELECT * FROM bulk_offers 
                                    WHERE (category_id = ? OR category_id IS NULL)
                                    AND is_active = 1 
                                    AND (end_date IS NULL OR end_date > NOW())
                                    ORDER BY category_id DESC
                                    LIMIT 1");
            $stmt2->bind_param("i", $categoryId);
            $stmt2->execute();
            $result = $stmt2->get_result();

            if ($result->num_rows > 0) {
                $offer = $result->fetch_assoc();
                $discount_info['has_discount'] = true;
                $discount_info['discount_type'] = $offer['discount_type'];
                $discount_info['discount_value'] = $offer['discount_value'];
                $discount_info['offer_title'] = $offer['offer_name'];
                $discount_info['original_price'] = $price;
                $discount_info['is_flash_sale'] = ($offer['offer_type'] === 'flash_sale');

                if ($offer['discount_type'] === 'percentage') {
                    $discount_info['savings'] = ($price * $offer['discount_value']) / 100;
                    $discount_info['savings_percent'] = $offer['discount_value'];
                } else {
                    $discount_info['savings'] = $offer['discount_value'];
                    $discount_info['savings_percent'] = ($discount_info['savings'] / $price) * 100;
                }

                $discount_info['final_price'] = max(0, $price - $discount_info['savings']);
            }
            $stmt2->close();
        }
    }

    return $discount_info;
}

/**
 * Get all active flash sales
 */
function getFlashSales($conn) {
    $stmt = $conn->prepare("SELECT * FROM bulk_offers 
                           WHERE offer_type = 'flash_sale'
                           AND is_active = 1 
                           AND (end_date IS NULL OR end_date > NOW())
                           ORDER BY created_at DESC
                           LIMIT 10");
    $stmt->execute();
    $result = $stmt->get_result();
    $flash_sales = [];
    while ($row = $result->fetch_assoc()) {
        $flash_sales[] = $row;
    }
    $stmt->close();
    return $flash_sales;
}

/**
 * Format discount display
 */
function formatDiscount($discount_info) {
    if (!$discount_info['has_discount']) {
        return '';
    }

    if ($discount_info['discount_type'] === 'percentage') {
        return $discount_info['discount_value'] . '% OFF';
    } else {
        return '₹' . number_format($discount_info['discount_value'], 0) . ' OFF';
    }
}

/**
 * Get discount badge HTML
 */
function getDiscountBadgeHTML($discount_info) {
    if (!$discount_info['has_discount']) {
        return '';
    }

    $badge_class = $discount_info['is_flash_sale'] ? 'flash-badge' : 'discount-badge';
    $label = $discount_info['is_flash_sale'] ? '⚡ FLASH' : '🏷️ OFFER';
    $value = formatDiscount($discount_info);

    return '<div class="' . $badge_class . '">' . $label . ' ' . $value . '</div>';
}

/**
 * Get price display HTML
 */
function getPriceHTML($discount_info) {
    $html = '';

    if ($discount_info['has_discount']) {
        $html .= '<div class="price-container discounted">';
        $html .= '<span class="original-price">₹' . number_format($discount_info['original_price'], 0) . '</span>';
        $html .= '<span class="final-price">₹' . number_format($discount_info['final_price'], 0) . '</span>';
        $html .= '<span class="savings-label">Save ₹' . number_format($discount_info['savings'], 0) . '</span>';
        $html .= '</div>';
    } else {
        $html .= '<div class="price-container">';
        $html .= '<span class="final-price">₹' . number_format($discount_info['final_price'], 0) . '/-</span>';
        $html .= '</div>';
    }

    return $html;
}
?>
