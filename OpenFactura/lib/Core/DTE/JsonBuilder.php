<?php

namespace WHMCS\Module\Addon\OpenFactura\Core\DTE;

class JsonBuilder {

    private $json;

    public function __construct() {
        $this->initialize();
    }

    public function initialize() {
        return $this->json = [];
    }

    public function getJson() {
        return json_encode($this->json);
    }

    public function getArray() {
        return $this->json;
    }

    public function setResponse($response) {
        $this->json['response'] = $response;
    }

    public function setIdDoc($idDoc) {
        $this->json['dte']['Encabezado']['IdDoc'] = $idDoc;
    }

    public function setTotales($totales) {
        $this->json['dte']['Encabezado']['Totales'] = $totales;
    }

    public function setEmisor($emisor) {
        $this->json['dte']['Encabezado']['Emisor'] = $emisor;
    }

    public function setReceptor($receptor) {
        $this->json['dte']['Encabezado']['Receptor'] = $receptor;
    }

    public function setDetalle($detalle) {
        $this->json['dte']['Detalle'] = $detalle;
    }

    public function setReferencia($referencia) {
        $this->json['dte']['Referencia'] = $referencia;
    }

    public function setDescuento($descuento) {
        if (!empty($descuento)) {
            $this->json['dte']['DscRcgGlobal'] = $descuento;
        }
    }

    public function setCustomer($customer) {
        $this->json['customer'] = $customer;
    }

    public function setCustomizePage($customizePage) {
        $this->json['customizePage'] = $customizePage;
    }

    public function setSelfService($selfService) {
        $this->json['selfService'] = $selfService;
        $this->json['service'] = 'SS';
        $this->json['custom'] = ['origin' => 'WHMCS'];
    }

    public function setEmailNotification($emailNotification) {
        $this->json['emailNotification'] = $emailNotification;
    }

}
