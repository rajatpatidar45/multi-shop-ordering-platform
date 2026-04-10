<?php

namespace Database\Seeders;

use App\Models\User;
use App\Utils\Constants;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(JumboGiftBasketSeeder::class);
        $this->call(ShopMailTemplateSeeder::class);
        $this->call(OrderSeeder::class);
        $this->call(ValidationMessageSeeder::class);

        $users = [
            [
                'name' => 'Admin',
                'email' => 'mayank@pixelstudio.be',
                'role'=> Constants::USER_TYPE_SUPER_ADMIN,
                'password' => bcrypt('Mayank@mvp!')
            ],
            [
                'name' => 'Admin',
                'email' => 'jayant@pixelstudio.be',
                'role'=> Constants::USER_TYPE_SUPER_ADMIN,
                'password' => bcrypt('9atB?0qXH=7x')
            ],
            [
                'name' => 'Admin',
                'email' => 'michael@pixelstudio.be',
                'role'=> Constants::USER_TYPE_SUPER_ADMIN,
                'password' => bcrypt('6e$A9Y0OlNHc')
            ],
          
            [
                'name' => 'Admin',
                'email' => 'gwen@pixelstudio.be',
                'role'=> Constants::USER_TYPE_SUPER_ADMIN,
                'password' => bcrypt('lAN86y1r7E!&')
            ],

            [
                'name' => 'Admin',
                'email' => 'mayank@snayvik.com',
                'role'=> Constants::USER_TYPE_SHOP_ADMIN,
                'shop_id' => 1,
                'password' => bcrypt('1{l>24AYN4^E')
            ],
        ];

        foreach ($users as $user) {
            $exists = User::where('email', $user['email'])->exists();
            if (!$exists) {
                User::create($user);
            }
        }
    }
}
