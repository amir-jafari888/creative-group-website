<?php
$portal=$clientPortal??[];
$projects=$portal['projects']['data']??[];
$conversations=$portal['conversations']['data']??[];
?>
<section class="auth-page client-portal"><div class="container">
<p class="eyebrow">CLIENT SPACE</p><h1>فضای مشتری</h1><p>پروژه‌ها و گفتگوهایی که حساب شما مجاز به مشاهده آن‌هاست.</p>
<h2>پروژه‌های من</h2>
<?php if($projects===[]): ?><p>در حال حاضر پروژه‌ای برای این حساب ثبت نشده است.</p><?php else: ?><div class="table-wrap"><table><thead><tr><th>پروژه</th><th>وضعیت</th><th>پیشرفت</th><th>موعد</th></tr></thead><tbody><?php foreach($projects as $project): ?><tr><td><?=htmlspecialchars((string)$project['title'],ENT_QUOTES,'UTF-8')?></td><td><?=htmlspecialchars((string)$project['status'],ENT_QUOTES,'UTF-8')?></td><td><?= (int)($project['progress']??0) ?>%</td><td><?=htmlspecialchars((string)($project['deadline']??'—'),ENT_QUOTES,'UTF-8')?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<h2>گفتگوها</h2><div class="client-chat" data-client-messaging data-csrf="<?=htmlspecialchars($csrfToken,ENT_QUOTES,'UTF-8')?>"><div class="chat-projects"><?php foreach($projects as $project): ?><button type="button" data-open-project="<?= (int)$project['id'] ?>"><?=htmlspecialchars((string)$project['title'],ENT_QUOTES,'UTF-8')?> — باز کردن گفتگو</button><?php endforeach; ?></div><div class="chat-thread" aria-live="polite"><p>برای مشاهده گفتگو، پروژه را انتخاب کنید.</p></div><form class="chat-send" hidden><input type="hidden" name="conversation_id"><label>پیام<textarea name="body" maxlength="5000" required></textarea></label><button type="submit">ارسال پیام</button></form></div>
<?php if($conversations===[]): ?><p>گفتگوی فعالی وجود ندارد.</p><?php else: ?><ul><?php foreach($conversations as $conversation): ?><li><?=htmlspecialchars((string)($conversation['title']??'گفتگوی پروژه'),ENT_QUOTES,'UTF-8')?> — <?= (int)($conversation['unread_count']??0) ?> پیام خوانده‌نشده</li><?php endforeach; ?></ul><?php endif; ?>
</div></section>
