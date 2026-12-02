<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminUserSeeder extends Seeder
{
    /**
     * ينشئ حساب المدير مرة واحدة فقط — لا يعيد ضبط كلمة المرور عند كل تشغيل.
     * كلمة المرور الأولى من ADMIN_PASSWORD في .env، وإلا تُولَّد عشوائياً وتُطبع في السجل.
     */
    public function run(): void
    {
        $phone = env('ADMIN_PHONE', '0912345678');

        $existing = User::where('phone', $phone)->first();

        if ($existing) {
            // ترقية آمنة: إذا كانت كلمة المرور ما زالت الافتراضية القديمة، استبدلها بـ ADMIN_PASSWORD
            if (env('ADMIN_PASSWORD') && Hash::check('12345678', (string) $existing->password)) {
                $existing->forceFill(['password' => env('ADMIN_PASSWORD')])->save();
                $this->command?->info('تم استبدال كلمة مرور المدير الافتراضية.');
            }

            return;
        }

        $password = env('ADMIN_PASSWORD') ?: Str::password(14, symbols: false);

        $admin = new User(['name' => 'مدير النظام', 'phone' => $phone, 'status' => 'active']);
        $admin->forceFill(['password' => $password, 'is_admin' => true])->save();

        if (! env('ADMIN_PASSWORD')) {
            $this->command?->warn("تم إنشاء حساب المدير: {$phone} / {$password} — غيّرها فوراً.");
        }
    }
}
