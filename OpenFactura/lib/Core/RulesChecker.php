<?php

namespace WHMCS\Module\Addon\OpenFactura\Core;

/**
 * Class RulesChecker
 *
 * This class provides methods to check if various attributes of an invoice meet predefined rules.
 */
class RulesChecker {

    public static $MIN_TOTAL = 10;
    public static $MIN_TAX = 0;
    public static $CURRENCY_CODE = "CLP";
    public static $COUNTRY_CODE = "CL";
    public static $INVOICE_STATUS = "Paid";

    /**
     * Checks if the total amount is greater than the minimum allowed total.
     *
     * @param  float $total The total amount to check.
     * @return bool Returns true if the total amount is greater than the minimum allowed, false otherwise.
     */
    public function allowedTotal($total) {
        return $total > self::$MIN_TOTAL;
    }

    /**
     * Checks if the tax amount is greater than the minimum allowed tax.
     *
     * @param  float $tax The tax amount to check.
     * @return bool Returns true if the tax amount is greater than the minimum allowed, false otherwise.
     */
    public function allowedTax($tax) {
        return $tax > self::$MIN_TAX;
    }
    
    /**
     * Checks if the provided currency code matches the accepted currency code.
     *
     * @param  string $currencyCode The currency code to check.
     * @return bool Returns true if the currency code matches the accepted code, false otherwise.
     */
    public function allowedCurrencyCode($currencyCode) {
        return $currencyCode == self::$CURRENCY_CODE;
    }
    
    /**
     * Checks if the provided country code matches the accepted country code.
     *
     * @param  string $countryCode The country code to check.
     * @return bool Returns true if the country code matches the accepted code, false otherwise.
     */
    public function allowedCountryCode($countryCode) {
        return $countryCode == self::$COUNTRY_CODE;
    }

    /**
     * Checks if the provided invoice status matches the accepted invoice status.
     *
     * @param  string $invoiceStatus The invoice status to check.
     * @return bool Returns true if the invoice status matches the accepted status, false otherwise.
     */
    public function allowedInvoiceStatus($invoiceStatus) {
        return $invoiceStatus == self::$INVOICE_STATUS;
    }

    /**
     * Validates if all provided invoice attributes meet the predefined rules.
     *
     * @param  float $total The total amount of the invoice.
     * @param  float $tax The tax amount of the invoice.
     * @param  string $currencyCode The currency code of the client.
     * @param  string $countryCode The country code of the client.
     * @param  string $invoiceStatus The status of the invoice.
     * @return bool Returns true if all attributes meet the predefined rules, false otherwise.
     */
    public function ok($total, $tax, $currencyCode, $countryCode, $invoiceStatus) {
        return self::allowedTotal($total)
            && self::allowedTax($tax)
            && self::allowedCurrencyCode($currencyCode)
            && self::allowedCountryCode($countryCode)
            && self::allowedInvoiceStatus($invoiceStatus);
    }

}
