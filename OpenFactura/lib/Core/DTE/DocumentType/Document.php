<?php

namespace WHMCS\Module\Addon\OpenFactura\Core\DTE\DocumentType;

/**
 * Abstract class representing a document.
 * This class defines the basic structure and methods required for document generation.
 */
abstract class Document {

    protected $dteService;
    protected $jsonBuilder;
    protected $config;
    protected $user;
    protected $order;

    /**
     * Constructor to initialize the document with necessary services and data.
     *
     * @param mixed $dteService Service for handling document transactions.
     * @param mixed $jsonBuilder Service for building representations of documents.
     * @param object $config Configuration object containing OpenFactura settings.
     * @param array $user User information associated with the document.
     * @param array $order Order details related to the document.
     */
    public function __construct($dteService, $jsonBuilder, $config, $user, $order) {
        $this->dteService = $dteService;
        $this->jsonBuilder = $jsonBuilder;
        $this->config = $config;
        $this->user = $user;
        $this->order = $order;
    }

    /**
     * Abstract method to determine the response type for the document.
     * This method must be implemented by subclasses.
     *
     * @return array Response types.
     */
    abstract protected function responseType();

    /**
     * Abstract method to retrieve the document identification data.
     * This method must be implemented by subclasses.
     *
     * @return array Document identification data.
     */
    abstract protected function idDoc();

    /**
     * Abstract method to provides the information of the issuer of the document.
     * This method must be implemented by subclasses.
     *
     * @return array Issuer details.
     */
    abstract protected function issuer();

    /**
     * Provides reference information for the document.
     *
     * @return array Reference details.
     */
    protected function reference() {
        return [
            "NroLinRef" => 1,
            "TpoDocRef" => 801,
            "FolioRef" => $this->order['invoiceid'],
            "FchRef" => $this->order['date']
        ];
    }

    protected function buildIdempotencyKey($companyName, $invoiceid, $serviceid = null){
        $key = "whmcs-$companyName-$invoiceid";
        if (isset($serviceid)) {
            $key = "$key-$serviceid";
        }
        return $key;
    }


    /**
     * Abstract method to build the array representation of the document.
     * This method must be implemented by subclasses.
     *
     * @return array Representation of the document.
     */
    abstract public function buildArray();

    /**
     * Abstract method to create the document.
     * This method must be implemented by subclasses.
     *
     * @return mixed Result of the document creation process.
     */
    abstract public function create();
}