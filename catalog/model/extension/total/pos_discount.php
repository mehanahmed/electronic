<?php
// Order total line "pos_discount" (line and special discounts from the admin order page, see model/checkout/pos.php).
// It is written into the order totals directly, not calculated here; this class only exists because
// ModelCheckoutOrder::addOrderHistory() loads the model of every saved total code to check for confirm() / unconfirm().
class ModelExtensionTotalPosDiscount extends Model {
	public function getTotal($total) {
	}
}
