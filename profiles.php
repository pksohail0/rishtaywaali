<?php
require __DIR__ . '/app/bootstrap.php';
$user = require_login($pdo);
if (!can_browse_profiles($pdo, $user)) {
    http_response_code(403);
    page_start('Profile access', $user);
    echo '<div class="notice">Your account does not currently have profile browsing access. Check your plan and approval status.</div>';
    page_end();
    exit;
}
$fieldDefinitions = [
    'display_name'=>['label'=>'Display name','column'=>'mp.display_name'],
    'gender'=>['label'=>'Gender','column'=>'mp.gender'],
    'marital_status'=>['label'=>'Marital status','column'=>'mp.marital_status'],
    'children_status'=>['label'=>'Children','column'=>'mp.children_status'],
    'sect_madhab'=>['label'=>'Sect / madhab','column'=>'mp.sect_madhab'],
    'practice_level'=>['label'=>'Prayer / practice level','column'=>'mp.practice_level'],
    'languages'=>['label'=>'Languages','column'=>'mp.languages'],
    'nationality'=>['label'=>'Nationality','column'=>'mp.nationality'],
    'residence_country'=>['label'=>'Country of residence','column'=>'mp.residence_country'],
    'city'=>['label'=>'City','column'=>'mp.city'],
    'country'=>['label'=>'Country','column'=>'mp.country'],
    'education'=>['label'=>'Education','column'=>'mp.education'],
    'profession'=>['label'=>'Profession','column'=>'mp.profession'],
    'income_range'=>['label'=>'Income range','column'=>'mp.income_range'],
    'family_background'=>['label'=>'Family background','column'=>'mp.family_background'],
    'marriage_timeline'=>['label'=>'Marriage timeline','column'=>'mp.marriage_timeline'],
    'relocation_willingness'=>['label'=>'Relocation willingness','column'=>'mp.relocation_willingness'],
    'spouse_requirements'=>['label'=>'Spouse requirements','column'=>'mp.spouse_requirements'],
    'about'=>['label'=>'About me','column'=>'mp.about'],
    'partner_expectations'=>['label'=>'Partner expectations','column'=>'mp.partner_expectations'],
    'q'=>['label'=>'Search all profile fields','global'=>true],
];
$scalarText = static function ($value, int $limit = 200): string {
    if (!is_scalar($value)) return '';
    $value = trim((string)$value);
    return function_exists('mb_substr') ? mb_substr($value, 0, $limit, 'UTF-8') : substr($value, 0, $limit * 4);
};
$searchesQuery = $pdo->prepare('SELECT id, name, updated_at FROM saved_searches WHERE user_id=? ORDER BY updated_at DESC LIMIT 50');
$searchesQuery->execute([(int)$user['id']]);
$savedSearches = $searchesQuery->fetchAll();
$notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'save_search') {
        $name = $scalarText($_POST['search_name'] ?? '', 100);
        $criteriaPayload = is_string($_POST['criteria_json'] ?? null) ? $_POST['criteria_json'] : '';
        $decoded = json_decode($criteriaPayload, true);
        if ($name === '' || !is_array($decoded)) {
            $notice = 'Enter a name for this search.';
        } else {
            $decodedFilters = is_array($decoded['filters'] ?? null) ? $decoded['filters'] : [];
            $activeValue = $scalarText($decoded['active_within'] ?? '', 2);
            $sortValue = $scalarText($decoded['sort'] ?? '', 20);
            $clean = ['filters'=>[], 'verified_only'=>!empty($decoded['verified_only']) ? '1' : '', 'photo_only'=>!empty($decoded['photo_only']) ? '1' : '', 'active_within'=>in_array($activeValue, ['1','7','30'], true) ? $activeValue : '', 'sort'=>in_array($sortValue, ['newest','last_active','compatibility'], true) ? $sortValue : 'newest'];
            foreach ($fieldDefinitions as $field=>$definition) {
                $value = $scalarText($decodedFilters[$field] ?? '', $field === 'q' ? 160 : 200);
                $clean['filters'][$field] = $value;
            }
            foreach (['age_min','age_max','height_min','height_max'] as $field) {
                $clean['filters'][$field] = $scalarText($decodedFilters[$field] ?? '', 3);
            }
            $save = $pdo->prepare('INSERT INTO saved_searches (user_id, name, criteria_json) VALUES (?, ?, ?)');
            $save->execute([(int)$user['id'], $name, json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
            header('Location: profiles.php?saved=1');
            exit;
        }
    } elseif ($action === 'delete_search') {
        $savedId = filter_input(INPUT_POST, 'saved_id', FILTER_VALIDATE_INT) ?: 0;
        $delete = $pdo->prepare('DELETE FROM saved_searches WHERE id=? AND user_id=?');
        $delete->execute([$savedId, (int)$user['id']]);
        header('Location: profiles.php?deleted=1');
        exit;
    }
}
$savedCriteria = null;
$loadedSavedId = filter_input(INPUT_GET, 'saved_id', FILTER_VALIDATE_INT) ?: 0;
if ($loadedSavedId > 0) {
    $load = $pdo->prepare('SELECT name, criteria_json FROM saved_searches WHERE id=? AND user_id=? LIMIT 1');
    $load->execute([$loadedSavedId, (int)$user['id']]);
    $savedRow = $load->fetch();
    if ($savedRow) {
        $decoded = json_decode((string)$savedRow['criteria_json'], true);
        if (is_array($decoded)) $savedCriteria = $decoded;
        $notice = 'Loaded saved search: ' . $savedRow['name'];
    }
}
if (isset($_GET['saved'])) $notice = 'Search saved.';
if (isset($_GET['deleted'])) $notice = 'Saved search deleted.';
$filters = [];
foreach ($fieldDefinitions as $field=>$definition) {
    $filters[$field] = $scalarText($savedCriteria['filters'][$field] ?? $_GET[$field] ?? '', $field === 'q' ? 160 : 200);
}
$verifiedOnly = !empty($savedCriteria['verified_only']) || isset($_GET['verified_only']);
$photoOnly = !empty($savedCriteria['photo_only']) || isset($_GET['photo_only']);
$activeWithin = $scalarText($savedCriteria['active_within'] ?? $_GET['active_within'] ?? '', 2);
if (!in_array($activeWithin, ['', '1', '7', '30'], true)) $activeWithin = '';
$sort = $scalarText($savedCriteria['sort'] ?? $_GET['sort'] ?? 'newest', 20);
if (!in_array($sort, ['newest','last_active','compatibility'], true)) $sort = 'newest';
$matchConditions = [];
$matchParams = [];
foreach ($filters as $field=>$value) {
    if ($value === '') continue;
    if ($field === 'q') {
        $columns = ['mp.display_name','mp.gender','mp.marital_status','mp.children_status','mp.sect_madhab','mp.practice_level','mp.languages','mp.nationality','mp.residence_country','mp.city','mp.country','mp.education','mp.profession','mp.income_range','mp.family_background','mp.marriage_timeline','mp.relocation_willingness','mp.spouse_requirements','mp.about','mp.partner_expectations'];
        $parts = [];
        foreach ($columns as $column) { $parts[] = "$column LIKE ?"; $matchParams[] = '%' . $value . '%'; }
        $matchConditions[] = '(' . implode(' OR ', $parts) . ')';
    } elseif ($field === 'age_min' || $field === 'age_max' || $field === 'height_min' || $field === 'height_max') {
        continue;
    } else {
        $matchConditions[] = $fieldDefinitions[$field]['column'] . ' LIKE ?';
        $matchParams[] = '%' . $value . '%';
    }
}
foreach (['age_min'=>'>=', 'age_max'=>'<='] as $field=>$operator) {
    $value = $scalarText($_GET[$field] ?? '', 3);
    if ($savedCriteria && isset($savedCriteria['filters'][$field])) $value = $scalarText($savedCriteria['filters'][$field], 3);
    if ($value !== '' && filter_var($value, FILTER_VALIDATE_INT) !== false && (int)$value >= 18 && (int)$value <= 100) {
        $matchConditions[] = 'TIMESTAMPDIFF(YEAR, mp.date_of_birth, CURDATE()) ' . $operator . ' ?';
        $matchParams[] = (int)$value;
        $filters[$field] = $value;
    } else $filters[$field] = '';
}
foreach (['height_min'=>'>=', 'height_max'=>'<='] as $field=>$operator) {
    $value = $scalarText($_GET[$field] ?? '', 3);
    if ($savedCriteria && isset($savedCriteria['filters'][$field])) $value = $scalarText($savedCriteria['filters'][$field], 3);
    if ($value !== '' && filter_var($value, FILTER_VALIDATE_INT) !== false && (int)$value >= 90 && (int)$value <= 240) {
        $matchConditions[] = 'mp.height_cm ' . $operator . ' ?';
        $matchParams[] = (int)$value;
        $filters[$field] = $value;
    } else $filters[$field] = '';
}
$compatibilitySql = '0 AS compatibility_score';
$compatibilityParams = [];
if ($sort === 'compatibility' && $matchConditions) {
    $scoreParts = [];
    foreach ($matchConditions as $condition) {
        $scoreParts[] = '(CASE WHEN ' . $condition . ' THEN 1 ELSE 0 END)';
    }
    // Each condition contributes the same parameters used in order while building the predicates.
    $conditionParams = [];
    foreach ($filters as $field=>$value) {
        if ($value === '' || in_array($field, ['age_min','age_max','height_min','height_max'], true)) continue;
        if ($field === 'q') {
            for ($i=0; $i<20; $i++) $conditionParams[] = '%' . $value . '%';
        } else $conditionParams[] = '%' . $value . '%';
    }
    foreach (['age_min'=>'>=', 'age_max'=>'<='] as $field=>$operator) if (($filters[$field] ?? '') !== '') $conditionParams[] = (int)$filters[$field];
    foreach (['height_min'=>'>=', 'height_max'=>'<='] as $field=>$operator) if (($filters[$field] ?? '') !== '') $conditionParams[] = (int)$filters[$field];
    $compatibilityParams = $conditionParams;
    $compatibilitySql = 'ROUND((' . implode(' + ', $scoreParts) . ') * 100 / ' . count($matchConditions) . ', 0) AS compatibility_score';
}
$sql = 'SELECT mp.user_id, mp.display_name, mp.gender, mp.city, mp.country, mp.education, mp.profession, mp.verification_status, mp.photo_verification_status, mp.phone_verified_at, mp.created_at, u.last_active_at, u.email_verified_at, '
    . 'EXISTS(SELECT 1 FROM member_profile_photos ph WHERE ph.user_id=mp.user_id AND ph.verification_selfie=0 AND ph.review_status=\'approved\') AS has_photo, ' . $compatibilitySql
    . ' FROM member_profiles mp JOIN users u ON u.id=mp.user_id WHERE u.account_status=\'active\' AND u.email_verified_at IS NOT NULL AND mp.moderation_status=\'approved\' AND mp.profile_status=\'active\'';
if (phone_verification_enabled()) $sql .= ' AND mp.phone_verified_at IS NOT NULL';
$viewerId=(int)$user['id'];
$sql .= ' AND NOT EXISTS(SELECT 1 FROM user_blocks b WHERE (b.blocker_user_id=? AND b.blocked_user_id=mp.user_id) OR (b.blocker_user_id=mp.user_id AND b.blocked_user_id=?))';
$scopeParams=[$viewerId,$viewerId];
if ($user['role']==='admin') {
    // Administrators need the directory to inspect an account when investigating reports.
} elseif ($user['role']==='partner') {
    $sql .= ' AND mp.visible_to_partners=1 AND mp.partner_sharing=1';
} elseif (in_array($user['role'], ['member','wali'], true)) {
    $accessParts=[];
    if ($user['role']==='member') {
        $memberSub=active_subscription($pdo,$viewerId);
        if ($memberSub && $memberSub['account_type']==='member') $accessParts[]='mp.visible_to_members=1';
    }
    $accessParts[]='(mp.visible_to_wali=1 AND EXISTS(SELECT 1 FROM wali_profile_access wa WHERE wa.member_user_id=mp.user_id AND wa.wali_user_id=? AND wa.accepted_at IS NOT NULL AND wa.revoked_at IS NULL))';
    $scopeParams[]=$viewerId;
    $sql .= ' AND (' . implode(' OR ', $accessParts) . ')';
} else { $sql .= ' AND 1=0'; }
$whereParams = [];
if ($matchConditions) {
    if ($sort === 'compatibility') {
        $sql .= ' AND (' . implode(' OR ', $matchConditions) . ')';
    } else {
        $sql .= ' AND (' . implode(' AND ', $matchConditions) . ')';
    }
    $whereParams = $matchParams;
}
if ($verifiedOnly) $sql .= " AND mp.verification_status='verified'";
if ($photoOnly) $sql .= " AND mp.hide_photos=0 AND EXISTS(SELECT 1 FROM member_profile_photos ph2 WHERE ph2.user_id=mp.user_id AND ph2.verification_selfie=0 AND ph2.review_status='approved')";
if ($activeWithin !== '') $sql .= ' AND u.last_active_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL ' . (int)$activeWithin . ' DAY)';
$sql .= $sort === 'last_active' ? ' ORDER BY u.last_active_at IS NULL, u.last_active_at DESC, mp.created_at DESC' : ($sort === 'compatibility' ? ' ORDER BY compatibility_score DESC, mp.created_at DESC' : ' ORDER BY mp.created_at DESC');
$sql .= ' LIMIT 100';
$query = $pdo->prepare($sql);
$query->execute(array_merge($compatibilityParams, $scopeParams, $whereParams));
$profiles = $query->fetchAll();
$criteriaToSave = ['filters'=>$filters,'verified_only'=>$verifiedOnly,'photo_only'=>$photoOnly,'active_within'=>$activeWithin,'sort'=>$sort];
$criteriaJson = json_encode($criteriaToSave, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
page_start('Browse profiles', $user);
?>
<section class="section">
  <p class="eyebrow">Introductions</p><h1>Search eligible profiles</h1>
  <?php if ($notice !== ''): ?><p class="success"><?= e($notice) ?></p><?php endif; ?>
  <p class="muted">Search shows active profiles shared with your account type or directly invited to you as a Wali. Phone numbers are never searchable. Compatibility sort ranks how many of your entered criteria match; it is not a personal or guaranteed match prediction.</p>
  <?php if ($savedSearches): ?><form method="get" class="search-form"><label>Saved searches<select name="saved_id"><?php foreach ($savedSearches as $saved): ?><option value="<?= (int)$saved['id'] ?>" <?= $loadedSavedId===(int)$saved['id']?'selected':'' ?>><?= e($saved['name']) ?></option><?php endforeach; ?></select></label><button class="button secondary" type="submit">Load</button></form><?php endif; ?>
  <form method="get" class="form-card">
    <div class="form-grid">
      <?php foreach ($fieldDefinitions as $field=>$definition): ?><label><?= e($definition['label']) ?><input name="<?= e($field) ?>" value="<?= e($filters[$field]) ?>" maxlength="<?= $field==='q'?160:200 ?>"></label><?php endforeach; ?>
      <label>Minimum age<input type="number" name="age_min" min="18" max="100" value="<?= e($filters['age_min'] ?? '') ?>"></label>
      <label>Maximum age<input type="number" name="age_max" min="18" max="100" value="<?= e($filters['age_max'] ?? '') ?>"></label>
      <label>Minimum height (cm)<input type="number" name="height_min" min="90" max="240" value="<?= e($filters['height_min'] ?? '') ?>"></label>
      <label>Maximum height (cm)<input type="number" name="height_max" min="90" max="240" value="<?= e($filters['height_max'] ?? '') ?>"></label>
      <label>Last active<select name="active_within"><option value="">Any time</option><?php foreach (['1'=>'Past day','7'=>'Past week','30'=>'Past month'] as $days=>$label): ?><option value="<?= e($days) ?>" <?= $activeWithin===$days?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
      <label>Sort by<select name="sort"><?php foreach (['newest'=>'Newest','last_active'=>'Last active','compatibility'=>'Compatibility (criteria match)'] as $value=>$label): ?><option value="<?= e($value) ?>" <?= $sort===$value?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
    </div>
    <label class="check"><input type="checkbox" name="verified_only" value="1" <?= $verifiedOnly?'checked':'' ?>> Verified members only</label>
    <label class="check"><input type="checkbox" name="photo_only" value="1" <?= $photoOnly?'checked':'' ?>> Profiles with an approved photo only</label>
    <button class="button" type="submit">Search</button>
  </form>
  <form method="post" class="search-form">
    <?= csrf_field() ?><input type="hidden" name="action" value="save_search"><input type="hidden" name="criteria_json" value="<?= e($criteriaJson) ?>">
    <input name="search_name" maxlength="100" placeholder="Name this search" required><button class="button secondary" type="submit">Save search</button>
  </form>
  <?php foreach ($savedSearches as $saved): ?><form method="post" style="display:inline-block;margin:4px"><?= csrf_field() ?><input type="hidden" name="action" value="delete_search"><input type="hidden" name="saved_id" value="<?= (int)$saved['id'] ?>"><button class="button secondary" type="submit">Delete “<?= e($saved['name']) ?>”</button></form><?php endforeach; ?>
  <?php if (!$profiles): ?><p class="notice">No eligible profiles match these criteria.</p><?php endif; ?>
  <div class="cards">
    <?php foreach ($profiles as $item): ?><article class="card">
      <p class="eyebrow">Member profile</p>
      <h2><?= e($item['display_name']) ?></h2>
      <div class="verification-badges" aria-label="Verification badges">
        <?php if (!empty($item['email_verified_at'])): ?><span class="verification-badge">✓ Email verified</span><?php endif; ?>
        <?php if (!empty($item['phone_verified_at'])): ?><span class="verification-badge">✓ Phone verified</span><?php endif; ?>
        <?php if (($item['photo_verification_status'] ?? '')==='verified'): ?><span class="verification-badge">✓ Photo verified</span><?php endif; ?>
        <?php if (($item['verification_status'] ?? '')==='verified'): ?><span class="verification-badge">✓ ID verified</span><?php endif; ?>
      </div>
      <p><?= e(implode(' · ', array_filter([$item['gender'], $item['city'], $item['country']]))) ?></p>
      <p><?= e(implode(' · ', array_filter([$item['education'], $item['profession']]))) ?></p>
      <?php if ((int)$item['has_photo']): ?><p class="small">Approved photo available</p><?php endif; ?>
      <?php if ($sort==='compatibility' && $matchConditions): ?><p><strong>Search criteria match:</strong> <?= (int)$item['compatibility_score'] ?>%</p><?php endif; ?>
      <a class="button secondary" href="profile.php?id=<?= (int)$item['user_id'] ?>">View profile</a>
    </article><?php endforeach; ?>
  </div>
</section>
<?php page_end(); ?>
