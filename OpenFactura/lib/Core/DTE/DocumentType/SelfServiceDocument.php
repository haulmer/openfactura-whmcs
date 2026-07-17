<?php

namespace WHMCS\Module\Addon\OpenFactura\Core\DTE\DocumentType;

/**
 * Class representing a self-service document.
 * Inherits from the abstract Document class and implements the required methods.
 */
class SelfServiceDocument extends Document {

    /**
     * Defines the response type for the self-service document.
     *
     * @return array Response type including SELF_SERVICE and PDF.
     */
    protected function responseType() {
        return ["SELF_SERVICE", "PDF"];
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
            "IndMntNeto" => 2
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
            "RznSocEmisor" => substr($this->config->razon_social, 0, 100),
            "GiroEmisor" => substr($this->config->glosa_descriptiva, 0, 80),
            "CdgSIISucur" => $this->config->sucursal,
            "DirOrigen" => substr($this->config->direccion_origen, 0, 60),
            "CmnaOrigen" => substr($this->config->comuna_origen, 0, 20),
            "Acteco" => $this->config->acteco
        ];
    }

    /**
     * Provides customer details.
     *
     * @return array Customer information.
     */
    protected function customer() {
        return [ 
            "fullName" => $this->user['fullname'],
            "email" => $this->user['email']
        ];
    }

    /**
     * Customizes the self-service page.
     *
     * @param  string|null $logo URL of the logo to be included in the document.
     * @return array Page customization details.
     */
    protected function customizePage($logo) {
        $data = [
            "externalReference" => [ 
                "hyperlinkText" => $this->config->name_doc_base.' Nº'.$this->order['invoiceid'] ,
                "hyperlinkURL" => $this->config->url_doc_base.'/viewinvoice.php?id='.$this->order['invoiceid']
            ]
        ];
        if (!empty($logo)) {
            $data['urlLogo'] = $logo;
        }
        return $data;
    }

    /**
     * Provides self-service document details.
     *
     * @return array Self-service document details.
     */
    protected function selfService() {
        return [
            "issueBoleta" => (boolean)$this->config->generate_boleta,
            "allowFactura" => (boolean)$this->config->allow_factura,
            "documentReference" => [
                [
                    "type" => 801,
                    "ID" => $this->order['invoiceid'],
                    "date" => $this->order['date']
                ]
            ]
        ];
    }

    /**
     * Builds the array representation of the self-service document using the jsonBuilder service.
     *
     * @return array Representation of the self-service document.
     */
    public function buildArray(){
        $this->jsonBuilder->initialize();
        $this->jsonBuilder->setResponse($this->responseType());
        $this->jsonBuilder->setIdDoc($this->idDoc());
        $this->jsonBuilder->setEmisor($this->issuer());
        $this->jsonBuilder->setTotales($this->order['calculated']['totals']);
        $this->jsonBuilder->setDetalle($this->order['calculated']['details']);
        $this->jsonBuilder->setCustomer($this->customer());
        $this->jsonBuilder->setCustomizePage($this->customizePage($this->config->link_logo));
        $this->jsonBuilder->setSelfService($this->selfService());
        $this->jsonBuilder->setDescuento($this->order['calculated']['discounts']);
        return $this->jsonBuilder->getArray();
    }

    public function getIdempotencyKey(){
        $idempotencyKey = $this->buildIdempotencyKey("haulmer", $this->order['invoiceid']);
        return $idempotencyKey;
    }

    /**
     * Creates the self-service document using the dteService and the built array.
     *
     * @return mixed Result of the document creation process.
     */
    public function create() { 
        $idempotencyKey = $this->getIdempotencyKey();
        return $this->dteService->createSelfServiceUrl($idempotencyKey, $this->buildArray());
    }

}
