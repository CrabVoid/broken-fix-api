<?php

namespace Database\Seeders;

use App\Models\Group;
use App\Models\GroupInternship;
use App\Models\Internship;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class InternshipSeeder extends Seeder
{
    public function run(): void
    {
        // Create groups
        $pt2024 = Group::create(['name' => 'PT2024']);
        $pt2023 = Group::create(['name' => 'PT2023']);
        $pt2022 = Group::create(['name' => 'PT2022']);

        // Create 50 users split into 3 groups
        User::factory(17)->create(['groups_id' => $pt2024->id]);
        User::factory(17)->create(['groups_id' => $pt2023->id]);
        User::factory(16)->create(['groups_id' => $pt2022->id]);

        // Create internships
        $dbInternship = Internship::create([
            'name' => 'Database Technology',
            'goals' => 'Learn database design, SQL, and optimization techniques',
        ]);

        $webInternship = Internship::create([
            'name' => 'Web Development',
            'goals' => 'Build modern web applications using React, Node.js and modern tools',
        ]);

        $mobileInternship = Internship::create([
            'name' => 'Mobile App Development',
            'goals' => 'Develop cross-platform mobile applications using Flutter or React Native',
        ]);

        $cloudInternship = Internship::create([
            'name' => 'Cloud Computing',
            'goals' => 'Learn AWS, Azure, and cloud architecture patterns',
        ]);

        $aiInternship = Internship::create([
            'name' => 'Artificial Intelligence',
            'goals' => 'Explore machine learning, neural networks and AI applications',
        ]);

        $now = Carbon::now();

        // PT2024 - Active internship (Database)
        GroupInternship::create([
            'group_id' => $pt2024->id,
            'internship_id' => $dbInternship->id,
            'start_at' => $now->copy()->subDays(7),
            'end_at' => $now->copy()->addMonths(3),
        ]);

        // PT2024 - Future internship (Web Development)
        GroupInternship::create([
            'group_id' => $pt2024->id,
            'internship_id' => $webInternship->id,
            'start_at' => $now->copy()->addMonths(1),
            'end_at' => $now->copy()->addMonths(4),
        ]);

        // PT2023 - Active internship (Mobile)
        GroupInternship::create([
            'group_id' => $pt2023->id,
            'internship_id' => $mobileInternship->id,
            'start_at' => $now->copy()->subDays(14),
            'end_at' => $now->copy()->addMonths(2),
        ]);

        // PT2023 - Active internship (Cloud)
        GroupInternship::create([
            'group_id' => $pt2023->id,
            'internship_id' => $cloudInternship->id,
            'start_at' => $now->copy()->subDays(7),
            'end_at' => $now->copy()->addMonths(3),
        ]);

        // PT2022 - Expired internship (AI)
        GroupInternship::create([
            'group_id' => $pt2022->id,
            'internship_id' => $aiInternship->id,
            'start_at' => $now->copy()->subMonths(4),
            'end_at' => $now->copy()->subMonths(1),
        ]);

        // PT2022 - Active internship (Web Development)
        GroupInternship::create([
            'group_id' => $pt2022->id,
            'internship_id' => $webInternship->id,
            'start_at' => $now->copy()->subDays(3),
            'end_at' => $now->copy()->addMonths(2),
        ]);
    }
}
