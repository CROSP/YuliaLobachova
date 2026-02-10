export type ClientInfo = {
    name: string;
    contact_person: string;
    phone: string;
    email: string;
    country: string;
    city: string;
    boutiqueName: string;
};

export type ClientOrder = {
    sizeSystem: string;
    totalDeliveryPrice: string;
    totalOrderPrice: string;
    clientInfo: ClientInfo;
    currency: string;
    items: Dress[];
    orderNotes: string;
};


export interface Dress {
    key: string;
    id: string;
    title: string;
    uniqueId: string;
    collection: string;
    size: number;
    images: string[];
    price: Record<string, string | number>;
    originalPrice: Record<string, number>;
    modelName: string;
    model: string;
    color: string;
    editableDeliveryPrice: number;
    quantity: number;
    note: string;
    accessories: Accessory[];
}

export interface Accessory {
    name: string;
    prices: Record<string, number>;
    selected: boolean;
    editablePrice: Record<string, number>;
}