<?php

namespace WHMCS\Database {
    class Capsule
    {
        public static $schema;

        public static function schema()
        {
            return self::$schema;
        }
    }
}

namespace {
    define('WHMCS', true);
    require_once __DIR__ . '/../OpenFactura/OpenFactura.php';

    class UpgradeSchema
    {
        private $columns;
        public $tableCalls = 0;

        public function __construct($columns)
        {
            $this->columns = $columns;
        }

        public function hasColumn($table, $column)
        {
            return isset($this->columns[$table][$column]);
        }

        public function table($table, $callback)
        {
            $this->tableCalls++;
            $callback(new UpgradeBlueprint($this, $table));
        }

        public function addColumn($table, $column)
        {
            $this->columns[$table][$column] = true;
        }
    }

    class UpgradeBlueprint
    {
        private $schema;
        private $table;

        public function __construct($schema, $table)
        {
            $this->schema = $schema;
            $this->table = $table;
        }

        public function text($column)
        {
            if ($this->schema->hasColumn($this->table, $column)) {
                throw new RuntimeException('Column already exists: ' . $column);
            }
            $this->schema->addColumn($this->table, $column);
        }
    }

    function expect($condition, $message)
    {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    $existingSchema = new UpgradeSchema([
        'mod_openfactura_registry' => ['status_invoice' => true],
    ]);
    \WHMCS\Database\Capsule::$schema = $existingSchema;
    OpenFactura_upgrade(['version' => '1.0']);
    expect($existingSchema->tableCalls === 0, 'Existing column should not be added again');

    $missingSchema = new UpgradeSchema([]);
    \WHMCS\Database\Capsule::$schema = $missingSchema;
    OpenFactura_upgrade(['version' => '1.0']);
    expect($missingSchema->tableCalls === 1, 'Missing column should be added');
    expect(
        $missingSchema->hasColumn('mod_openfactura_registry', 'status_invoice'),
        'Upgrade should add status_invoice when it is missing'
    );

    echo "Upgrade migration idempotency tests passed.\n";
}