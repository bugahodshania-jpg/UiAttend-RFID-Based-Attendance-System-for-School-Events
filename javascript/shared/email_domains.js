(function (global) {
    var blockedDomains = {
        '10minutemail.com': 1, '10minutemail.net': 1, '1secmail.com': 1, '1secmail.net': 1,
        '20minutemail.com': 1, 'guerrillamail.com': 1, 'guerrillamail.net': 1, 'guerrillamail.org': 1,
        'sharklasers.com': 1, 'grr.la': 1, 'pokemail.net': 1, 'spam4.me': 1, 'yopmail.com': 1,
        'yopmail.fr': 1, 'yopmail.net': 1, 'mailinator.com': 1, 'mailinator.net': 1, 'mailinator.org': 1,
        'maildrop.cc': 1, 'mailnesia.com': 1, 'mailcatch.com': 1, 'getnada.com': 1, 'temp-mail.org': 1,
        'tempmail.com': 1, 'tempmailo.com': 1, 'tempail.com': 1, 'mohmal.com': 1, 'throwawaymail.com': 1,
        'trashmail.com': 1, 'trashmail.net': 1, 'fakeinbox.com': 1, 'dispostable.com': 1, 'mailnull.com': 1,
        'meltmail.com': 1, 'emailondeck.com': 1, 'mytemp.email': 1, 'generator.email': 1, 'emailfake.com': 1,
        'minuteinbox.com': 1, 'dropmail.me': 1, 'tmpmail.net': 1, 'tmpeml.com': 1, 'moakt.com': 1,
        'inboxkitten.com': 1, 'burnermail.io': 1, 'temp-mail.io': 1, 'emailnator.com': 1, 'fakemail.net': 1,
        'guerrillamailblock.com': 1, 'mailinater.com': 1, 'spamgourmet.com': 1, 'jetable.org': 1,
        'discard.email': 1, 'discardmail.com': 1, 'tempinbox.com': 1, 'throwam.com': 1, 'getairmail.com': 1
    };

    var blockedLabels = {
        '10minutemail': 1, '1secmail': 1, '20minutemail': 1, 'discardmail': 1, 'dispostable': 1,
        'fakeinbox': 1, 'fakemail': 1, 'getnada': 1, 'guerillamail': 1, 'guerrillamail': 1,
        'mailinator': 1, 'maildrop': 1, 'mailnesia': 1, 'mailnull': 1, 'mailtemp': 1, 'meltmail': 1,
        'mohmal': 1, 'mytemp': 1, 'sharklasers': 1, 'tempail': 1, 'tempemail': 1, 'tempinbox': 1,
        'tempmail': 1, 'temp-mail': 1, 'tempmailer': 1, 'tempmailo': 1, 'temporaryemail': 1,
        'throwam': 1, 'throwaway': 1, 'throwawaymail': 1, 'tmpmail': 1, 'tmpeml': 1, 'trashmail': 1,
        'trashymail': 1, 'wegwerfmail': 1, 'yopmail': 1, 'mailcatch': 1, 'minuteinbox': 1,
        'emailfake': 1, 'burnermail': 1, 'inboxkitten': 1, 'dropmail': 1, 'spamgourmet': 1
    };

    var reservedTlds = { test: 1, invalid: 1, localhost: 1, example: 1, local: 1, onion: 1, internal: 1 };

    function domainOf(email) {
        var value = String(email || '').trim().toLowerCase();
        var at = value.lastIndexOf('@');
        if (at === -1) return '';
        return value.slice(at + 1).replace(/\.+$/, '');
    }

    function isDisposable(domain) {
        var parts = domain.split('.');
        var current = domain;
        if (blockedDomains[current]) return true;
        while (parts.length > 2) {
            parts.shift();
            current = parts.join('.');
            if (blockedDomains[current]) return true;
        }
        var labels = domain.split('.');
        for (var i = 0; i < labels.length; i++) {
            var label = labels[i].replace(/_/g, '-');
            if (blockedLabels[label] || blockedLabels[labels[i]]) return true;
        }
        return false;
    }

    function status(email) {
        var domain = domainOf(email);
        if (!domain || domain.indexOf('.') === -1) return 'invalid';
        if (/^\d{1,3}(?:\.\d{1,3}){3}$/.test(domain)) return 'invalid';
        if (!/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,24}$/.test(domain)) return 'invalid';
        var tld = domain.split('.').pop();
        if (reservedTlds[tld]) return 'invalid';
        if (isDisposable(domain)) return 'disposable';
        return 'ok';
    }

    function message(code) {
        if (code === 'disposable') return 'Temporary or disposable email addresses are not allowed. Use a permanent email.';
        if (code === 'unresolvable') return 'This email domain cannot receive mail. Please use a valid email provider.';
        return 'Enter a legitimate email domain.';
    }

    global.uiattendEmailDomain = {
        status: status,
        message: message
    };
})(window);
