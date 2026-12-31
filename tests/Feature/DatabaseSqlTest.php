<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** database/pulih_v2.sql harus tetap sinkron dengan migrasi. */
class DatabaseSqlTest extends TestCase
{
    use RefreshDatabase;

    public static function tabelInti(): array
    {
        return [
            'admins' => ['admins'],
            'patients' => ['patients'],
            'patient_accounts' => ['patient_accounts'],
            'control_schedules' => ['control_schedules'],
            'email_reminders' => ['email_reminders'],
        ];
    }

    #[DataProvider('tabelInti')]
    public function test_kolom_sql_sama_dengan_migrasi_dan_ada_data_awal(string $table): void
    {
        $sql = file_get_contents(database_path('pulih_v2.sql'));

        $this->assertSame(1, preg_match("/CREATE TABLE `{$table}` \\((.*?)\\n\\) ENGINE/s", $sql, $definition), "Tabel {$table} tidak ada di SQL.");

        preg_match_all('/^\s*`(\w+)`/m', $definition[1], $columns);

        $this->assertEqualsCanonicalizing(Schema::getColumnListing($table), $columns[1]);
        $this->assertStringContainsString("INSERT INTO `{$table}`", $sql);
    }

    /** Tabel ini mulai kosong, jadi hanya kolomnya yang diperiksa. */
    public function test_tabel_permintaan_jadwal_ada_di_sql(): void
    {
        $sql = file_get_contents(database_path('pulih_v2.sql'));

        $this->assertSame(1, preg_match('/CREATE TABLE `schedule_change_requests` \((.*?)\n\) ENGINE/s', $sql, $definition));
        preg_match_all('/^\s*`(\w+)`/m', $definition[1], $columns);

        $this->assertEqualsCanonicalizing(Schema::getColumnListing('schedule_change_requests'), $columns[1]);
    }
}
