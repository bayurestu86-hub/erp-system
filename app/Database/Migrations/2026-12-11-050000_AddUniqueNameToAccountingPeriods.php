<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUniqueNameToAccountingPeriods extends Migration
{
    public function up()
    {
        $this->forge->addUniqueKey('name', 'uq_accounting_periods_name');
        $this->forge->processIndexes('accounting_periods');
    }

    public function down()
    {
        $this->forge->dropKey('accounting_periods', 'uq_accounting_periods_name');
    }
}
