<script setup>
import { useId as useFieldId } from 'vue';
const fieldIdPrefix = useFieldId();
import DialogSurface from '@/Components/DialogSurface.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import PluginSlot from '@/Components/PluginSlot.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import Card from '@/Components/ui/Card.vue';
import Button from '@/Components/ui/Button.vue';
import Badge from '@/Components/ui/Badge.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { Plus, Search, Pencil, Trash2, Tag, X, Package as PackageIcon } from '@lucide/vue';

const { t } = useI18n();

const props = defineProps({
    categories: Object,
    filters: Object,
    pluginComponents: Object,
});

const search = ref(props.filters?.search || '');
const showCreateModal = ref(false);
const showEditModal = ref(false);
const editingCategory = ref(null);
const showPackagesModal = ref(false);
const selectedCategory = ref(null);
const categoryForm = useForm({ name: '', description: '' });

const openCategoryPackagesModal = (category) => {
    selectedCategory.value = category;
    showPackagesModal.value = true;
};

const packageStatusLabel = (status) => {
    switch (status) {
        case 'in_warehouse':
            return 'Masih di Gudang';
        case 'handed_to_courier':
            return 'Diserahkan ke Kurir';
        case 'delivered':
            return 'Sampai Tujuan';
        case 'cancelled':
            return 'Dibatalkan';
        default:
            return status;
    }
};

const packageStatusVariant = (status) => {
    switch (status) {
        case 'in_warehouse':
            return 'warning';
        case 'handed_to_courier':
            return 'info';
        case 'delivered':
            return 'success';
        case 'cancelled':
            return 'danger';
        default:
            return 'neutral';
    }
};

const searchCategories = () => {
    router.get(route('categories.index'), {
        search: search.value,
    }, {
        preserveState: true,
        preserveScroll: true,
    });
};

const clearFilters = () => {
    search.value = '';
    searchCategories();
};

const openCreateModal = () => {
    categoryForm.clearErrors();
    Object.assign(categoryForm, { name: '', description: '' });
    showCreateModal.value = true;
};

const openEditModal = (category) => {
    categoryForm.clearErrors();
    editingCategory.value = category;
    Object.assign(categoryForm, {
        name: category.name,
        description: category.description || '',
    });
    showEditModal.value = true;
};

const focusInvalidField = () => nextTick(() => {
    document.querySelector('dialog[open] [aria-invalid="true"]')?.focus();
});

const createCategory = () => {
    categoryForm.post(route('categories.store'), {
        onError: focusInvalidField,
        onSuccess: () => {
            showCreateModal.value = false;
            Object.assign(categoryForm, { name: '', description: '' });
        },
    });
};

const updateCategory = () => {
    categoryForm.put(route('categories.update', editingCategory.value.id), {
        onError: focusInvalidField,
        onSuccess: () => {
            showEditModal.value = false;
            editingCategory.value = null;
            Object.assign(categoryForm, { name: '', description: '' });
        },
    });
};

const deleteCategory = (category) => {
    if (confirm(t('categories.confirmDelete', { name: category.name }))) {
        router.delete(route('categories.destroy', category.id));
    }
};

const inputClass =
    'h-9 w-full rounded-md border border-border-subtle bg-surface-canvas px-3 text-sm text-text-primary placeholder:text-text-tertiary ds-focus-ring';
</script>

<template>
    <Head :title="t('nav.categories')" />

    <AppLayout>
        <template #header>
            <div class="flex items-center gap-2 text-xs">
                <span data-crumb-root class="text-text-tertiary">{{ t('nav.sections.workspace') }}</span>
                <span class="text-text-tertiary">/</span>
                <span class="font-medium text-text-primary">{{ t('categories.title') }}</span>
            </div>
        </template>

        <PluginSlot slot="header" :components="pluginComponents?.header" />

        <PageHeader :title="t('categories.title')" :description="t('categories.index.description')">
            <template #actions>
                <Button variant="default" size="sm" @click="openCreateModal">
                    <Plus :size="14" />
                    {{ t('categories.addCategory') }}
                </Button>
            </template>
        </PageHeader>

        <!-- Search -->
        <Card class="mt-6">
            <form @submit.prevent="searchCategories" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="flex-1">
                    <label for="search" class="mb-1 block text-xs font-medium text-text-secondary">{{ t('common.search') }}</label>
                    <div class="relative">
                        <Search :size="15" class="pointer-events-none absolute start-3 top-1/2 -translate-y-1/2 text-text-tertiary" />
                        <input
                            id="search"
                            v-model="search"
                            type="text"
                            :placeholder="t('categories.searchPlaceholder')"
                            class="h-9 w-full rounded-md border border-border-subtle bg-surface-canvas ps-9 pe-3 text-sm text-text-primary placeholder:text-text-tertiary ds-focus-ring"
                        />
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <Button :loading="categoryForm.processing" type="submit" variant="default" size="sm">
                        <Search :size="14" />
                        {{ t('common.search') }}
                    </Button>
                    <Button type="button" variant="secondary" size="sm" @click="clearFilters">{{ t('common.clear') }}</Button>
                </div>
            </form>
        </Card>

        <!-- Categories Grid -->
        <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
            <Card
                v-for="category in categories.data"
                :key="category.id"
                hoverable
                class="cursor-pointer transition-all hover:border-brand/50"
                @click="openCategoryPackagesModal(category)"
            >
                <div class="mb-3 flex items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <h3 class="mb-1 truncate text-base font-semibold text-text-primary">
                            {{ category.name }}
                        </h3>
                        <p v-if="category.description" class="text-sm text-text-secondary">
                            {{ category.description }}
                        </p>
                    </div>
                    <div class="flex flex-col items-end gap-1 shrink-0">
                        <Badge variant="info" size="sm">{{ category.packages_count || 0 }} Paket</Badge>
                        <Badge variant="brand" size="sm">{{ t('categories.productsCount', { count: category.products_count }, category.products_count) }}</Badge>
                    </div>
                </div>

                <div class="mt-4 flex items-center justify-between gap-2 border-t border-border-subtle pt-4">
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand hover:underline"
                        @click.stop="openCategoryPackagesModal(category)"
                    >
                        <PackageIcon :size="14" />
                        <span>Lihat Paket</span>
                    </button>
                    <div class="flex items-center gap-1" @click.stop>
                        <button
                            type="button"
                            @click="openEditModal(category)"
                            class="rounded-md p-1.5 text-text-tertiary transition-colors hover:bg-surface-overlay hover:text-status-success"
                            :aria-label="t('common.edit')"
                        >
                            <Pencil :size="16" />
                        </button>
                        <button
                            type="button"
                            @click="deleteCategory(category)"
                            :disabled="category.products_count > 0"
                            class="rounded-md p-1.5 text-text-tertiary transition-colors hover:bg-surface-overlay hover:text-status-danger disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:bg-transparent disabled:hover:text-text-tertiary"
                            :aria-label="t('common.delete')"
                        >
                            <Trash2 :size="16" />
                        </button>
                    </div>
                </div>
            </Card>

            <!-- Empty State -->
            <div v-if="categories.data.length === 0" class="col-span-full">
                <Card>
                    <div class="flex flex-col items-center gap-3 py-12 text-center">
                        <Tag :size="22" class="text-text-tertiary" />
                        <p class="text-sm text-text-tertiary">{{ t('categories.noCategoriesFound') }}</p>
                        <Button variant="default" size="sm" @click="openCreateModal">
                            <Plus :size="14" />
                            {{ t('categories.createFirst') }}
                        </Button>
                    </div>
                </Card>
            </div>
        </div>

        <!-- Pagination -->
        <div v-if="categories.data.length > 0" class="mt-4 flex flex-col items-center justify-between gap-3 sm:flex-row">
            <p class="text-xs text-text-tertiary">
                {{ t('common.showing') }} <span class="font-medium text-text-secondary">{{ categories.from }}</span>
                {{ t('common.to') }} <span class="font-medium text-text-secondary">{{ categories.to }}</span>
                {{ t('common.of') }} <span class="font-medium text-text-secondary">{{ categories.total }}</span> {{ t('common.results') }}
            </p>
            <nav class="inline-flex items-center gap-1">
                <template v-for="link in categories.links" :key="link.label">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        :class="[
                            'inline-flex h-8 min-w-8 items-center justify-center rounded-md border px-2.5 text-xs font-medium transition-colors',
                            link.active
                                ? 'border-brand bg-brand-solid text-brand-solid-foreground'
                                : 'border-border-subtle bg-surface-canvas text-text-secondary hover:bg-surface-overlay',
                        ]"
                        v-html="link.label"
                    />
                    <span role="link" aria-disabled="true" v-else class="inline-flex h-8 min-w-8 cursor-not-allowed items-center justify-center rounded-md border border-border-subtle px-2.5 text-xs text-text-tertiary" v-html="link.label" />
                </template>
            </nav>
        </div>

        <PluginSlot slot="footer" :components="pluginComponents?.footer" />

        <!-- Create Category Modal -->
        <DialogSurface :show="!!(showCreateModal)" @close="showCreateModal = false">
            <div v-if="showCreateModal" class="fixed inset-0 z-50 flex items-center justify-center">
                <div class="fixed inset-0 bg-black/50" @click="showCreateModal = false"></div>
                <div class="relative mx-4 w-full max-w-md rounded-xl border border-border-subtle bg-surface-raised p-6 shadow-lg">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-base font-semibold text-text-primary">
                            {{ t('categories.createCategory') }}
                        </h3>
                        <button
                            type="button"
                            @click="showCreateModal = false"
                            class="rounded-md p-1.5 text-text-tertiary transition-colors hover:bg-surface-overlay hover:text-text-primary"
                            :aria-label="t('common.cancel')"
                        >
                            <X :size="18" />
                        </button>
                    </div>

                    <form @submit.prevent="createCategory" class="space-y-4">
                        <div v-if="Object.keys(categoryForm.errors).length" :id="fieldIdPrefix + '-errors'" role="alert" class="rounded-md border border-status-danger/25 bg-status-danger-soft p-3 text-sm text-status-danger">
                            <p v-for="(error, field) in categoryForm.errors" :key="field">{{ error }}</p>
                        </div>
                        <div>
                            <label :for="fieldIdPrefix + '-1'" class="mb-1 block text-xs font-medium text-text-secondary">
                                {{ t('categories.categoryName') }} <span class="text-status-danger">*</span>
                            </label>
                            <input :id="fieldIdPrefix + '-1'"
                                v-model="categoryForm.name" :aria-invalid="!!categoryForm.errors.name" :aria-describedby="categoryForm.errors.name ? fieldIdPrefix + '-errors' : undefined"
                                type="text"
                                :class="inputClass"
                                :placeholder="t('categories.namePlaceholder')"
                                required
                            />
                        </div>

                        <div>
                            <label :for="fieldIdPrefix + '-2'" class="mb-1 block text-xs font-medium text-text-secondary">
                                {{ t('common.description') }}
                            </label>
                            <textarea :id="fieldIdPrefix + '-2'"
                                v-model="categoryForm.description" :aria-invalid="!!categoryForm.errors.description" :aria-describedby="categoryForm.errors.description ? fieldIdPrefix + '-errors' : undefined"
                                rows="3"
                                class="w-full rounded-md border border-border-subtle bg-surface-canvas px-3 py-2 text-sm text-text-primary placeholder:text-text-tertiary ds-focus-ring"
                                :placeholder="t('categories.descPlaceholder')"
                            ></textarea>
                        </div>

                        <div class="mt-6 flex justify-end gap-2">
                            <Button type="button" variant="secondary" size="sm" @click="showCreateModal = false">{{ t('common.cancel') }}</Button>
                            <Button :loading="categoryForm.processing" type="submit" variant="default" size="sm">{{ t('categories.createCategory') }}</Button>
                        </div>
                    </form>
                </div>
            </div>
        </DialogSurface>

        <!-- Edit Category Modal -->
        <DialogSurface :show="!!(showEditModal)" @close="showEditModal = false">
            <div v-if="showEditModal" class="fixed inset-0 z-50 flex items-center justify-center">
                <div class="fixed inset-0 bg-black/50" @click="showEditModal = false"></div>
                <div class="relative mx-4 w-full max-w-md rounded-xl border border-border-subtle bg-surface-raised p-6 shadow-lg">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-base font-semibold text-text-primary">
                            {{ t('categories.editCategory') }}
                        </h3>
                        <button
                            type="button"
                            @click="showEditModal = false"
                            class="rounded-md p-1.5 text-text-tertiary transition-colors hover:bg-surface-overlay hover:text-text-primary"
                            :aria-label="t('common.cancel')"
                        >
                            <X :size="18" />
                        </button>
                    </div>

                    <form @submit.prevent="updateCategory" class="space-y-4">
                        <div v-if="Object.keys(categoryForm.errors).length" :id="fieldIdPrefix + '-errors'" role="alert" class="rounded-md border border-status-danger/25 bg-status-danger-soft p-3 text-sm text-status-danger">
                            <p v-for="(error, field) in categoryForm.errors" :key="field">{{ error }}</p>
                        </div>
                        <div>
                            <label :for="fieldIdPrefix + '-3'" class="mb-1 block text-xs font-medium text-text-secondary">
                                {{ t('categories.categoryName') }} <span class="text-status-danger">*</span>
                            </label>
                            <input :id="fieldIdPrefix + '-3'"
                                v-model="categoryForm.name" :aria-invalid="!!categoryForm.errors.name" :aria-describedby="categoryForm.errors.name ? fieldIdPrefix + '-errors' : undefined"
                                type="text"
                                :class="inputClass"
                                required
                            />
                        </div>

                        <div>
                            <label :for="fieldIdPrefix + '-4'" class="mb-1 block text-xs font-medium text-text-secondary">
                                {{ t('common.description') }}
                            </label>
                            <textarea :id="fieldIdPrefix + '-4'"
                                v-model="categoryForm.description" :aria-invalid="!!categoryForm.errors.description" :aria-describedby="categoryForm.errors.description ? fieldIdPrefix + '-errors' : undefined"
                                rows="3"
                                class="w-full rounded-md border border-border-subtle bg-surface-canvas px-3 py-2 text-sm text-text-primary placeholder:text-text-tertiary ds-focus-ring"
                            ></textarea>
                        </div>

                        <div class="mt-6 flex justify-end gap-2">
                            <Button type="button" variant="secondary" size="sm" @click="showEditModal = false">{{ t('common.cancel') }}</Button>
                            <Button :loading="categoryForm.processing" type="submit" variant="default" size="sm">{{ t('categories.updateCategory') }}</Button>
                        </div>
                    </form>
                </div>
            </div>
        </DialogSurface>
        <!-- Modal: Daftar Paket per Kategori -->
        <DialogSurface :show="showPackagesModal" @close="showPackagesModal = false">
            <div v-if="showPackagesModal && selectedCategory" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div class="fixed inset-0 bg-black/50" @click="showPackagesModal = false"></div>
                <div class="relative z-10 flex max-h-[88vh] w-full max-w-2xl flex-col overflow-hidden rounded-lg border border-border-subtle bg-surface-raised shadow-xl">
                    <div class="flex items-center justify-between border-b border-border-subtle px-5 py-4">
                        <div>
                            <h3 class="text-base font-semibold text-text-primary">
                                Paket Kategori: {{ selectedCategory.name }}
                            </h3>
                            <p class="mt-0.5 text-xs text-text-secondary">
                                Daftar kode paket, barang, lokasi rak, dan penerima dalam kategori ini.
                            </p>
                        </div>
                        <button type="button" class="rounded-md p-1 text-text-tertiary hover:bg-surface-overlay hover:text-text-primary" @click="showPackagesModal = false">
                            <X :size="18" />
                        </button>
                    </div>

                    <div class="flex-1 overflow-y-auto p-5">
                        <div v-if="!selectedCategory.packages || selectedCategory.packages.length === 0" class="flex flex-col items-center gap-2 py-10 text-center">
                            <PackageIcon :size="28" class="text-text-tertiary" />
                            <p class="text-sm font-medium text-text-primary">Belum ada paket di kategori ini</p>
                            <p class="text-xs text-text-tertiary">Pilih kategori ini saat mencatat paket masuk di menu Paket &amp; Kurir.</p>
                        </div>

                        <div v-else class="space-y-3">
                            <div
                                v-for="pkg in selectedCategory.packages"
                                :key="pkg.id"
                                class="rounded-lg border border-border-subtle bg-surface-canvas p-4 space-y-2"
                            >
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-mono text-sm font-bold text-text-primary">{{ pkg.package_code }}</span>
                                    <Badge :variant="packageStatusVariant(pkg.status)" size="sm" dot>
                                        {{ packageStatusLabel(pkg.status) }}
                                    </Badge>
                                </div>
                                <div class="text-sm font-semibold text-text-primary">
                                    {{ pkg.item_name }} <span class="font-normal text-text-secondary">({{ pkg.quantity }} pcs)</span>
                                </div>
                                <div class="grid grid-cols-1 gap-1.5 text-xs text-text-secondary sm:grid-cols-2">
                                    <div>Asal PT: <strong class="text-text-primary">{{ pkg.sender_company }}</strong></div>
                                    <div>Penerima: <strong class="text-text-primary">{{ pkg.recipient_name || '-' }}</strong><span v-if="pkg.recipient_phone"> ({{ pkg.recipient_phone }})</span></div>
                                    <div>Lokasi Rak: <strong class="text-text-primary">{{ pkg.location ? `${pkg.location.name} (${pkg.location.code})` : '-' }}</strong></div>
                                    <div>Tujuan: <span class="text-text-primary">{{ pkg.destination }}</span></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-border-subtle bg-surface-canvas px-5 py-3">
                        <Button type="button" variant="secondary" size="sm" @click="showPackagesModal = false">Tutup</Button>
                    </div>
                </div>
            </div>
        </DialogSurface>
    </AppLayout>
</template>
