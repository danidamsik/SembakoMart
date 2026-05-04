export const formatCurrency = (value, options = {}) => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
    ...options,
}).format(Number(value ?? 0));

export const formatCompactCurrency = (value) => formatCurrency(value, {
    notation: 'compact',
    maximumFractionDigits: 1,
});
