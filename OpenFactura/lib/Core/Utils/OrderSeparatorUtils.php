<?php

namespace WHMCS\Module\Addon\OpenFactura\Core\Utils;

/**
 * Class OrderSeparatorUtils
 * 
 * This utility class is designed to separate and group order items, recalculate totals,
 * and split an order into different types of orders based on installment services.
 */
class OrderSeparatorUtils {

    /**
     * Separates items into installment items and other items.
     * 
     * @param array $items The array of items to be separated. Each item must include a 'relid' and 'type'.
     * @param array $installmentServices The array of installment services. Each service must include a 'relid'.
     * 
     * @return array An associative array with two keys:
     *               - 'installmentItems': An array of items that match the installment services and contain 'Hosting' in the type.
     *               - 'otherItems': An array of items that do not match the installment services or do not contain 'Hosting' in the type.
     */
    private function separateItems($items, $installmentServices) {
        $installmentItems = [];
        $otherItems = [];

        $installmentServicesIds = array_column($installmentServices, 'relid');

        foreach ($items as $item) {
            $relidMatch = in_array($item['relid'], $installmentServicesIds);
            $typeContainsHosting = strpos($item['type'], 'Hosting') !== false;

            if ($relidMatch && $typeContainsHosting) {
                $installmentItems[] = $item;
            } else {
                $otherItems[] = $item;
            }
        }

        return [
            'installmentItems' => $installmentItems,
            'otherItems' => $otherItems
        ];
    }

    /**
     * Groups items by their service ID.
     * 
     * @param array $items The array of items to be grouped. Each item must include a 'relid'.
     * 
     * @return array An associative array where keys are service IDs and values are arrays of items belonging to each service.
     */
    private function groupByService($items) {
        $groups = [];
        foreach ($items as $item) {
            $id = $item['relid'];
            $groups[$id][] = $item;
        }
        return $groups;
    }

    /**
     * Recalculates the totals for an order based on the given items.
     * 
     * @param array $originalOrder The original order array. Must include 'taxrate'.
     * @param array $items The array of items to be used for recalculating totals.
     * 
     * @return array The order array with updated 'subtotal', 'tax', and 'total' fields based on the items provided.
     */
    private function getOrderWithRecalculatedTotals($originalOrder, $items) {
        $order = [];
        if (!empty($items)) {
            $order = $originalOrder;
            $order['items']['item'] = $items;
            $subtotal = 0;
            $tax = 0;
            foreach ($items as $item) {
                $subtotal += $item['amount'];
                $tax += $item['taxed'] ? ($item['amount'] * ($order['taxrate'] / 100)) : 0;
            }
            $order['subtotal'] = round($subtotal, 2);
            $order['tax'] = round($tax, 2);
            $order['total'] = round($subtotal + $tax, 2);
        }
        return $order;
    }

    /**
     * Splits an order into a supply order and installment orders, and applies credit to the orders.
     * 
     * @param array $order The original order array. Must include 'invoiceid' and 'credit'.
     * 
     * @return array An associative array with two keys:
     *               - 'supplyOrder': The recalculated supply order.
     *               - 'installmentOrders': An array of recalculated installment orders.
     */
    public function split($order) {
        $originalOrder = $order;
        $installmentServices = InstallmentPaymentUtils::getInstallmentPaymentItemsFromInvoice($order['invoiceid'])->toArray();
        $result = self::separateItems($order['items']['item'], $installmentServices);
        $supplyOrder = self::getOrderWithRecalculatedTotals($order, $result['otherItems']);
        $installmentItems = self::groupByService($result['installmentItems']);
        
        $installmentOrders = [];
        foreach ($installmentItems as $serviceId => $installmentItem) {
            $numInstallments = InstallmentPaymentUtils::getNumberOfInstallments($serviceId);

            foreach ($installmentItem as $subItemId => $subItem) {

                $isPromo            = $installmentItem[$subItemId]['type'] == "PromoHosting";
                $isPromoPercentage  = $isPromo ? (strpos($installmentItem[$subItemId]['description'], '%') !== false) : false;

                if ($isPromo && !$isPromoPercentage) {
                    // Item de descuento de monto fijo
                    $installmentItem[$subItemId]['amount'] = round($installmentItems[$serviceId][$subItemId]['amount'], 2);
                } else {
                    // Item de cuota o descuento en porcentaje
                    $installmentItem[$subItemId]['amount'] = round($installmentItems[$serviceId][$subItemId]['amount'] * $numInstallments, 2);
                }
                
            }

            $installmentOrder = self::getOrderWithRecalculatedTotals($order, $installmentItem);
            $installmentOrder['serviceid'] = $serviceId;
            $installmentOrder['calculated']['installments'] = InstallmentPaymentUtils::calculateInstallmentsToPay($order['invoiceid'], $serviceId, $numInstallments);
            $installmentOrders[] = $installmentOrder;
        }

        $orders = [
            'supplyOrder' => $supplyOrder,
            'installmentOrders' => $installmentOrders
        ];
        CreditDivisorUtils::distributeCredit($orders, $originalOrder['credit']);
        return $orders;
    }

}
