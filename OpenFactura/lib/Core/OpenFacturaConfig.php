<?php

namespace WHMCS\Module\Addon\OpenFactura\Core;

use WHMCS\Database\Capsule;

class OpenFacturaConfig {

    /**
     * Gets the active economic activity code.
     * @param object $config Object containing the configuration.
     * @return string|null Economic activity code or null if not found.
     */
    private function getActeco($config) {
        $acteco = null;
        $actecoJson = json_decode(base64_decode($config->actividades_economicas, true), true);
        foreach ($actecoJson as $key => $value) {
            if($value['actividadEconomica'] == $config->actividad_economica_active) {
                $acteco = $value['codigoActividadEconomica'];
                break;
            }
        }
        return $acteco;
    }

    /**
     * Gets the active branch code.
     * @param object $config Object containing the configuration.
     * @return string|null Branch code or null if not found.
     */
    private function getSucursal($config) {
        $sucursal = null;
        $sucursalJson = json_decode(base64_decode($config->sucursales, true), true);
        if (!empty($sucursalJson)) {
            foreach ($sucursalJson as $key => $value) {
                if($value['direccion'] == $config->sucursal_active) {
                    $sucursal = $value['cdgSIISucur'];
                    break;
                }
            }
        } else {
            $sucursal = $config->cdgSIISucur;
        }
        return $sucursal;
    }

    /**
     * Gets the complete configuration.
     * @return object|null Complete configuration object or null if not found.
     */
    public function get() {
        $config = Capsule::table('mod_openfactura_config')->first();
        if ($config) {
            $config->acteco = self::getActeco($config);
            $config->sucursal = self::getSucursal($config);
            return $config;
        }
        return null;
    }

}
