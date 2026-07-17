<?php

namespace WHMCS\Module\Addon\OpenFactura\Core;

use WHMCS\Database\Capsule;
use DateTime;
use WHMCS\Module\Addon\OpenFactura\Core\RulesChecker;
use WHMCS\Module\Addon\OpenFactura\Core\DTE\OrderCalculationService;
use WHMCS\Module\Addon\OpenFactura\Core\DTE\DocumentType\InstallmentDocument;
use WHMCS\Module\Addon\OpenFactura\Core\DTE\DocumentType\SelfServiceDocument;
use WHMCS\Module\Addon\OpenFactura\Core\Utils\InstallmentPaymentUtils;
use WHMCS\Module\Addon\OpenFactura\Core\Utils\OrderSeparatorUtils;
use WHMCS\Module\Addon\OpenFactura\Core\Utils\ResellerUtils;
use WHMCS\Module\Addon\OpenFactura\Core\External\CartService;

class DocumentCreator {

    private $INSTALLMENT_DOCUMENT_CODE = "installment_document";
    private $SUPPLIES_DOCUMENT_CODE = "supplies_document";
    private $SELF_SERVICE_DOCUMENT_CODE = "self_service_document";

    private $dteService;
    private $jsonBuilder;
    private $config;
    private $user;
    private $originalOrder;

    /**
     * Constructor for DocumentCreator class.
     *
     * @param mixed $dteService The service used to handle document creation.
     * @param mixed $jsonBuilder The builder for JSON data.
     * @param object $config Configuration object containing API keys and other settings.
     * @param array $user User details including name and email.
     * @param array $originalOrder The initial order data.
     */
    public function __construct($dteService, $jsonBuilder, $config, $user, $originalOrder) {
        $this->dteService = $dteService;
        $this->jsonBuilder = $jsonBuilder;
        $this->config = $config;
        $this->user = $user;
        $this->originalOrder = $originalOrder;
    }

    /**
     * Validates the given order based on specific criteria.
     *
     * @param  array $order The order data to validate.
     * @return bool Returns true if the order is valid, otherwise false.
     */
    private function validateOrder($order) {
        return RulesChecker::ok($order['total'], $order['tax'], $this->user['currency_code'], $this->user['countrycode'], "Paid");
    }

    /**
     * Calculates totals and other details for the given order.
     *
     * @param  array $order The order data to calculate.
     * @return array Returns an array with totals, details, discounts, and possibly installments.
     */
    private function calculateOrder($order) {
        $orderCalculationService = new OrderCalculationService();
        $orderCalculationService->calculate($order);
        $response = [
            'totals' => $orderCalculationService->getTotals(),
            'details' => $orderCalculationService->getDetailRows(),
            'discounts' => $orderCalculationService->getDiscountRows()
        ];
        if (isset($order['calculated']['installments'])) {
            $response['installments'] = $order['calculated']['installments'];
        }
        return $response;
    }

    /**
     * Inserts document information into the registry table.
     *
     * @param  string $status The status of the document creation.
     * @param  array $order The order data.
     * @param  array $documentArray The document data.
     * @param  array $dteResult The result from the document creation service.
     * @return bool Returns true on success, false on failure.
     */
    private function insertIntoRegistry($status, $order, $documentArray, $dteResult, $idempotencyKey) {
        return Capsule::table('mod_openfactura_registry')->insert([
            'apikey' => $this->config->apikey,
            'invoice_id' => $order['invoiceid'],
            'url' => $dteResult['SELF_SERVICE']['url'] ?? "",
            'status' => $status,
            'amount' => $order['total'],
            'name' => $this->user['fullname'],
            'email' => $this->user['email'],
            'date' => date( 'Y-m-d' ),
            'user_id' => $this->user['id'],
            'json_send' => base64_encode(json_encode($documentArray)),
            'idempotency_key' => $idempotencyKey
        ]);
    }

    /**
     * Inserts installment invoice information into the installment invoices table.
     *
     * @param  string $status The status of the document creation.
     * @param  array $order The order data.
     * @param  array $documentArray The document data.
     * @param  array $dteResult The result from the document creation service.
     * @param  string $type The type of the document (installment or supplies).
     * @return bool Returns true on success, false on failure.
     */
    private function insertIntoInstallmentInvoices($status, $order, $documentArray, $dteResult, $type, $idempotencyKey) {
        return Capsule::table('mod_openfactura_installment_invoices')->insert([
            'apikey' => $this->config->apikey,
            'type' => $type,
            'invoice_id' => $order['invoiceid'],
            'service_id' => $order['serviceid'] ?? null,
            'amount' => $order['total'],
            'url' => $dteResult['SELF_SERVICE']['url'] ?? null,
            'folio' =>  $dteResult['FOLIO'] ?? null,
            'token' => $dteResult['TOKEN'] ?? null,
            'status' => $status,
            'name' => $this->user['fullname'],
            'email' => $this->user['email'],
            'date' => date('Y-m-d H:i:s'),
            'user_id' => $this->user['id'],
            'json_send' => base64_encode(json_encode($documentArray)),
            'idempotency_key' => $idempotencyKey
       ]);
    }

    /**
     * Checks if a record exists in the installments table for a given invoice ID and optionally a service ID.
     *
     * @param  int $invoiceId The ID of the invoice to search for in the installments table.
     * @param  int|null $serviceId The optional service ID to filter by. If not provided, the query checks for null service IDs.
     * @return bool Returns true if at least one matching record exists, otherwise false.
     */
    private function existsInTheInstallmentsTable($invoiceId, $serviceId = null) {
        $query = Capsule::table('mod_openfactura_installment_invoices')->where('invoice_id', $invoiceId);
        if (!empty($serviceId)) {
            $query->where('service_id', $serviceId);
        } else {
            $query->whereNull('service_id');
        }
        return $query->count() > 0;
    }

    private function addLogToDB($invoiceId, $request, $response_status, $response_body, $attempts){
        $curent_date = new DateTime();
        $minutes = $attempts*5;
        Capsule::table('mod_openfactura_retries_log')->insert(
            [
                'invoice_id'        => $invoiceId, 
                'request'           => $request,
                'response_status'   => $response_status,
                'response_body'     => $response_body,
                'last_try_date'     => $curent_date->format('Y-m-d H:i:s'),
                'next_try_date'     => $attempts < 5 ? $curent_date->modify('+'.$minutes.' minutes') : date('0000-00-00 00:00:00'),
                'attempts'          => $attempts
            ]
        );
    }

    /**
     * Creates and handles the document based on the provided order and document type.
     *
     * @param array $order The order data.
     * @param string $documentClass The class name of the document to create.
     * @param string $documentType The type of the document (installment, supplies, or self-service).
     * @param integer $new_emission_attempts Attempts emissions amount for this invoice
     * @param array $additionalData Additional data to pass to the document class.
     */
    private function createAndHandleDocument($order, $documentClass, $documentType, $new_emission_attempts, $additionalData = [])
    {
        $invoiceId = $order['invoiceid'];

        if (!$this->validateOrder($order)) {
            $response_body = "ERROR invoice (total < 0 or currency != CLP or country != CL or IVA < 0)";
            $this->addLogToDB($invoiceId, NULL, 400, $response_body, $new_emission_attempts);
            return;
        }

        if (in_array($documentType, [$this->INSTALLMENT_DOCUMENT_CODE, $this->SUPPLIES_DOCUMENT_CODE])) {
            $serviceId = $order['serviceid'] ?? null;
            if ($this->existsInTheInstallmentsTable($invoiceId, $serviceId)){
                $response_body = "ERROR: invoice is already in mod_openfactura_installment_invoices as $documentType";
                $this->addLogToDB($invoiceId, NULL, 400, $response_body, $new_emission_attempts);
                return;
            }
        }

        try {
            $order['calculated'] = $this->calculateOrder($order);
            $document = new $documentClass($this->dteService, $this->jsonBuilder, $this->config, $this->user, $order, ...$additionalData);
            $json = $document->buildArray();
            $request_response = $document->create();

            $response = $request_response["response"];
            $dteResult = json_decode($response, true);
            $http_code = $request_response["http_code"];
            $request = $request_response["request"];

            $idempotencyKey = $document->getIdempotencyKey();
            if (($http_code == 200) || $http_code == 201) {
                switch ($documentType) {
                    case $this->INSTALLMENT_DOCUMENT_CODE:
                    case $this->SUPPLIES_DOCUMENT_CODE:
                        $this->insertIntoInstallmentInvoices("done", $order, $json, $dteResult, $documentType, $idempotencyKey);
                        break;
                    
                    case $this->SELF_SERVICE_DOCUMENT_CODE:
                        $this->insertIntoRegistry("done", $order, $json, $dteResult, $idempotencyKey);
                        $command = 'UpdateInvoice';
                        $postData = [
                            'invoiceid' => $invoiceId,
                            'notes' => 'Obtén tu documento tributario en ' . $dteResult['SELF_SERVICE']['url']
                        ];
                        localAPI($command, $postData);
                        break;
                }
                logModuleCall('openfactura', 'Hook Sent to OF invoice: ' . $invoiceId, json_encode($json, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), $response, $response, $response);

            } else {
                switch ($documentType) {
                    case $this->INSTALLMENT_DOCUMENT_CODE:
                    case $this->SUPPLIES_DOCUMENT_CODE:
                        $this->insertIntoInstallmentInvoices("error", $order, $json, $dteResult, $documentType, $idempotencyKey);
                        break;
                    
                    case $this->SELF_SERVICE_DOCUMENT_CODE:
                        $this->insertIntoRegistry("error", $order, $json, $dteResult, $idempotencyKey);
                        break;
                }
            }
            $this->addLogToDB($invoiceId, json_encode($request), $http_code, $response, $new_emission_attempts);

        } catch (\Exception $e) {
            $this->addLogToDB($invoiceId, json_encode($request), $http_code, $response, $new_emission_attempts);
        }
    }

    /**
     * Runs the document creation process based on the original order.
     */
    public function run($new_emission_attempts) {
        if (InstallmentPaymentUtils::isInstallmentPaymentInvoice($this->originalOrder['invoiceid']) && !ResellerUtils::isReseller($this->user['id'])) {
            $orders = OrderSeparatorUtils::split($this->originalOrder);

            if (!empty($orders['supplyOrder'])) {
                $this->createAndHandleDocument($orders['supplyOrder'], SelfServiceDocument::class, $this->SUPPLIES_DOCUMENT_CODE, $new_emission_attempts);
            }

            foreach ($orders['installmentOrders'] as $installmentOrder) {
                if (InstallmentPaymentUtils::isFirstInvoice($installmentOrder['invoiceid'], $installmentOrder['serviceid'])) {
                    $cartQuoteData = CartService::getQuoteData($installmentOrder['invoiceid']);

                    $rut = $cartQuoteData['rut'] ?? "";
                    $businessName = $cartQuoteData['razon_social'] ?? "";
                    $businessType = $cartQuoteData['giro'] ?? "";
                    $street = $cartQuoteData['calle'] ?? "";
                    $number = $cartQuoteData['numero'] ?? "";
                    $commune = $cartQuoteData['comuna'] ?? "";
                    $fullAddress = ($street || $number) ? trim("{$street} {$number}") : "";

                    $receiver = [
                        "RUTRecep" => str_replace('.', '', $rut),
                        "RznSocRecep" => substr($businessName, 0, 100),
                        "GiroRecep" => substr($businessType, 0, 40),
                        "DirRecep" => substr($fullAddress, 0, 70),
                        "CmnaRecep" => substr($commune, 0, 20)
                    ];
                    $this->createAndHandleDocument($installmentOrder, InstallmentDocument::class, $this->INSTALLMENT_DOCUMENT_CODE, $new_emission_attempts, [$receiver]);
                }
            }
        } else {
            $this->createAndHandleDocument($this->originalOrder, SelfServiceDocument::class, $this->SELF_SERVICE_DOCUMENT_CODE, $new_emission_attempts);
        }
    }

}