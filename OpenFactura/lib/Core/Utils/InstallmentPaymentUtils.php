<?php

namespace WHMCS\Module\Addon\OpenFactura\Core\Utils;

use WHMCS\Database\Capsule;

class InstallmentPaymentUtils {

    /**
     * Retrieves installment payment items associated with a specific invoice.
     *
     * @param  int $invoiceId The ID of the invoice.
     * @return Collection Collection of invoice items.
     */
    public function getInstallmentPaymentItemsFromInvoice($invoiceId) {
        return Capsule::table('tblproductconfigoptions')
            ->join('tblhostingconfigoptions', 'tblhostingconfigoptions.configid', '=', 'tblproductconfigoptions.id')
            ->join('tblproductconfigoptionssub', function ($join) {
                $join->on('tblproductconfigoptionssub.id', '=', 'tblhostingconfigoptions.optionid')
                    ->on('tblproductconfigoptionssub.configid', '=', 'tblproductconfigoptions.id')
                    ->where('tblproductconfigoptions.optionname', 'Terminal cuotas');
            })
            ->join('tblinvoiceitems', function ($join) use ($invoiceId) {
                $join->on('tblinvoiceitems.relid', '=', 'tblhostingconfigoptions.relid')
                    ->where('tblinvoiceitems.type', 'Hosting')
                    ->where('tblinvoiceitems.invoiceid', $invoiceId);
            })
            ->where('tblproductconfigoptionssub.optionname', 'Yes | Yes')
            ->select('tblinvoiceitems.id', 'tblinvoiceitems.relid')
            ->get();
    }

    /**
     * Checks if an invoice is an installment payment invoice.
     *
     * @param  int $invoiceId The ID of the invoice.
     * @return bool True if the invoice has installment payment items, false otherwise.
     */
    public function isInstallmentPaymentInvoice($invoiceId) {
        $items = self::getInstallmentPaymentItemsFromInvoice($invoiceId);
        return !$items->isEmpty();
    }

    /**
     * Checks if an invoice is the first invoice associated with an service.
     *
     * @param  int $invoiceId The ID of the invoice to verify.
     * @param  int $serviceId The ID of the service associated with the invoice.
     * @return bool True if it is the first invoice, false otherwise.
     */
    public function isFirstInvoice($invoiceId, $serviceId) {
        $firstInvoiceId = Capsule::table('tblinvoiceitems')
            ->where('type', 'Hosting')
            ->where('relid', $serviceId)
            ->orderBy('id', 'asc')
            ->value('invoiceid');
        
        return $firstInvoiceId == $invoiceId;
    }

    /**
     * Gets the number of recurring installments for a given service.
     *
     * @param  int $serviceId The ID of the service for which the number of installments is obtained.
     * @return int The number of recurring installments for the specified service.
     */
    public function getNumberOfInstallments($serviceId) {
        $product = Capsule::table('tblhosting')
            ->join('tblproducts', 'tblproducts.id', '=', 'tblhosting.packageid')
            ->where('tblhosting.id', $serviceId)
            ->first(['tblproducts.recurringcycles']);
        return $product->recurringcycles;
    }

    /**
     * Gets details of an invoice item for a given invoice and service.
     *
     * @param  int $invoiceId The ID of the invoice containing the item.
     * @param  int $serviceId The ID of the service related to the invoice item.
     * @param  string $type The type of the invoice item (e.g., 'Hosting', 'Domain', etc.).
     * @return object|null An object containing the amount, taxed status, tax rate, and invoice date of the invoice item, or null if no matching item is found.
     */
    private function getInvoiceItem($invoiceId, $serviceId, $type) {
        return Capsule::table('tblinvoices')
            ->join('tblinvoiceitems', 'tblinvoiceitems.invoiceid', '=', 'tblinvoices.id')
            ->where('tblinvoiceitems.invoiceid', $invoiceId)
            ->where('tblinvoiceitems.relid', $serviceId)
            ->where('tblinvoiceitems.type', $type)
            ->first(['tblinvoiceitems.amount', 'tblinvoiceitems.taxed', 'tblinvoices.taxrate', 'tblinvoices.date', 'tblinvoiceitems.description']);
    }

    /**
     * Calculate the installments to pay for a given invoice and service.
     *
     * @param  int $invoiceId The ID of the invoice to retrieve.
     * @param  int $serviceId The ID of the service associated with the invoice item.
     * @param  int $numberOfInstallments The total number of installments to be calculated.
     * @return array|null An associative array containing the amount, tax, total, and an array of scheduled payments.
     */
    public function calculateInstallmentsToPay($invoiceId, $serviceId, $numberOfInstallments) {
        $item = self::getInvoiceItem($invoiceId, $serviceId, "Hosting");

        if (empty($item)) {
            return null;
        }

        // Calcular cuota sin descuentos
        $recurringAmount = round($item->amount, 2);
        $recurringTax    = $item->taxed ? round($item->amount * ($item->taxrate / 100), 2) : 0;
        $recurringTotal  = round($recurringAmount + $recurringTax, 2);

        // Obtener promoción
        $promotion          = self::getInvoiceItem($invoiceId, $serviceId, "PromoHosting");
        $promoAmount        = !empty($promotion->amount) ? $promotion->amount : 0;
        $isPromoPercentage  = !empty($promotion->amount) ? (strpos($promotion->description, '%') !== false) : false;
        
        // Calcular primera cuota, incluyendo descuento si es que existe
        $firstPayment = [];
        $firstPayment['amount'] = round($recurringAmount + $promoAmount, 2);
        $firstPayment['tax']    = $item->taxed ? round($firstPayment['amount'] * ($item->taxrate / 100), 2) : 0;
        $firstPayment['total']  = round($firstPayment['amount'] + $firstPayment['tax'], 2);
        $firstPayment['date']   = $item->date;

        // Si la promoción es en porcentaje, aplicar a todas las cuotas
        if ($isPromoPercentage) {
            $recurringAmount    = $firstPayment['amount'];
            $recurringTax       = $firstPayment['tax'];
            $recurringTotal     = $firstPayment['total'];
        }

        // Calcular las cuotas pendientes de pago
        $pendingInstallments = $numberOfInstallments - 1;
        $pendingPayment = [
            'amount'    => round($recurringAmount * $pendingInstallments, 2),
            'tax'       => round($recurringTax * $pendingInstallments, 2),
            'total'     => round($recurringTotal * $pendingInstallments, 2),
            'schedule'  => []
        ];

        // Generando calendario de pagos pendientes
        for($i = 2; $i <= $numberOfInstallments; $i++) {
            $months = $i - 1;
            $date = date('Y-m-d', strtotime($firstPayment['date'] . " + $months month"));
            $pendingPayment['schedule'][] = [
                'FchPago'       => $date,
                'MntPago'       => round($recurringTotal),
                'GlosaPagos'    => "Cuota $i, será descontada de tus abonos.",
            ];
        }

        $amount = round($firstPayment['amount'] + $pendingPayment['amount'], 2);
        $tax    = round($firstPayment['tax'] + $pendingPayment['tax'], 2);
        $total  = round($amount + $tax, 2);

        return [
            'amount'            => $amount,
            'tax'               => $tax,
            'total'             => $total,
            'firstPayment'      => $firstPayment,
            'pendingPayment'    => $pendingPayment
        ];
    }

}
