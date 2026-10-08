<?php
$filter=$super?'1=1':"(n.type='attendance_concern_reply' OR ".orgSqlScope($connect,'n.parent_event_id').')';
$rows=orgQuery($connect,'SELECT n.* FROM notifications n WHERE n.recipient_user_id=? AND '.$filter.' ORDER BY n.created_at DESC LIMIT 50',[(int)$actor['id']]);
?><section class="org-card"><h2>Notifications</h2><?php foreach($rows as$n):?><article><h3><?=orgEsc($n['title'])?></h3><p><?=orgEsc($n['message'])?></p><small><?=orgEsc($n['created_at'])?></small><?php if(!$n['is_read'])orgSmallAction('read_notification','Mark read',['notification_id'=>$n['id']]);?></article><?php endforeach;if(!$rows):?><p>No notifications.</p><?php endif;?></section>
