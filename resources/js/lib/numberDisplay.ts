/** Remove padding from a decimal display without changing its rounding or separators. */
export function trimDecimalZeros(formatted: string | null | undefined): string {
    return formatted?.replace(/([.,]\d*?[1-9])0+$|[.,]0+$/, '$1') ?? '';
}

/** Format numeric API fields for text only; never use this result as a form value. */
export function displayNumber(value: number | string | null | undefined, maximumFractionDigits = 4): string {
    if (value === null || value === undefined || value === '') return '0';
    const number = typeof value === 'string' ? Number(value.replace(/\s/g, '').replace(',', '.')) : value;
    if (!Number.isFinite(number)) return String(value);
    return new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 0, maximumFractionDigits }).format(number);
}
