<?php

namespace Database\Seeders;

use App\Models\Member;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MemberSeeder extends Seeder
{
    public function run(bool $resetPasswords = false): void
    {
        foreach ([['jela', 'Angela Meifanny', 'SEED_PASSWORD_JELA'], ['lene', 'Earlene Jovanka Telambanua', 'SEED_PASSWORD_LENE'], ['willi', 'William Wenstein', 'SEED_PASSWORD_WILLI']] as [$nickname,$name,$env]) {
            $password = env($env);
            $member = Member::firstOrNew(['nickname' => $nickname]);
            $member->full_name = $name;
            if (($resetPasswords || ! $member->exists) && $password) {
                $member->password = Hash::make($password);
            }$member->save();
        }
    }
}
