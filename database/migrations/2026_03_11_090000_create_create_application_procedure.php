<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $procedure = <<<SQL
        CREATE PROCEDURE create_application_proc(
            IN user_id INT,
            IN internship_id INT,
            IN motivation_letter TEXT,
            OUT result_id INT,
            OUT error_message VARCHAR(255)
        )
        BEGIN
            DECLARE EXIT HANDLER FOR SQLEXCEPTION
            BEGIN
                SET error_message = 'Datubāzes kļūda';
                SET result_id = NULL;
                ROLLBACK;
            END;

            START TRANSACTION;

            -- a) Pārbaudīt, vai lietotājs eksistē datubāzē
            IF NOT EXISTS (SELECT 1 FROM users WHERE id = user_id) THEN
                SET error_message = 'Lietotājs netika atrasts datubāzē.';
                SET result_id = NULL;
                ROLLBACK;
            ELSEIF NOT EXISTS (SELECT 1 FROM users WHERE id = user_id AND groups_id IS NOT NULL) THEN
                SET error_message = 'Lietotājam nav piesaistītas grupas.';
                SET result_id = NULL;
                ROLLBACK;

            -- b) Pārbaudīt, vai prakse eksistē un ir derīga (ir aktīvs periods)
            ELSEIF NOT EXISTS (SELECT 1 FROM internships WHERE id = internship_id) THEN
                SET error_message = 'Prakse netika atrasta.';
                SET result_id = NULL;
                ROLLBACK;
            ELSEIF NOT EXISTS (
                SELECT 1 FROM group_internships gi
                JOIN users u ON gi.group_id = u.groups_id
                WHERE gi.internship_id = internship_id
                AND u.id = user_id
                AND gi.start_at <= NOW()
                AND gi.end_at >= NOW()
            ) THEN
                SET error_message = 'Lietotājam nav atļauts pieteikties šajā praksē - grupa nav piesaistīta vai nav aktīvs periods.';
                SET result_id = NULL;
                ROLLBACK;

            -- c) Pārbaudīt, vai lietotājs jau nav pieteicies šai praksei
            ELSEIF EXISTS (
                SELECT 1 FROM applications
                WHERE users_id = user_id AND internships_id = internship_id
            ) THEN
                SET error_message = 'Lietotājs jau ir pieteicies šai praksei.';
                SET result_id = NULL;
                ROLLBACK;

            -- Visas pārbaudes veiksmīgas - izveidot pieteikumu
            ELSE
                INSERT INTO applications (
                    users_id,
                    group_id,
                    internships_id,
                    motivation_letter,
                    created_at,
                    updated_at
                ) VALUES (
                    user_id,
                    (SELECT groups_id FROM users WHERE id = user_id),
                    internship_id,
                    motivation_letter,
                    NOW(),
                    NOW()
                );

                SET result_id = LAST_INSERT_ID();
                SET error_message = NULL;
                COMMIT;
            END IF;
        END
        SQL;

        DB::unprepared('DROP PROCEDURE IF EXISTS create_application_proc');
        DB::unprepared($procedure);
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS create_application_proc');
    }
};
