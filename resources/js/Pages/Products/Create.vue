<script setup>
import { useId as useFieldId } from 'vue';
const fieldIdPrefix = useFieldId();
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import Card from '@/Components/ui/Card.vue';
import Button from '@/Components/ui/Button.vue';
import Badge from '@/Components/ui/Badge.vue';
import PluginSlot from '@/Components/PluginSlot.vue';
import ProductFormActions from '@/Components/Products/ProductFormActions.vue';
import ProductVariantManager from '@/Components/ProductVariantManager.vue';
import ProductSupplierManager from '@/Components/ProductSupplierManager.vue';
import QuickAddModal from '@/Components/QuickAddModal.vue';
import SKUGeneratorModal from '@/Components/SKUGeneratorModal.vue';
import { Head, Link, useForm, router, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { formatPercent } from '@/lib/reportFormat';
import axios from 'axios';
import ImageUploader from '@/Components/ImageUploader.vue';
import ProductTaxFields from '@/Components/ProductTaxFields.vue';
import { formatMoney } from '@/lib/money';
import { ArrowLeft, Zap, X, Plus, Trash2, ChevronDown, Layers } from '@lucide/vue';

const { t } = useI18n();

const props = defineProps({
    categories: Array,
    locations: Array,
    suppliers: { type: Array, default: () => [] },
    currencies: Object,
    defaultCurrency: String,
    barcodeTypes: { type: Array, default: () => [] },
    pluginComponents: Object,
    initialType: { type: String, default: 'standard' },
    backordersEnabled: { type: Boolean, default: false },
    backorderDefaultAllow: { type: Boolean, default: false },
});

const form = useForm({
    name: '',
    description: '',
    sku: '',
    price: 0,
    purchase_price: '',
    tax_rate: '',
    currency: props.defaultCurrency || 'USD',
    price_in_currencies: [],
    stock: 0,
    min_stock: 0,
    reorder_point: '',
    reorder_quantity: '',
    allow_backorder: props.backorderDefaultAllow,
    release_date: '',
    category_id: '',
    location_id: '',
    barcode: '',
    barcode_type: '',
    notes: '',
    images: [],
    has_variants: false,
    tracking_type: 'none',
    type: ['standard', 'kit', 'assembly'].includes(props.initialType) ? props.initialType : 'standard',
    options: [],
    variants: [],
    suppliers: [],
});

// Variant management
const showVariantSection = ref(false);
const variantData = ref({ options: [], variants: [] });

const toggleVariants = () => {
    showVariantSection.value = !showVariantSection.value;
    form.has_variants = showVariantSection.value;
};

const updateVariantData = (data) => {
    variantData.value = data;
    form.options = data.options;
    form.variants = data.variants;
};

// Multi-currency management
const additionalCurrencies = ref([]);
const showCurrencySelect = ref(false);
const selectedNewCurrency = ref('');

const availableCurrencies = computed(() => {
    const used = [form.currency, ...additionalCurrencies.value.map(c => c.currency)];
    return Object.entries(props.currencies || {})
        .filter(([code]) => !used.includes(code))
        .map(([code, data]) => ({ code, ...data }));
});

const getCurrencySymbol = (code) => {
    return props.currencies[code]?.symbol || code;
};

const addCurrency = () => {
    if (selectedNewCurrency.value) {
        additionalCurrencies.value.push({
            currency: selectedNewCurrency.value,
            price: '',
        });
        selectedNewCurrency.value = '';
        showCurrencySelect.value = false;
    }
};

const removeCurrency = (index) => {
    additionalCurrencies.value.splice(index, 1);
};

// Quick-add modals
const showCategoryModal = ref(false);
const showLocationModal = ref(false);
const categoryForm = ref({ name: '', description: '' });
const page = usePage();
const locationWarehouses = computed(() => page.props.warehouses || []);
const newLocationForm = () => ({
    name: '', code: '', description: '',
    warehouse_id: page.props.activeWarehouseId
        || locationWarehouses.value.find(warehouse => warehouse.is_default)?.id || '',
});
const locationForm = ref(newLocationForm());
const locationErrors = ref({});
const categoryLoading = ref(false);
const locationLoading = ref(false);

// SKU Generator
const showSKUGenerator = ref(false);

const applySKUFromModal = (sku) => {
    form.sku = sku;
};

const createCategory = async () => {
    categoryLoading.value = true;
    try {
        const response = await axios.post(route('categories.store'), categoryForm.value, {
            headers: { 'Accept': 'application/json' }
        });

        if (response.data.success) {
            // Refresh the page to get updated categories
            router.reload({ only: ['categories'] });
            form.category_id = response.data.category.id;
            showCategoryModal.value = false;
            categoryForm.value = { name: '', description: '' };
        }
    } catch (error) {
        console.error('Error creating category:', error);
        alert(t('products.form.createCategoryFailed'));
    } finally {
        categoryLoading.value = false;
    }
};

const createLocation = async () => {
    locationErrors.value = {};
    locationLoading.value = true;
    try {
        const response = await axios.post(route('locations.store'), locationForm.value, {
            headers: { 'Accept': 'application/json' }
        });

        if (response.data.success) {
            // Refresh the page to get updated locations
            router.reload({ only: ['locations'] });
            form.location_id = response.data.location.id;
            showLocationModal.value = false;
            locationForm.value = newLocationForm();
        }
    } catch (error) {
        if (error.response?.status === 422) {
            locationErrors.value = error.response.data.errors || {};
        } else {
            alert(t('products.form.createLocationFailed'));
        }
    } finally {
        locationLoading.value = false;
    }
};

const submit = () => {
    // Add additional currencies to form data
    form.price_in_currencies = additionalCurrencies.value.filter(c => c.price);

    form.post(route('products.store'), {
        preserveScroll: true,
    });
};

const fieldLabel = 'mb-1 block text-sm font-medium text-text-secondary';
const fieldInput = 'h-9 w-full rounded-md border border-border-subtle bg-surface-canvas px-3 text-sm text-text-primary placeholder:text-text-tertiary ds-focus-ring';
const fieldArea = 'w-full rounded-md border border-border-subtle bg-surface-canvas px-3 py-2 text-sm text-text-primary placeholder:text-text-tertiary ds-focus-ring';
const fieldError = 'mt-1 text-xs text-status-danger';
</script>

<template>
    <Head :title="t('products.addProduct')" />

    <AppLayout>
        <template #header>
            <div class="flex items-center gap-2 text-xs">
                <Link data-crumb-root :href="route('products.index')" class="text-text-tertiary hover:text-text-primary">{{ t('nav.sections.workspace') }}</Link>
                <span class="text-text-tertiary">/</span>
                <Link :href="route('products.index')" class="text-text-tertiary hover:text-text-primary">{{ t('products.title') }}</Link>
                <span class="text-text-tertiary">/</span>
                <span class="font-medium text-text-primary">{{ t('products.addProduct') }}</span>
            </div>
        </template>

        <PageHeader :title="t('products.addProduct')" :description="t('products.create.subtitle')">
            <template #actions>
                <Button variant="secondary" size="sm" as="Link" :href="route('products.index')">
                    <ArrowLeft :size="14" />
                    {{ t('products.edit.backToInventory') }}
                </Button>
            </template>
        </PageHeader>

        <!-- Plugin Slot: Header -->
        <PluginSlot slot="header" :components="pluginComponents?.header" />

        <!-- Plugin Slot: Before Form -->
        <PluginSlot slot="before-form" :components="pluginComponents?.beforeForm" />

        <form @submit.prevent="submit" class="mt-6 [&_:focus]:scroll-mb-28">
            <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-2">
                <!-- Basic Information -->
                <Card :padded="false" class="@container lg:col-span-2">
                    <div class="px-5 pt-5"><h2 class="text-balance text-sm font-semibold text-text-primary">{{ t('products.create.basicInfo') }}</h2></div>
                    <div class="space-y-4 p-5">
                        <!-- Product Name -->
                        <div>
                            <label for="name" :class="fieldLabel">
                                {{ t('products.create.productName') }} <span class="text-status-danger">*</span>
                            </label>
                            <input id="name" v-model="form.name" type="text" :class="fieldInput" required />
                            <p v-if="form.errors.name" :class="fieldError">{{ form.errors.name }}</p>
                        </div>

                        <!-- SKU -->
                        <div>
                            <div class="mb-1 flex items-center justify-between">
                                <label for="sku" class="block text-sm font-medium text-text-secondary">
                                    {{ t('products.create.sku') }} <span class="text-status-danger">*</span>
                                </label>
                                <button
                                    type="button"
                                    @click="showSKUGenerator = true"
                                    class="flex items-center gap-1 text-xs font-medium text-brand hover:text-brand-hover"
                                >
                                    <Zap :size="12" />
                                    {{ t('products.create.generateSku') }}
                                </button>
                            </div>
                            <input id="sku" v-model="form.sku" type="text" :class="fieldInput" required />
                            <p v-if="form.errors.sku" :class="fieldError">{{ form.errors.sku }}</p>
                        </div>

                        <div class="grid grid-cols-1 gap-4 @sm:grid-cols-2">
                            <!-- Barcode -->
                            <div>
                                <label for="barcode" :class="fieldLabel">{{ t('products.create.barcode') }}</label>
                                <input id="barcode" v-model="form.barcode" type="text" :class="fieldInput" />
                                <p v-if="form.errors.barcode" :class="fieldError">{{ form.errors.barcode }}</p>
                            </div>

                            <!-- Barcode Type -->
                            <div>
                                <label for="barcode_type" :class="fieldLabel">{{ t('products.create.barcodeType') }}</label>
                                <select id="barcode_type" v-model="form.barcode_type" :class="fieldInput">
                                    <option value="">{{ t('products.create.barcodeTypeAuto') }}</option>
                                    <option v-for="bt in barcodeTypes" :key="bt.value" :value="bt.value">{{ bt.label }}</option>
                                </select>
                                <p v-if="form.errors.barcode_type" :class="fieldError">{{ form.errors.barcode_type }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 @sm:grid-cols-2">
                            <!-- Product Type -->
                            <div>
                                <label for="type" :class="fieldLabel">{{ t('products.form.productType') }}</label>
                                <select id="type" v-model="form.type" :class="fieldInput">
                                    <option value="standard">{{ t('products.types.standard') }}</option>
                                    <option value="kit">{{ t('products.types.kit') }}</option>
                                    <option value="assembly">{{ t('products.types.assembly') }}</option>
                                </select>
                                <p class="mt-1 text-xs text-text-tertiary">
                                    {{ t('products.form.productTypeHint') }}
                                </p>
                                <p v-if="form.type === 'assembly'" class="mt-2 text-xs text-text-secondary">{{ t('workOrders.setup.productHint') }}</p>
                                <p v-if="form.errors.type" :class="fieldError">{{ form.errors.type }}</p>
                            </div>

                            <!-- Category -->
                            <div>
                                <div class="mb-1 flex items-center justify-between">
                                    <label for="category" class="block text-sm font-medium text-text-secondary">
                                        {{ t('products.category') }}
                                    </label>
                                    <button type="button" @click="showCategoryModal = true" class="text-xs font-medium text-brand hover:text-brand-hover">
                                        {{ t('products.create.quickAdd') }}
                                    </button>
                                </div>
                                <select id="category" v-model="form.category_id" :class="fieldInput">
                                    <option value="">{{ t('products.create.selectCategory') }}</option>
                                    <option v-for="category in categories" :key="category.id" :value="category.id">
                                        {{ category.name }}
                                    </option>
                                </select>
                                <p v-if="form.errors.category_id" :class="fieldError">{{ form.errors.category_id }}</p>
                            </div>
                        </div>

                        <!-- Description -->
                        <div>
                            <label for="description" :class="fieldLabel">{{ t('products.create.description') }}</label>
                            <textarea id="description" v-model="form.description" rows="4" :class="fieldArea"></textarea>
                            <p v-if="form.errors.description" :class="fieldError">{{ form.errors.description }}</p>
                        </div>
                    </div>
                </Card>

                <!-- Product Images (Full Width) -->
                <div class="lg:col-span-2">
                    <Card :padded="false">
                        <div class="px-5 pt-5"><h2 class="text-balance text-sm font-semibold text-text-primary">{{ t('products.create.productImages') }}</h2></div>
                        <div class="p-5">
                            <ImageUploader
                                v-model="form.images"
                                :max-images="5"
                                :max-size-in-m-b="5"
                            />
                            <p v-if="form.errors.images" :class="fieldError">{{ form.errors.images }}</p>
                        </div>
                    </Card>
                </div>

                <!-- Product Variants Section (Full Width) -->
                <div class="lg:col-span-2">
                    <Card :padded="false">
                        <button
                            type="button"
                            @click="toggleVariants"
                            class="flex w-full items-center justify-between p-5 transition-colors hover:bg-surface-sunken"
                        >
                            <div class="flex items-center gap-3">
                                <Layers :size="18" class="text-text-tertiary" />
                                <span class="text-sm font-semibold text-text-primary">
                                    {{ t('products.create.productVariants') }}
                                </span>
                                <Badge v-if="form.variants.length > 0" variant="brand" size="sm">
                                    {{ t('products.variantsCount', { count: form.variants.length }, form.variants.length) }}
                                </Badge>
                            </div>
                            <ChevronDown
                                :size="18"
                                :class="['text-text-tertiary transition-transform', showVariantSection ? 'rotate-180' : '']"
                            />
                        </button>

                        <div v-if="showVariantSection" class="border-t border-border-subtle p-5">
                            <p class="mb-4 text-sm text-text-tertiary">{{ t('products.create.variantHint') }}</p>
                            <ProductVariantManager
                                :model-value="variantData"
                                @update:model-value="updateVariantData"
                                :product-price="form.price"
                                :product-purchase-price="form.purchase_price"
                                :currency-symbol="getCurrencySymbol(form.currency)"
                            />
                        </div>
                    </Card>
                </div>

                <!-- Notes (Full Width) -->
                <div class="lg:col-span-2">
                    <Card :padded="false">
                        <div class="px-5 pt-5"><h2 class="text-balance text-sm font-semibold text-text-primary">{{ t('common.notes') }}</h2></div>
                        <div class="p-5">
                            <textarea
                                id="notes"
                                v-model="form.notes"
                                rows="3"
                                :class="fieldArea"
                                :placeholder="t('products.create.notesPlaceholder')"
                            ></textarea>
                            <p v-if="form.errors.notes" :class="fieldError">{{ form.errors.notes }}</p>
                        </div>
                    </Card>
                </div>
            </div>

            <ProductFormActions
                :label="t('products.create.createProduct')"
                :cancel-href="route('products.index')"
                :processing="form.processing"
            />
        </form>

        <!-- Plugin Slot: After Form -->
        <PluginSlot slot="after-form" :components="pluginComponents?.afterForm" />

        <!-- Category Quick-Add Modal -->
        <QuickAddModal
            :show="showCategoryModal"
            :title="t('products.quickAddCategory.title')"
            :loading="categoryLoading"
            @close="showCategoryModal = false"
        >
            <div>
                <label :for="fieldIdPrefix + '-2'" :class="fieldLabel">
                    {{ t('products.quickAddCategory.categoryName') }} <span class="text-status-danger">*</span>
                </label>
                <input :id="fieldIdPrefix + '-2'"
                    v-model="categoryForm.name"
                    type="text"
                    :class="fieldInput"
                    :placeholder="t('products.quickAddCategory.placeholder')"
                    required
                />
            </div>
            <div>
                <label :for="fieldIdPrefix + '-3'" :class="fieldLabel">{{ t('common.description') }}</label>
                <textarea :id="fieldIdPrefix + '-3'"
                    v-model="categoryForm.description"
                    rows="3"
                    :class="fieldArea"
                    :placeholder="t('products.quickAddCategory.descPlaceholder')"
                ></textarea>
            </div>
            <template #actions>
                <Button type="button" variant="secondary" @click="showCategoryModal = false">
                    {{ t('common.cancel') }}
                </Button>
                <Button
                    type="button"
                    variant="default"
                    :loading="categoryLoading"
                    :disabled="categoryLoading || !categoryForm.name"
                    @click="createCategory"
                >
                    <span v-if="categoryLoading">{{ t('common.creating') }}</span>
                    <span v-else>{{ t('categories.createCategory') }}</span>
                </Button>
            </template>
        </QuickAddModal>

        <!-- Location Quick-Add Modal -->
        <QuickAddModal
            :show="showLocationModal"
            :title="t('products.quickAddLocation.title')"
            :loading="locationLoading"
            @close="showLocationModal = false"
        >
            <div>
                <label for="quick-location-warehouse" :class="fieldLabel">{{ t('locations.warehouse') }}</label>
                <select id="quick-location-warehouse" v-model="locationForm.warehouse_id" :class="fieldInput">
                    <option value="">{{ t('locations.noWarehouse') }}</option>
                    <option v-for="warehouse in locationWarehouses" :key="warehouse.id" :value="warehouse.id">{{ warehouse.name }}</option>
                </select>
            </div>
            <p v-for="(errors, field) in locationErrors" :key="field" :class="fieldError" role="alert">{{ errors[0] }}</p>
            <div>
                <label :for="fieldIdPrefix + '-4'" :class="fieldLabel">
                    {{ t('products.quickAddLocation.locationName') }} <span class="text-status-danger">*</span>
                </label>
                <input :id="fieldIdPrefix + '-4'"
                    v-model="locationForm.name"
                    type="text"
                    :class="fieldInput"
                    :placeholder="t('products.quickAddLocation.namePlaceholder')"
                    required
                />
            </div>
            <div>
                <label :for="fieldIdPrefix + '-5'" :class="fieldLabel">
                    {{ t('products.quickAddLocation.locationCode') }} <span class="text-status-danger">*</span>
                </label>
                <input :id="fieldIdPrefix + '-5'"
                    v-model="locationForm.code"
                    type="text"
                    :class="fieldInput"
                    :placeholder="t('products.quickAddLocation.codePlaceholder')"
                    required
                />
            </div>
            <div>
                <label :for="fieldIdPrefix + '-6'" :class="fieldLabel">{{ t('common.description') }}</label>
                <textarea :id="fieldIdPrefix + '-6'"
                    v-model="locationForm.description"
                    rows="3"
                    :class="fieldArea"
                    :placeholder="t('products.quickAddLocation.descPlaceholder')"
                ></textarea>
            </div>
            <template #actions>
                <Button type="button" variant="secondary" @click="showLocationModal = false">
                    {{ t('common.cancel') }}
                </Button>
                <Button
                    type="button"
                    variant="default"
                    :loading="locationLoading"
                    :disabled="locationLoading || !locationForm.name || !locationForm.code"
                    @click="createLocation"
                >
                    <span v-if="locationLoading">{{ t('common.creating') }}</span>
                    <span v-else>{{ t('locations.createLocation') }}</span>
                </Button>
            </template>
        </QuickAddModal>

        <!-- SKU Generator Modal -->
        <SKUGeneratorModal
            :show="showSKUGenerator"
            :product-name="form.name"
            :category-id="form.category_id"
            @apply="applySKUFromModal"
            @close="showSKUGenerator = false"
        />
    </AppLayout>
</template>
