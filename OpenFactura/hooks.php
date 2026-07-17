<?php

/**
 * Register InvoicePaid hook.
 *
 * add_hook(string $hookPointName, int $priority, string|array|Closure $function)
 */

use WHMCS\Database\Capsule;
use WHMCS\Module\Addon\OpenFactura\Core\OpenFacturaConfig;
use WHMCS\Module\Addon\OpenFactura\Core\RulesChecker;
use WHMCS\Module\Addon\OpenFactura\Core\DocumentCreator;
use WHMCS\Module\Addon\OpenFactura\Core\DTE\DTEService;
use WHMCS\Module\Addon\OpenFactura\Core\DTE\JsonBuilder;
use WHMCS\Module\Addon\OpenFactura\Core\Utils\InstallmentPaymentUtils;

function openfacturaCreateDocument($invoiceId, $new_emission_attempts){
    $config = OpenFacturaConfig::get();
    if (isset($config)) {
        $invoice = localAPI('GetInvoice', array('invoiceid' => $invoiceId));
        $user = localAPI('GetClientsDetails', array('clientid' => $invoice['userid']));
        $dteService = new DTEService($config->url_send, $config->apikey);
        $jsonBuilder = new JsonBuilder();
        $documentCreator = new DocumentCreator($dteService, $jsonBuilder, $config, $user, $invoice);
        $documentCreator->run($new_emission_attempts);
    }
}

add_hook('InvoicePaid', 2, function($vars) {
    try {
        openfacturaCreateDocument($vars['invoiceid'], 0);
    } catch (\Exception $e) {
        logActivity("[billing-error] InvoicePaid-openFactura: " . $e->getMessage());
    }
});

function getInvoicesToRetry($startDate, $endDate, $actualDate){

    return Capsule::table('tblinvoices')
            ->distinct()
            ->join('tblclients', 'tblinvoices.userid', '=', 'tblclients.id')
            ->join('tblcurrencies', 'tblclients.currency', '=', 'tblcurrencies.id')
            ->leftjoin('mod_openfactura_retries', 'mod_openfactura_retries.invoice_id', '=', 'tblinvoices.id')
            ->whereNotIn('tblinvoices.id', function ($query) {
                $query->select('invoice_id')
                    ->from('mod_openfactura_registry');
            })
            ->whereNotIn('tblinvoices.id', function ($query) {
                $query->select('invoice_id')
                    ->from('mod_openfactura_installment_invoices');
            })
            ->where('tblinvoices.status', 'Paid')
            ->where('tblinvoices.total', '>', RulesChecker::$MIN_TOTAL)
            ->where('tblinvoices.tax', '>', RulesChecker::$MIN_TAX)
            ->where('tblclients.country', RulesChecker::$COUNTRY_CODE)
            ->where('tblcurrencies.code', RulesChecker::$CURRENCY_CODE)
            ->where('tblinvoices.datepaid', '>', $startDate)
            ->where('tblinvoices.datepaid', '<', $endDate)
            ->where(function ($query) use ($actualDate) {
                $query->whereNull('mod_openfactura_retries.emission_attempts')
                    ->orWhere('mod_openfactura_retries.emission_attempts', '=', 1)
                    ->orWhere(function ($q) use ($actualDate) {
                        $q->where('mod_openfactura_retries.emission_attempts', '=', 2)
                          ->where(Capsule::raw("DATE_ADD(mod_openfactura_retries.updated_at, INTERVAL 10 MINUTE)"), '<=', $actualDate);
                    })
                    ->orWhere(function ($q) use ($actualDate) {
                        $q->where('mod_openfactura_retries.emission_attempts', '=', 3)
                          ->where(Capsule::raw("DATE_ADD(mod_openfactura_retries.updated_at, INTERVAL 15 MINUTE)"), '<=', $actualDate);
                    })
                    ->orWhere(function ($q) use ($actualDate) {
                        $q->where('mod_openfactura_retries.emission_attempts', '=', 4)
                          ->where(Capsule::raw("DATE_ADD(mod_openfactura_retries.updated_at, INTERVAL 20 MINUTE)"), '<=', $actualDate);
                    });
            })
            ->get(['tblinvoices.id', 'mod_openfactura_retries.emission_attempts']);                    
}

function getCompanyNameConfiguredInWHMCS(){
    $companyName = 'WHMCS-MYHAULMER';
    $command = 'GetConfigurationValue';
    $postData = array(
        'setting' => 'CompanyName',
    );
    $results = localAPI($command, $postData);
    if($results['result'] == 'success'){
        $companyName = $results['value'];
    }
    return $companyName;
}

function sendAlertBySlack($message){
    include '/usr/share/apache2/html/configuration.php';
    $SLACK_CHANNEL = "whmcs-alerts";
    $title = "Empresa: " . strtoupper(getCompanyNameConfiguredInWHMCS());
    $color  = 'danger';
    $icon   = ':red_circle:';
    $attachments = array(
        'title' => $title,
        'text' => $message,
        'color' => $color
    );
    $args = array(
        'attachments' => [$attachments],
        'text' => '@channel',
        'username' => 'Webservices Alert',
        'channel' => $SLACK_CHANNEL,
        'link_names' => true,
        'icon_emoji' => $icon,
        'responsetype' => 'json'
    );
    $data = json_encode($args);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $SLACK_WEBHOOK_NOTIFICATIONS);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/json',
        'Content-Length: ' . strlen($data))
    );
    $result = curl_exec($ch);
    curl_close($ch);
    return $result;
}

function getFailedDocumentCreation($execution_start){
    return Capsule::table('mod_openfactura_retries_log')
            ->where('last_try_date', '>', $execution_start)
            ->whereNotIn('response_status', [200, 201])
            ->orderBy('attempts', 'desc')
            ->get(['invoice_id', 'attempts', 'next_try_date']);
}

function createAlertForFailedDocuments($execution_start){
    $failed_documents_data = getFailedDocumentCreation($execution_start);
    if (count($failed_documents_data) > 0){
        $message_alert = "Invoices no emitidas: "."\n";
        $i = 0;
        foreach ($failed_documents_data as $failed_document_data) {
            $message_alert = $message_alert."ID: ".$failed_document_data->invoice_id." | Intentos: ".$failed_document_data->attempts;
            if ($failed_document_data->attempts < 5){
                $try_attempt = "Proximo";
                if ($failed_document_data->attempts == 4){
                    $try_attempt = "Ultimo";
                }
                $message_alert = $message_alert. " | ".$try_attempt." intento después de las: ".$failed_document_data->next_try_date."\n ";
            }
            else{
                $message_alert = $message_alert. " | Invoice quedará sin ser emitida!"."\n";
            }
            $i = $i + 1;
        }
        sendAlertBySlack($message_alert);
    }
}

function validateInvoiceEmissionState($invoiceId){
    $result = Capsule::table('tblinvoices')
            ->whereNotIn('tblinvoices.id', function ($query) {
                $query->select('invoice_id')
                    ->from('mod_openfactura_registry');
            })
            ->whereNotIn('tblinvoices.id', function ($query) {
                $query->select('invoice_id')
                    ->from('mod_openfactura_installment_invoices');
            })
            ->where('tblinvoices.id', '=', $invoiceId)
            ->count(); 

    if ($result == 0)
    {
        return true;
    }
    else{
        return false;
    }
}

add_hook('AfterCronJob', 1, function($vars) {
    /*
    *   Every 5 minutes to retry paid invoices that meet the criteria, but due to execution problems they were not added
    */

    try {
        // Date range to consider
        $offsetMinutes = 10;    // Ignore invoices paid in the last minutes, to prevent them from still executing actions
        $checkRangeMinutes = 30;
        $actualDate = date("Y-m-d H:i:s");
        $endDate = date('Y-m-d H:i:s', strtotime($actualDate . ' -' . $offsetMinutes . ' minutes'));
        $startDate = date('Y-m-d H:i:s', strtotime($endDate . ' -' . $checkRangeMinutes . ' minutes'));
        // Paid invoices that meet the criteria, but do not appear in mod_openfactura_registry
        $pendingInvoices = getInvoicesToRetry($startDate, $endDate, $actualDate);
        $pendingInvoicesAsArray = json_decode(json_encode($pendingInvoices), true);

        foreach ($pendingInvoicesAsArray as $invoice) {
            $isEmitted = validateInvoiceEmissionState($invoice["id"]);

            if (!$isEmitted){
                $new_emission_attempts = $invoice["emission_attempts"] != null ? $invoice["emission_attempts"] + 1 : 1;
                if ($new_emission_attempts == 1){
                    Capsule::table('mod_openfactura_retries')->insert(['invoice_id' => $invoice["id"], 'date' => date('Y-m-d H:i:s'), 'emission_attempts' => $new_emission_attempts, 'updated_at' => date('Y-m-d H:i:s')]);
                }
                else{
                    Capsule::table('mod_openfactura_retries')->where('invoice_id', '=', $invoice["id"])->update(['emission_attempts' => $new_emission_attempts, 'updated_at' => date('Y-m-d H:i:s')]);
                }
                openfacturaCreateDocument($invoice["id"], $new_emission_attempts);
            }
        }
        
        createAlertForFailedDocuments($actualDate);
        

    } catch (\Exception $e) {
        logActivity("[billing-error] AfterCronJob-openFactura: " . $e->getMessage());
    }
});