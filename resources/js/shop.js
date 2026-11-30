export const money = value => new Intl.NumberFormat('ru-RU', {
	style: 'currency',
	currency: 'RUB',
	maximumFractionDigits: 2
}).format(Number(value) / 100);
export const sizeLabel = value => String(Number(value)).replace('.', ',');
export const dateLabel = date => String(date).slice(0, 10).split('-').reverse().join('.');
