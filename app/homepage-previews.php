<?php

const HOMEPAGE_PROFILE_PREVIEWS = "
    FROM homepage_profiles hp
    JOIN member_profiles mp ON mp.user_id = hp.user_id
    JOIN users u ON u.id = mp.user_id
    JOIN member_photos photo ON photo.user_id = mp.user_id
        AND photo.slot = COALESCE(
            (SELECT selected.slot FROM member_photos selected WHERE selected.user_id = mp.user_id AND selected.slot = mp.main_photo_slot),
            (SELECT MIN(saved.slot) FROM member_photos saved WHERE saved.user_id = mp.user_id)
        )
    WHERE u.role = 'member' AND u.account_status = 'active'
      AND mp.profile_status = 'active' AND mp.moderation_status <> 'rejected'
      AND mp.hide_photos = 0 AND mp.blur_photos = 0
      AND mp.date_of_birth <= CURRENT_DATE - INTERVAL 18 YEAR
";

function homepage_previews_available(PDO $pdo): bool
{
    return (bool)$pdo->query("SHOW TABLES LIKE 'homepage_profiles'")->fetchColumn();
}
