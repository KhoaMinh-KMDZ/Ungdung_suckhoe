<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const DEMO_ACCOUNTS = [
        1 => 'admin',
        2 => 'coach1',
        3 => 'coach2',
        4 => 'an',
        5 => 'binh',
        6 => 'chi',
    ];

    public function up(): void
    {
        $this->renameDemoEmails('@healthapp.test', '@gmail.com');
    }

    public function down(): void
    {
        $this->renameDemoEmails('@gmail.com', '@healthapp.test');
    }

    private function renameDemoEmails(string $from, string $to): void
    {
        DB::transaction(function () use ($from, $to): void {
            foreach (self::DEMO_ACCOUNTS as $id => $localPart) {
                DB::table('users')->where('id', $id)->where('email', $localPart.$from)
                    ->update(['email' => $localPart.$to]);
            }
        });
    }
};
