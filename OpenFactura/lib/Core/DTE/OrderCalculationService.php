<?php

namespace WHMCS\Module\Addon\OpenFactura\Core\DTE;

class OrderCalculationService {

    private $MntNeto;
    private $detailRows;
    private $discountRows;
    private $totalDiscount;
    private $totals;
    private $row;
    private $items;

    public function __construct() {
        $this->MntNeto = 0;
        $this->detailRows = [];
        $this->discountRows = [];
        $this->totalDiscount = 0;
        $this->row = 0;
    }

    /**
     * Adds a new row to the detail rows array.
     *
     * @param string $name        The name of item.
     * @param string $description The description of the item.
     * @param float  $price       The price of the item.
     * @param float  $amount      The amount of the item.
     * @return void
     */
    private function addRowToDetail($name, $description, $price, $amount) {
        $this->detailRows[] = [
            "NroLinDet" => $this->row,
            "NmbItem"   => $name,
            "DscItem"   => substr($description, 0, 1000),
            "QtyItem"   => 1,
            "PrcItem"   => $price,
            "MontoItem" => $amount
        ];
    }

    /**
     * Adds a new row to the discount rows array.
     *
     * @return void
     */
    private function addRowToDiscount() {
        $this->discountRows[] = [
            "NroLinDR"  => 1,
            "TpoMov"    => "D",
            "TpoValor"  => "$",
            "ValorDR"   => $this->totalDiscount
        ];
    }

    /**
     * Generates and sets the totals based on the provided invoice data.
     *
     * @param array $invoice The invoice data containing 'taxrate', 'tax', and 'total'.
     * @return void
     */
    private function generateTotals($invoice) {
        $this->totals = [ 
            "MntNeto"   => round($this->MntNeto),
            "TasaIVA"   => $invoice['taxrate'],
            "IVA"       => round($invoice['tax']),
            "MntTotal"  => round($invoice['total'])
        ];
    }

    /**
     * Calculates and prepares detail rows, discounts, and totals based on the given invoice data.
     *
     * @param array $invoice The invoice data containing items, tax rate, total, and credit information.
     * @return void
     */
    public function calculate($invoice) {
        foreach ($invoice['items']['item'] as $key => $value) {
            $this->row++; 
            $nmb = substr(utf8_encode(preg_replace("/\([^)]+\)/","",$value['description'])), 0, 80);
            $nmb = json_encode( $nmb, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
            $nmb = json_decode( $nmb, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
    
            if (empty($nmb)) {
                $nmb = "Item " . $this->row;
            }
            if($value['amount'] < 0){
                // Create discount item with price 0
                $this->addRowToDetail('Descuento', $value['description'], 1, 0);
                // Add discount
                $this->MntNeto = $this->MntNeto + $value['amount'];
                $this->totalDiscount = $this->totalDiscount + $value['amount'] * -1;
            } else if ($value['amount'] == 0){
                // Create item of value 0
                $this->addRowToDetail($nmb, $value['description'], 1, 0);
            } else {
                $this->addRowToDetail($nmb, $value['description'], $value['amount'], round($value['amount']));
                // Calculate net amount
                $this->MntNeto = $value['amount'] + $this->MntNeto;
            }
        }
        // Openfactura performs the calculations that come from the variables tax, total, Net Mnt based on the net amount
        // To apply a credit, the value of the net amount must be changed to match the total amount to be paid
        $invoice['tax'] = round( $this->MntNeto * ($invoice['taxrate'] / 100) );
        $invoice['total'] = ($invoice['tax'] + $this->MntNeto) - $invoice['credit'];
    
        // if credit is applied it must be added to discounts and create item
        if($invoice['credit'] > 0){
            $invoice['credit'] = round($this->MntNeto - ($invoice['total'] / (($invoice['taxrate'] / 100) + 1)));
            $this->totalDiscount += $invoice['credit'];
            $this->MntNeto = round($invoice['total'] / (($invoice['taxrate'] / 100) + 1));
            $invoice['tax'] = round( $this->MntNeto * ($invoice['taxrate'] / 100));
            $this->row++;
            $this->addRowToDetail('Crédito', 'Se aplica crédito neto de: $'.$invoice['credit'], 1, 0);
        }
            
        if($this->totalDiscount != 0){
            // Create global discount
            $this->addRowToDiscount();
        }

        $this->generateTotals($invoice);
    }

    /**
     * Retrieve the detail rows
     *
     * @return array The detail rows.
     */
    public function getDetailRows() {
        return $this->detailRows;
    }

    /**
     * Retrieve the discount rows
     *
     * @return array The discount rows.
     */
    public function getDiscountRows() {
        return $this->discountRows;
    }

    /**
     * Retrieve the totals
     *
     * @return array The totals.
     */
    public function getTotals() {
        return $this->totals;
    }

}
