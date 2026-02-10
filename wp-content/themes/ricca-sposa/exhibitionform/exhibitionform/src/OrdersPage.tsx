import React, {useMemo, useState} from 'react';
import {
    MantineReactTable,
    MRT_ColumnFilterFnsState,
    MRT_ColumnFiltersState,
    MRT_PaginationState,
    MRT_SortingState,
    useMantineReactTable
} from 'mantine-react-table';
import {ClientOrder} from "./types";
import {Tooltip} from "antd";
import config from "./config/config";
import {QueryClient, QueryClientProvider, useQuery,} from '@tanstack/react-query';
import {IconRefresh} from "@tabler/icons-react";
import {ActionIcon} from "@mantine/core";

interface Params {
    columnFilterFns: MRT_ColumnFilterFnsState;
    columnFilters: MRT_ColumnFiltersState;
    globalFilter: string;
    sorting: MRT_SortingState;
    pagination: MRT_PaginationState;
}

type UserApiResponse = {
    data: Array<ClientOrder>;
    meta: {
        totalRowCount: number;
    };
};
const useGetOrders = ({
                          columnFilterFns,
                          columnFilters,
                          globalFilter,
                          sorting,
                          pagination,
                      }: Params) => {
    const fetchURL = new URL(
        `${config.apiUrl}/api/v1/client-orders`
    );
    fetchURL.searchParams.set(
        'start',
        `${pagination.pageIndex * pagination.pageSize}`,
    );
    fetchURL.searchParams.set('size', `${pagination.pageSize}`);
    fetchURL.searchParams.set('filters', JSON.stringify(columnFilters ?? []));
    fetchURL.searchParams.set(
        'filterModes',
        JSON.stringify(columnFilterFns ?? {}),
    );
    fetchURL.searchParams.set('globalFilter', globalFilter ?? '');
    fetchURL.searchParams.set('sorting', JSON.stringify(sorting ?? []));

    return useQuery<UserApiResponse>({
        queryKey: ['client-orders', fetchURL.href],
        queryFn: () => fetch(fetchURL.href).then((res) => res.json()),
        keepPreviousData: true,
        staleTime: 30_000
    });
};
const fetchManagers = async () => {
    const response = await fetch(`${config.apiUrl}/api/v1/managers`);
    if (!response.ok) throw new Error('Network response was not ok');
    return response.json();
};

const fetchClients = async () => {
    const response = await fetch(`${config.apiUrl}/api/v1/clients`);
    if (!response.ok) throw new Error('Network response was not ok');
    return response.json();
};

const useDynamicColumns = () => {
    const {data: managers, isError: isManagersError, isLoading: isManagersLoading} = useQuery({
        queryKey: ['managers'],
        queryFn: fetchManagers,
    });

    const {data: clients, isError: isClientsError, isLoading: isClientsLoading} = useQuery({
        queryKey: ['clients'],
        queryFn: fetchClients,
    });

    const columns = useMemo(() => [
        {accessorKey: 'ID', header: 'ID'},
        {accessorKey: 'date', header: 'Date'},
        {
            accessorFn: (row)=> {
                console.log("ROW IS",row);
                if(row.author) {
                    return row.author.display_name;
                }
                return "";
            },
            header: 'Manager',
            filterFn: 'equals',
            mantineFilterSelectProps: {
                data: managers?.map(manager => ({value: manager.ID, label: manager.display_name})) || [],
            },
            filterVariant: 'select',
        },
        {
            accessorKey: 'client.post_title',
            header: 'Client',
            filterFn: 'equals',
            mantineFilterSelectProps: {
                data: clients?.map(client => ({value: client.ID, label: client.name})) || [],
            },
            filterVariant: 'select',
        },
        {
            accessorKey: 'orderItems',
            header: "Items",
        },
        {accessorKey: 'order_data.totalDeliveryPrice', header: 'Delivery Price'},
        {accessorKey: 'order_data.totalOrderPrice', header: 'Total Price'},
        {accessorKey: 'order_data.orderNotes', header: 'Order Notes'},
    ], [managers, clients]);

    return {
        columns,
        isManagersError,
        isManagersLoading,
        isClientsError,
        isClientsLoading,
    };
};

const OrdersPage = () => {

    const [columnFilters, setColumnFilters] = useState<MRT_ColumnFiltersState>(
        [],
    );

    const [globalFilter, setGlobalFilter] = useState('');
    const [sorting, setSorting] = useState<MRT_SortingState>([]);
    const [pagination, setPagination] = useState<MRT_PaginationState>({
        pageIndex: 0,
        pageSize: 10,
    });
    const {columns, isManagersError, isClientsError} = useDynamicColumns();
    const [columnFilterFns, setColumnFilterFns] = //filter modes
        useState<MRT_ColumnFilterFnsState>(
            Object.fromEntries(
                columns.map(({accessorKey}) => [accessorKey, 'contains']),
            ),
        );
    const {data, isError, isFetching, isLoading, refetch} = useGetOrders({
        columnFilterFns,
        columnFilters,
        globalFilter,
        pagination,
        sorting,
    });
    const fetchedClientOrders = data?.data ?? [];
    const totalRowCount = data?.meta?.totalRowCount ?? 0;

    const table = useMantineReactTable({
        columns,
        data: fetchedClientOrders,
        enableColumnFilterModes: true,
        columnFilterModeOptions: ['contains', 'startsWith', 'endsWith'],
        initialState: {showColumnFilters: true},
        manualFiltering: true,
        manualPagination: true,
        manualSorting: true,
        mantineToolbarAlertBannerProps: isError
            ? {
                color: 'red',
                children: 'Error loading data',
            }
            : undefined,
        onColumnFilterFnsChange: setColumnFilterFns,
        onColumnFiltersChange: setColumnFilters,
        onGlobalFilterChange: setGlobalFilter,
        onPaginationChange: setPagination,
        onSortingChange: setSorting,
        renderTopToolbarCustomActions: () => (
            <Tooltip label="Refresh Data">
                <ActionIcon onClick={() => refetch()}>
                    <IconRefresh/>
                </ActionIcon>
            </Tooltip>
        ),
        rowCount: totalRowCount,
        state: {
            columnFilterFns,
            columnFilters,
            globalFilter,
            isLoading,
            pagination,
            showAlertBanner: isError,
            showProgressBars: isFetching,
            sorting,
        },
    });

    return <MantineReactTable table={table}/>;
};
const queryClient = new QueryClient();

const OrdersPageProvider = () => (
    <QueryClientProvider client={queryClient}>
        <OrdersPage/>
    </QueryClientProvider>
);

export default OrdersPageProvider;
