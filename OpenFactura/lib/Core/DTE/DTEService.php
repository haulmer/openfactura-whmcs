<?php

namespace WHMCS\Module\Addon\OpenFactura\Core\DTE;

/**
 * Class for handling DTE service interactions.
 * Provides methods to create documents and manage requests with idempotency.
 */
class DTEService {

    private $apiUrl;
    private $apiKey;
    private $maxAttempts;
    private $delay;

    public function __construct($apiUrl, $apiKey) {
        $this->apiUrl = $apiUrl;
        $this->apiKey = $apiKey;
        $this->maxAttempts = 5;
        $this->delay = 2000000;
    }

    /**
     * Sends a POST request to create a document with idempotency.
     *
     * @param  string $idempotencyKey Unique key to ensure idempotent requests.
     * @param  array $data Data payload for the request.
     * @return array Returns an array with http status and response of the request, and the request data sended to API.
     */
    private function create($idempotencyKey, $data) {
        $url = $this->apiUrl . 'v2/dte/issue/document';
        $header = [
            'apikey: ' . $this->apiKey,
            'Content-Type: application/json',
            'Idempotency-Key: '. $idempotencyKey
        ];
        $curl = curl_init();
        curl_setopt( $curl, CURLOPT_HTTPHEADER, $header );
        curl_setopt( $curl, CURLOPT_URL, $url );
        curl_setopt( $curl, CURLOPT_POST, true );
        curl_setopt( $curl, CURLOPT_POSTFIELDS, json_encode ($data));
        curl_setopt( $curl, CURLOPT_RETURNTRANSFER, true );
        curl_setopt( $curl, CURLOPT_FORBID_REUSE, true );
        $response = curl_exec( $curl );
        $info = curl_getinfo( $curl );
        curl_close( $curl );
        logModuleCall('openfactura', 'DTEService->create', $data, $info, $response);
        $response_data = [
            "http_code" => $info['http_code'],
            "response"  => $response,
            "request"   => $data
        ];
        return $response_data;
    }

    /**
     * Attempts to create a self-service URL for a document.
     *
     * @param  string $idempotencyKey Unique key to ensure idempotent requests.
     * @param  array $data Data payload for the request.
     * @return array Returns the response getted from DTE API (http status, response message and request sended).
     */
    public function createSelfServiceUrl($idempotencyKey, $data) {
        $result = [];
        $attempt = 0;
        $success_result = false;
        while ($attempt < $this->maxAttempts && !$success_result) {
            $attempt++;
            $result = $this->create($idempotencyKey, $data);
            if (($result["http_code"] == 200) || $result["http_code"] == 201) {
                $success_result = true;
            }
            usleep($this->delay);
        }
        return $result;
    }

    /**
     * Attempts to create an invoice in installments.
     *
     * @param  string $idempotencyKey Unique key to ensure idempotent requests.
     * @param  array $data Data payload for the request.
     * @return array Returns the response getted from DTE API (http status, response message and request sended).
     */
    public function createInvoiceInInstallments($idempotencyKey, $data) {
        $result = [];
        $attempt = 0;
        $success_result = false;
        while ($attempt < $this->maxAttempts && !$success_result) {
            $attempt++;
            $result = $this->create($idempotencyKey, $data);
            if (($result["http_code"] != 200) || $result["http_code"] != 200) {
                $success_result = true;
            }
            usleep($this->delay);
        }
        return $result;
    }

}
