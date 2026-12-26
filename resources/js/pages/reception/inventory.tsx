import { Head, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    Minus,
    Package,
    PackageCheck,
    Plus,
    Search,
    ShoppingCart,
    Sparkles,
    Truck,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { toast } from 'sonner';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';

type InventoryItemRow = {
    id: number;
    sku: string | null;
    name: string;
    category: string;
    category_label: string;
    unit: string;
    stock_quantity: number;
    reorder_level: number;
    reorder_quantity: number;
    unit_cost_cents: number;
    lot_number: string | null;
    expires_at: string | null;
    storage_location: string | null;
    supplier_id: number | null;
    supplier_name: string | null;
    is_out_of_stock: boolean;
    is_low_stock: boolean;
    is_expired: boolean;
    is_expiring_soon: boolean;
};

type SupplierRow = {
    id: number;
    name: string;
    email: string | null;
    phone: string | null;
    lead_time_days: number;
};

type PurchaseOrderRow = {
    id: number;
    order_number: string;
    supplier_name: string;
    status: string;
    status_label: string;
    total_cents: number;
    expected_delivery_date: string | null;
    ordered_at: string | null;
    received_at: string | null;
    notes: string | null;
    items: {
        id: number;
        item_name: string;
        unit: string;
        quantity_ordered: number;
        quantity_received: number;
        unit_cost_cents: number;
    }[];
};

type MovementRow = {
    id: number;
    item_name: string;
    unit: string;
    type: string;
    quantity_delta: number;
    balance_after: number;
    reason: string | null;
    recorder_name: string;
    created_at: string | null;
};

type InventoryProps = {
    filter: string;
    search: string;
    stats: {
        total_skus: number;
        low_stock_count: number;
        expiring_count: number;
        open_orders_count: number;
        total_value_cents: number;
    };
    items: InventoryItemRow[];
    suppliers: SupplierRow[];
    orders: PurchaseOrderRow[];
    recentMovements: MovementRow[];
};

function formatEur(cents: number): string {
    return `€${(cents / 100).toFixed(2)}`;
}

export default function ReceptionInventory({
    filter,
    search,
    stats,
    items,
    suppliers,
    orders,
    recentMovements,
}: InventoryProps) {
    const [query, setQuery] = useState(search);
    const [itemModalOpen, setItemModalOpen] = useState(false);
    const [supplierModalOpen, setSupplierModalOpen] = useState(false);

    const itemForm = useForm({
        supplier_id: suppliers[0] ? String(suppliers[0].id) : '',
        sku: '',
        name: '',
        category: 'consumables',
        unit: 'scatola',
        stock_quantity: '10',
        reorder_level: '3',
        reorder_quantity: '10',
        unit_cost_eur: '18.50',
        lot_number: '',
        expires_at: '',
        storage_location: '',
    });

    const supplierForm = useForm({
        name: '',
        email: '',
        phone: '',
        lead_time_days: '2',
    });

    const applyFilter = (nextFilter: string, nextSearch = query) => {
        router.get(
            '/inventory',
            { filter: nextFilter, q: nextSearch },
            { preserveScroll: true, preserveState: true },
        );
    };

    const handleSearch = (e: FormEvent) => {
        e.preventDefault();
        applyFilter(filter, query);
    };

    const adjustStock = (itemId: number, type: 'in' | 'out', quantity = 1) => {
        router.post(
            `/inventory/items/${itemId}/adjust`,
            { type, quantity },
            {
                preserveScroll: true,
                onSuccess: () =>
                    toast.success(
                        type === 'out'
                            ? 'Scarico registrato in magazzino'
                            : 'Carico registrato in magazzino',
                    ),
            },
        );
    };

    const reorderAllLowStock = () => {
        router.post(
            '/inventory/orders/reorder-low-stock',
            {},
            {
                preserveScroll: true,
                onSuccess: () =>
                    toast.success(
                        'Ordini di riordino generati automaticamente per fornitore',
                    ),
            },
        );
    };

    const quickOrderItem = (item: InventoryItemRow) => {
        router.post(
            '/inventory/orders',
            {
                inventory_item_id: item.id,
                quantity: item.reorder_quantity,
                notes: `Riordino rapido ${item.name}`,
            },
            {
                preserveScroll: true,
                onSuccess: () =>
                    toast.success(`Ordine creato per ${item.name}`),
            },
        );
    };

    const receiveOrder = (orderId: number) => {
        router.post(
            `/inventory/orders/${orderId}/receive`,
            {},
            {
                preserveScroll: true,
                onSuccess: () =>
                    toast.success(
                        'Merce ricevuta: giacenze ricaricate automaticamente!',
                    ),
            },
        );
    };

    const submitItem = (e: FormEvent) => {
        e.preventDefault();
        itemForm.post('/inventory/items', {
            preserveScroll: true,
            onSuccess: () => {
                setItemModalOpen(false);
                itemForm.reset('sku', 'name', 'lot_number', 'expires_at');
                toast.success('Articolo aggiunto al magazzino');
            },
        });
    };

    const submitSupplier = (e: FormEvent) => {
        e.preventDefault();
        supplierForm.post('/inventory/suppliers', {
            preserveScroll: true,
            onSuccess: () => {
                setSupplierModalOpen(false);
                supplierForm.reset('name', 'email', 'phone');
                toast.success('Fornitore aggiunto');
            },
        });
    };

    return (
        <>
            <Head title="Magazzino & Ordini Fornitori" />
            <div className="flex flex-1 flex-col gap-5 px-2 pt-1 md:px-4">
                <div className="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                    <div>
                        <h1 className="flex items-center gap-2.5 text-3xl font-medium tracking-tight md:text-4xl">
                            <Package className="size-7 text-primary" />
                            Magazzino &amp; Ordini
                        </h1>
                        <p className="mt-1 text-xs text-muted-foreground">
                            Controllo giacenze, lotti, scadenze dispositivi
                            medici, scarico rapido e riordino 1-click.
                        </p>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        {stats.low_stock_count > 0 && (
                            <Button
                                type="button"
                                className="bg-amber-600 text-white hover:bg-amber-700"
                                onClick={reorderAllLowStock}
                            >
                                <Sparkles className="mr-1.5 size-4" />
                                Riordina Sotto-Scorta ({stats.low_stock_count})
                            </Button>
                        )}

                        <Dialog
                            open={supplierModalOpen}
                            onOpenChange={setSupplierModalOpen}
                        >
                            <DialogTrigger asChild>
                                <Button variant="outline">
                                    <Truck className="mr-1.5 size-4" />+
                                    Fornitore
                                </Button>
                            </DialogTrigger>
                            <DialogContent className="sm:max-w-md">
                                <DialogHeader>
                                    <DialogTitle>Nuovo Fornitore</DialogTitle>
                                    <DialogDescription>
                                        Aggiungi un deposito dentale o fornitore
                                        di consumabili.
                                    </DialogDescription>
                                </DialogHeader>
                                <form
                                    onSubmit={submitSupplier}
                                    className="space-y-3"
                                >
                                    <div className="grid gap-1">
                                        <Label>Ragione Sociale *</Label>
                                        <Input
                                            value={supplierForm.data.name}
                                            onChange={(e) =>
                                                supplierForm.setData(
                                                    'name',
                                                    e.target.value,
                                                )
                                            }
                                            placeholder="Es. Henry Schein Krugg"
                                            required
                                        />
                                    </div>
                                    <div className="grid gap-3 sm:grid-cols-2">
                                        <div className="grid gap-1">
                                            <Label>Email ordini</Label>
                                            <Input
                                                type="email"
                                                value={supplierForm.data.email}
                                                onChange={(e) =>
                                                    supplierForm.setData(
                                                        'email',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                        <div className="grid gap-1">
                                            <Label>Consegna media (gg)</Label>
                                            <Input
                                                type="number"
                                                min={1}
                                                value={
                                                    supplierForm.data
                                                        .lead_time_days
                                                }
                                                onChange={(e) =>
                                                    supplierForm.setData(
                                                        'lead_time_days',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                    </div>
                                    <Button
                                        type="submit"
                                        disabled={supplierForm.processing}
                                        className="w-full"
                                    >
                                        Salva Fornitore
                                    </Button>
                                </form>
                            </DialogContent>
                        </Dialog>

                        <Dialog
                            open={itemModalOpen}
                            onOpenChange={setItemModalOpen}
                        >
                            <DialogTrigger asChild>
                                <Button className="bg-teal-600 text-white hover:bg-teal-700">
                                    <Plus className="mr-1.5 size-4" />
                                    Nuovo Articolo
                                </Button>
                            </DialogTrigger>
                            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-lg">
                                <DialogHeader>
                                    <DialogTitle>
                                        Nuovo Materiale in Magazzino
                                    </DialogTitle>
                                    <DialogDescription>
                                        Traccia giacenza, soglia minima di
                                        riordino, lotto e data di scadenza.
                                    </DialogDescription>
                                </DialogHeader>
                                <form
                                    onSubmit={submitItem}
                                    className="space-y-3"
                                >
                                    <div className="grid gap-3 sm:grid-cols-3">
                                        <div className="grid gap-1 sm:col-span-2">
                                            <Label>Nome Articolo *</Label>
                                            <Input
                                                value={itemForm.data.name}
                                                onChange={(e) =>
                                                    itemForm.setData(
                                                        'name',
                                                        e.target.value,
                                                    )
                                                }
                                                placeholder="Es. Composito A2 Siringa 4g"
                                                required
                                            />
                                        </div>
                                        <div className="grid gap-1">
                                            <Label>Codice SKU</Label>
                                            <Input
                                                value={itemForm.data.sku}
                                                onChange={(e) =>
                                                    itemForm.setData(
                                                        'sku',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                    </div>

                                    <div className="grid gap-3 sm:grid-cols-2">
                                        <div className="grid gap-1">
                                            <Label>Categoria</Label>
                                            <select
                                                className="h-9 rounded-md border border-input bg-background px-2.5 text-sm"
                                                value={itemForm.data.category}
                                                onChange={(e) =>
                                                    itemForm.setData(
                                                        'category',
                                                        e.target.value,
                                                    )
                                                }
                                            >
                                                <option value="anesthetics">
                                                    Anestetici &amp; Farmaci
                                                </option>
                                                <option value="composites">
                                                    Compositi &amp; Conservativa
                                                </option>
                                                <option value="implants">
                                                    Implantologia &amp;
                                                    Chirurgia
                                                </option>
                                                <option value="sterilization">
                                                    Sterilizzazione &amp; DPI
                                                </option>
                                                <option value="instruments">
                                                    Strumentario
                                                </option>
                                                <option value="consumables">
                                                    Consumabili Generali
                                                </option>
                                            </select>
                                        </div>
                                        <div className="grid gap-1">
                                            <Label>Fornitore abituale</Label>
                                            <select
                                                className="h-9 rounded-md border border-input bg-background px-2.5 text-sm"
                                                value={
                                                    itemForm.data.supplier_id
                                                }
                                                onChange={(e) =>
                                                    itemForm.setData(
                                                        'supplier_id',
                                                        e.target.value,
                                                    )
                                                }
                                            >
                                                <option value="">
                                                    Nessuno
                                                </option>
                                                {suppliers.map((s) => (
                                                    <option
                                                        key={s.id}
                                                        value={s.id}
                                                    >
                                                        {s.name}
                                                    </option>
                                                ))}
                                            </select>
                                        </div>
                                    </div>

                                    <div className="grid gap-3 sm:grid-cols-4">
                                        <div className="grid gap-1">
                                            <Label className="text-xs">
                                                Giacenza
                                            </Label>
                                            <Input
                                                type="number"
                                                min={0}
                                                value={
                                                    itemForm.data.stock_quantity
                                                }
                                                onChange={(e) =>
                                                    itemForm.setData(
                                                        'stock_quantity',
                                                        e.target.value,
                                                    )
                                                }
                                                required
                                            />
                                        </div>
                                        <div className="grid gap-1">
                                            <Label className="text-xs">
                                                Scorta min.
                                            </Label>
                                            <Input
                                                type="number"
                                                min={0}
                                                value={
                                                    itemForm.data.reorder_level
                                                }
                                                onChange={(e) =>
                                                    itemForm.setData(
                                                        'reorder_level',
                                                        e.target.value,
                                                    )
                                                }
                                                required
                                            />
                                        </div>
                                        <div className="grid gap-1">
                                            <Label className="text-xs">
                                                Qtà riordino
                                            </Label>
                                            <Input
                                                type="number"
                                                min={1}
                                                value={
                                                    itemForm.data
                                                        .reorder_quantity
                                                }
                                                onChange={(e) =>
                                                    itemForm.setData(
                                                        'reorder_quantity',
                                                        e.target.value,
                                                    )
                                                }
                                                required
                                            />
                                        </div>
                                        <div className="grid gap-1">
                                            <Label className="text-xs">
                                                Unità
                                            </Label>
                                            <Input
                                                value={itemForm.data.unit}
                                                onChange={(e) =>
                                                    itemForm.setData(
                                                        'unit',
                                                        e.target.value,
                                                    )
                                                }
                                                required
                                            />
                                        </div>
                                    </div>

                                    <div className="grid gap-3 sm:grid-cols-3">
                                        <div className="grid gap-1">
                                            <Label className="text-xs">
                                                Costo (€)
                                            </Label>
                                            <Input
                                                type="number"
                                                step="0.01"
                                                min={0}
                                                value={
                                                    itemForm.data.unit_cost_eur
                                                }
                                                onChange={(e) =>
                                                    itemForm.setData(
                                                        'unit_cost_eur',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                        <div className="grid gap-1">
                                            <Label className="text-xs">
                                                Lotto
                                            </Label>
                                            <Input
                                                value={itemForm.data.lot_number}
                                                onChange={(e) =>
                                                    itemForm.setData(
                                                        'lot_number',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                        <div className="grid gap-1">
                                            <Label className="text-xs">
                                                Scadenza
                                            </Label>
                                            <Input
                                                type="date"
                                                value={itemForm.data.expires_at}
                                                onChange={(e) =>
                                                    itemForm.setData(
                                                        'expires_at',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                    </div>

                                    <Button
                                        type="submit"
                                        disabled={itemForm.processing}
                                        className="w-full bg-teal-600 text-white hover:bg-teal-700"
                                    >
                                        Salva Articolo
                                    </Button>
                                </form>
                            </DialogContent>
                        </Dialog>
                    </div>
                </div>

                {/* KPI Strip */}
                <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <Card>
                        <CardHeader className="px-4 py-3.5">
                            <CardDescription className="text-xs">
                                Articoli a Catalogo
                            </CardDescription>
                            <CardTitle className="text-xl tabular-nums xl:text-2xl">
                                {stats.total_skus}
                            </CardTitle>
                        </CardHeader>
                    </Card>
                    <Card>
                        <CardHeader className="px-4 py-3.5">
                            <CardDescription className="text-xs">
                                Sotto Scorta
                            </CardDescription>
                            <CardTitle className="text-xl text-rose-600 tabular-nums xl:text-2xl">
                                {stats.low_stock_count}
                            </CardTitle>
                        </CardHeader>
                    </Card>
                    <Card>
                        <CardHeader className="px-4 py-3.5">
                            <CardDescription className="text-xs">
                                In Scadenza ≤30gg
                            </CardDescription>
                            <CardTitle className="text-xl text-amber-600 tabular-nums xl:text-2xl">
                                {stats.expiring_count}
                            </CardTitle>
                        </CardHeader>
                    </Card>
                    <Card>
                        <CardHeader className="px-4 py-3.5">
                            <CardDescription className="text-xs">
                                Ordini in Arrivo
                            </CardDescription>
                            <CardTitle className="text-xl text-sky-600 tabular-nums xl:text-2xl">
                                {stats.open_orders_count}
                            </CardTitle>
                        </CardHeader>
                    </Card>
                    <Card>
                        <CardHeader className="px-4 py-3.5">
                            <CardDescription className="text-xs">
                                Valore Magazzino
                            </CardDescription>
                            <CardTitle className="truncate text-xl tabular-nums xl:text-2xl">
                                {formatEur(stats.total_value_cents)}
                            </CardTitle>
                        </CardHeader>
                    </Card>
                </div>

                {/* Main Grid in Dark Petrol Stage */}
                <div className="quantum-stage-dark grid gap-6 rounded-[28px] p-4 md:p-6 xl:grid-cols-[1fr_380px]">
                    <Card>
                        <CardHeader className="flex flex-col gap-3">
                            <div className="flex flex-col justify-between gap-3 md:flex-row md:items-center">
                                <div>
                                    <CardTitle className="text-base">
                                        Giacenze &amp; Scadenze ({items.length})
                                    </CardTitle>
                                    <CardDescription className="text-xs">
                                        Usa il pulsante − per scaricare subito
                                        il materiale utilizzato in poltrona.
                                    </CardDescription>
                                </div>

                                <div className="flex flex-wrap items-center gap-2">
                                    <form
                                        onSubmit={handleSearch}
                                        className="relative"
                                    >
                                        <Search className="pointer-events-none absolute top-2 left-2.5 size-3.5 text-muted-foreground" />
                                        <Input
                                            className="h-8 w-44 pl-8 text-xs"
                                            placeholder="Cerca materiale/lotto..."
                                            value={query}
                                            onChange={(e) =>
                                                setQuery(e.target.value)
                                            }
                                        />
                                    </form>
                                    <div className="inline-flex shrink-0 items-center gap-1.5">
                                        {(
                                            [
                                                ['all', 'Tutti'],
                                                ['low_stock', 'Sotto Scorta'],
                                                ['expiring', 'Scadenze'],
                                            ] as const
                                        ).map(([key, label]) => (
                                            <Button
                                                key={key}
                                                size="sm"
                                                variant={
                                                    filter === key
                                                        ? 'default'
                                                        : 'outline'
                                                }
                                                className="h-8 px-2.5 text-xs"
                                                onClick={() => applyFilter(key)}
                                            >
                                                {label}
                                            </Button>
                                        ))}
                                    </div>
                                </div>
                            </div>
                        </CardHeader>
                        <CardContent className="divide-y divide-border">
                            {items.length === 0 ? (
                                <p className="py-6 text-center text-sm text-muted-foreground">
                                    Nessun articolo trovato per questo filtro.
                                </p>
                            ) : (
                                items.map((item) => (
                                    <div
                                        key={item.id}
                                        className="flex flex-col justify-between gap-3 py-3.5 first:pt-0 last:pb-0 sm:flex-row sm:items-center"
                                    >
                                        <div className="space-y-1">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <span className="font-semibold">
                                                    {item.name}
                                                </span>
                                                {item.is_out_of_stock ? (
                                                    <Badge
                                                        variant="destructive"
                                                        className="text-[10px]"
                                                    >
                                                        Esaurito
                                                    </Badge>
                                                ) : item.is_low_stock ? (
                                                    <Badge className="bg-amber-500 text-[10px] text-white">
                                                        Sotto scorta
                                                    </Badge>
                                                ) : null}
                                                {(item.is_expired ||
                                                    item.is_expiring_soon) && (
                                                    <Badge
                                                        variant="destructive"
                                                        className="gap-1 text-[10px]"
                                                    >
                                                        <AlertTriangle className="size-3" />
                                                        {item.is_expired
                                                            ? 'Scaduto'
                                                            : `Scade ${item.expires_at}`}
                                                    </Badge>
                                                )}
                                            </div>
                                            <p className="text-xs text-muted-foreground">
                                                {item.category_label}
                                                {item.supplier_name
                                                    ? ` · ${item.supplier_name}`
                                                    : ''}
                                                {item.lot_number
                                                    ? ` · Lotto ${item.lot_number}`
                                                    : ''}
                                                {item.storage_location
                                                    ? ` · ${item.storage_location}`
                                                    : ''}
                                            </p>
                                        </div>

                                        <div className="flex items-center gap-2">
                                            <div className="mr-2 text-right">
                                                <p className="text-sm font-bold">
                                                    {item.stock_quantity}{' '}
                                                    <span className="text-xs font-normal text-muted-foreground">
                                                        {item.unit}
                                                    </span>
                                                </p>
                                                <p className="text-[10px] text-muted-foreground">
                                                    min {item.reorder_level} ·{' '}
                                                    {formatEur(
                                                        item.unit_cost_cents,
                                                    )}
                                                </p>
                                            </div>

                                            <Button
                                                size="icon"
                                                variant="outline"
                                                className="size-8"
                                                title="Scarica 1 unità"
                                                disabled={
                                                    item.stock_quantity <= 0
                                                }
                                                onClick={() =>
                                                    adjustStock(
                                                        item.id,
                                                        'out',
                                                        1,
                                                    )
                                                }
                                            >
                                                <Minus className="size-3.5" />
                                            </Button>
                                            <Button
                                                size="icon"
                                                variant="outline"
                                                className="size-8"
                                                title="Carica 1 unità"
                                                onClick={() =>
                                                    adjustStock(
                                                        item.id,
                                                        'in',
                                                        1,
                                                    )
                                                }
                                            >
                                                <Plus className="size-3.5" />
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                className="h-8 px-2 text-xs text-teal-700 hover:text-teal-800 dark:text-teal-400"
                                                onClick={() =>
                                                    quickOrderItem(item)
                                                }
                                            >
                                                <ShoppingCart className="mr-1 size-3.5" />
                                                Ordina
                                            </Button>
                                        </div>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>

                    <div className="space-y-4">
                        <Card>
                            <CardHeader className="pb-3">
                                <CardTitle className="flex items-center gap-2 text-sm">
                                    <ShoppingCart className="size-4 text-teal-600" />
                                    Ordini Fornitori ({orders.length})
                                </CardTitle>
                                <CardDescription className="text-xs">
                                    Clicca &ldquo;Ricevi Merce&rdquo; per
                                    caricare subito le giacenze in magazzino.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-3">
                                {orders.length === 0 ? (
                                    <p className="text-xs text-muted-foreground">
                                        Nessun ordine presente.
                                    </p>
                                ) : (
                                    orders.map((order) => (
                                        <div
                                            key={order.id}
                                            className="rounded-xl border border-border p-3 text-xs"
                                        >
                                            <div className="flex items-center justify-between gap-2">
                                                <span className="font-mono font-semibold">
                                                    {order.order_number}
                                                </span>
                                                <Badge
                                                    variant={
                                                        order.status ===
                                                        'received'
                                                            ? 'secondary'
                                                            : 'default'
                                                    }
                                                    className="text-[10px]"
                                                >
                                                    {order.status_label}
                                                </Badge>
                                            </div>
                                            <p className="mt-1 font-medium">
                                                {order.supplier_name} ·{' '}
                                                {formatEur(order.total_cents)}
                                            </p>
                                            {order.expected_delivery_date &&
                                                order.status !== 'received' && (
                                                    <p className="text-[11px] text-muted-foreground">
                                                        Consegna prevista:{' '}
                                                        {
                                                            order.expected_delivery_date
                                                        }
                                                    </p>
                                                )}
                                            <ul className="mt-2 space-y-0.5 text-[11px] text-muted-foreground">
                                                {order.items.map((line) => (
                                                    <li key={line.id}>
                                                        •{' '}
                                                        {line.quantity_ordered}{' '}
                                                        {line.unit}{' '}
                                                        {line.item_name}
                                                    </li>
                                                ))}
                                            </ul>
                                            {order.status !== 'received' &&
                                                order.status !==
                                                    'cancelled' && (
                                                    <Button
                                                        size="sm"
                                                        className="mt-2.5 h-7 w-full bg-emerald-600 text-[11px] text-white hover:bg-emerald-700"
                                                        onClick={() =>
                                                            receiveOrder(
                                                                order.id,
                                                            )
                                                        }
                                                    >
                                                        <PackageCheck className="mr-1.5 size-3.5" />
                                                        Ricevi Merce (+Carico
                                                        Automatico)
                                                    </Button>
                                                )}
                                        </div>
                                    ))
                                )}
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader className="pb-2">
                                <CardTitle className="text-sm">
                                    Ultimi Movimenti Magazzino
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-2">
                                {recentMovements.length === 0 ? (
                                    <p className="text-xs text-muted-foreground">
                                        Nessun movimento registrato.
                                    </p>
                                ) : (
                                    recentMovements.slice(0, 8).map((m) => (
                                        <div
                                            key={m.id}
                                            className="flex items-center justify-between gap-2 border-b border-border pb-2 text-xs last:border-0 last:pb-0"
                                        >
                                            <div>
                                                <p className="font-medium">
                                                    {m.item_name}
                                                </p>
                                                <p className="text-[10px] text-muted-foreground">
                                                    {m.reason ?? m.type} ·{' '}
                                                    {m.recorder_name}
                                                </p>
                                            </div>
                                            <div className="text-right">
                                                <span
                                                    className={`font-bold ${
                                                        m.quantity_delta >= 0
                                                            ? 'text-emerald-600'
                                                            : 'text-rose-600'
                                                    }`}
                                                >
                                                    {m.quantity_delta > 0
                                                        ? `+${m.quantity_delta}`
                                                        : m.quantity_delta}
                                                </span>
                                                <p className="text-[10px] text-muted-foreground">
                                                    = {m.balance_after} {m.unit}
                                                </p>
                                            </div>
                                        </div>
                                    ))
                                )}
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </div>
        </>
    );
}

ReceptionInventory.layout = {
    breadcrumbs: [
        { title: 'Dashboard Studio', href: dashboard() },
        { title: 'Magazzino & Ordini', href: '/inventory' },
    ],
};
