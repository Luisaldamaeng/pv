function numberToWords(num) {
    if (num === 0) return 'cero';
    const ones = ['', 'un', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve',
        'diez', 'once', 'doce', 'trece', 'catorce', 'quince', 'dieciseis', 'diecisiete', 'dieciocho', 'diecinueve',
        'veinte', 'veintiun', 'veintidos', 'veintitres', 'veinticuatro', 'veinticinco', 'veintiseis', 'veintisiete', 'veintiocho', 'veintinueve'];
    const tens = ['', '', 'treinta', 'cuarenta', 'cincuenta', 'sesenta', 'setenta', 'ochenta', 'noventa'];
    const hundreds = ['', 'ciento', 'doscientos', 'trescientos', 'cuatrocientos', 'quinientos',
        'seiscientos', 'setecientos', 'ochocientos', 'novecientos'];

    function convertGroup(n) {
        if (n === 0) return '';
        if (n === 100) return 'cien';
        let result = '';
        const h = Math.floor(n / 100);
        const r = n % 100;
        if (h > 0) result += hundreds[h];
        if (r > 0) {
            if (result) result += ' ';
            if (r < 30) result += ones[r];
            else {
                const t = Math.floor(r / 10);
                const u = r % 10;
                result += tens[t];
                if (u > 0) result += ' y ' + ones[u];
            }
        }
        return result;
    }

    const intPart = Math.floor(Math.abs(num));
    const decPart = Math.round((Math.abs(num) - intPart) * 100);

    if (intPart === 0 && decPart === 0) return 'cero';

    let result = '';
    const millions = Math.floor(intPart / 1000000);
    const thousands = Math.floor((intPart % 1000000) / 1000);
    const units = intPart % 1000;

    if (millions === 1) result = 'un millon';
    else if (millions > 1) result = convertGroup(millions) + ' millones';

    if (thousands > 0) {
        if (thousands === 1) result += (result ? ' ' : '') + 'mil';
        else result += (result ? ' ' : '') + convertGroup(thousands) + ' mil';
    }

    if (units > 0) result += (result ? ' ' : '') + convertGroup(units);

    if (decPart > 0) {
        result += ' con ' + convertGroup(decPart);
        if (decPart === 1) result += ' guarani';
        else result += ' guaranies';
    } else {
        result += ' guaranies';
    }

    return result;
}