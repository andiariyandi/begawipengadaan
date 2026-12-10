<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class SyncRegulationCheckConstraints extends Migration
{
    public function up()
    {
        if (strtolower((string) $this->db->DBDriver) !== 'mysqli') {
            return;
        }

        // MariaDB menolak sintaks MySQL `DROP CHECK`; gunakan `DROP CONSTRAINT`
        // yang juga valid di MySQL 8.0.16+ (kompatibel lintas MySQL/MariaDB).
        // 1. Sinkronkan regulations_legal_status_chk agar mendukung seluruh status hukum & administratif
        if ($this->checkExists('regulations', 'regulations_legal_status_chk')) {
            $this->db->query('ALTER TABLE `regulations` DROP CONSTRAINT `regulations_legal_status_chk`');
        }
        $this->db->query(
            "ALTER TABLE `regulations` ADD CONSTRAINT `regulations_legal_status_chk` CHECK (`legal_status` IN ("
            . "'active','amended','revoked','replaced','not_applicable','not_yet_effective',"
            . "'expired','historical','under_review','superseded','inactive'"
            . "))"
        );

        // 2. Sinkronkan regulation_relations_type_chk agar mendukung seluruh 16+ tipe relasi silsilah hukum
        if ($this->checkExists('regulation_relations', 'regulation_relations_type_chk')) {
            $this->db->query('ALTER TABLE `regulation_relations` DROP CONSTRAINT `regulation_relations_type_chk`');
        }
        $this->db->query(
            "ALTER TABLE `regulation_relations` ADD CONSTRAINT `regulation_relations_type_chk` CHECK (`relation_type` IN ("
            . "'amends','amended_by','revokes','revoked_by','replaces','replaced_by','superseded_by',"
            . "'implements','implemented_by','legal_basis_for','based_on','technical_guide_for','guided_by',"
            . "'transitional_of','has_transitional','references','referenced_by','supplements','supplemented_by'"
            . "))"
        );
    }

    public function down()
    {
        if (strtolower((string) $this->db->DBDriver) !== 'mysqli') {
            return;
        }

        // Kembalikan ke daftar dasar hanya bila baris existing kompatibel
        $invalidLegal = (int) $this->db->table('regulations')
            ->whereNotIn('legal_status', ['active', 'amended', 'revoked', 'expired'])
            ->countAllResults();
        if ($invalidLegal === 0 && $this->checkExists('regulations', 'regulations_legal_status_chk')) {
            $this->db->query('ALTER TABLE `regulations` DROP CONSTRAINT `regulations_legal_status_chk`');
            $this->db->query(
                "ALTER TABLE `regulations` ADD CONSTRAINT `regulations_legal_status_chk` CHECK (`legal_status` IN ('active','amended','revoked','expired'))"
            );
        }

        $invalidRel = (int) $this->db->table('regulation_relations')
            ->whereNotIn('relation_type', ['amends', 'amended_by', 'revokes', 'revoked_by', 'replaces', 'replaced_by', 'implements', 'implemented_by', 'references', 'referenced_by'])
            ->countAllResults();
        if ($invalidRel === 0 && $this->checkExists('regulation_relations', 'regulation_relations_type_chk')) {
            $this->db->query('ALTER TABLE `regulation_relations` DROP CONSTRAINT `regulation_relations_type_chk`');
            $this->db->query(
                "ALTER TABLE `regulation_relations` ADD CONSTRAINT `regulation_relations_type_chk` CHECK (`relation_type` IN ('amends','amended_by','revokes','revoked_by','replaces','replaced_by','implements','implemented_by','references','referenced_by'))"
            );
        }
    }

    private function checkExists(string $table, string $constraintName): bool
    {
        $row = $this->db->query(
            "SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = 'CHECK'",
            [$table, $constraintName]
        )->getRowArray();

        return ! empty($row);
    }
}
