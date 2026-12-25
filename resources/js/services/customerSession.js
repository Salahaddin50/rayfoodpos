const STORAGE_KEY = 'customer-session';

export function readCustomerSession() {
    try {
        const raw = localStorage.getItem(STORAGE_KEY);
        if (!raw) return null;
        const parsed = JSON.parse(raw);
        if (!parsed || !parsed.token || !parsed.whatsapp) return null;
        return parsed;
    } catch (e) {
        return null;
    }
}

export function isCustomerSignedIn() {
    return !!readCustomerSession();
}

export function customerSessionToken() {
    return readCustomerSession()?.token || '';
}

export function saveCustomerSession(payload) {
    const user = payload?.user || payload || {};
    const session = {
        token: payload?.token || user.token || '',
        whatsapp: user.whatsapp || '',
        branch_id: user.branch_id || null,
        online_user_id: user.online_user_id || null,
    };
    localStorage.setItem(STORAGE_KEY, JSON.stringify(session));
    if (session.whatsapp) {
        localStorage.setItem('online-whatsapp', session.whatsapp);
    }
    return session;
}

export function clearCustomerSession() {
    localStorage.removeItem(STORAGE_KEY);
}

export function splitWhatsapp(whatsapp) {
    const digits = String(whatsapp || '').replace(/\D/g, '');
    const codes = ['994', '966', '971', '91', '92', '90', '86', '81', '44', '49', '39', '34', '33', '7', '1'];
    for (const code of codes) {
        if (digits.startsWith(code) && digits.length > code.length) {
            return {
                countryCode: '+' + code,
                phoneNumber: digits.slice(code.length),
            };
        }
    }
    return {
        countryCode: '+994',
        phoneNumber: digits,
    };
}
