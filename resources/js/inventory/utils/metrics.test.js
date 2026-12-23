import test from 'node:test';
import assert from 'node:assert/strict';
import {
    parseMetric,
    aggregateMetrics,
    numericMetricValue,
    parseCharges,
    stepCharges,
} from './metrics.js';

test('parseMetric parses currency, weights, prefixes, commas, and bare numbers', () => {
    assert.deepEqual(parseMetric('50 gp'), { value: 50, unit: 'gp', prefix: false });
    assert.deepEqual(parseMetric('2.5lb'), { value: 2.5, unit: 'lb', prefix: false });
    assert.deepEqual(parseMetric('1,200 cr'), { value: 1200, unit: 'cr', prefix: false });
    assert.deepEqual(parseMetric('$12.50'), { value: 12.5, unit: '$', prefix: true });
    assert.deepEqual(parseMetric('10'), { value: 10, unit: '', prefix: false });
    assert.equal(parseMetric('priceless'), null);
    assert.equal(parseMetric(''), null);
});

test('aggregateMetrics multiplies by amount and groups by normalized unit', () => {
    const items = [
        { amount: 2, effective_price: '50 GP', effective_weight: '1.5 lb' },
        { amount: 1, effective_price: '25 gp', effective_weight: '2 lb' },
        { amount: 3, effective_price: '10 sp', effective_weight: 'priceless' },
    ];

    const prices = aggregateMetrics(items, 'effective_price');
    assert.equal(prices.unparsedCount, 0);
    assert.equal(prices.totals.length, 2);
    assert.equal(prices.formatted, '125 gp, 30 sp');

    const weights = aggregateMetrics(items, 'effective_weight');
    assert.equal(weights.unparsedCount, 1);
    assert.equal(weights.formatted, '5 lb');
});

test('numericMetricValue returns numeric value or null', () => {
    assert.equal(numericMetricValue('150 gp'), 150);
    assert.equal(numericMetricValue('unknown'), null);
});

test('parseCharges and stepCharges handle fraction and single integer charges', () => {
    assert.deepEqual(parseCharges('3/5'), { current: 3, max: 5 });
    assert.deepEqual(parseCharges('4'), { current: 4, max: null });
    assert.equal(parseCharges('once per dawn'), null);

    assert.equal(stepCharges('3/5', -1), '2/5');
    assert.equal(stepCharges('0/5', -1), '0/5');
    assert.equal(stepCharges('5/5', 1), '5/5');
    assert.equal(stepCharges('2', 1), '3');
    assert.equal(stepCharges('0', -1), '0');
    assert.equal(stepCharges('daily', 1), null);
});

test('decimal commas are not mistaken for thousands separators', () => {
    assert.equal(parseMetric('1,5 kg').value, 1.5);
    assert.equal(parseMetric('0,125 kg').value, 0.125);
    assert.equal(parseMetric('€ 1.234,50').value, 1234.5);
    assert.equal(parseMetric('$1,234.50').value, 1234.5);
    assert.equal(parseMetric('1,,2 kg'), null);
    assert.equal(parseMetric('12,34,56 gp'), null);
});
