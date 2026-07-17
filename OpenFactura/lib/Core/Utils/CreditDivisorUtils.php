<?php

namespace WHMCS\Module\Addon\OpenFactura\Core\Utils;

/**
 * Class CreditDivisorUtils
 * 
 * This utility class is designed to handle the distribution of credit across different order types.
 * It manages how credit is applied to supply orders and installment orders.
 */
class CreditDivisorUtils {
    
    /**
     * Replaces the credit and updates the total for a given order.
     * 
     * @param array &$order The order array to be updated. Must include 'credit' and 'total' fields.
     * @param float $credit The amount of credit to apply to the order.
     */
    private function replaceOrderCredit(&$order, $credit) {
        $order['credit'] = round($credit, 2);
        $order['total'] = round($order['total'] - $order['credit'], 2);
    }

    /**
     * Adds credit to the first payment in an installment order.
     * 
     * @param array &$firstPayment The first payment array within an installment order. Must include 'total' field.
     * @param float $credit The amount of credit to be added to the first payment.
     */
    private function addCreditToFirstInstallment(&$firstPayment, $credit) {
        $firstPayment['total'] = round($firstPayment['total'] - $credit, 2);
    }

    /**
     * Applies the credit to the supply order if it exists.
     * 
     * @param array &$supplyOrder The array of supply order.
     * @param float &$credit The amount of credit available to be applied. This will be reduced based on the amount used.
     */
    private function applyCreditToSupplyOrder(&$supplyOrder, &$credit) {
        $supplyOrderSubtotal = $supplyOrder['subtotal'];
        if ($credit <= $supplyOrderSubtotal) {
            self::replaceOrderCredit($supplyOrder, $credit);
            $credit = 0;
        } else {
            self::replaceOrderCredit($supplyOrder, $supplyOrderSubtotal);
            $credit -= $supplyOrderSubtotal;
        }
    }
    
    /**
     * Distributes the remaining credit across all installment orders and updates the first payment of each.
     * 
     * @param array &$installmentOrders The array of installment orders.
     * @param float $credit The remaining amount of credit to be distributed.
     */
    private function applyCreditToInstallmentOrders(&$installmentOrders, $credit) {
        $numInstallmentOrders = count($installmentOrders);
        $creditPerService = round($credit / $numInstallmentOrders, 2);
        foreach ($installmentOrders as $id => $order) {
            self::replaceOrderCredit($installmentOrders[$id], $creditPerService);
            self::addCreditToFirstInstallment($installmentOrders[$id]['calculated']['installments']['firstPayment'], $credit);
        }
    }

    /**
     * Applies credits to the orders, considering both supply orders and installment orders.
     * 
     * @param array &$orders The array of orders, which may include both 'supplyOrder' and 'installmentOrders'.
     * @param float $credit The total amount of credit to be applied.
     */
    public function distributeCredit(&$orders, $credit) {
        if ($credit <= 0) {
            return;
        }
        if (!empty($orders['supplyOrder'])) {
            self::applyCreditToSupplyOrder($orders['supplyOrder'], $credit);
            self::applyCreditToInstallmentOrders($orders['installmentOrders'], $credit);
        } else {
            self::applyCreditToInstallmentOrders($orders['installmentOrders'], $credit);
        }
    }
}
