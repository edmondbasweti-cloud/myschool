<?php
$studentAvatarRecord = is_array($studentAvatarStudent ?? null) ? $studentAvatarStudent : [];
$studentAvatarGender = strtolower(trim((string)($studentAvatarRecord['gender'] ?? '')));
$studentAvatarFallback = str_contains($studentAvatarGender, 'female')
    ? '/assets/images/student-avatar-female.svg'
    : (str_contains($studentAvatarGender, 'male') ? '/assets/images/student-avatar-male.svg' : '/assets/images/student-avatar-neutral.svg');
$studentAvatarPhoto = trim((string)($studentAvatarRecord['photo_path'] ?? ''));
$studentAvatarName = trim((string)($studentAvatarRecord['first_name'] ?? '') . ' ' . (string)($studentAvatarRecord['last_name'] ?? ''));
$studentAvatarStyle = (string)($studentAvatarStyle ?? 'width:40px;height:40px;border-radius:50%;object-fit:cover;');
?>
<img class="student-photo-avatar <?= htmlspecialchars((string)($studentAvatarClass ?? ''), ENT_QUOTES, 'UTF-8') ?>"
     src="<?= htmlspecialchars($studentAvatarPhoto !== '' ? $studentAvatarPhoto : $studentAvatarFallback, ENT_QUOTES, 'UTF-8') ?>"
     data-avatar-fallback="<?= htmlspecialchars($studentAvatarFallback, ENT_QUOTES, 'UTF-8') ?>"
     alt="<?= htmlspecialchars($studentAvatarName !== '' ? $studentAvatarName . ' photo' : 'Student avatar', ENT_QUOTES, 'UTF-8') ?>"
     style="<?= htmlspecialchars($studentAvatarStyle, ENT_QUOTES, 'UTF-8') ?>"
     onerror="this.onerror=null;this.src=this.dataset.avatarFallback">
