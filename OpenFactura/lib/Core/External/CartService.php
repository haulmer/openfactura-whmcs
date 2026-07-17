<?php

namespace WHMCS\Module\Addon\OpenFactura\Core\External;

/**
 * Class for interacting with the cart API.
 * Provides methods to make HTTP requests to the cart API.
 */
class CartService {

    /**
     * Sends an HTTP request to the cart API.
     *
     * @param  string $method HTTP method to be used (e.g., GET, POST).
     * @param  string $endpoint API endpoint for the request.
     * @param  array|null $data Optional data payload for the request.
     * @return mixed Returns the decoded JSON response on success, true for HTTP 204 (No Content), or false on failure.
     */
    private function call($method, $endpoint, $data = null) {
        include '/usr/share/apache2/html/configuration.php';
        $url = $CART_API . $endpoint;
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Accept: application/json']);
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_CUSTOMREQUEST, $method);
        if ($data) {
            curl_setopt(
                $curl,
                CURLOPT_POSTFIELDS,
                json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
            );
        }
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_FORBID_REUSE, true);
        $response = curl_exec($curl);
        $info = curl_getinfo($curl);
        curl_close($curl);
        if (in_array($info['http_code'], [200, 201])) {
            return json_decode($response, true);
        } elseif ($info['http_code'] == 204) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * Gets quote data for a given invoice ID.
     *
     * @param  string $invoiceId The ID of the invoice for which to retrieve the quote data.
     * @return array Returns an associative array of quote data or an empty array if the get fails.
     */
    public function getQuoteData($invoiceId) {

        $data = ["invoiceId" => $invoiceId,
                 "quoteId"   => 0];

        $result = self::call("POST", "quote",$data);
        return is_array($result) ? $result : [];
    }

}
