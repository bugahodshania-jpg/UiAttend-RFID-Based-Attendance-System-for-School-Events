<?php

function getEmailDomain($email) {
    $email = strtolower(trim((string)$email));
    $at = strrpos($email, '@');
    if ($at === false) return '';
    return trim(substr($email, $at + 1), ". \t\n\r\0\x0B");
}

function getDisposableEmailDomains() {
    static $domains = null;
    if ($domains !== null) return $domains;
    $domains = array_fill_keys([
        '0-mail.com', '027168.com', '10mail.org', '10minutemail.com', '10minutemail.net',
        '10minutemail.org', '11mail.com', '1secmail.com', '1secmail.net', '1secmail.org',
        '20minutemail.com', '20minutemail.it', '2prong.com', '30minutemail.com', '33mail.com',
        'anonbox.net', 'anonymbox.com', 'antispam.de', 'binkmail.com', 'bobmail.info',
        'bofthew.com', 'brefmail.com', 'burnermail.io', 'byom.de', 'chammy.info',
        'cool.fr.nf', 'correo.blogos.net', 'cosmorph.com', 'courriel.fr.nf', 'crazymailing.com',
        'curryworld.de', 'dacoolest.com', 'dandikmail.com', 'dayrep.com', 'deadaddress.com',
        'despam.it', 'devnullmail.com', 'discard.email', 'discardmail.com', 'discardmail.de',
        'dispostable.com', 'dodgeit.com', 'dodgit.com', 'dodgit.org', 'dontreg.com',
        'dump-email.info', 'dumpmail.de', 'e4ward.com', 'easytrashmail.com', 'einrot.com',
        'emailias.com', 'emaillime.com', 'emailondeck.com', 'emailtemporanea.net', 'emailtemporario.com.br',
        'emailwarden.com', 'enterto.com', 'ephemail.net', 'explodemail.com', 'fakeinbox.com',
        'fakemail.fr', 'fakemailgenerator.com', 'filzmail.com', 'fleckens.hu', 'fr.nf',
        'friendlymail.co.uk', 'getairmail.com', 'getnada.com', 'getonemail.com', 'ghosttexter.de',
        'gishpuppy.com', 'great-host.in', 'guerillamail.com', 'guerrillamail.biz', 'guerrillamail.com',
        'guerrillamail.de', 'guerrillamail.info', 'guerrillamail.net', 'guerrillamail.org',
        'guerrillamailblock.com', 'gustr.com', 'harakirimail.com', 'hatespam.org', 'hidemail.de',
        'incognitomail.org', 'inboxalias.com', 'inboxbear.com', 'inboxkitten.com', 'incognitomail.com',
        'instantemailaddress.com', 'ipoo.org', 'jetable.com', 'jetable.fr.nf', 'jetable.org',
        'jourrapide.com', 'kasmail.com', 'klassmaster.com', 'klzlk.com', 'kulturbjorg.net',
        'letthemeatspam.com', 'lhsdv.com', 'lifebyfood.com', 'link2mail.net', 'litedrop.com',
        'lookugly.com', 'lopl.co.cc', 'lortemail.dk', 'lr78.com', 'maboard.com',
        'mail-temporaire.fr', 'mail.by', 'mail.mezimages.net', 'mail2rss.org', 'mail333.com',
        'mailbidon.com', 'mailblocks.com', 'mailbox52.ga', 'mailbucket.org', 'mailcatch.com',
        'maildrop.cc', 'maildx.com', 'maileater.com', 'mailexpire.com', 'mailfa.tk',
        'mailforspam.com', 'mailfreeonline.com', 'mailguard.me', 'mailhazard.com', 'mailhazard.us',
        'mailhz.me', 'mailimate.com', 'mailin8r.com', 'mailinater.com', 'mailinator.com',
        'mailinator.net', 'mailinator.org', 'mailinator2.com', 'mailincubator.com', 'mailismagic.com',
        'mailme.lv', 'mailmetrash.com', 'mailmoat.com', 'mailnator.com', 'mailnesia.com',
        'mailnull.com', 'mailorg.org', 'mailpick.biz', 'mailrock.biz', 'mailscrap.com',
        'mailshell.com', 'mailsiphon.com', 'mailslite.com', 'mailtemp.info', 'mailtemp.net',
        'mailtemporaire.fr', 'mailtothis.com', 'mailzilla.com', 'maktoak.com', 'mbx.cc',
        'mega.zik.dj', 'meinspamschutz.de', 'meltmail.com', 'messagebeamer.de', 'mezimages.net',
        'mintemail.com', 'mohmal.com', 'monemail.fr.nf', 'msa.minsmail.com', 'mt2009.com',
        'mx0.wwwnew.eu', 'mycleaninbox.net', 'mymail-in.net', 'mypartyclip.de', 'myphantomemail.com',
        'myspaceinc.com', 'myspacepimpedup.com', 'myspamless.com', 'mytemp.email', 'mytempmail.com',
        'mytrashmail.com', 'neomailbox.com', 'nepwk.com', 'nervmich.net', 'nervtmi.net',
        'netmails.net', 'netzidiot.de', 'neverbox.com', 'no-spam.ws', 'nobulk.com',
        'noclickemail.com', 'nogmailspam.info', 'nomail.xl.cx', 'nomail2me.com', 'nomorespamemails.com',
        'nospam.ze.tc', 'nospam4.us', 'nospamfor.us', 'nospamthanks.info', 'notmailinator.com',
        'nowmymail.com', 'objectmail.com', 'obobbo.com', 'oneoffemail.com', 'opayq.com',
        'ordinaryamerican.net', 'otherinbox.com', 'ovpn.to', 'owlpic.com', 'pjjkp.com',
        'plexolan.de', 'pookmail.com', 'privacy.net', 'proxymail.eu', 'prtnx.com',
        'putthisinyourspamdatabase.com', 'quickinbox.com', 'rcpt.at', 'recode.me', 'recursor.net',
        'recyclemail.st', 'regbypass.com', 'reliable-mail.com', 'remail.cf', 'rklips.com',
        'rppkn.com', 'rtrtr.com', 's0ny.net', 'safe-mail.net', 'safersignup.de',
        'safetymail.info', 'safetypost.de', 'sandelf.de', 'saynotospams.com', 'selfdestructingmail.com',
        'sendspamhere.com', 'sharklasers.com', 'shieldedmail.com', 'shiftmail.com', 'shitmail.me',
        'shortmail.net', 'sibmail.com', 'skeefmail.com', 'slaskpost.se', 'slopsbox.com',
        'smellfear.com', 'snakemail.com', 'sneakemail.com', 'sofimail.com', 'sofort-mail.de',
        'sogetthis.com', 'soioa.com', 'soisz.com', 'spam.la', 'spam.su',
        'spamavert.com', 'spambob.com', 'spambob.net', 'spambob.org', 'spambog.com',
        'spambog.de', 'spambog.ru', 'spambox.info', 'spambox.us', 'spamcannon.com',
        'spamcannon.net', 'spamcero.com', 'spamcon.org', 'spamcorptastic.com', 'spamcowboy.com',
        'spamcowboy.net', 'spamcowboy.org', 'spamday.com', 'spamex.com', 'spamfree.eu',
        'spamfree24.com', 'spamfree24.de', 'spamfree24.eu', 'spamfree24.net', 'spamfree24.org',
        'spamgoes.in', 'spamgourmet.com', 'spamgourmet.net', 'spamgourmet.org', 'spamherelots.com',
        'spamhereplease.com', 'spamhole.com', 'spamify.com', 'spaminator.de', 'spamkill.info',
        'spaml.com', 'spaml.de', 'spammotel.com', 'spamobox.com', 'spamoff.de',
        'spamslicer.com', 'spamspot.com', 'spamstack.net', 'spamthis.co.uk', 'spamthisplease.com',
        'spamtrail.com', 'speed.1s.fr', 'supergreatmail.com', 'supermailer.jp', 'suremail.info',
        'teewars.org', 'teleworm.com', 'teleworm.us', 'temp-mail.org', 'temp-mail.ru',
        'tempail.com', 'tempalias.com', 'tempe-mail.com', 'tempemail.biz', 'tempemail.com',
        'tempemail.net', 'tempinbox.co.uk', 'tempinbox.com', 'tempmail.com', 'tempmail.de',
        'tempmail.eu', 'tempmail.it', 'tempmail.net', 'tempmail.ninja', 'tempmail.us',
        'tempmail2.com', 'tempmaildemo.com', 'tempmailer.com', 'tempmailer.de', 'tempmailo.com',
        'tempomail.fr', 'temporarily.de', 'temporaryemail.net', 'temporaryemail.us', 'temporaryforwarding.com',
        'temporaryinbox.com', 'thanksnospam.info', 'throwam.com', 'throwawayemailaddress.com', 'throwawaymail.com',
        'tilien.com', 'tmail.ws', 'tmailinator.com', 'tmpeml.com', 'tmpmail.net',
        'tmpmail.org', 'tradermail.info', 'trash-mail.at', 'trash-mail.com', 'trash-mail.de',
        'trash2009.com', 'trashdevil.com', 'trashemail.de', 'trashmail.at', 'trashmail.com',
        'trashmail.de', 'trashmail.me', 'trashmail.net', 'trashmail.org', 'trashmailer.com',
        'trashymail.com', 'trbvm.com', 'turual.com', 'twinmail.de', 'tyldd.com',
        'uggsrock.com', 'upliftnow.com', 'venompen.com', 'veryreallyreal.com', 'viditag.com',
        'viewcastmedia.com', 'webm4il.info', 'wegwerfadresse.de', 'wegwerfemail.de', 'wegwerfmail.de',
        'wegwerfmail.net', 'wegwerfmail.org', 'wetrainbayarea.com', 'wh4f.org', 'whyspam.me',
        'willselfdestruct.com', 'winemaven.info', 'wronghead.com', 'wuzup.net', 'wuzupmail.net',
        'xagloo.com', 'xemaps.com', 'xents.com', 'xmaily.com', 'xoxy.net',
        'yep.it', 'yogamaven.com', 'yopmail.com', 'yopmail.fr', 'yopmail.net',
        'ypmail.webarnak.fr.eu.org', 'yuurok.com', 'zehnminuten.de', 'zippymail.info', 'zoemail.org',
        'zxcv.com', 'zxcvbnm.com', 'zzz.com', 'guerrillamail.biz', 'grr.la',
        'pokemail.net', 'spam4.me', 'bccto.me', 'armyspy.com', 'cuvox.de',
        'einrot.com', 'fleckens.hu', 'gustr.com', 'jourrapide.com', 'rhyta.com',
        'superrito.com', 'teleworm.us', 'mailinator.co.uk', 'notsharingmy.info', 'gettempmail.com',
        'generator.email', 'emailfake.com', 'minuteinbox.com', 'moakt.com', 'tmpbox.net',
        'dropmail.me', 'mailtemp.net', 'luxusmail.org', 'tempr.email', 'discard.email',
        'burnermail.io', 'inboxkitten.com', 'mailpoof.com', 'tempmail.dev', 'temp-mail.io',
        'internxt.com', 'emailnator.com', 'smailpro.com', 'fakemail.net', 'tempmailaddress.com',
    ], true);
    return $domains;
}

function getDisposableEmailLabels() {
    static $labels = null;
    if ($labels !== null) return $labels;
    $labels = array_fill_keys([
        '10minutemail', '1secmail', '20minutemail', '33mail', 'discardmail', 'dispostable',
        'fakeinbox', 'fakemail', 'getnada', 'guerillamail', 'guerrillamail', 'mailinator',
        'maildrop', 'mailnesia', 'mailnull', 'mailtemp', 'meltmail', 'mohmal', 'mytemp',
        'sharklasers', 'spamherelots', 'tempail', 'tempemail', 'tempinbox', 'tempmail',
        'temp-mail', 'tempmailer', 'tempmailo', 'temporaryemail', 'throwam', 'throwaway',
        'throwawaymail', 'tmpmail', 'tmpeml', 'trashmail', 'trashymail', 'wegwerfmail',
        'yopmail', 'mailcatch', 'mailhazard', 'spamgourmet', 'spamhole', 'spambog',
        'minuteinbox', 'emailfake', 'burnermail', 'inboxkitten', 'dropmail',
    ], true);
    return $labels;
}

function emailDomainCandidates($domain) {
    $domain = strtolower(trim((string)$domain, '.'));
    if ($domain === '') return [];
    $parts = explode('.', $domain);
    $out = [$domain];
    while (count($parts) > 2) {
        array_shift($parts);
        $out[] = implode('.', $parts);
    }
    return array_values(array_unique($out));
}

function isReservedEmailTld($tld) {
    $tld = strtolower((string)$tld);
    return in_array($tld, ['test', 'invalid', 'localhost', 'example', 'local', 'onion', 'internal'], true);
}

function isDisposableEmailDomain($domain) {
    $domain = strtolower(trim((string)$domain, '.'));
    if ($domain === '') return false;
    $blocked = getDisposableEmailDomains();
    foreach (emailDomainCandidates($domain) as $candidate) {
        if (isset($blocked[$candidate])) return true;
    }
    $labels = explode('.', $domain);
    $blockedLabels = getDisposableEmailLabels();
    foreach ($labels as $label) {
        if (isset($blockedLabels[$label])) return true;
        $normalized = str_replace(['_', '.'], '-', $label);
        if (isset($blockedLabels[$normalized])) return true;
    }
    return false;
}

function emailDomainDnsWorks() {
    static $works = null;
    if ($works !== null) return $works;
    $works = function_exists('checkdnsrr') && @checkdnsrr('gmail.com', 'MX');
    return $works;
}

function emailDomainCanReceiveMail($domain) {
    $domain = strtolower(trim((string)$domain, '.'));
    if ($domain === '' || !function_exists('checkdnsrr')) return true;
    if (!emailDomainDnsWorks()) return true;
    if (@checkdnsrr($domain, 'MX')) return true;
    if (@checkdnsrr($domain, 'A')) return true;
    if (@checkdnsrr($domain, 'AAAA')) return true;
    return false;
}

function validateEmailDomain($email) {
    $email = trim((string)$email);
    $domain = getEmailDomain($email);
    if ($domain === '' || strpos($domain, '.') === false) return 'invalid';
    if (filter_var($domain, FILTER_VALIDATE_IP)) return 'invalid';
    if (!preg_match('/^(?:[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?\.)+[A-Za-z]{2,24}$/', $domain)) {
        return 'invalid';
    }
    $parts = explode('.', $domain);
    $tld = end($parts);
    if (isReservedEmailTld($tld)) return 'invalid';
    if (isDisposableEmailDomain($domain)) return 'disposable';
    if (!emailDomainCanReceiveMail($domain)) return 'unresolvable';
    return 'ok';
}

function emailDomainErrorMessage($code) {
    if ($code === 'disposable') {
        return 'Temporary or disposable email addresses are not allowed. Use a permanent email.';
    }
    if ($code === 'unresolvable') {
        return 'This email domain cannot receive mail. Please use a valid email provider.';
    }
    return 'Enter a legitimate email domain.';
}
