import React from 'react';
import { Select } from 'antd';

const CurrencySelector = ({ currencies, selectedCurrency, setSelectedCurrency }) => {
    return (
        <Select value={selectedCurrency} onChange={setSelectedCurrency} style={{ width: 120 }}>
            {currencies.map(currency => (
                <Select.Option key={currency} value={currency}>{currency}</Select.Option>
            ))}
        </Select>
    );
};

export default CurrencySelector;