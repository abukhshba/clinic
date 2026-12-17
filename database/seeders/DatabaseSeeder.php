<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\User;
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
        User::factory()->admin()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $obgyn = Doctor::create(['name' => 'طبيب النساء والتوليد', 'specialty' => 'أمراض النساء والتوليد', 'handles_pregnancies' => true]);
        $pediatrician = Doctor::create(['name' => 'طبيب الأطفال', 'specialty' => 'طب الأطفال']);

        foreach (['كشف', 'استشارة'] as $name) {
            $obgyn->services()->create(['name' => $name]);
        }

        foreach (['كشف', 'استشارة'] as $name) {
            $pediatrician->services()->create(['name' => $name]);
        }

        // Example evening shifts (Saturday to Thursday); edit them from the Doctors page.
        foreach ([6, 0, 1, 2, 3, 4] as $day) {
            $obgyn->schedules()->create(['day_of_week' => $day, 'start_time' => '17:00:00', 'end_time' => '21:00:00']);
            $pediatrician->schedules()->create(['day_of_week' => $day, 'start_time' => '17:00:00', 'end_time' => '21:00:00']);
        }
    }
}
