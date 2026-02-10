import React, {useState} from 'react';
import {BrowserRouter, Link, Route, Routes} from 'react-router-dom';
import {Col, Drawer, Button, Menu} from 'antd';
import {MenuOutlined} from '@ant-design/icons'; // Importing the Menu (hamburger) icon
import MainPage from './MainPage';  // Ensure MainPage is also converted to TypeScript
import OrdersPageProvider from "./OrdersPage";  // Ensure OrdersPage is also converted to TypeScript

const App: React.FC = () => {
    const [visible, setVisible] = useState<boolean>(false);  // State with explicit boolean type

    const toggleDrawer = (): void => {  // Function with void return type
        setVisible(!visible);
    };

    return (
        <BrowserRouter>
            <Col span={24}>
                <Button
                    type="primary"
                    style={{
                        marginBottom: "16px",
                        position: "absolute",
                        top: "2.3%",
                        left: "1.5%",
                        zIndex: 2
                    }}
                    size={"small"}
                    onClick={toggleDrawer}
                    icon={<MenuOutlined/>}
                >
                    Menu
                </Button>
                <Drawer
                    title="Navigation Menu"
                    placement="left"
                    onClose={toggleDrawer}
                    visible={visible}
                >
                    <Menu
                        mode="inline"
                        style={{height: '100%', borderRight: 0}}
                    >
                        <Menu.Item key="1">
                            <Link to="/" onClick={toggleDrawer}>Main Page</Link>
                        </Menu.Item>
                        <Menu.Item key="2">
                            <Link to="/orders" onClick={toggleDrawer}>Orders</Link>
                        </Menu.Item>
                    </Menu>
                </Drawer>
                <Routes>
                    <Route path="/" element={<MainPage/>}/>
                    <Route path="/orders" element={<OrdersPageProvider/>}/>
                    {/* Uncomment and ensure OrderSummary is also converted if needed */}
                    {/* <Route path="/orders/:orderId" element={<OrderSummary />} /> */}
                </Routes>
            </Col>
        </BrowserRouter>
    );
};

export default App;
