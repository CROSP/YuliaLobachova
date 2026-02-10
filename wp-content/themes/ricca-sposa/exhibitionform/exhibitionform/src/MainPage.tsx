import React, {forwardRef, useCallback, useEffect, useImperativeHandle, useMemo, useRef, useState} from 'react';
import {
    AutoComplete,
    Button,
    Carousel,
    Checkbox,
    Col,
    Form,
    Image,
    Input,
    InputNumber,
    message,
    Row,
    Select,
    Table,
    Typography
} from 'antd';
import {DeleteOutlined, LeftOutlined, RightOutlined} from '@ant-design/icons';
import {v4 as uuidv4} from 'uuid';
import ImageUpload from "./ImageUpload";
import config from "./config/config";
import {getNonce} from "./utils/helpers";
import {Dress} from "./types";

const {Option} = Select;
const {TextArea} = Input;
const {Text} = Typography;

function castValueToDouble(obj) {
    for (let key in obj) {
        if (obj.hasOwnProperty(key)) {
            if (typeof obj[key] === 'string') {
                obj[key] = parseFloat(obj[key].replace(/\s/g, ''));
            } else {
                obj[key] = parseFloat(obj[key]);
            }
        }
    }
    return obj;
}



interface ClientInfoFormProps {
    onFormValuesChange: (values: any) => void;
    onFormChangeValidate: (isValid: boolean) => void;
}

interface CustomCarouselProps {
    images: string[];
}

const SIZE_OPTIONS = {
    "eur": [34, 36, 38, 40, 42, 44, 46, 48, 50, 52, 54, 56, 58, 60],
    "usa": [4, 6, 8, 10, 12, 14, 16, 18, 20, 22, 24, 26, 28, 30],
};

const COLOR_OPTIONS = ['Original', 'Ivory', 'Light Nude'];

const fetchDresses = async (keyword: string): Promise<Dress[]> => {
    const response = await fetch(`${config.apiUrl}/api/v1/dresses?keyword=${keyword}`, {
        headers: {
            'X-WP-Nonce': getNonce(), 'Content-Type': 'application/json',
        }
    });
    if (!response.ok) {
        throw new Error('Failed to fetch dresses');
    }
    const data = await response.json();
    return data.map((item: any) => ({
        key: `${item.title} - (${item.collection})`,
        id: item.id,
        title: item.title,
        uniqueId: uuidv4(),
        collection: item.collection,
        size: 38,
        images: item.images,
        price: { usd: item.price_data ? item.price_data.price : 0, eur: item.price_data ? item.price_data.price : 0 },
        originalPrice: { usd: item.price_data ? item.price_data.price : 0, eur: item.price_data ? item.price_data.price : 0 },
        modelName: item.price_data ? item.price_data.modelName : "",
        model: item.price_data ? item.price_data.model : "",
        color: 'Original',
        editableDeliveryPrice: parseFloat(item.delivery_price) || 0,
        quantity: 1,
        note: '',
        accessories: item.price_data ? item.price_data.accessories.map((acc: any) => ({
            name: acc.accessories_name,
            prices: { usd: acc.prices, eur: acc.prices },
            selected: false,
            editablePrice: { usd: acc.prices, eur: acc.prices },
        })) : [],
    }));
};

function debounce(func, wait) {
    let timeout;

    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };

        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

const CustomCarousel = ({images}) => {
    const carouselRef = useRef();

    return (<div style={{position: 'relative'}}>
        <Button
            shape="circle"
            icon={<LeftOutlined/>}
            onClick={() => carouselRef.current.prev()}
            style={{position: 'absolute', left: 0, top: '50%', transform: 'translateY(-50%)', zIndex: 1}}
        />
        <Carousel ref={carouselRef} style={{maxWidth: '200px'}} infinite={false}>
            {(images ? images : []).map((image, index) => (<Image key={index} src={image}/>))}
        </Carousel>
        <Button
            shape="circle"
            icon={<RightOutlined/>}
            onClick={() => carouselRef.current.next()}
            style={{position: 'absolute', right: 0, top: '50%', transform: 'translateY(-50%)', zIndex: 1}}
        />
    </div>);
};
const ClientInfoForm = forwardRef(({onFormValuesChange, onFormChangeValidate}, ref) => {
    const [form] = Form.useForm();
    const stylesInput = {marginBottom: 0}
    useImperativeHandle(ref, () => ({
        resetForm: () => {
            form.resetFields();
        },
    }));

    return (<Form
        form={form}
        name="clientInfo"
        layout="vertical"
        onValuesChange={(_, allValues) => {
            form
                .validateFields(["name", "email", "phone", "country"])
                .then(() => {
                    console.log("ALL FIELDS ARE FILLED")
                    onFormChangeValidate(true)
                })
                .catch((e) => {
                    console.log("FIELDS ARE NOT FILLED")
                    onFormChangeValidate(e.errorFields.length == 0)
                });
            onFormValuesChange(allValues);
        }}
        autoComplete="off"
    >
        <Row gutter={16}>
            <Col span={12} md={6}>
                <Form.Item
                    style={stylesInput}
                    label="Company Name"
                    name="name"
                    rules={[{required: true, message: 'Please input the client\'s name!'}]}
                >
                    <Input placeholder="Name"/>
                </Form.Item>
            </Col>
            <Col span={12} md={6}>
                <Form.Item
                    style={stylesInput}
                    label="Contact person"
                    name="contact_person"
                    rules={[{required: false, message: 'Please input the client\'s name!'}]}
                >
                    <Input placeholder="Contact person"/>
                </Form.Item>
            </Col>
            <Col span={12} md={6}>
                <Form.Item
                    style={stylesInput}
                    label="Phone"
                    name="phone"
                    rules={[{required: true, message: 'Please input the client\'s phone!'}]}
                >
                    <Input placeholder="Phone"/>
                </Form.Item>
            </Col>
            <Col span={12} md={6}>
                <Form.Item
                    style={stylesInput}
                    label="Email"
                    name="email"
                    rules={[{type: 'email', message: 'The input is not valid E-mail!'}, {
                        required: true, message: 'Please input the client\'s email!'
                    }]}
                >
                    <Input placeholder="Email"/>
                </Form.Item>
            </Col>
            <Col span={12} md={6}>
                <Form.Item
                    style={stylesInput}
                    label="Address"
                    name="address"
                    rules={[{required: false, message: 'Please input the client\'s address!'}]}
                >
                    <Input placeholder="Address"/>
                </Form.Item>
            </Col>
            <Col span={12} md={6}>
                <Form.Item
                    style={stylesInput}
                    label="Country"
                    name="country"
                    rules={[{required: true, message: 'Please input the client\'s address!'}]}
                >
                    <Input placeholder="Country"/>
                </Form.Item>
            </Col>
            <Col span={12} md={6}>
                <Form.Item
                    style={stylesInput}
                    label="City"
                    name="city"
                    rules={[{required: false, message: 'Please input the client\'s address!'}]}
                >
                    <Input placeholder="City"/>
                </Form.Item>
            </Col>
            <Col span={12} md={6}>
                <Form.Item
                    style={stylesInput}
                    label="Post Code"
                    name="post_code"
                    rules={[{required: false, message: 'Please input the client\'s address!'}]}
                >
                    <Input placeholder="Post Code"/>
                </Form.Item>
            </Col>
            <Col span={12} md={6}>
                <Form.Item
                    style={stylesInput}
                    label="Fax"
                    name="fax"
                    rules={[{required: false, message: 'Please input the client\'s address!'}]}
                >
                    <Input placeholder="Fax"/>
                </Form.Item>
            </Col>
            <Col span={12} md={6}>
                <Form.Item
                    style={stylesInput}
                    label="Boutique Name"
                    name="boutiqueName"
                >
                    <Input placeholder="Boutique Name"/>
                </Form.Item>
            </Col>
            <Col span={12} md={6}>
                <Form.Item
                    style={stylesInput}
                    label="Website"
                    name="website"
                >
                    <Input placeholder="Website"/>
                </Form.Item>
            </Col>
        </Row>
    </Form>);
});

const MainPage = () => {
    const [currency, setCurrency] = useState('usd');
    const [options, setOptions] = useState([]);
    const [addedItems, setAddedItems] = useState([]);
    const [clientInfo, setClientInfo] = useState({});
    const [orderNotes, setOrderNotes] = useState(''); // Direct state for order notes
    const clientInfoFormRef = useRef(null);
    const [searchText, setSearchText] = useState(''); // State to manage AutoComplete input value
    const calculateTotalPrice = (item) => {
        // Start by ensuring that the base item price is a number, default to 0 if not
        let itemPrice = parseFloat(item.price[currency.toLowerCase()]) || 0;
        let totalPrice = itemPrice * item.quantity;

        // Add the price of each selected accessory, also multiplied by the main item's quantity
        item.accessories.forEach(acc => {
            if (acc.selected) {
                let accessoryPrice = parseFloat(acc.editablePrice[currency.toLowerCase()]) || 0;
                totalPrice += accessoryPrice * item.quantity;
            }
        });

        // Include editable delivery price multiplied by the item quantity
        let deliveryPrice = parseFloat(item.editableDeliveryPrice) || 0;
        totalPrice += deliveryPrice * item.quantity;

        return totalPrice.toFixed(2); // Return the total price formatted as a fixed decimal string
    };
    const handleImageDelete = (uniqueId, imageUrl) => {
        setAddedItems(items => items.map(item => {
            if (item.uniqueId === uniqueId) {
                return {...item, images: item.images.filter(image => image !== imageUrl)};
            }
            return item;
        }));
    };
    const onSelect = (value, option) => {
        setAddedItems(prevItems => [...prevItems, {...option.data, uniqueId: uuidv4()}]);

        setSearchText(''); // Clear the input after selection
    };

    const debouncedFetch = useCallback(debounce(async (keyword) => {
        if (keyword.length < 2) {
            setOptions([]);
            return;
        }

        const dresses = await fetchDresses(keyword);
        setOptions(dresses.map(dress => ({
            value: `${dress.title} - ${dress.modelName} (${dress.collection})`,
            label: `${dress.title} - ${dress.modelName} (${dress.collection})`,
            data: dress,
        })));
    }, 500), []);

    const onSearch = (value) => {
        setSearchText(value); // Update the searchText state with current input
        debouncedFetch(value);
    };
    const totalDeliveryPrice = useMemo(() => {
        return addedItems.reduce((total, item) => {
            return total + (item.editableDeliveryPrice * item.quantity);
        }, 0).toFixed(2);
    }, [addedItems]);

    const totalOrderPrice = useMemo(() => {
        return addedItems.reduce((total, item) => {
            let itemTotal = parseFloat(item.price[currency.toLowerCase()]) * item.quantity;

            item.accessories.forEach(acc => {
                if (acc.selected) {
                    itemTotal += parseFloat(acc.editablePrice[currency.toLowerCase()]) * item.quantity;
                }
            });
            itemTotal += (item.editableDeliveryPrice * item.quantity);

            return total + itemTotal;
        }, 0).toFixed(2);
    }, [addedItems, currency]);

    const [sizeSystem, setSizeSystem] = useState('eur'); // Default to 'eur'
    const toggleAccessorySelection = (itemId, accessoryName) => {
        setAddedItems(prev => prev.map(item => {
            if (item.uniqueId === itemId) {
                const updatedAccessories = item.accessories.map(acc => {
                    if (acc.name === accessoryName) {
                        return {...acc, selected: !acc.selected};
                    }
                    return acc;
                });
                return {...item, accessories: updatedAccessories};
            }
            return item;
        }));
    };
    const handleRemoveItem = (id) => {
        setAddedItems(prev => prev.filter(item => item.uniqueId !== id));
    };
    const updateAccessoryPrice = (uniqueId, accessoryName, newValue) => {
        setAddedItems(prevItems => prevItems.map(item => {
            if (item.uniqueId === uniqueId) { // Use uniqueId to find the correct item
                return {
                    ...item, accessories: item.accessories.map(acc => {
                        if (acc.name === accessoryName) {
                            return {
                                ...acc, editablePrice: {
                                    ...acc.editablePrice, [currency]: (newValue ? newValue.toString() : '0')
                                }
                            };
                        }
                        return acc;
                    })
                };
            }
            return item;
        }));
    };
    const updateItemPrice = (uniqueId, newValue) => {
        setAddedItems(prevItems => prevItems.map(item => {
            if (item.uniqueId === uniqueId) { // Compare using uniqueId
                return {
                    ...item, price: {...item.price, [currency]: (newValue ? newValue.toString() : '0')},
                };
            }
            return item;
        }));
    };
    useEffect(() => {
        setAddedItems(items => items.map(item => ({
            ...item, // Update the item price if necessary or handle it directly in render
            accessories: item.accessories.map(acc => ({
                ...acc, // Assuming acc.prices already has the price for each currency
                editablePrice: {...acc.editablePrice, [currency]: acc.prices[currency]},
            })),
        })));
    }, [currency]);
    const resetData = () => {
        setAddedItems([]);
        setSearchText("");
        setOrderNotes("")
        setOptions([])
        clientInfoFormRef.current.resetForm();
    }
    const addEmptyRow = () => {
        setAddedItems(prevItems => [...prevItems, {
            isEditable: true, uniqueId: uuidv4(), // Ensure a unique ID for each row
            model: '', // Editable model name initialized as empty
            modelName: '', size: 38, // Default size, adjust as necessary
            color: 'Original', // Default color
            quantity: 1, // Default quantity
            price: {usd: '0', eur: '0', gbp: '0'}, // Default price in all currencies
            originalPrice: {usd: '0', eur: '0', gbp: '0'}, // Default original price
            accessories: [], // No accessories by default
            images: [], // No images by default
            note: '', // Empty note
        }]);
    };
    useEffect(() => {
        const updateSizesToEquivalentInNewSystem = addedItems.map(item => {
            const currentSizeIndex = SIZE_OPTIONS[sizeSystem === 'eur' ? 'usa' : 'eur'].indexOf(item.size);
            const newSize = SIZE_OPTIONS[sizeSystem][currentSizeIndex] || SIZE_OPTIONS[sizeSystem][0]; // Fallback to the first size if out of bounds
            return {...item, size: newSize};
        });

        setAddedItems(updateSizesToEquivalentInNewSystem);
    }, [sizeSystem]);
    const handleImageUpload = (uniqueId, url) => {
        setAddedItems(items => items.map(item => {
            if (item.uniqueId === uniqueId) {
                return {...item, images: [...item.images, url]}; // Add new image URL to the item's images array
            }
            return item;
        }));
    };
    const handleOrderSubmit = async () => {
        const orderData = {
            sizeSystem, totalDeliveryPrice, totalOrderPrice, clientInfo, currency, items: addedItems, orderNotes,
        };


        try {
            console.log(orderData);
            const response = await fetch(`${config.apiUrl}/dresses/v1/clientorder`, {
                method: 'POST', headers: {
                    'X-WP-Nonce': getNonce(), 'Content-Type': 'application/json',
                }, body: JSON.stringify(orderData),
            });

            if (!response.ok) {
                message.error('Failed to create an order contact an administrator', 2, () => {

                });

            }

            // Show success message before reloading
            message.success('Order created successfully.', 3, () => {
                // Reload the page to reset all states and forms
                resetData()
            });

        } catch (error) {
            console.error('Failed to submit the order:', error);
            message.error('Failed to create the order.');
        }
    };
    const [requireAllFieldCompleted, setRequireAllFieldCompleted] = useState(false);

    const updateItem = (uniqueId, key, value) => {
        const updatedItems = addedItems.map(item => {
            if (item.uniqueId === uniqueId) {
                return {...item, [key]: value};
            }
            return item;
        });

        setAddedItems(updatedItems);
    };
    const updateDeliveryPrice = (uniqueId, newDeliveryPrice) => {
        setAddedItems(prevItems => prevItems.map(item => {
            if (item.uniqueId === uniqueId) {
                return {
                    ...item, editableDeliveryPrice: newDeliveryPrice
                };
            }
            return item;
        }));
    };
    const columns = [{
        title: 'Photo', dataIndex: 'images', key: 'photo', render: (text, record) => (record.isEditable ? <ImageUpload
            uniqueId={record.uniqueId}
            images={record.images}
            onImageUpload={handleImageUpload}
            onImageDelete={handleImageDelete}
        /> : <CustomCarousel images={record.images}/>),
    }, {
        title: 'Model/Name', dataIndex: 'model', key: 'model', width: '15%', render: (text, record) => {
            // Use the isEditable flag to determine if the field should be editable
            if (record.isEditable) {
                return (<Input
                    value={record.model}
                    onChange={(e) => updateItem(record.uniqueId, 'model', e.target.value)}
                    placeholder="Model Name"
                />);
            } else {
                // For non-editable items, just display the model name as text
                return <span>{record.model}</span>;
            }
        },
    }, {
        title: 'Price', dataIndex: 'price', width: "10%", key: 'price', render: (text, record) => (<>
            {!record.isEditable && <Text>{record.originalPrice[currency]} {currency.toUpperCase()}</Text>}
            <br/>
            <InputNumber
                value={record.price[currency]}
                formatter={value => `${value}`.replace(/\D/g, '')}
                parser={value => value.replace(/\$\s?|(,*)/g, '')}
                onChange={(value) => updateItemPrice(record.uniqueId, value)}
            /> {currency.toUpperCase()}
        </>),
    }, {
        title: 'Size', key: 'size', dataIndex: 'size', width: '5%', render: (text, record) => (<Select
            value={record.size} // Controlled component with `value`
            style={{width: 90}}
            onChange={(newSize) => updateItem(record.uniqueId, 'size', newSize)}
        >
            {SIZE_OPTIONS[sizeSystem].map(size => (<Option key={size} value={size}>{size}</Option>))}
        </Select>),
    }, {
        title: 'Color', key: 'color', width: '5%', dataIndex: 'color', render: (text, record) => (<Select
            defaultValue={record.color || COLOR_OPTIONS[0]} // Default to the first color option or a predefined value
            style={{width: 120}}
            onChange={(value) => updateItem(record.uniqueId, 'color', value)}
        >
            {COLOR_OPTIONS.map(color => (<Option key={color} value={color}>{color}</Option>))}
        </Select>),
    },

        {
            title: 'Quantity',
            width: '2%',
            class: "table",
            dataIndex: 'quantity',
            key: 'quantity',
            render: (text, record) => (<InputNumber
                min={1}
                style={{maxWidth: "50px"}}
                value={record.quantity}
                onChange={(value) => updateItem(record.uniqueId, 'quantity', value)}
            />),
        }, {
            title: 'Delivery Price',
            dataIndex: 'editableDeliveryPrice',
            key: 'deliveryPrice',
            render: (editableDeliveryPrice, record) => (<InputNumber
                min={0}
                value={editableDeliveryPrice}
                onChange={value => updateDeliveryPrice(record.uniqueId, value)}
                style={{width: '100%'}}
            />),
        }, {
            title: 'Accessories',
            dataIndex: 'accessories',
            width: '20%',
            class: "table",
            key: 'accessories',
            render: (accessories, record) => (<div style={{minWidth: "140px"}}>
                {accessories.map((acc, index) => (<div key={index}>
                    <Checkbox
                        checked={acc.selected}
                        onChange={() => toggleAccessorySelection(record.uniqueId, acc.name)}
                    >
                        {acc.name} - {acc.prices[currency]} {currency.toUpperCase()}
                    </Checkbox>
                    {acc.selected && (<>
                        <InputNumber
                            value={parseFloat(acc.editablePrice[currency])}
                            onChange={(value) => updateAccessoryPrice(record.uniqueId, acc.name, value)}
                        /> {currency.toUpperCase()}
                    </>)}
                </div>))}
            </div>),
        }, {
            title: 'Note',
            class: "table",
            width: '15%',
            dataIndex: 'note',
            key: 'note',
            render: (text, record) => (<TextArea
                defaultValue={record.note}
                style={{minWidth: "100px"}}
                onBlur={(e) => updateItem(record.uniqueId, 'note', e.target.value)}
            />),
        }, {
            title: 'Total Price',
            key: 'totalPrice',
            width: '15%',
            class: "table",
            render: (text, record) => `${calculateTotalPrice(record)} ${currency.toUpperCase()}`,
        }, {
            title: 'Action', key: 'action', render: (text, record) => (<Button
                icon={<DeleteOutlined/>}
                onClick={() => handleRemoveItem(record.uniqueId)}
                type="danger"
            />),
        }];
    const handleFormValuesChange = (newFormValues) => {
        setClientInfo(newFormValues);
    };

    return (<Col span={24} style={{padding: '20px'}}>
        <Row align={"middle"}>
            <Col md={10} span={24}>
                <Row>
                    <Col span={20} xs={23} sm={23}>
                        <Typography.Title style={{width: "100%", marginBottom: 10, marginTop: 0, paddingLeft: "3.5em"}}
                                          level={3}>Client Order
                            Form
                        </Typography.Title>
                        <AutoComplete
                            style={{width: "100%", marginBottom: 10}}
                            options={options}
                            onSelect={onSelect}
                            value={searchText}
                            onSearch={onSearch}
                            onChange={setSearchText}
                            placeholder="Search for a dress"
                            allowClear
                        />
                        <Row align={"middle"}>
                            <Col span={12}>
                                <div>Currency</div>
                                <Select
                                    defaultValue={currency}
                                    style={{marginBottom: 10}}
                                    onChange={value => setCurrency(value)}
                                >
                                    <Option value="usd">USD</Option>
                                    <Option value="eur">EUR</Option>
                                    <Option value="gbp">GBP</Option>
                                </Select>
                            </Col>
                            <Col span={12}>
                                <div>Size system</div>
                                <Select
                                    defaultValue={sizeSystem}
                                    style={{width: 120, marginRight: 10}} // Added some right margin for spacing
                                    onChange={(value) => setSizeSystem(value)}
                                >
                                    <Option value="eur">EUR</Option>
                                    <Option value="usa">USA</Option>
                                </Select>
                            </Col>
                        </Row>
                        <Row>
                            <Row style={{marginBottom: 16, textAlign: "right"}}>
                                <Col span={24}>
                                    <Button type="primary" onClick={addEmptyRow}>
                                        Add Unlisted Dress
                                    </Button>
                                </Col>
                            </Row>
                        </Row>
                    </Col>
                    <Col xs={0} sm={0} span={4} style={{textAlign: "right"}}>

                    </Col>
                </Row>
            </Col>
            <Col span={24} md={14}>
                <ClientInfoForm
                    ref={clientInfoFormRef}
                    onFormChangeValidate={setRequireAllFieldCompleted}
                    onFormValuesChange={handleFormValuesChange}
                />
            </Col>
        </Row>
        <Row>
            <Col span={24}>
                <Table scroll={{x: "scroll"}} pagination={false} dataSource={addedItems} columns={columns} rowKey="id"/>

            </Col>
            <Col span={12} sm={24} xs={24} style={{"marginTop": "1em"}}>
                <AutoComplete
                    style={{width: "100%", marginBottom: 10}}
                    options={options}
                    onSelect={onSelect}
                    value={searchText}
                    onSearch={onSearch}
                    onChange={setSearchText}
                    placeholder="Search for a dress"
                    allowClear
                />
            </Col>
            <Col span={24}>
                <Typography.Text strong>Total Delivery
                    Price: {totalDeliveryPrice} {currency.toUpperCase()}</Typography.Text>
            </Col>
            <Col span={24}>
                <Typography.Text strong>Total Order Price: {totalOrderPrice} {currency.toUpperCase()}</Typography.Text>
            </Col>
        </Row>
        <Row>

            <Col span={24}>
                <Typography.Title level={5}>Order Notes</Typography.Title>
                <TextArea
                    rows={4}
                    value={orderNotes}
                    onChange={e => setOrderNotes(e.target.value)}
                    placeholder="Add any additional notes here..."
                />
            </Col>
        </Row>
        <Row style={{marginTop: 20, textAlign: "right"}}>
            <Col span={24}>
                <Button type="primary" disabled={!requireAllFieldCompleted} onClick={handleOrderSubmit}>
                    Submit Order
                </Button>
            </Col>
        </Row>

    </Col>);
};

export default MainPage;