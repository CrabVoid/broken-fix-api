<?php

namespace App\Services;

use App\Models\Application;
use App\Models\Internship;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;

class ApplicationService
{
    /**
     * Create an internship application within a transaction.
     *
     * @throws Exception
     */
    public function createApplication(int $userId, int $internshipId, ?string $motivationLetter = null): Application
    {
        return DB::transaction(function () use ($userId, $internshipId, $motivationLetter) {
            // a) Pārbauda, vai lietotājs eksistē datubāzē
            $user = $this->validateUser($userId);

            // b) Pārbauda, vai prakse ir derīga
            $internship = $this->validateInternship($internshipId);

            // c) Pārbauda, vai lietotājam ir atļauts pieteikties šajā praksē
            $this->validateApplicationEligibility($user, $internship);

            // Izveido prakses pieteikumu
            return Application::create([
                'users_id' => $userId,
                'group_id' => $user->groups_id,
                'internships_id' => $internshipId,
                'motivation_letter' => $motivationLetter,
            ]);
        });
    }

    /**
     * Validate that the user exists in the database.
     *
     * @throws Exception
     */
    private function validateUser(int $userId): User
    {
        $user = User::find($userId);

        if (!$user) {
            throw new Exception('Lietotājs netika atrasts datubāzē.');
        }

        if (!$user->groups_id) {
            throw new Exception('Lietotājam nav piesaistītas grupas.');
        }

        return $user;
    }

    /**
     * Validate that the internship is valid (exists and has active period).
     *
     * @throws Exception
     */
    private function validateInternship(int $internshipId): Internship
    {
        $internship = Internship::find($internshipId);

        if (!$internship) {
            throw new Exception('Prakse netika atrasta.');
        }

        // Pārbauda, vai praksei ir aktīvs periods
        $now = Carbon::now();
        $hasActivePeriod = $internship->groups()->wherePivot('start_at', '<=', $now)
            ->wherePivot('end_at', '>=', $now)
            ->exists();

        if (!$hasActivePeriod) {
            throw new Exception('Prakse nav derīga - nav aktīva pieteikšanās perioda.');
        }

        return $internship;
    }

    /**
     * Validate that the user is eligible to apply for this internship.
     *
     * @throws Exception
     */
    private function validateApplicationEligibility(User $user, Internship $internship): void
    {
        // Pārbauda, vai lietotāja grupa ir piesaistīta praksei
        $groupInternship = $internship->groups()
            ->wherePivot('group_id', $user->groups_id)
            ->wherePivot('start_at', '<=', Carbon::now())
            ->wherePivot('end_at', '>=', Carbon::now())
            ->first();

        if (!$groupInternship) {
            throw new Exception('Lietotājam nav atļauts pieteikties šajā praksē - grupa nav piesaistīta.');
        }

        // Pārbauda, vai lietotājs jau nav pieteicies šai praksei
        $existingApplication = Application::where('users_id', $user->id)
            ->where('internships_id', $internship->id)
            ->first();

        if ($existingApplication) {
            throw new Exception('Lietotājs jau ir pieteicies šai praksei.');
        }
    }
}
