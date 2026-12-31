<?php

namespace Database\Seeders;

use App\Models\Member;
use Illuminate\Database\Seeder;

class ChoirMembersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $members = [
            ['membership_no' => 'SFYC-10001', 'first_name' => 'Jackline', 'last_name' => 'Osei', 'phone' => '0540435533'],
            ['membership_no' => 'SFYC-10002', 'first_name' => 'Cornelia', 'last_name' => 'Mensah', 'phone' => '0244262618'],
            ['membership_no' => 'SFYC-10003', 'first_name' => 'Justina Wilson', 'last_name' => 'Sey', 'phone' => '0575501277'],
            ['membership_no' => 'SFYC-10004', 'first_name' => 'Majorie', 'last_name' => 'Nortey', 'phone' => '0203647541'],
            ['membership_no' => 'SFYC-10005', 'first_name' => 'Ann-Marie', 'last_name' => 'Annan', 'phone' => '0263173952'],
            ['membership_no' => 'SFYC-10006', 'first_name' => 'Ernestina', 'last_name' => 'Sesenyo', 'phone' => '0267404190'],
            ['membership_no' => 'SFYC-10007', 'first_name' => 'Kekeli', 'last_name' => 'Ahiable', 'phone' => '0271716300'],
            ['membership_no' => 'SFYC-10008', 'first_name' => 'Bridget Kafui', 'last_name' => 'Avinu', 'phone' => '0240323532'],
            ['membership_no' => 'SFYC-10009', 'first_name' => 'Paulina', 'last_name' => 'Yelbuori', 'phone' => '0246725369'],
            ['membership_no' => 'SFYC-10010', 'first_name' => 'Rose', 'last_name' => 'Ahiatrogah', 'phone' => '0275224711'],
            ['membership_no' => 'SFYC-10011', 'first_name' => 'Rita', 'last_name' => 'Agbo', 'phone' => '0249938590'],
            ['membership_no' => 'SFYC-10012', 'first_name' => 'Hagar', 'last_name' => 'Amankwah', 'phone' => '0246473211'],
            ['membership_no' => 'SFYC-10013', 'first_name' => 'Christine', 'last_name' => 'Ofori-Adusei', 'phone' => '0279847760'],
            ['membership_no' => 'SFYC-10014', 'first_name' => 'Freda Agatha', 'last_name' => 'Bentil', 'phone' => '0241145376'],
            ['membership_no' => 'SFYC-10015', 'first_name' => 'Theresa', 'last_name' => 'Bartey', 'phone' => '0595472308'],
            ['membership_no' => 'SFYC-10016', 'first_name' => 'Antoinette', 'last_name' => 'Acquah', 'phone' => '0249390257'],
            ['membership_no' => 'SFYC-10017', 'first_name' => 'Paulina', 'last_name' => 'Essel', 'phone' => '0263719172'],
            ['membership_no' => 'SFYC-10018', 'first_name' => 'Emelda', 'last_name' => 'Dzeny', 'phone' => '0207864212'],
            ['membership_no' => 'SFYC-10019', 'first_name' => 'Louisa', 'last_name' => 'Buckman', 'phone' => '0242116271'],
            ['membership_no' => 'SFYC-10020', 'first_name' => 'Albertina', 'last_name' => 'Yamoah', 'phone' => '0244978702'],
            ['membership_no' => 'SFYC-10021', 'first_name' => 'Vera', 'last_name' => 'Ewudzi', 'phone' => '0548241181'],
            ['membership_no' => 'SFYC-10022', 'first_name' => 'Lois Kakraba', 'last_name' => 'Ofori', 'phone' => '0275133974'],
            ['membership_no' => 'SFYC-10023', 'first_name' => 'Benjamin', 'last_name' => 'Sarpong', 'phone' => '0277588781'],
            ['membership_no' => 'SFYC-10024', 'first_name' => 'Francis', 'last_name' => 'Mensah', 'phone' => '0547208664'],
            ['membership_no' => 'SFYC-10025', 'first_name' => 'Angela', 'last_name' => 'Adjei', 'phone' => '0543878465'],
            ['membership_no' => 'SFYC-10026', 'first_name' => 'Rita', 'last_name' => 'Quansah', 'phone' => '0554238644'],
            ['membership_no' => 'SFYC-10027', 'first_name' => 'Cyril Kofi', 'last_name' => 'Daddieh', 'phone' => '0248484796'],
            ['membership_no' => 'SFYC-10028', 'first_name' => 'Frederick Jude', 'last_name' => 'Mwinwule', 'phone' => '0207827947'],
            ['membership_no' => 'SFYC-10029', 'first_name' => 'Valentina', 'last_name' => 'Agbekpornu', 'phone' => '0274922998'],
            ['membership_no' => 'SFYC-10030', 'first_name' => 'Cynthia', 'last_name' => 'Denteh', 'phone' => '0247538222'],
            ['membership_no' => 'SFYC-10031', 'first_name' => 'Ernest', 'last_name' => 'Boateng', 'phone' => '0247867355'],
            ['membership_no' => 'SFYC-10032', 'first_name' => 'Getrude Sedem', 'last_name' => 'Amuti', 'phone' => '0531373235'],
            ['membership_no' => 'SFYC-10033', 'first_name' => 'Samuel', 'last_name' => 'Amuti', 'phone' => '0547859980'],
            ['membership_no' => 'SFYC-10034', 'first_name' => 'Maud', 'last_name' => 'Alagloh', 'phone' => '0541329776'],
        ];

        $dateJoined = now()->toDateString();

        foreach ($members as $member) {
            Member::query()->updateOrCreate(
                ['membership_no' => $member['membership_no']],
                [
                    'first_name' => $member['first_name'],
                    'last_name' => $member['last_name'],
                    'phone' => $member['phone'],
                    'date_joined' => $dateJoined,
                    'status' => 'active',
                ],
            );
        }
    }
}
