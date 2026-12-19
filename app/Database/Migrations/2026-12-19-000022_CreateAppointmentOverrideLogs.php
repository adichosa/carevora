<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAppointmentOverrideLogs extends Migration
{
    public function up()
    {
        $indexes = $this->db->getIndexData('appointments');
        $hasTenantIdKey = false;
        foreach ($indexes as $index) {
            if (in_array($index->type, ['UNIQUE', 'PRIMARY'], true) && $index->fields === ['tenant_id', 'id']) {
                $hasTenantIdKey = true;
                break;
            }
        }
        if (! $hasTenantIdKey) {
            $this->forge->addUniqueKey(['tenant_id', 'id'], 'uq_appointments_tenant_id');
            $this->forge->processIndexes('appointments');
        }

        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'unsigned' => true],
            'appointment_id' => ['type' => 'INT', 'unsigned' => true],
            'restriction_type' => ['type' => 'VARCHAR', 'constraint' => 40],
            'restriction_details' => ['type' => 'TEXT'],
            'override_reason' => ['type' => 'TEXT'],
            'overridden_by' => ['type' => 'INT', 'unsigned' => true],
            'overridden_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tenant_id', 'appointment_id', 'overridden_at'], false, false, 'idx_appointment_override_logs');
        $this->forge->addForeignKey(
            ['tenant_id', 'appointment_id'], 'appointments', ['tenant_id', 'id'],
            'CASCADE', 'RESTRICT', 'fk_appointment_override_logs_appointment'
        );
        $this->forge->createTable('appointment_override_logs', true);
    }

    public function down()
    {
        $this->forge->dropTable('appointment_override_logs', true);
    }
}
