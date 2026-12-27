<?php

namespace App\Models;

/**
 * Backward-compatible alias for the misspelled model name.
 * The canonical model is PurchasePayment; the DB table remains `purchase_pyments`.
 */
class PurchasePyment extends PurchasePayment {}
