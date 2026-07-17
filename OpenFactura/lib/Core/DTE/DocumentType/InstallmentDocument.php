<?php

namespace WHMCS\Module\Addon\OpenFactura\Core\DTE\DocumentType;

/**
 * Class representing an installment document.
 * Inherits from the abstract Document class and implements the required methods.
 */
class InstallmentDocument extends Document {

    private $receiver;

    /**
     * Constructor to initialize the installment document with necessary services, data, and receiver information.
     *
     * @param mixed $dteService Service for handling document transactions.
     * @param mixed $jsonBuilder Service for building representations of documents.
     * @param object $config Configuration object containing OpenFactura settings.
     * @param array $user User information associated with the document.
     * @param array $order Order details related to the document.
     * @param mixed $receiver Information about the receiver of the document.
     */
    public function __construct($dteService, $jsonBuilder, $config, $user, $order, $receiver) {
        parent::__construct($dteService, $jsonBuilder, $config, $user, $order);
        $this->receiver = $receiver;
    }

    /**
     * Defines the response type for the installment document.
     *
     * @return array Response type including FOLIO and PDF.
     */
    protected function responseType() {
        return ["FOLIO", "PDF"];
    }

    /**
     * Gets the document identification details.
     *
     * @return array Document identification details.
     */
    protected function idDoc() {
        return [
            "FchEmis" => date( 'Y-m-d' ),
            "TipoDTE" => 33,
            "Folio" => 0,
            "TpoTranCompra" => 1,
            "TpoTranVenta" => 1,
            "FmaPago" => 2,
            "MntCancel" => round($this->order['calculated']['installments']['firstPayment']['total']),
            "SaldoInsol" => round($this->order['calculated']['installments']['pendingPayment']['total']),
            "MntPagos" => $this->order['calculated']['installments']['pendingPayment']['schedule']
        ];
    }

    /**
     * Provides the information of the issuer of the document.
     *
     * @return array Issuer details.
     */
    protected function issuer() {
        return [
            "RUTEmisor" => $this->config->rut,
            "RznSoc" => substr($this->config->razon_social, 0, 100),
            "GiroEmis" => substr($this->config->glosa_descriptiva, 0, 80),
            "Acteco" => $this->config->acteco,
            "DirOrigen" => substr($this->config->direccion_origen, 0, 60),
            "CmnaOrigen" => substr($this->config->comuna_origen, 0, 20),
            "CdgSIISucur" => $this->config->sucursal,
        ];
    }

    /**
     * Provides email information for sending the document.
     *
     * @return array Email receiver details including the recipient's email and CC settings.
     */
    protected function emailReceiver() {
        return [
            "sendTo" => $this->user["email"],
            "cc" => "false"
        ];
    }

    /**
     * Builds the array representation of the installment document using the jsonBuilder service.
     *
     * @return array Representation of the installment document.
     */
    public function buildArray(){
        $this->jsonBuilder->initialize();
        $this->jsonBuilder->setResponse($this->responseType());
        $this->jsonBuilder->setIdDoc($this->idDoc());
        $this->jsonBuilder->setEmisor($this->issuer());
        $this->jsonBuilder->setReceptor($this->receiver);
        $this->jsonBuilder->setTotales($this->order['calculated']['totals']);
        $this->jsonBuilder->setDetalle($this->order['calculated']['details']);
        $this->jsonBuilder->setReferencia($this->reference());
        $this->jsonBuilder->setDescuento($this->order['calculated']['discounts']);
        $this->jsonBuilder->setEmailNotification($this->emailReceiver());
        return $this->jsonBuilder->getArray();
    }

    public function getIdempotencyKey(){
        $idempotencyKey = $this->buildIdempotencyKey("haulmer", $this->order['invoiceid'], $this->order['serviceid']);
        return $idempotencyKey;
    }

    /**
     * Creates the installment document using the dteService and the built array.
     *
     * @return mixed Result of the document creation process.
     */
    public function create() {
        $idempotencyKey = $this->getIdempotencyKey();
        return $this->dteService->createInvoiceInInstallments($idempotencyKey, $this->buildArray());
    }

}
