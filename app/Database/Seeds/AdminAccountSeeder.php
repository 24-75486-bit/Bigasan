<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class AdminAccountSeeder extends Seeder
{
    public function run()
    {
        $email = 'adminbebot@gmail.com';
        $existing = $this->db->table('users')->where('email', $email)->get()->getRowArray();
        $account = [
            'full_name' => 'Admin Bebot',
            'email' => $email,
            'password_hash' => password_hash('admin123456', PASSWORD_DEFAULT),
            'role' => 'admin',
            'status' => 'active',
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($existing === null) {
            $account['created_at'] = date('Y-m-d H:i:s');
            $this->db->table('users')->insert($account);
            return;
        }

        $this->db->table('users')->where('id', $existing['id'])->update($account);
    }
}
