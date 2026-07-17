<?php

namespace WHMCS\Module\Addon\OpenFactura\Core\Utils;

use WHMCS\Database\Capsule;

/**
 * Class ResellerUtils
 * 
 * This class contains utility functions to determine the reseller status of a client.
 */
class ResellerUtils {

     /**
     * Checks if the given client ID is a partner.
     *
     * @param  int $clientId The ID of the client to check.
     * @return bool True if the client ID is found in the 'resellerscenter_resellers' table, otherwise false.
     */
    public function isPartner($clientId) {
        return Capsule::table('resellerscenter_resellers')->where('client_id', $clientId)->count() > 0;
    }

    /**
     * Checks if the given client ID is a client of a partner.
     *
     * @param  int $clientId The ID of the client to check.
     * @return bool True if the client ID is found in the 'resellerscenter_resellersclients' table, otherwise false.
     */
    public function isClientOfPartner($clientId) {
        return Capsule::table('resellerscenter_resellersclients')->where('client_id', $clientId)->count() > 0;
    }

    /**
     * Checks if the given client ID is a domain reseller.
     *
     * @param  int $clientId The ID of the client to check.
     * @return bool True if the client ID is found in the 'domainsreseller_resellers' table, otherwise false.
     */
    public function isDomainReseller($clientId) {
        return Capsule::table('domainsreseller_resellers')->where('clientid', $clientId)->count() > 0;
    }

     /**
     * Checks if the given client ID is a product reseller.
     *
     * @param  int $clientId The ID of the client to check.
     * @return bool True if the client ID is found in the 'productsreseller_resellers' table, otherwise false.
     */
    public function isProductReseller($clientId) {
        return Capsule::table('productsreseller_resellers')->where('clientid', $clientId)->count() > 0;
    }

    /**
     * Checks if the given client ID is a reseller.
     *
     * A client is considered a reseller if they are found in any of the following tables:
     * - 'resellerscenter_resellers'
     * - 'resellerscenter_resellersclients'
     * - 'domainsreseller_resellers'
     * - 'productsreseller_resellers'
     *
     * @param  int $clientId The ID of the client to check.
     * @return bool True if the client ID is found in any of the aforementioned tables, otherwise false.
     */
    public function isReseller($clientId) {
        return (self::isPartner($clientId) || self::isClientOfPartner($clientId) || self::isDomainReseller($clientId) || self::isProductReseller($clientId));
    }

}
