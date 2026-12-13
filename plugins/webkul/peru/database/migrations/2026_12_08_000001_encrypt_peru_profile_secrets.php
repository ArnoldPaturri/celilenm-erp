<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            foreach (DB::table('peru_company_profiles')->lockForUpdate()->get() as $profile) {
                $changes = [];
                foreach (['certificate_password', 'ose_password'] as $field) {
                    if ($profile->{$field} === null) {
                        continue;
                    }

                    try {
                        Crypt::decryptString($profile->{$field});
                    } catch (DecryptException) {
                        $changes[$field] = Crypt::encryptString($profile->{$field});
                    }
                }

                if ($changes) {
                    DB::table('peru_company_profiles')->where('id', $profile->id)->update($changes);
                }
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            foreach (DB::table('peru_company_profiles')->lockForUpdate()->get() as $profile) {
                $changes = [];
                foreach (['certificate_password', 'ose_password'] as $field) {
                    if ($profile->{$field} !== null) {
                        $changes[$field] = Crypt::decryptString($profile->{$field});
                    }
                }

                if ($changes) {
                    DB::table('peru_company_profiles')->where('id', $profile->id)->update($changes);
                }
            }
        });
    }
};
