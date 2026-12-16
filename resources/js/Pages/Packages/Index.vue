<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import Card from '@/Components/ui/Card.vue';
import CardHeader from '@/Components/ui/CardHeader.vue';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import TableViewport from '@/Components/ui/TableViewport.vue';
import DialogSurface from '@/Components/DialogSurface.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import axios from 'axios';
import { displayDateTime } from '@/lib/dates';
import {
    Building2,
    CheckCircle2,
    Clock,
    Copy,
    Download,
    History,
    Package as PackageIcon,
    PackageCheck,
    PackagePlus,
    Pencil,
    Printer,
    Search,
    Trash2,
    Truck,
    Warehouse,
    X,
} from '@lucide/vue';

const props = defineProps({
    packages: { type: Object, required: true },
    stats: { type: Object, default: () => ({ total: 0, in_warehouse: 0, handed_to_courier: 0, delivered: 0 }) },
    companySummary: { type: Array, default: () => [] },
    senderCompanies: { type: Array, default: () => [] },
    warehouses: { type: Array, default: () => [] },
    locations: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
    suppliers: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    can: { type: Object, default: () => ({}) },
    isAdmin: { type: Boolean, default: false },
});

// --- Quick Kode Paket Lookup (Staff & Admin) ---
const quickCode = ref('');
const lookupLoading = ref(false);
const lookupError = ref('');
const lookupResult = ref(null);
const copiedCode = ref('');

const checkPackageCode = async () => {
    const code = quickCode.value.trim();
    if (!code || lookupLoading.value) return;
    lookupLoading.value = true;
    lookupError.value = '';
    lookupResult.value = null;

    try {
        const res = await axios.get(route('packages.lookup'), { params: { code } });
        if (res.data?.found) {
            lookupResult.value = res.data.package;
        } else {
            lookupError.value = 'Kode paket tidak ditemukan.';
        }
    } catch (err) {
        lookupError.value = err.response?.data?.message || 'Kode paket tidak ditemukan di sistem.';
    } finally {
        lookupLoading.value = false;
    }
};

const clearLookup = () => {
    quickCode.value = '';
    lookupError.value = '';
    lookupResult.value = null;
};

const copyPackageCode = async (code) => {
    try {
        await navigator.clipboard.writeText(code);
        copiedCode.value = code;
        setTimeout(() => {
            if (copiedCode.value === code) copiedCode.value = '';
        }, 1800);
    } catch {
        // Clipboard unavailable in insecure context
    }
};

// --- Filters ---
const filterForm = ref({
    search: props.filters.search || '',
    status: props.filters.status || '',
    sender_company: props.filters.sender_company || '',
    warehouse_id: props.filters.warehouse_id || '',
    date_from: props.filters.date_from || '',
    date_to: props.filters.date_to || '',
});

const applyFilters = () => {
    router.get(route('packages.index'), filterForm.value, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const resetFilters = () => {
    filterForm.value = {
        search: '',
        status: '',
        sender_company: '',
        warehouse_id: '',
        date_from: '',
        date_to: '',
    };
    applyFilters();
};

const filterByCompany = (companyName) => {
    filterForm.value.sender_company = filterForm.value.sender_company === companyName ? '' : companyName;
    applyFilters();
};

const exportUrl = computed(() => {
    const params = new URLSearchParams();
    Object.entries(filterForm.value).forEach(([k, v]) => {
        if (v) params.set(k, v);
    });
    const qs = params.toString();
    return qs ? `${route('packages.export')}?${qs}` : route('packages.export');
});

// --- Status Helpers ---
const statusMeta = (status) => {
    switch (status) {
        case 'in_warehouse':
            return { label: 'Masih di Gudang', variant: 'warning' };
        case 'handed_to_courier':
            return { label: 'Diserahkan ke Kurir', variant: 'info' };
        case 'delivered':
            return { label: 'Sampai Tujuan', variant: 'success' };
        case 'cancelled':
            return { label: 'Dibatalkan', variant: 'danger' };
        default:
            return { label: status, variant: 'neutral' };
    }
};

// --- Create Modal (Catat Paket Masuk) ---
const showCreateModal = ref(false);
const defaultWarehouseId = computed(() => {
    const def = props.warehouses.find((w) => w.is_default) || props.warehouses[0];
    return def ? String(def.id) : '';
});

const createForm = useForm({
    package_code: '',
    sender_company: '',
    supplier_id: '',
    warehouse_id: '',
    location_id: '',
    category_id: '',
    item_name: '',
    quantity: 1,
    weight_kg: '',
    destination: '',
    recipient_name: '',
    recipient_phone: '',
    notes: '',
});

const openCreateModal = () => {
    createForm.reset();
    createForm.clearErrors();
    createForm.warehouse_id = defaultWarehouseId.value;
    showCreateModal.value = true;
};

const onSupplierChange = () => {
    const found = props.suppliers.find((s) => String(s.id) === String(createForm.supplier_id));
    if (found && !createForm.sender_company.trim()) {
        createForm.sender_company = found.name;
    }
};

const submitCreate = () => {
    createForm.post(route('packages.store'), {
        preserveScroll: true,
        onSuccess: () => {
            showCreateModal.value = false;
            createForm.reset();
        },
    });
};

// --- Handover Modal (Serahkan ke Kurir) ---
const handoverTarget = ref(null);
const handoverForm = useForm({
    courier_name: '',
    courier_service: 'Kurir Internal',
    tracking_number: '',
    notes: '',
});

const openHandoverModal = (pkg) => {
    handoverTarget.value = pkg;
    handoverForm.reset();
    handoverForm.clearErrors();
    handoverForm.courier_service = 'Kurir Internal';
};

const submitHandover = () => {
    if (!handoverTarget.value) return;
    const targetId = handoverTarget.value.id;
    handoverForm.post(route('packages.handover', targetId), {
        preserveScroll: true,
        onSuccess: () => {
            if (lookupResult.value?.id === targetId) {
                checkPackageCode();
            }
            handoverTarget.value = null;
        },
    });
};

// --- Mark Delivered ---
const deliverPackage = (pkg) => {
    router.post(
        route('packages.deliver', pkg.id),
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                if (lookupResult.value?.id === pkg.id) {
                    checkPackageCode();
                }
            },
        }
    );
};

// --- Detail / Timeline Modal ---
const detailTarget = ref(null);

// --- Edit Modal (Admin) ---
const editTarget = ref(null);
const editForm = useForm({
    package_code: '',
    sender_company: '',
    supplier_id: '',
    warehouse_id: '',
    location_id: '',
    category_id: '',
    item_name: '',
    quantity: 1,
    weight_kg: '',
    destination: '',
    recipient_name: '',
    recipient_phone: '',
    notes: '',
});

const openEditModal = (pkg) => {
    editTarget.value = pkg;
    editForm.clearErrors();
    editForm.package_code = pkg.package_code || '';
    editForm.sender_company = pkg.sender_company || '';
    editForm.supplier_id = pkg.supplier_id ? String(pkg.supplier_id) : '';
    editForm.warehouse_id = pkg.warehouse_id ? String(pkg.warehouse_id) : '';
    editForm.item_name = pkg.item_name || '';
    editForm.quantity = pkg.quantity || 1;
    editForm.weight_kg = pkg.weight_kg ?? '';
    editForm.destination = pkg.destination || '';
    editForm.recipient_name = pkg.recipient_name || '';
    editForm.recipient_phone = pkg.recipient_phone || '';
    editForm.notes = pkg.notes || '';
};

const submitEdit = () => {
    if (!editTarget.value) return;
    editForm.put(route('packages.update', editTarget.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            editTarget.value = null;
        },
    });
};

const deletePackage = (pkg) => {
    if (!window.confirm(`Hapus paket ${pkg.package_code}?`)) return;
    router.delete(route('packages.destroy', pkg.id), { preserveScroll: true });
};

const inputCls =
    'block w-full rounded-md border border-border-strong bg-surface-canvas px-3 py-2 text-sm text-text-primary placeholder:text-text-tertiary focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand';
const labelCls = 'block text-xs font-medium text-text-secondary mb-1';
</script>

<template>
    <Head title="Paket & Pengiriman" />

    <AppLayout>
        <div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:px-6 sm:py-6 lg:px-8">
            <!-- Page Header -->
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight text-text-primary">
                        Penerimaan & Pengiriman Paket
                    </h1>
                    <p class="mt-1 text-sm text-text-secondary">
                        Lacak paket masuk dari PT pengirim, cek keberadaan barang di gudang dengan Kode Paket, dan catat serah terima ke kurir.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a
                        v-if="can.export"
                        :href="exportUrl"
                        class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border-strong bg-surface-raised px-3.5 text-sm font-medium text-text-primary hover:bg-surface-overlay"
                    >
                        <Download :size="15" />
                        Export CSV
                    </a>
                    <Button v-if="can.create" @click="openCreateModal">
                        <PackagePlus :size="15" />
                        Catat Paket Masuk
                    </Button>
                </div>
            </div>

            <!-- Quick Kode Paket Checker (Staff & Admin) -->
            <Card class="border-brand/25">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                    <div class="flex-1">
                        <label for="quick-package-code" class="block text-sm font-semibold text-text-primary">
                            Cek Status Kode Paket (Gudang / Kurir)
                        </label>
                        <p class="mt-0.5 text-xs text-text-secondary">
                            Masukkan Kode Paket (contoh: <span class="font-mono font-medium">PKT-20261204-A101</span>) untuk mengecek apakah barang masih ada di gudang atau sudah diserahkan ke kurir.
                        </p>
                        <form class="mt-3 flex flex-col gap-2 sm:flex-row" @submit.prevent="checkPackageCode">
                            <div class="relative flex-1">
                                <Search :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-text-tertiary" />
                                <input
                                    id="quick-package-code"
                                    v-model="quickCode"
                                    type="text"
                                    placeholder="Ketik atau tempel Kode Paket..."
                                    class="block w-full rounded-md border border-border-strong bg-surface-canvas py-2.5 pl-9 pr-9 font-mono text-sm text-text-primary placeholder:font-sans placeholder:text-text-tertiary focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand"
                                />
                                <button
                                    v-if="quickCode"
                                    type="button"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 rounded p-1 text-text-tertiary hover:text-text-primary"
                                    aria-label="Bersihkan"
                                    @click="clearLookup"
                                >
                                    <X :size="14" />
                                </button>
                            </div>
                            <Button type="submit" size="lg" :loading="lookupLoading" :disabled="!quickCode.trim()">
                                Cek Kode Paket
                            </Button>
                        </form>
                    </div>
                </div>

                <!-- Lookup Error -->
                <div v-if="lookupError" class="mt-4 rounded-md border border-status-danger/30 bg-status-danger-soft px-4 py-3 text-sm text-status-danger">
                    {{ lookupError }}
                </div>

                <!-- Lookup Result Card -->
                <div
                    v-if="lookupResult"
                    class="mt-4 rounded-lg border p-4"
                    :class="
                        lookupResult.status === 'in_warehouse'
                            ? 'border-status-warning/40 bg-status-warning-soft/50'
                            : lookupResult.status === 'handed_to_courier'
                                ? 'border-status-info/40 bg-status-info-soft/50'
                                : 'border-status-success/40 bg-status-success-soft/50'
                    "
                >
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div class="space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-base font-bold text-text-primary">{{ lookupResult.package_code }}</span>
                                <Badge :variant="statusMeta(lookupResult.status).variant" dot>
                                    {{ statusMeta(lookupResult.status).label }}
                                </Badge>
                            </div>
                            <p class="text-sm font-medium text-text-primary">
                                {{ lookupResult.item_name }} ({{ lookupResult.quantity }} pcs)
                            </p>
                            <div class="flex flex-wrap gap-x-5 gap-y-1 text-xs text-text-secondary">
                                <span>PT Pengirim: <strong class="text-text-primary">{{ lookupResult.sender_company }}</strong></span>
                                <span>Gudang: <strong class="text-text-primary">{{ lookupResult.warehouse?.name || '-' }}</strong></span>
                                <span>Tujuan: <strong class="text-text-primary">{{ lookupResult.destination }}</strong></span>
                            </div>
                            <div v-if="lookupResult.courier_name" class="text-xs text-text-secondary">
                                Kurir: <strong class="text-text-primary">{{ lookupResult.courier_name }}</strong>
                                <span v-if="lookupResult.courier_service"> ({{ lookupResult.courier_service }})</span>
                                <span v-if="lookupResult.tracking_number"> | Resi: <span class="font-mono">{{ lookupResult.tracking_number }}</span></span>
                                <span v-if="lookupResult.handed_over_at"> | Diserahkan: {{ displayDateTime(lookupResult.handed_over_at) }}</span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <Button
                                v-if="lookupResult.status === 'in_warehouse'"
                                size="sm"
                                @click="openHandoverModal(lookupResult)"
                            >
                                <Truck :size="14" />
                                Serahkan ke Kurir
                            </Button>
                            <Button
                                v-if="lookupResult.status === 'handed_to_courier'"
                                variant="secondary"
                                size="sm"
                                @click="deliverPackage(lookupResult)"
                            >
                                <CheckCircle2 :size="14" />
                                Tandai Sampai Tujuan
                            </Button>
                            <Button variant="ghost" size="sm" @click="detailTarget = lookupResult">
                                <History :size="14" />
                                Riwayat
                            </Button>
                        </div>
                    </div>
                </div>
            </Card>

            <!-- KPI Summary Cards -->
            <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <Card>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-text-secondary">Total Paket Masuk</span>
                        <PackageIcon :size="16" class="text-text-tertiary" />
                    </div>
                    <p class="mt-2 text-2xl font-semibold text-text-primary">{{ stats.total }}</p>
                </Card>
                <Card>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-text-secondary">Masih di Gudang</span>
                        <Warehouse :size="16" class="text-status-warning" />
                    </div>
                    <p class="mt-2 text-2xl font-semibold text-status-warning">{{ stats.in_warehouse }}</p>
                </Card>
                <Card>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-text-secondary">Diserahkan ke Kurir</span>
                        <Truck :size="16" class="text-status-info" />
                    </div>
                    <p class="mt-2 text-2xl font-semibold text-status-info">{{ stats.handed_to_courier }}</p>
                </Card>
                <Card>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-text-secondary">Sampai Tujuan</span>
                        <PackageCheck :size="16" class="text-status-success" />
                    </div>
                    <p class="mt-2 text-2xl font-semibold text-status-success">{{ stats.delivered }}</p>
                </Card>
            </div>

            <!-- Rekap PT Pengirim (Admin Monitoring) -->
            <Card v-if="companySummary.length > 0" :padded="false">
                <CardHeader
                    title="Rekap Paket Masuk per PT Pengirim"
                    subtitle="Klik nama PT untuk memfilter daftar paket berdasarkan perusahaan pengirim."
                >
                    <template #action>
                        <button
                            v-if="filterForm.sender_company"
                            type="button"
                            class="text-xs font-medium text-brand hover:underline"
                            @click="filterByCompany(filterForm.sender_company)"
                        >
                            Tampilkan Semua PT
                        </button>
                    </template>
                </CardHeader>
                <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
                    <button
                        v-for="row in companySummary"
                        :key="row.sender_company"
                        type="button"
                        class="flex flex-col justify-between rounded-lg border p-3.5 text-left transition-colors"
                        :class="
                            filterForm.sender_company === row.sender_company
                                ? 'border-brand bg-brand-soft/60'
                                : 'border-border-subtle bg-surface-canvas hover:border-border-strong'
                        "
                        @click="filterByCompany(row.sender_company)"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <Building2 :size="15" class="shrink-0 text-text-tertiary" />
                                <span class="truncate text-sm font-semibold text-text-primary">{{ row.sender_company }}</span>
                            </div>
                            <span class="shrink-0 rounded bg-surface-raised px-1.5 py-0.5 text-xs font-semibold text-text-primary border border-border-subtle">
                                {{ row.total_packages }}
                            </span>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-2 text-[11px] text-text-secondary">
                            <span>Gudang: <strong class="text-status-warning">{{ row.in_warehouse }}</strong></span>
                            <span>Kurir: <strong class="text-status-info">{{ row.handed_to_courier }}</strong></span>
                            <span>Sampai: <strong class="text-status-success">{{ row.delivered }}</strong></span>
                        </div>
                    </button>
                </div>
            </Card>

            <!-- Filters & Package Table -->
            <Card :padded="false">
                <div class="border-b border-border-subtle p-4">
                    <form class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5" @submit.prevent="applyFilters">
                        <div class="lg:col-span-2">
                            <input
                                v-model="filterForm.search"
                                type="text"
                                placeholder="Cari kode paket, PT, barang, tujuan, kurir..."
                                :class="inputCls"
                            />
                        </div>
                        <div>
                            <select v-model="filterForm.status" :class="inputCls" @change="applyFilters">
                                <option value="">Semua Status</option>
                                <option value="in_warehouse">Masih di Gudang</option>
                                <option value="handed_to_courier">Diserahkan ke Kurir</option>
                                <option value="delivered">Sampai Tujuan</option>
                            </select>
                        </div>
                        <div>
                            <select v-model="filterForm.sender_company" :class="inputCls" @change="applyFilters">
                                <option value="">Semua PT Pengirim</option>
                                <option v-for="pt in senderCompanies" :key="pt" :value="pt">{{ pt }}</option>
                            </select>
                        </div>
                        <div class="flex items-center gap-2">
                            <Button type="submit" variant="secondary" size="md" class="flex-1">Filter</Button>
                            <Button type="button" variant="ghost" size="md" @click="resetFilters">Reset</Button>
                        </div>
                    </form>
                </div>

                <!-- Mobile Card List -->
                <div class="divide-y divide-border-subtle md:hidden">
                    <div v-if="!packages.data || packages.data.length === 0" class="px-4 py-10 text-center text-sm text-text-secondary">
                        Belum ada data paket yang sesuai filter. Klik <strong>Catat Paket Masuk</strong> untuk menambahkan paket baru.
                    </div>
                    <div v-for="pkg in packages.data" :key="`m-${pkg.id}`" class="space-y-3 p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <span class="font-mono text-xs font-bold text-text-primary break-all">{{ pkg.package_code }}</span>
                                <button
                                    type="button"
                                    class="rounded p-1 text-text-tertiary hover:bg-surface-overlay hover:text-text-primary"
                                    @click="copyPackageCode(pkg.package_code)"
                                >
                                    <Copy :size="13" />
                                </button>
                            </div>
                            <Badge :variant="statusMeta(pkg.status).variant" dot class="shrink-0">
                                {{ statusMeta(pkg.status).label }}
                            </Badge>
                        </div>
                        <div class="text-sm font-medium text-text-primary">{{ pkg.sender_company }}</div>
                        <div class="text-xs text-text-secondary">{{ pkg.item_name }} &middot; {{ pkg.quantity }} pcs</div>
                        <div class="text-xs text-text-secondary">Tujuan: <span class="text-text-primary">{{ pkg.destination }}</span></div>
                        <div v-if="pkg.recipient_name" class="text-xs text-text-tertiary">Penerima: {{ pkg.recipient_name }}</div>
                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <Button v-if="pkg.status === 'in_warehouse'" size="xs" @click="openHandoverModal(pkg)">
                                <Truck :size="13" />
                                Serahkan ke Kurir
                            </Button>
                            <Button v-if="pkg.status === 'handed_to_courier'" variant="secondary" size="xs" @click="deliverPackage(pkg)">
                                <CheckCircle2 :size="13" />
                                Sampai
                            </Button>
                            <Button variant="ghost" size="xs" @click="detailTarget = pkg">
                                <History :size="13" />
                                Detail
                            </Button>
                        </div>
                    </div>
                </div>

                <!-- Desktop Table -->
                <div class="hidden w-full overflow-x-auto md:block">
                    <table class="min-w-full divide-y divide-border-subtle text-sm">
                        <thead class="bg-surface-canvas text-left text-xs font-semibold uppercase tracking-wider text-text-tertiary">
                            <tr>
                                <th class="px-4 py-3">Kode Paket</th>
                                <th class="px-4 py-3">Asal PT & Barang</th>
                                <th class="px-4 py-3">Gudang & Tujuan</th>
                                <th class="px-4 py-3">Status & Kurir</th>
                                <th class="px-4 py-3">Waktu</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle bg-surface-raised">
                            <tr v-if="!packages.data || packages.data.length === 0">
                                <td colspan="6" class="px-4 py-12 text-center text-sm text-text-secondary">
                                    Belum ada data paket yang sesuai filter. Klik <strong>Catat Paket Masuk</strong> untuk menambahkan paket baru.
                                </td>
                            </tr>
                            <tr v-for="pkg in packages.data" :key="pkg.id" class="hover:bg-surface-overlay/50">
                                <td class="whitespace-nowrap px-4 py-3.5 align-top">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-mono text-xs font-bold text-text-primary">{{ pkg.package_code }}</span>
                                        <button
                                            type="button"
                                            class="rounded p-1 text-text-tertiary hover:bg-surface-overlay hover:text-text-primary"
                                            :title="copiedCode === pkg.package_code ? 'Tersalin' : 'Salin Kode Paket'"
                                            @click="copyPackageCode(pkg.package_code)"
                                        >
                                            <Copy :size="13" />
                                        </button>
                                    </div>
                                    <span v-if="copiedCode === pkg.package_code" class="text-[11px] text-status-success">Tersalin</span>
                                </td>

                                <td class="px-4 py-3.5 align-top">
                                    <div class="font-medium text-text-primary">{{ pkg.sender_company }}</div>
                                    <div class="mt-0.5 text-xs text-text-secondary">
                                        {{ pkg.item_name }} &middot; {{ pkg.quantity }} pcs
                                        <span v-if="pkg.weight_kg">({{ pkg.weight_kg }} kg)</span>
                                    </div>
                                </td>

                                <td class="px-4 py-3.5 align-top">
                                    <div class="text-xs font-medium text-text-secondary">{{ pkg.location?.name || pkg.warehouse?.name || '-' }}</div>
                                    <div class="mt-0.5 text-xs text-text-primary">{{ pkg.destination }}</div>
                                    <div v-if="pkg.recipient_name" class="mt-0.5 text-[11px] text-text-tertiary">
                                        Penerima: {{ pkg.recipient_name }}
                                    </div>
                                </td>

                                <td class="px-4 py-3.5 align-top">
                                    <Badge :variant="statusMeta(pkg.status).variant" dot>
                                        {{ statusMeta(pkg.status).label }}
                                    </Badge>
                                    <div v-if="pkg.courier_name" class="mt-1.5 text-xs text-text-secondary">
                                        {{ pkg.courier_name }}
                                        <span v-if="pkg.courier_service">({{ pkg.courier_service }})</span>
                                    </div>
                                    <div v-if="pkg.tracking_number" class="font-mono text-[11px] text-text-tertiary">
                                        Resi: {{ pkg.tracking_number }}
                                    </div>
                                </td>

                                <td class="whitespace-nowrap px-4 py-3.5 align-top text-xs text-text-secondary">
                                    <div>Masuk: {{ pkg.received_at ? displayDateTime(pkg.received_at) : '-' }}</div>
                                    <div v-if="pkg.handed_over_at" class="mt-0.5">Kurir: {{ displayDateTime(pkg.handed_over_at) }}</div>
                                    <div v-if="pkg.delivered_at" class="mt-0.5 text-status-success">Sampai: {{ displayDateTime(pkg.delivered_at) }}</div>
                                </td>

                                <td class="whitespace-nowrap px-4 py-3.5 align-top text-right">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                        <Button
                                            v-if="pkg.status === 'in_warehouse'"
                                            size="xs"
                                            @click="openHandoverModal(pkg)"
                                        >
                                            <Truck :size="13" />
                                            Serahkan ke Kurir
                                        </Button>
                                        <Button
                                            v-if="pkg.status === 'handed_to_courier'"
                                            variant="secondary"
                                            size="xs"
                                            @click="deliverPackage(pkg)"
                                        >
                                            <CheckCircle2 :size="13" />
                                            Sampai
                                        </Button>
                                        <button
                                            type="button"
                                            class="rounded-md p-1.5 text-text-tertiary hover:bg-surface-overlay hover:text-text-primary"
                                            title="Riwayat & Detail"
                                            @click="detailTarget = pkg"
                                        >
                                            <History :size="15" />
                                        </button>
                                        <a
                                            :href="route('packages.label', pkg.id)"
                                            target="_blank"
                                            class="rounded-md p-1.5 text-text-tertiary hover:bg-surface-overlay hover:text-text-primary"
                                            title="Cetak Slip Kode Paket"
                                        >
                                            <Printer :size="15" />
                                        </a>
                                        <button
                                            v-if="can.edit"
                                            type="button"
                                            class="rounded-md p-1.5 text-text-tertiary hover:bg-surface-overlay hover:text-text-primary"
                                            title="Edit Paket"
                                            @click="openEditModal(pkg)"
                                        >
                                            <Pencil :size="15" />
                                        </button>
                                        <button
                                            v-if="can.delete"
                                            type="button"
                                            class="rounded-md p-1.5 text-text-tertiary hover:bg-status-danger-soft hover:text-status-danger"
                                            title="Hapus Paket"
                                            @click="deletePackage(pkg)"
                                        >
                                            <Trash2 :size="15" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div v-if="packages.links && packages.links.length > 3" class="flex flex-wrap items-center justify-between gap-2 border-t border-border-subtle px-4 py-3 text-xs text-text-secondary">
                    <div>
                        Menampilkan {{ packages.from || 0 }} - {{ packages.to || 0 }} dari {{ packages.total || 0 }} paket
                    </div>
                    <div class="flex flex-wrap gap-1">
                        <template v-for="(link, idx) in packages.links" :key="idx">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                class="rounded border px-2.5 py-1 transition-colors"
                                :class="
                                    link.active
                                        ? 'border-brand bg-brand-solid text-brand-solid-foreground'
                                        : 'border-border-subtle bg-surface-canvas text-text-primary hover:bg-surface-overlay'
                                "
                                v-html="link.label"
                            />
                            <span
                                v-else
                                class="rounded border border-border-subtle px-2.5 py-1 text-text-tertiary opacity-50"
                                v-html="link.label"
                            />
                        </template>
                    </div>
                </div>
            </Card>
        </div>

        <!-- Modal: Catat Paket Masuk -->
        <DialogSurface :show="showCreateModal" @close="showCreateModal = false">
            <div v-if="showCreateModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-black/50" @click="showCreateModal = false"></div>
                <div class="relative max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-lg border border-border-subtle bg-surface-raised shadow-xl">
                    <div class="flex items-center justify-between border-b border-border-subtle px-6 py-4">
                        <h3 class="text-base font-semibold text-text-primary">Catat Paket Masuk Gudang</h3>
                        <button type="button" class="text-text-tertiary hover:text-text-primary" @click="showCreateModal = false">
                            <X :size="18" />
                        </button>
                    </div>
                    <form class="space-y-4 p-6" @submit.prevent="submitCreate">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label :class="labelCls">Kode Paket (Opsional)</label>
                                <input v-model="createForm.package_code" type="text" placeholder="Kosongkan untuk generate otomatis" :class="inputCls" />
                                <p v-if="createForm.errors.package_code" class="mt-1 text-xs text-status-danger">{{ createForm.errors.package_code }}</p>
                            </div>
                            <div>
                                <label :class="labelCls">Lokasi Rak Penyimpanan</label>
                                <select v-model="createForm.location_id" :class="inputCls">
                                    <option value="">Pilih Lokasi Rak</option>
                                    <option v-for="loc in locations" :key="loc.id" :value="String(loc.id)">{{ loc.name }} ({{ loc.code }})</option>
                                </select>
                            </div>
                            <div>
                                <label :class="labelCls">Kategori Produk</label>
                                <select v-model="createForm.category_id" :class="inputCls">
                                    <option value="">Pilih Kategori</option>
                                    <option v-for="cat in categories" :key="cat.id" :value="String(cat.id)">{{ cat.name }}</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label :class="labelCls">PT / Perusahaan Pengirim *</label>
                                <input
                                    v-model="createForm.sender_company"
                                    type="text"
                                    list="pt-pengirim-list"
                                    required
                                    placeholder="Contoh: PT Sinar Logistik Nusantara"
                                    :class="inputCls"
                                />
                                <datalist id="pt-pengirim-list">
                                    <option v-for="pt in senderCompanies" :key="pt" :value="pt" />
                                    <option v-for="sup in suppliers" :key="`sup-${sup.id}`" :value="sup.name" />
                                </datalist>
                                <p v-if="createForm.errors.sender_company" class="mt-1 text-xs text-status-danger">{{ createForm.errors.sender_company }}</p>
                            </div>
                            <div>
                                <label :class="labelCls">Tautkan Supplier (Opsional)</label>
                                <select v-model="createForm.supplier_id" :class="inputCls" @change="onSupplierChange">
                                    <option value="">Tidak ditautkan</option>
                                    <option v-for="sup in suppliers" :key="sup.id" :value="String(sup.id)">{{ sup.name }}</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div class="sm:col-span-2">
                                <label :class="labelCls">Nama / Deskripsi Barang *</label>
                                <input v-model="createForm.item_name" type="text" required placeholder="Contoh: Laptop & Aksesori Kantor" :class="inputCls" />
                                <p v-if="createForm.errors.item_name" class="mt-1 text-xs text-status-danger">{{ createForm.errors.item_name }}</p>
                            </div>
                            <div>
                                <label :class="labelCls">Jumlah (Pcs/Koli) *</label>
                                <input v-model.number="createForm.quantity" type="number" min="1" required :class="inputCls" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div class="sm:col-span-2">
                                <label :class="labelCls">Tujuan Pengiriman *</label>
                                <input v-model="createForm.destination" type="text" required placeholder="Alamat atau cabang tujuan" :class="inputCls" />
                                <p v-if="createForm.errors.destination" class="mt-1 text-xs text-status-danger">{{ createForm.errors.destination }}</p>
                            </div>
                            <div>
                                <label :class="labelCls">Berat (kg)</label>
                                <input v-model="createForm.weight_kg" type="number" step="0.01" min="0" placeholder="0.0" :class="inputCls" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label :class="labelCls">Nama Penerima di Tujuan</label>
                                <input v-model="createForm.recipient_name" type="text" placeholder="Nama PIC penerima" :class="inputCls" />
                            </div>
                            <div>
                                <label :class="labelCls">No. Telepon Penerima</label>
                                <input v-model="createForm.recipient_phone" type="text" placeholder="08xx-xxxx-xxxx" :class="inputCls" />
                            </div>
                        </div>

                        <div>
                            <label :class="labelCls">Catatan</label>
                            <textarea v-model="createForm.notes" rows="2" placeholder="Catatan kondisi barang atau rak penyimpanan" :class="inputCls"></textarea>
                        </div>

                        <div class="flex justify-end gap-2 border-t border-border-subtle pt-4">
                            <Button type="button" variant="secondary" @click="showCreateModal = false">Batal</Button>
                            <Button type="submit" :loading="createForm.processing">Simpan Paket Masuk</Button>
                        </div>
                    </form>
                </div>
            </div>
        </DialogSurface>

        <!-- Modal: Serahkan ke Kurir (Staff Handover) -->
        <DialogSurface :show="!!handoverTarget" @close="handoverTarget = null">
            <div v-if="handoverTarget" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-black/50" @click="handoverTarget = null"></div>
                <div class="relative w-full max-w-md rounded-lg border border-border-subtle bg-surface-raised shadow-xl">
                    <div class="flex items-center justify-between border-b border-border-subtle px-6 py-4">
                        <h3 class="text-base font-semibold text-text-primary">Serah Terima Paket ke Kurir</h3>
                        <button type="button" class="text-text-tertiary hover:text-text-primary" @click="handoverTarget = null">
                            <X :size="18" />
                        </button>
                    </div>
                    <form class="space-y-4 p-6" @submit.prevent="submitHandover">
                        <div class="rounded-md border border-border-subtle bg-surface-canvas p-3 text-xs">
                            <div class="font-mono font-bold text-text-primary">{{ handoverTarget.package_code }}</div>
                            <div class="mt-1 text-text-secondary">{{ handoverTarget.item_name }} ({{ handoverTarget.quantity }} pcs)</div>
                            <div class="mt-0.5 text-text-secondary">Tujuan: {{ handoverTarget.destination }}</div>
                        </div>

                        <div>
                            <label :class="labelCls">Nama Kurir *</label>
                            <input v-model="handoverForm.courier_name" type="text" required placeholder="Nama kurir yang mengambil paket" :class="inputCls" />
                            <p v-if="handoverForm.errors.courier_name" class="mt-1 text-xs text-status-danger">{{ handoverForm.errors.courier_name }}</p>
                        </div>

                        <div>
                            <label :class="labelCls">Ekspedisi / Layanan</label>
                            <input v-model="handoverForm.courier_service" type="text" list="ekspedisi-list" placeholder="Kurir Internal / JNE / J&T / SiCepat" :class="inputCls" />
                            <datalist id="ekspedisi-list">
                                <option value="Kurir Internal" />
                                <option value="JNE" />
                                <option value="JNE Trucking" />
                                <option value="J&T Express" />
                                <option value="SiCepat" />
                                <option value="AnterAja" />
                                <option value="Ninja Xpress" />
                                <option value="Lalamove" />
                            </datalist>
                        </div>

                        <div>
                            <label :class="labelCls">Nomor Resi (Opsional)</label>
                            <input v-model="handoverForm.tracking_number" type="text" placeholder="Nomor resi pengiriman" :class="inputCls" />
                        </div>

                        <div>
                            <label :class="labelCls">Catatan Serah Terima</label>
                            <textarea v-model="handoverForm.notes" rows="2" placeholder="Contoh: Diserahkan dalam kondisi tersegel" :class="inputCls"></textarea>
                        </div>

                        <div class="flex justify-end gap-2 border-t border-border-subtle pt-4">
                            <Button type="button" variant="secondary" @click="handoverTarget = null">Batal</Button>
                            <Button type="submit" :loading="handoverForm.processing">Konfirmasi Serah ke Kurir</Button>
                        </div>
                    </form>
                </div>
            </div>
        </DialogSurface>

        <!-- Modal: Detail & Riwayat Paket -->
        <DialogSurface :show="!!detailTarget" @close="detailTarget = null">
            <div v-if="detailTarget" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-black/50" @click="detailTarget = null"></div>
                <div class="relative max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-lg border border-border-subtle bg-surface-raised shadow-xl">
                    <div class="flex items-center justify-between border-b border-border-subtle px-6 py-4">
                        <div>
                            <h3 class="font-mono text-base font-bold text-text-primary">{{ detailTarget.package_code }}</h3>
                            <p class="text-xs text-text-secondary">{{ detailTarget.sender_company }}</p>
                        </div>
                        <button type="button" class="text-text-tertiary hover:text-text-primary" @click="detailTarget = null">
                            <X :size="18" />
                        </button>
                    </div>
                    <div class="space-y-5 p-6 text-sm">
                        <div class="grid grid-cols-2 gap-3 rounded-md border border-border-subtle bg-surface-canvas p-3.5 text-xs">
                            <div>
                                <span class="text-text-tertiary">Status</span>
                                <div class="mt-1">
                                    <Badge :variant="statusMeta(detailTarget.status).variant" dot>
                                        {{ statusMeta(detailTarget.status).label }}
                                    </Badge>
                                </div>
                            </div>
                            <div>
                                <span class="text-text-tertiary">Gudang</span>
                                <p class="mt-1 font-medium text-text-primary">{{ detailTarget.warehouse?.name || '-' }}</p>
                            </div>
                            <div class="col-span-2">
                                <span class="text-text-tertiary">Barang</span>
                                <p class="mt-1 font-medium text-text-primary">{{ detailTarget.item_name }} ({{ detailTarget.quantity }} pcs)</p>
                            </div>
                            <div class="col-span-2">
                                <span class="text-text-tertiary">Tujuan</span>
                                <p class="mt-1 font-medium text-text-primary">{{ detailTarget.destination }}</p>
                            </div>
                            <div v-if="detailTarget.courier_name" class="col-span-2">
                                <span class="text-text-tertiary">Kurir & Resi</span>
                                <p class="mt-1 font-medium text-text-primary">
                                    {{ detailTarget.courier_name }}
                                    <span v-if="detailTarget.courier_service">({{ detailTarget.courier_service }})</span>
                                    <span v-if="detailTarget.tracking_number"> | {{ detailTarget.tracking_number }}</span>
                                </p>
                            </div>
                        </div>

                        <div>
                            <h4 class="mb-3 text-xs font-semibold uppercase tracking-wider text-text-tertiary">Riwayat Aktivitas Paket</h4>
                            <div v-if="!detailTarget.events || detailTarget.events.length === 0" class="text-xs text-text-tertiary">
                                Belum ada riwayat tercatat.
                            </div>
                            <ol v-else class="space-y-3 border-l border-border-strong pl-4">
                                <li v-for="ev in detailTarget.events" :key="ev.id" class="relative">
                                    <span class="absolute -left-[21px] top-1 h-2.5 w-2.5 rounded-full border-2 border-surface-raised bg-brand-solid"></span>
                                    <p class="text-xs font-semibold text-text-primary">{{ ev.title }}</p>
                                    <p v-if="ev.notes" class="mt-0.5 text-xs text-text-secondary">{{ ev.notes }}</p>
                                    <p class="mt-0.5 flex items-center gap-1.5 text-[11px] text-text-tertiary">
                                        <Clock :size="11" />
                                        {{ displayDateTime(ev.created_at) }}
                                        <span v-if="ev.user">&middot; {{ ev.user.name }}</span>
                                    </p>
                                </li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>
        </DialogSurface>

        <!-- Modal: Edit Paket (Admin) -->
        <DialogSurface :show="!!editTarget" @close="editTarget = null">
            <div v-if="editTarget" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-black/50" @click="editTarget = null"></div>
                <div class="relative max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-lg border border-border-subtle bg-surface-raised shadow-xl">
                    <div class="flex items-center justify-between border-b border-border-subtle px-6 py-4">
                        <h3 class="text-base font-semibold text-text-primary">Edit Data Paket</h3>
                        <button type="button" class="text-text-tertiary hover:text-text-primary" @click="editTarget = null">
                            <X :size="18" />
                        </button>
                    </div>
                    <form class="space-y-4 p-6" @submit.prevent="submitEdit">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label :class="labelCls">Kode Paket *</label>
                                <input v-model="editForm.package_code" type="text" required :class="inputCls" />
                            </div>
                            <div>
                                <label :class="labelCls">Gudang</label>
                                <select v-model="editForm.warehouse_id" :class="inputCls">
                                    <option value="">Pilih Gudang</option>
                                    <option v-for="wh in warehouses" :key="wh.id" :value="String(wh.id)">{{ wh.name }}</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label :class="labelCls">PT Pengirim *</label>
                            <input v-model="editForm.sender_company" type="text" required :class="inputCls" />
                        </div>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div class="sm:col-span-2">
                                <label :class="labelCls">Nama Barang *</label>
                                <input v-model="editForm.item_name" type="text" required :class="inputCls" />
                            </div>
                            <div>
                                <label :class="labelCls">Jumlah *</label>
                                <input v-model.number="editForm.quantity" type="number" min="1" required :class="inputCls" />
                            </div>
                        </div>
                        <div>
                            <label :class="labelCls">Tujuan *</label>
                            <input v-model="editForm.destination" type="text" required :class="inputCls" />
                        </div>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label :class="labelCls">Penerima</label>
                                <input v-model="editForm.recipient_name" type="text" :class="inputCls" />
                            </div>
                            <div>
                                <label :class="labelCls">No. Telepon</label>
                                <input v-model="editForm.recipient_phone" type="text" :class="inputCls" />
                            </div>
                        </div>
                        <div>
                            <label :class="labelCls">Catatan</label>
                            <textarea v-model="editForm.notes" rows="2" :class="inputCls"></textarea>
                        </div>
                        <div class="flex justify-end gap-2 border-t border-border-subtle pt-4">
                            <Button type="button" variant="secondary" @click="editTarget = null">Batal</Button>
                            <Button type="submit" :loading="editForm.processing">Simpan Perubahan</Button>
                        </div>
                    </form>
                </div>
            </div>
        </DialogSurface>
    </AppLayout>
</template>
