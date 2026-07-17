<?php

namespace WHMCS\Module\Addon\OpenFactura\Admin;

use WHMCS\Database\Capsule;
use WHMCS\Module\Addon\OpenFactura\Core\OpenFacturaConfig;
use WHMCS\Module\Addon\OpenFactura\Core\RulesChecker;
use WHMCS\Module\Addon\OpenFactura\Core\DocumentCreator;
use WHMCS\Module\Addon\OpenFactura\Core\DTE\DTEService;
use WHMCS\Module\Addon\OpenFactura\Core\DTE\JsonBuilder;
use WHMCS\Module\Addon\OpenFactura\Core\Utils\InstallmentPaymentUtils;
use WHMCS\Module\Addon\OpenFactura\Core\Utils\ResellerUtils;

/**
 *  Admin Area Controller
 */
class Controller
{
    /**
     * Index action.
     *
     * @param array $vars Module configuration parameters
     * @param object $smarty Object smarty template
     *
     * @return string
     */
    public function index($vars, $params)
    {
        global $CONFIG;
        // Get common module parameters
        $smarty = $params[0];
        $urlParams = $params[1];
        $modulelink = $vars['modulelink']; 
        $apikey = $vars['apikey'];
        $demo = $vars['demo'];
        $update = !empty($urlParams['update']) && boolval($urlParams['update']);
        // Check Apikey
        if ($demo) {
            try {
                $openfactura_config = Capsule::table('mod_openfactura_config')->where('apikey', '=', '928e15a2d14d4a6292345f04960f4bd3')->get();
                if (!isset($openfactura_config[0])) {
                    // Delete Apikey 
                    Capsule::table('mod_openfactura_config')->delete();
                    // Insert demo data
                    $insertConfig = Capsule::table('mod_openfactura_config')->insert(
                        [
                            'apikey' => '928e15a2d14d4a6292345f04960f4bd3',
                            'generate_boleta' => true,
                            'is_demo' => true,
                            'allow_factura' => false,
                            'link_logo' => 'https://pbs.twimg.com/profile_images/1052252093761933312/Np8k7ijc_400x400.jpg',
                            'show_logo' => true,
                            'rut' => '76795561-8',
                            'razon_social' => 'HAULMER SPA',
                            'glosa_descriptiva' => 'VENTA AL POR MENOR EN EMPRESAS DE VENTA A DISTANCIA VÍA INTERNET; COMERCIO ELEC',
                            'sucursales' => 'W10=',
                            'sucursal_active' => 'ARTURO PRAT 527   CURICO',
                            'actividad_economica_active' => 'VENTA AL POR MENOR POR CORREO, POR INTERNET Y VIA TELEFONICA',
                            'actividades_economicas' => 'ewogICAgICAgICAgICAiZ2lybyI6ICJWRU5UQSBBTCBQT1IgTUVOT1IgUE9SIENPUlJFTywgUE9SIElOVEVSTkVUIFkgVklBIFRFTEVGT05JQ0EiLAogICAgICAgICAgICAiYWN0aXZpZGFkRWNvbm9taWNhIjogIlZFTlRBIEFMIFBPUiBNRU5PUiBQT1IgQ09SUkVPLCBQT1IgSU5URVJORVQgWSBWSUEgVEVMRUZPTklDQSIsCiAgICAgICAgICAgICJjb2RpZ29BY3RpdmlkYWRFY29ub21pY2EiOiA0NzkxMDAsCiAgICAgICAgICAgICJhY3RpdmlkYWRQcmluY2lwYWwiOiB0cnVlCiAgICAgICAgfSwKICAgICAgICB7CiAgICAgICAgICAgICJnaXJvIjogIlZFTlRBIEFMIFBPUiBNRU5PUiBQT1IgQ09SUkVPLCBQT1IgSU5URVJORVQgWSBWSUEgVEVMRUZPTklDQSIsCiAgICAgICAgICAgICJhY3RpdmlkYWRFY29ub21pY2EiOiAiT1RST1MgU0VSVklDSU9TIERFIFRFTEVDT01VTklDQUNJT05FUyBBTEFNQlJJQ0FTIE4uQy5QLiIsCiAgICAgICAgICAgICJjb2RpZ29BY3RpdmlkYWRFY29ub21pY2EiOiA2MTEwOTAsCiAgICAgICAgICAgICJhY3RpdmlkYWRQcmluY2lwYWwiOiBmYWxzZQogICAgICAgIH0sCiAgICAgICAgewogICAgICAgICAgICAiZ2lybyI6ICJWRU5UQSBBTCBQT1IgTUVOT1IgUE9SIENPUlJFTywgUE9SIElOVEVSTkVUIFkgVklBIFRFTEVGT05JQ0EiLAogICAgICAgICAgICAiYWN0aXZpZGFkRWNvbm9taWNhIjogIkFDVElWSURBREVTIERFIENPTlNVTFRPUklBIERFIElORk9STUFUSUNBIFkgREUgR0VTVElPTiBERSBJTlNUQUxBQ0lPTkUiLAogICAgICAgICAgICAiY29kaWdvQWN0aXZpZGFkRWNvbm9taWNhIjogNjIwMjAwLAogICAgICAgICAgICAiYWN0aXZpZGFkUHJpbmNpcGFsIjogZmFsc2UKICAgICAgICB9LAogICAgICAgIHsKICAgICAgICAgICAgImdpcm8iOiAiVkVOVEEgQUwgUE9SIE1FTk9SIFBPUiBDT1JSRU8sIFBPUiBJTlRFUk5FVCBZIFZJQSBURUxFRk9OSUNBIiwKICAgICAgICAgICAgImFjdGl2aWRhZEVjb25vbWljYSI6ICJQUk9DRVNBTUlFTlRPIERFIERBVE9TLCBIT1NQRURBSkUgWSBBQ1RJVklEQURFUyBDT05FWEFTIiwKICAgICAgICAgICAgImNvZGlnb0FjdGl2aWRhZEVjb25vbWljYSI6IDYzMTEwMCwKICAgICAgICAgICAgImFjdGl2aWRhZFByaW5jaXBhbCI6IGZhbHNlCiAgICAgICAgfSwKICAgICAgICB7CiAgICAgICAgICAgICJnaXJvIjogIlZFTlRBIEFMIFBPUiBNRU5PUiBQT1IgQ09SUkVPLCBQT1IgSU5URVJORVQgWSBWSUEgVEVMRUZPTklDQSIsCiAgICAgICAgICAgICJhY3RpdmlkYWRFY29ub21pY2EiOiAiQURNSU5JU1RSQUNJT04gREUgVEFSSkVUQVMgREUgQ1JFRElUTyIsCiAgICAgICAgICAgICJjb2RpZ29BY3RpdmlkYWRFY29ub21pY2EiOiA2NjE5MDIsCiAgICAgICAgICAgICJhY3RpdmlkYWRQcmluY2lwYWwiOiBmYWxzZQogICAgICAgIH0sCiAgICAgICAgewogICAgICAgICAgICAiZ2lybyI6ICJWRU5UQSBBTCBQT1IgTUVOT1IgUE9SIENPUlJFTywgUE9SIElOVEVSTkVUIFkgVklBIFRFTEVGT05JQ0EiLAogICAgICAgICAgICAiYWN0aXZpZGFkRWNvbm9taWNhIjogIkVNUFJFU0FTIERFIEFTRVNPUklBIFkgQ09OU1VMVE9SSUEgRU4gSU5WRVJTSU9OIEZJTkFOQ0lFUkE7IFNPQ0lFREFERVMiLAogICAgICAgICAgICAiY29kaWdvQWN0aXZpZGFkRWNvbm9taWNhIjogNjYxOTAzLAogICAgICAgICAgICAiYWN0aXZpZGFkUHJpbmNpcGFsIjogZmFsc2UKICAgICAgICB9LAogICAgICAgIHsKICAgICAgICAgICAgImdpcm8iOiAiVkVOVEEgQUwgUE9SIE1FTk9SIFBPUiBDT1JSRU8sIFBPUiBJTlRFUk5FVCBZIFZJQSBURUxFRk9OSUNBIiwKICAgICAgICAgICAgImFjdGl2aWRhZEVjb25vbWljYSI6ICJBQ1RJVklEQURFUyBERSBDQUxMLUNFTlRFUiIsCiAgICAgICAgICAgICJjb2RpZ29BY3RpdmlkYWRFY29ub21pY2EiOiA4MjIwMDAsCiAgICAgICAgICAgICJhY3RpdmlkYWRQcmluY2lwYWwiOiBmYWxzZQogICAgICAgIH0=',
                            'direccion_origen' => 'ARTURO PRAT 527',
                            'comuna_origen' => 'Curicó',
                            'url_doc_base' => $CONFIG['SystemURL'],
                            'name_doc_base' => 'ORDEN DE COMPRA',
                            'json_info_contribuyente' => 'ewogICAgInJ1dCI6ICI3Njc5NTU2MS04IiwKICAgICJyYXpvblNvY2lhbCI6ICJIQVVMTUVSIFNQQSIsCiAgICAiZW1haWwiOiBudWxsLAogICAgInRlbGVmb25vIjogIjAgMCIsCiAgICAiZGlyZWNjaW9uIjogIkFSVFVSTyBQUkFUIDUyNyAgIENVUklDTyIsCiAgICAiY2RnU0lJU3VjdXIiOiAiODEzMDMzNDciLAogICAgImdsb3NhRGVzY3JpcHRpdmEiOiAiUFJPRFVDVE9TIFkgU0VSVklDSU9TIFJFTEFDSU9OQURPUyBDT04gSU5URVJORVQsIFNPRlRXQVJFLCBESVNQT1NJVElWTyIsCiAgICAiZGlyZWNjaW9uUmVnaW9uYWwiOiAiQ1VSSUPDkyIsCiAgICAiY29tdW5hIjogIkN1cmljw7MiLAogICAgInJlc29sdWNpb24iOiB7CiAgICAgICAgImZlY2hhIjogIjIwMTgtMDMtMjYiLAogICAgICAgICJudW1lcm8iOiAiMCIKICAgIH0sCiAgICAibm9tYnJlRmFudGFzaWEiOiAiSGF1bG1lciIsCiAgICAid2ViIjogIiIsCiAgICAic3VjdXJzYWxlcyI6IFtdLAogICAgImFjdGl2aWRhZGVzIjogWwogICAgICAgIHsKICAgICAgICAgICAgImdpcm8iOiAiVkVOVEEgQUwgUE9SIE1FTk9SIFBPUiBDT1JSRU8sIFBPUiBJTlRFUk5FVCBZIFZJQSBURUxFRk9OSUNBIiwKICAgICAgICAgICAgImFjdGl2aWRhZEVjb25vbWljYSI6ICJWRU5UQSBBTCBQT1IgTUVOT1IgUE9SIENPUlJFTywgUE9SIElOVEVSTkVUIFkgVklBIFRFTEVGT05JQ0EiLAogICAgICAgICAgICAiY29kaWdvQWN0aXZpZGFkRWNvbm9taWNhIjogNDc5MTAwLAogICAgICAgICAgICAiYWN0aXZpZGFkUHJpbmNpcGFsIjogdHJ1ZQogICAgICAgIH0sCiAgICAgICAgewogICAgICAgICAgICAiZ2lybyI6ICJWRU5UQSBBTCBQT1IgTUVOT1IgUE9SIENPUlJFTywgUE9SIElOVEVSTkVUIFkgVklBIFRFTEVGT05JQ0EiLAogICAgICAgICAgICAiYWN0aXZpZGFkRWNvbm9taWNhIjogIk9UUk9TIFNFUlZJQ0lPUyBERSBURUxFQ09NVU5JQ0FDSU9ORVMgQUxBTUJSSUNBUyBOLkMuUC4iLAogICAgICAgICAgICAiY29kaWdvQWN0aXZpZGFkRWNvbm9taWNhIjogNjExMDkwLAogICAgICAgICAgICAiYWN0aXZpZGFkUHJpbmNpcGFsIjogZmFsc2UKICAgICAgICB9LAogICAgICAgIHsKICAgICAgICAgICAgImdpcm8iOiAiVkVOVEEgQUwgUE9SIE1FTk9SIFBPUiBDT1JSRU8sIFBPUiBJTlRFUk5FVCBZIFZJQSBURUxFRk9OSUNBIiwKICAgICAgICAgICAgImFjdGl2aWRhZEVjb25vbWljYSI6ICJBQ1RJVklEQURFUyBERSBDT05TVUxUT1JJQSBERSBJTkZPUk1BVElDQSBZIERFIEdFU1RJT04gREUgSU5TVEFMQUNJT05FIiwKICAgICAgICAgICAgImNvZGlnb0FjdGl2aWRhZEVjb25vbWljYSI6IDYyMDIwMCwKICAgICAgICAgICAgImFjdGl2aWRhZFByaW5jaXBhbCI6IGZhbHNlCiAgICAgICAgfSwKICAgICAgICB7CiAgICAgICAgICAgICJnaXJvIjogIlZFTlRBIEFMIFBPUiBNRU5PUiBQT1IgQ09SUkVPLCBQT1IgSU5URVJORVQgWSBWSUEgVEVMRUZPTklDQSIsCiAgICAgICAgICAgICJhY3RpdmlkYWRFY29ub21pY2EiOiAiUFJPQ0VTQU1JRU5UTyBERSBEQVRPUywgSE9TUEVEQUpFIFkgQUNUSVZJREFERVMgQ09ORVhBUyIsCiAgICAgICAgICAgICJjb2RpZ29BY3RpdmlkYWRFY29ub21pY2EiOiA2MzExMDAsCiAgICAgICAgICAgICJhY3RpdmlkYWRQcmluY2lwYWwiOiBmYWxzZQogICAgICAgIH0sCiAgICAgICAgewogICAgICAgICAgICAiZ2lybyI6ICJWRU5UQSBBTCBQT1IgTUVOT1IgUE9SIENPUlJFTywgUE9SIElOVEVSTkVUIFkgVklBIFRFTEVGT05JQ0EiLAogICAgICAgICAgICAiYWN0aXZpZGFkRWNvbm9taWNhIjogIkFETUlOSVNUUkFDSU9OIERFIFRBUkpFVEFTIERFIENSRURJVE8iLAogICAgICAgICAgICAiY29kaWdvQWN0aXZpZGFkRWNvbm9taWNhIjogNjYxOTAyLAogICAgICAgICAgICAiYWN0aXZpZGFkUHJpbmNpcGFsIjogZmFsc2UKICAgICAgICB9LAogICAgICAgIHsKICAgICAgICAgICAgImdpcm8iOiAiVkVOVEEgQUwgUE9SIE1FTk9SIFBPUiBDT1JSRU8sIFBPUiBJTlRFUk5FVCBZIFZJQSBURUxFRk9OSUNBIiwKICAgICAgICAgICAgImFjdGl2aWRhZEVjb25vbWljYSI6ICJFTVBSRVNBUyBERSBBU0VTT1JJQSBZIENPTlNVTFRPUklBIEVOIElOVkVSU0lPTiBGSU5BTkNJRVJBOyBTT0NJRURBREVTIiwKICAgICAgICAgICAgImNvZGlnb0FjdGl2aWRhZEVjb25vbWljYSI6IDY2MTkwMywKICAgICAgICAgICAgImFjdGl2aWRhZFByaW5jaXBhbCI6IGZhbHNlCiAgICAgICAgfSwKICAgICAgICB7CiAgICAgICAgICAgICJnaXJvIjogIlZFTlRBIEFMIFBPUiBNRU5PUiBQT1IgQ09SUkVPLCBQT1IgSU5URVJORVQgWSBWSUEgVEVMRUZPTklDQSIsCiAgICAgICAgICAgICJhY3RpdmlkYWRFY29ub21pY2EiOiAiQUNUSVZJREFERVMgREUgQ0FMTC1DRU5URVIiLAogICAgICAgICAgICAiY29kaWdvQWN0aXZpZGFkRWNvbm9taWNhIjogODIyMDAwLAogICAgICAgICAgICAiYWN0aXZpZGFkUHJpbmNpcGFsIjogZmFsc2UKICAgICAgICB9CiAgICBdCn0=',
                            'url_send' => 'https://dev-api.haulmer.com/',
                            'cdgSIISucur' => '81303347'
                        ]
                    );
                }
            } catch (\Exception $e) {
                logModuleCall('OpenFactura', 'Error in save apikey', $e->getMessage(), '', '', '');
            }
        } else {
            // Verify the API key entered
            try {
                $openfactura_config = Capsule::table('mod_openfactura_config')->where('apikey', '=', $apikey)->get();
                if (!isset($openfactura_config[0])) {
                    // Delete Apikey 
                    Capsule::table('mod_openfactura_config')->delete();
                    // Insert data of apikey
                    $updatedConfig = Capsule::table('mod_openfactura_config')->insert(
                        [
                            'apikey' => $vars['apikey'],
                            'generate_boleta' => false,
                            'is_demo' => false,
                            'allow_factura' => false,
                            'link_logo' => 'URL_LOGO',
                            'show_logo' => false,
                            'url_send' => 'https://devhaulmer.azure-api.net/internal/',
                            'name_doc_base' => 'ORDEN DE COMPRA',
                            'url_doc_base' => $CONFIG['SystemURL']
                        ]
                    );
                }
            } catch (\Exception $e) {
                logModuleCall('OpenFactura', 'Error in save apikey', $e->getMessage(), '', '', '');
            }
        }

        if ($update) {
            // search data in Openfactura
            $header = [
                'apikey: ' . $openfactura_config[0]->apikey,
                'Content-Type: application/json',
            ];

            $url = $openfactura_config[0]->url_send . "v2/dte/organization";
            
            for ($i = 0; $i < 5; $i++) {
                $curl = curl_init();
                curl_setopt($curl, CURLOPT_HTTPHEADER, $header);
                curl_setopt($curl, CURLOPT_URL, $url);

                curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($curl, CURLOPT_FORBID_REUSE, true);
                $response = curl_exec($curl);
                $info = curl_getinfo($curl);
                if (in_array($info['http_code'], [200, 201])) {
                    $i = 10;
                    try {
                        // save data
                        if (isset($openfactura_config[0])) {
                            $response_aux = base64_encode($response);
                            $response_object = json_decode($response);
                            $response = json_decode($response, true);

                            
                            $current_info_contribuyente = json_decode(base64_decode(Capsule::table('mod_openfactura_config')
                                ->where('apikey', $openfactura_config[0]->apikey)->get()[0]
                                ->json_info_contribuyente, true));
                            $updated_info_contribuyente = $response_object;

                            $diff_branch = sizeof($updated_info_contribuyente->sucursales) !==
                                sizeof($current_info_contribuyente->sucursales);
                           
                            $diff_acteco = $current_info_contribuyente->actividades[0]->actividadEconomica !==
                                $updated_info_contribuyente->actividades[0]->actividadEconomica;

                            $diff_glosa = $current_info_contribuyente->glosaDescriptiva !==
                                $updated_info_contribuyente->glosaDescriptiva;

                            $diff_info = $diff_branch || $diff_acteco || $diff_glosa;

                            if (!empty($current_info_contribuyente) && !$diff_info) {
                                logModuleCall('OpenFactura', 'No changes after update', 'apikey: ' . $openfactura_config[0]->apikey . ' URL: ' . $url, $response, '');
                                return '<div id="response-api">201</div>';
                            } else {
                                $active_branche = $response['direccion'];
                                if (!empty($urlParams['active_branch'])) {
                                    $active_branche = $urlParams['active_branch'];
                                }

                                $updatedConfig = Capsule::table('mod_openfactura_config')
                                    ->where('apikey', $openfactura_config[0]->apikey)
                                    ->update(
                                        [
                                            'rut' => $response['rut'],
                                            'razon_social' => $response['razonSocial'],
                                            'glosa_descriptiva' => $response['glosaDescriptiva'],
                                            'sucursales' => base64_encode(json_encode($response['sucursales'])),
                                            'actividades_economicas' => base64_encode(json_encode($response['actividades'])),
                                            'actividad_economica_active' => isset($response['actividades'][0]['actividadEconomica']) ? $response['actividades'][0]['actividadEconomica'] : null,
                                            'sucursal_active' => $active_branche,
                                            'direccion_origen' => $response['direccion'],
                                            'comuna_origen' => $response['comuna'],
                                            'json_info_contribuyente' => $response_aux,
                                            'cdgSIISucur' => $response['cdgSIISucur']
                                        ]
                                    );
                                logModuleCall('OpenFactura', 'Update info ', 'apikey: ' . $openfactura_config[0]->apikey . ' URL: ' . $url, $response, '');
                                return '<div id="response-api">200</div>';
                            }
                        } else {
                            logModuleCall('OpenFactura', 'Error in Update info ', 'apikey: ' . $openfactura_config[0]->apikey . ' URL: ' . $url, $response, '');
                            return '<div id="response-api">400</div>';
                        }
                    } catch (\Exception $e) {
                        logModuleCall('OpenFactura', 'Error in update info', 'apikey: ' . $openfactura_config[0]->apikey . ' URL: ' . $url, $response, '');
                        return '<div id="response-api">400</div>';
                    }
                } else {
                    usleep(50000);
                    logModuleCall('OpenFactura', 'Error in update info', 'apikey: ' . $openfactura_config[0]->apikey . ' URL: ' . $url, $response, '');
                    return '<div id="response-api">400</div>';
                }
                curl_close($curl);
            }
        }

        $openfactura_config = Capsule::table('mod_openfactura_config')->get()[0];
        if (!empty($urlParams['data'])) {
            try {
                $dataPost = json_decode(base64_decode($urlParams['data']), true);
                Capsule::table('mod_openfactura_config')->where('apikey', '=', $openfactura_config->apikey)
                    ->update([
                        'generate_boleta' => $dataPost['automatic39'],
                        'allow_factura' => $dataPost['allow33'],
                        'link_logo' => $dataPost['urlLogo'],
                        'show_logo' => $dataPost['enableLogo'],
                        'sucursal_active' => $dataPost['branch'],
                    ]);
                logModuleCall('OpenFactura', 'Save new data successfully', 'apikey: ' . $openfactura_config->apikey, $dataPost, '');
                return '<div id="response-api">200</div>';
            } catch (\Exception $e) {
                logModuleCall('OpenFactura', 'Error in save new data', $e->getMessage(), '', '', '');
                return '<div id="response-api">400</div>';
            }
        } else {
            if (isset($openfactura_config->generate_boleta)) {
                $smarty->assign("valueAutomatic39", boolval($openfactura_config->generate_boleta));
            }
            if (isset($openfactura_config->allow_factura)) {
                $smarty->assign("valueAllow33", boolval($openfactura_config->allow_factura));
            }
            if (isset($openfactura_config->show_logo)) {
                $smarty->assign("valueEnableLogo", boolval($openfactura_config->show_logo));
            }
            if (isset($openfactura_config->link_logo)) {
                $smarty->assign("urlLogo", $openfactura_config->link_logo);
            }
            // Variable assign rut
            if (isset($openfactura_config->rut)) {
                $rutEmisor = explode('-', $openfactura_config->rut)[0];
                $dvEmisor = explode('-', $openfactura_config->rut)[1];
                $rutEmisorFull = number_format($rutEmisor, 0, "", ".") . '-' . $dvEmisor;
                $smarty->assign('rutEmisor', $rutEmisorFull);
            }
            // Variable assign rznSoc
            if (isset($openfactura_config->razon_social)) {
                $rznSocEmisor = $openfactura_config->razon_social;
                $smarty->assign('rznSoc', $rznSocEmisor);
            }
            // Variable assign glosa
            if (isset($openfactura_config->glosa_descriptiva)) {
                $glosaDesEmisor = $openfactura_config->glosa_descriptiva;
                $smarty->assign('glosa', $glosaDesEmisor);
            }
            // Variable assign sucursales
            if (isset($openfactura_config->json_info_contribuyente)) {
                $infoContribuyente = json_decode(base64_decode($openfactura_config->json_info_contribuyente));
                $sucursalArray = [(object) array(
                    'comuna' => '',
                    'comuna_nombre' => $infoContribuyente->comuna,
                    'cdgSIISucur' => $infoContribuyente->cdgSIISucur,
                    'sucursal' => 'Domicilio',
                    'direccion' => $infoContribuyente->direccion,
                    'ciudad' => $infoContribuyente->direccionRegional,
                    'actividad_nombre' => $infoContribuyente->actividadEconomica,
                    'actividad_economica' => $infoContribuyente->codigoActividadEconomica
                )];
                // Check if branches array have data
                if (isset($infoContribuyente->sucursales) and sizeof($infoContribuyente->sucursales) > 0) {
                    $sucursalesArray = $infoContribuyente->sucursales;
                    foreach ($sucursalesArray as $key => $sucursal) {
                        array_push($sucursalArray, $sucursal);
                    }
                }
            }
            $sucursales_name = array();
            $sucursales_id = array();
            foreach ($sucursalArray as $key => $sucursal) {
                array_push($sucursales_name, $sucursal->direccion . ', ' . $sucursal->comuna_nombre);
                array_push($sucursales_id, $sucursal->cdgSIISucur);
            }
            $smarty->assign('sucursales_value', $sucursales_name);
            $smarty->assign('sucursales_key', $sucursales_id);
            $smarty->assign('sucursales_active', $openfactura_config->sucursal_active);

            // Variable assign acteco
            if (isset($openfactura_config->actividad_economica_active)) {
                $actecto_name = $openfactura_config->actividad_economica_active;
                $smarty->assign('acteco', $actecto_name);
            }

            $smarty->assign('customVariable', $apikey);
            $smarty->assign('configTextField', $configPasswordField);
            $smarty->assign('modulelink', $modulelink);
            $smarty->assign('RootDirectory', $ROOTDIR);

            $smarty->caching = false;
            $smarty->compile_dir = $GLOBALS['templates_compiledir'];
            $smarty->display(ROOTDIR . '/modules/addons/OpenFactura/templates/index.tpl');
            return;
        }
    }

    /**
     * Registration action.
     *
     * @param array $vars Module configuration parameters
     * @param object $smarty Object smarty template
     *
     * @return string
     */
    public function registration($vars, $params)
    {
        require_once dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'function_openfactura.php';
        $adminUsername = openfactura_getAdmin()->username;
        //Get url params
        $smarty = $params[0];
        $urlParams = $params[1];
        // Get common module parameters
        $modulelink = $vars['modulelink'];
        $apikey = $vars['apikey'];
        $demo = $vars['demo'];

        if ($demo) {
            $apikey = '928e15a2d14d4a6292345f04960f4bd3';
        }
        // Parse limit and offset from queryParams
        $offset = NULL;
        $limit = NULL;
        
        if (!empty($urlParams['page'])) {
            $pageParam = explode(",",$urlParams['page']);
            $offset = explode("=", $pageParam[1])[1];
            $limit = explode("=", $pageParam[2])[1];
        }
        // Prevent to pass NULL parameter to SQL
        if (empty($limit)) {
                $limitSQL = 0;
                $offsetSQL = 10;
        } else {
                $limitSQL = $limit;
                $offsetSQL = $offset;
        }

        $view = $urlParams['view'];
        $query = null;

        if ($view != 'cuota'){
            $query = Capsule::table('mod_openfactura_registry');
        }
        else{
            $query = Capsule::table('mod_openfactura_installment_invoices');
        }
        include '/usr/share/apache2/html/configuration.php';
        if (!$ENV_DEV){
            $query->where('apikey', '!=', '928e15a2d14d4a6292345f04960f4bd3');
        }

        $queryAux = $query;
        $totalRows = $queryAux->count();

        if (!empty($urlParams['startDate']) && !empty($urlParams['endDate'])){
            $dateFormat = 'Y-m-d';
            $date1 = \DateTime::createFromFormat($dateFormat, $urlParams['startDate']);
            $date2 = \DateTime::createFromFormat($dateFormat, $urlParams['endDate']);
    
            $validStartDate = $date1 && $date1->format($dateFormat) === $urlParams['startDate'];
            $validEndDate = $date2 && $date2->format($dateFormat) === $urlParams['endDate'];
        
            if ($validStartDate && $validEndDate) {
                $query->where('date', '>=', $urlParams['startDate'])->where('date', '<=', $urlParams['endDate']);
            }
        }
        $queryAux = $query;
        $rangeRows = $queryAux->count();

        if (!empty($urlParams['data'])) {
            $searched = $urlParams['data'];
            $filter = $urlParams['filter']; 
            switch ($filter) {
                case 0:
                    $query->where('invoice_id','LIKE','%'.$searched.'%');
                    break;
                case 1:
                    $query->where('name','LIKE','%'.$searched.'%');
                    break;
                case 2:
                    $query->where('email','LIKE','%'.$searched.'%');
                    break;
            }
        }

        $queryAux = $query;
        $filterRows = $queryAux->count();

        $openfactura_registry = $query->offset($offsetSQL)->limit($limitSQL)->orderBy('date', 'desc')->get();

        $registry = [];
        foreach ($openfactura_registry as $key => $value) {
            array_push($registry, [
                "number" => $value->invoice_id,
                "name" => $value->name,
                "email" => $value->email,
                "date" => date('d-m-Y', strtotime($value->date)),
                "amount" => "$ " . number_format(intval($value->amount), 2),
                "status" => $value->url,
                "status_token" => $value->status,
                "folio" => $value->folio,
                "user_id" => $value->user_id,
                "user_name" => [$value->user_id, $value->name],
                "status_invoice"=>$value->status_invoice,
                "type" => $view != 'cuota' ? null : $value->type,
                "view" => $view
            ]);
        }

        $openfactura_config = Capsule::table('mod_openfactura_config')->get();

        if (!empty($urlParams['page'])) {
            $resultData = array(
                'totalRows' => $totalRows,
                'rangeRows' => $rangeRows,
                'filterRows' => $filterRows,
                'rows' => $registry
            );
            return '<div id="response-api">' . json_encode($resultData) . '</div>';

        } elseif (!empty($urlParams['resendURL']) && boolval($urlParams['resendURL'])) {

            $registry = Capsule::table('mod_openfactura_registry')
                ->where('invoice_id', $urlParams['resendURL'])
                ->get();
            $openfactura_config = Capsule::table('mod_openfactura_config')->get();
            if (isset($registry[0]) and isset($openfactura_config[0]->rut)) {
                $url = $openfactura_config[0]->url_send . 'v2/dte/issue/document';
                $registry_apikey = $registry[0]->apikey;
                $header = [
                    'apikey: ' . $registry_apikey,
                    'Content-Type: application/json',
                    'Idempotency-Key: ' . $registry[0]->idempotency_key
                ];
                // NOTE: Behavior to implement re-send URL Api Call
                $json = json_decode(base64_decode($registry[0]->json_send), true);

                //acteco
                $acteco_json = json_decode(base64_decode($openfactura_config[0]->actividades_economicas, true), true);
                foreach ($acteco_json as $key => $value) {
                    if ($value['actividadEconomica'] == $openfactura_config[0]->actividad_economica_active) {
                        $acteco = $value['codigoActividadEconomica'];
                        break;
                    }
                }
                //sucursal
                $sucursal_json = json_decode(base64_decode($openfactura_config[0]->sucursales, true), true);
                if (!empty($sucursal_json)) {
                    foreach ($sucursal_json as $key => $value) {
                        if ($value['direccion'] == $openfactura_config[0]->sucursal_active) {
                            $sucursal = $value['cdgSIISucur'];
                            break;
                        }
                    }
                } else {
                    $sucursal = $openfactura_config[0]->cdgSIISucur;
                }
                $json['dte']['Encabezado']["Emisor"] = [
                    "RUTEmisor" => $openfactura_config[0]->rut,
                    "RznSocEmisor" => substr($openfactura_config[0]->razon_social, 0, 100),
                    "GiroEmisor" => substr($openfactura_config[0]->glosa_descriptiva, 0, 80),
                    "CdgSIISucur" => $sucursal,
                    "DirOrigen" => substr($openfactura_config[0]->direccion_origen, 0, 60),
                    "CmnaOrigen" => substr($openfactura_config[0]->comuna_origen, 0, 20),
                    "Acteco" => $acteco
                ];
                $invoiceid = $urlParams['resendURL'];

                 $json["customizePage"] = [ 
                    "externalReference" => [ 
                        "hyperlinkText" => $openfactura_config[0]->name_doc_base.' Nº'.$invoiceid ,
                        "hyperlinkURL" => $openfactura_config[0]->url_doc_base.'/viewinvoice.php?id='.$invoiceid
                    ]
                ];

                if($openfactura_config[0]->link_logo != null){
                    $json['customizePage']['urlLogo'] = $openfactura_config[0]->link_logo;
                }
                $json["selfService"]["issueBoleta" ] = (boolean)$openfactura_config[0]->generate_boleta;
                $json["selfService"]["allowFactura" ] = (boolean)$openfactura_config[0]->allow_factura;
                
                logModuleCall('OpenFactura', 'json', 'apikey: ' . $registry_apikey . ' URL: ' . $url, json_encode($json), '');

                for ($i = 0; $i < 5; $i++) {
                    $curl = curl_init();
                    curl_setopt($curl, CURLOPT_HTTPHEADER, $header);
                    curl_setopt($curl, CURLOPT_URL, $url);
                    curl_setopt($curl, CURLOPT_POST, true);
                    curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($json));
                    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($curl, CURLOPT_FORBID_REUSE, true);
                    $response = curl_exec($curl);
                    $info = curl_getinfo($curl);
                    if (in_array($info['http_code'], [200, 201])) {
                        $i = 10;
                        $response2 = json_decode($response, true);
                        try {
                            // Re-send url api implementation
                            $updatedRegistry = Capsule::table('mod_openfactura_registry')
                                ->where('invoice_id', $invoiceid)
                                ->update(
                                    [
                                        'url' => $response2['SELF_SERVICE']['url'],
                                        'status' => 'done'
                                    ]
                                );
                            $command = 'UpdateInvoice';
                            $postData = array(
                                'invoiceid' => $invoiceid,
                                'notes' => 'Obtén tu documento tributario en ' . $response2['SELF_SERVICE']['url']
                            );
                            $results = localAPI($command, $postData, $adminUsername);
                            logModuleCall('openfactura', 'Re-Sent to OF invoice: ' . $invoiceid, json_encode($json, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), $response, $response, $response);
                            return '<div id="response-api">200</div>';
                        } catch (\Exception $e) {

                            logModuleCall('OpenFactura', 'Error in re-send URL SS2', 'apikey: ' . $registry_apikey . ' URL: ' . $url, $response, '');

                            return '<div id="response-api">400</div>';
                        }
                    } else {
                        usleep(50000);
                        logModuleCall('OpenFactura', 'Error in re-send URL SS', 'apikey: ' . $registry_apikey . ' URL: ' . $url, $response, '');
                        return '<div id="response-api">400</div>';
                    }
                    curl_close($curl);
                }
            } else {
                logModuleCall('OpenFactura', 'Error in re-send URL SS', 'apikey: ' . $apikey, '', '');
                return '<div id="response-api">400</div>';
            }
        } elseif (!empty($urlParams['resendEmail']) && boolval($urlParams['resendEmail'])) {

            $registry = Capsule::table('mod_openfactura_registry')
                ->where('invoice_id', $urlParams['resendEmail'])
                ->get();
            if (isset($registry[0])) {
                $header = [
                    'apikey: ' . $registry[0]->apikey
                ];
                $token = explode("/", $registry[0]->url);

                $url = $openfactura_config[0]->url_send . 'v2/dte/selfservice/email/' . end($token);
                
                for ($i = 0; $i < 5; $i++) {
                    $curl = curl_init();
                    curl_setopt($curl, CURLOPT_HTTPHEADER, $header);
                    curl_setopt($curl, CURLOPT_URL, $url);
                    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($curl, CURLOPT_FORBID_REUSE, true);
                    $response = curl_exec($curl);
                    $info = curl_getinfo($curl);
                    if (in_array($info['http_code'], [200, 201])) {
                        $i = 10;
                        logModuleCall('OpenFactura', 're-send URL mail', 'apikey: ' . $registry[0]->apikey . ' URL: ' . $url . ' token:' . end($token), $response, '');
                        return '<div id="response-api">200</div>';
                    } else {
                        usleep(50000);
                        logModuleCall('OpenFactura', 'Error in re-send URL mail', 'apikey: ' . $registry[0]->apikey . ' URL: ' . $url . ' token:' . end($token), $response, '');
                        return '<div id="response-api">400</div>';
                    }
                    curl_close($curl);
                }
            }
        } elseif (!empty($urlParams['deleteToken']) && boolval($urlParams['deleteToken'])) {

            $registry = Capsule::table('mod_openfactura_registry')->where('invoice_id', $urlParams['deleteToken'])->get();
            
            if (isset($registry[0])) {

                $registryId = $registry[0]->id;
                $token      = explode("/", $registry[0]->url);
                $url        = $openfactura_config[0]->url_send . 'v2/dte/selfservice/canceltoken/' . end($token);
                $header     = ['apikey:'.$registry[0]->apikey];

                for ($i = 0; $i < 5; $i++) {

                    $curl = curl_init();

                    curl_setopt($curl, CURLOPT_HTTPHEADER, $header);
                    curl_setopt($curl, CURLOPT_URL, $url);
                    curl_setopt($curl, CURLOPT_POST, true);
                    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($curl, CURLOPT_FORBID_REUSE, true);

                    $response = curl_exec($curl);
                    $info     = curl_getinfo($curl);
                    $data     = json_decode($response,true);

                    if (in_array($info['http_code'], [200, 201])) {
                        $i = 10;
                        // Update the mod_openfactura_registry table with the new invoice status
                        $status  = $data['response'];

                        if($status == "Token Anulado"){
                            $pdo = Capsule::connection()->getPdo();
                            $pdo->beginTransaction();
    
                            $sqlItem   = "UPDATE mod_openfactura_registry SET status = 'delete', datecheck = NOW() WHERE id = ".$registryId;
                            $statement = $pdo->prepare($sqlItem);
                            
                            $statement->execute();
                            $pdo->commit();
    
                            logModuleCall('openfactura', 'delete invoice status: '.$status, json_encode( $json, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ), $response , $response, $response);
    
                        }

                        return '<div id="response-api">200</div>';
                    } else if(in_array($info['http_code'], [400, 401])){

                        $aux    = '<div id="response-api">400</div>';
                        $code   = $data['error']['code'];

                        if($code == "OF-10"){
                            $pdo = Capsule::connection()->getPdo();
                            $pdo->beginTransaction();
    
                            $sqlItem   = "UPDATE mod_openfactura_registry SET status = 'delete', datecheck = NOW() WHERE id = ".$registryId;
                            $statement = $pdo->prepare($sqlItem);
                            
                            $statement->execute();
                            $pdo->commit();
    
                            $aux = '<div id="response-api">200</div>';

                        }

                        return $aux;
                    
                    } else {
                        usleep(50000);
                        return '<div id="response-api">400</div>';
                    }
                    curl_close($curl);
                }
            }
        } elseif (!empty($urlParams['updateState']) && boolval($urlParams['updateState'])) {

            $table = "";
            $registry = null;
            if ($view != 'cuota'){
                $table = "mod_openfactura_registry";
                $registry = Capsule::table($table)->where('invoice_id', $urlParams['updateState'])->get();
            }
            else{
                $table = "mod_openfactura_installment_invoices";
                $registry = Capsule::table($table)->where('invoice_id', $urlParams['updateState'])->where('type', 'supplies_document')->get();
            }
            
            if (isset($registry[0])) {

                $registryId = $registry[0]->id;
                $token      = explode("/", $registry[0]->url);
                $url        = $openfactura_config[0]->url_send . 'v2/dte/selfservice/stateinvoice/' . end($token);
                $header     = ['apikey:'.$registry[0]->apikey];
                for ($i = 0; $i < 5; $i++) {

                    $curl = curl_init();

                    curl_setopt($curl, CURLOPT_HTTPHEADER, $header);
                    curl_setopt($curl, CURLOPT_URL, $url);
                    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($curl, CURLOPT_FORBID_REUSE, true);

                    $response = curl_exec($curl);
                    $info     = curl_getinfo($curl);

                    if (in_array($info['http_code'], [200, 201])) {
                        $i = 10;
                        // Update the mod_openfactura_registry table with the new invoice status
                        $data    = json_decode($response,true);
                        $status  = $data['response'];
                        $details = $data['details'];

                        foreach ($details as $key => $folio) {
                            if(!empty($folio)){
                                $dataFolio = $dataFolio."- Folio ".$key.": ".$folio["folio"]."\r\n";
                            }
                        }

                        $pdo = Capsule::connection()->getPdo();
                        $pdo->beginTransaction();

                        $sqlItem   = "UPDATE ".$table." SET status_invoice = '".$status."', folio = '".$dataFolio."', datecheck = NOW() WHERE id = ".$registryId;
                        $statement = $pdo->prepare($sqlItem);
                        
                        $statement->execute();
                        $pdo->commit();

                        logModuleCall('openfactura', 'Status pay: '.$status, json_encode( $json, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ), $response , $response, $response);

                        return '<div id="response-api">200</div>';
                    } else {
                        usleep(50000);
                        return '<div id="response-api">400</div>';
                    }
                    curl_close($curl);
                }
            }
        } else {
            $datas = array();
            foreach ($registry as $key => $value) {
                $data = json_decode($value, true);
                array_push($datas, $data);
            }
            $smarty->assign('registerDatas', $datas);
            $smarty->assign('customVariable', $configTextField);
            $smarty->assign('configTextField', $configPasswordField);
            $smarty->assign('modulelink', $modulelink);
            $smarty->assign('RootDirectory', $ROOTDIR);
            $smarty->assign('enableEmision', false);


            $smarty->caching = false;
            $smarty->compile_dir = $GLOBALS['templates_compiledir'];
            // Verifica si se ha enviado el parámetro 'view' para determinar qué plantilla mostrar
            $view = isset($_GET['view']) ? $_GET['view'] : 'default';

            if ($view === 'cuota') {
                // Muestra la plantilla de cuotas
                $smarty->display(ROOTDIR . '/modules/addons/OpenFactura/templates/registration-cuota.tpl');
            } else {
                // Muestra la plantilla por defecto
                $smarty->display(ROOTDIR . '/modules/addons/OpenFactura/templates/registration.tpl');
            }
            return;
        }
    }

    /**
     * Registration action.
     *
     * @param array $vars Module configuration parameters
     * @param object $smarty Object smarty template
     *
     * @return string
     */
    public function search($vars, $smarty)
    {
        // Get module configuration parameters
        $modulelink = $vars['modulelink']; 
        $configTextField = $vars['apikey'];
        $configPasswordField = $vars['demo'];

        $smarty->assign('customVariable', $configTextField);
        $smarty->assign('configTextField', $configPasswordField);
        $smarty->assign('modulelink', $modulelink);
        $smarty->assign('RootDirectory', $ROOTDIR);

        $smarty->caching = false;
        $smarty->compile_dir = $GLOBALS['templates_compiledir'];
        $smarty->display(ROOTDIR . '/modules/addons/OpenFactura/templates/registration.tpl');
        return;
    }

    
    /**
     * Function that allows you to create an invoice manually.
     *
     * @param array $vars Module configuration parameters
     * @param object $smarty Object smarty template
     *
     * @return string
     */
    public function createManualInvoice($vars, $params)
    {
        $invoiceid = $params[1]['invoiceid'];

        if (!empty($invoiceid)) {

            // Query for the existence of the invoice in the whmcs table
            $invoicewhmcs = Capsule::table('tblinvoices')->where('id', '=', $invoiceid)->get();
            if (isset($invoicewhmcs[0])) {
                // Query for the existence of the invoice in Openfactura table
                $invoiceof = Capsule::table('mod_openfactura_registry')->where('invoice_id', '=', $invoiceid)->get();
                if (isset($invoiceof[0])) {
                    // Invoice exists on both systems
                    logModuleCall('openfactura', 'El invoice que desea agregar ya existe: ' . $invoiceid, '', '', '', '');
                    return '<div id="response-api">4000</div>';
                } else {
                    $client = localAPI('GetClientsDetails', array('clientid' =>  $invoicewhmcs[0]->userid), 'apiuser');
                    // The invoice is added to the Openfactura addon system
                    include '/usr/share/apache2/html/configuration.php';
                    require_once dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'function_openfactura.php';
                    $adminUsername = openfactura_getAdmin()->username;
                    $invoiceid = $invoicewhmcs[0]->id;
                    // Search the invoice
                    $result_invoice = localAPI('getinvoice', array('invoiceid' => $invoiceid), $adminUsername);
                    $client = localAPI('GetClientsDetails', array('clientid' => $result_invoice['userid']), $adminUsername);

                    if (RulesChecker::ok($result_invoice['total'], $result_invoice['tax'], $client['currency_code'], $client['countrycode'], $result_invoice['status'])) {
                        if (InstallmentPaymentUtils::isInstallmentPaymentInvoice($invoiceid) && !ResellerUtils::isReseller($client['id'])) {
                            logModuleCall('openfactura', 'El invoice que desea agregar tiene items en cuotas: ' . $invoiceid, '', '', '', '');
                            return '<div id="response-api">4007</div>';
                        }
                        $config = OpenFacturaConfig::get();
                        if (isset($config)) {
                            $dteService = new DTEService($config->url_send, $config->apikey);
                            $jsonBuilder = new JsonBuilder();
                            $documentCreator = new DocumentCreator($dteService, $jsonBuilder, $config, $client, $result_invoice);
                            $documentCreator->run();
                        }
                    } else {
                        if($result_invoice['status']!='Paid'){
                            logModuleCall('openfactura', 'El invoice que desea agregar no está pagada: ' . $invoiceid, '', '', '', '');
                            return '<div id="response-api">4006</div>';
                        }
                        if($result_invoice['total'] <= 10){
                            logModuleCall('openfactura', 'El invoice que desea agregar ya existe: ' . $invoiceid, '', '', '', '');
                            return '<div id="response-api">4001</div>';
                        } 
                        if($client['currency_code'] != 'CLP'){
                            logModuleCall('openfactura', 'El invoice que desea agregar no está en pesos chilenos: ' . $invoiceid, '', '', '', '');
                            return '<div id="response-api">4002</div>';
                        }
                        if($client['countrycode'] != 'CL'){
                            logModuleCall('openfactura', 'El invoice que desea comprar debe pertenecer a Chile: ' . $invoiceid, '', '', '', '');
                            return '<div id="response-api">4003</div>';
                        } 
                        if($result_invoice['tax'] <= 0){
                            logModuleCall('openfactura', 'El invoice que desea agregar debe tener un monto mayor a 0: ' . $invoiceid, '', '', '', '');
                            return '<div id="response-api">4004</div>';
                        }
                    }
                }
            } else {
                logModuleCall('openfactura', 'El invoice que desea agregar no se encuentra en WHMCS: ' . $invoiceid, '', '', '', '');
                return '<div id="response-api">4005</div>';
            }
        }
        logModuleCall('openfactura', 'Invoice agregada correctamente:' . $invoiceid, '', '', '', '');
        return '<div id="response-api">200</div>';
    }


    /**
     * Function that allows creating a csv file
     *
     * @param array $vars,$params 
     * @return file csv
     */
    public function exportCSV($vars, $params)
    {
        include '/usr/share/apache2/html/configuration.php';
        \Illuminate\Database\Capsule\Manager::connection()->disableQueryLog();

        $start = $params[1]['start'];
        $end = $params[1]['end'];
        $view = $params[1]['view'];
        if ($view != "cuota") {
            $filename = "data_invoice_" . date("Y-m-d") . ".csv";
            header("Content-Type: application/force-download");
            header("Content-Disposition: attachment;filename={$filename}");
            header("Cache-Control: max-age=0, no-cache, must-revalidate, proxy-revalidate");

            $df = fopen('php://output', 'w');
            fputcsv($df, [
                "ID",
                "Nombre",
                "Email",
                "Fecha",
                "Monto",
                "Estado",
                "Folio",
                "Link de enlace"
            ]);

            $openfactura_registry = Capsule::table('mod_openfactura_registry')
                ->where('date', '>=', $start)
                ->where('date', '<=', $end);

            if (! $ENV_DEV) {
                $openfactura_registry->where('apikey', '!=', '928e15a2d14d4a6292345f04960f4bd3');
            }

            $openfactura_registry
                ->orderBy('invoice_id')
                ->chunkById(500, function ($rows) use ($df) {
                    foreach ($rows as $row) {
                        fputcsv($df, [
                            $row->invoice_id,
                            $row->name,
                            $row->email,
                            date('d-m-Y', strtotime($row->date)),
                            '$ ' . number_format(intval($row->amount), 2),
                            $row->status_invoice,
                            trim(str_replace(["\r", "\n"], ' ', $row->folio)),
                            $row->url,
                        ]);
                    }
                    if (ob_get_level()) {
                        ob_flush();
                        flush();
                    }
                });

            fclose($df);
            exit;
        } else {
            $filename = "data_installments_" . date("Y-m-d") . ".csv";
            header("Expires: Tue, 03 Jul 2001 06:00:00 GMT");
            header("Cache-Control: max-age=0, no-cache, must-revalidate, proxy-revalidate");
            header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT");
            header("Content-Type: application/force-download");
            header("Content-Disposition: attachment;filename={$filename}");
            header("Content-Transfer-Encoding: binary");

            $df = fopen('php://output', 'w');
            fputcsv($df, [
                "ID",
                "Producto",
                "Nombre",
                "Email",
                "Fecha",
                "Monto",
                "Estado",
                "Folio",
                "Link de enlace",
                "Tipo documento"
            ]);

            $openfactura_installment_invoices = Capsule::table('mod_openfactura_installment_invoices')
                ->where('date', '>=', $start)
                ->where('date', '<=', $end);

            if (! $ENV_DEV) {
                $openfactura_installment_invoices->where('apikey', '!=', '928e15a2d14d4a6292345f04960f4bd3');
            }

            $openfactura_installment_invoices
                ->orderBy('invoice_id')
                ->chunkById(500, function ($rows) use ($df) {
                    foreach ($rows as $row) {
                        fputcsv($df, [
                            $row->invoice_id,
                            $row->service_id,
                            $row->name,
                            $row->email,
                            date('d-m-Y', strtotime($row->date)),
                            '$ ' . number_format(intval($row->amount), 2),
                            $row->status_invoice,
                            trim(str_replace(["\r", "\n"], ' ', $row->folio)),
                            $row->url,
                            $row->type,
                        ]);
                    }
                    if (ob_get_level()) {
                        ob_flush();
                        flush();
                    }
                });

            fclose($df);
            exit;
        }
    }
}

